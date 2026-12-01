<?php

namespace Tests\Integration;

use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Regression tests for the wali-kelas boundary on teacher
 * attendance and perizinan endpoints.
 *
 * @internal
 */
final class TeacherAttendanceAuthorizationTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = true;
    protected $refresh     = true;
    protected $namespace   = null;
    protected $seed        = [
        '\App\Database\Seeds\KehadiranSeeder',
        '\App\Database\Seeds\GeneralSettingsSeeder',
    ];
    protected $seedOnce = true;

    private const ATTENDANCE_DATE = '2024-01-02';

    /**
     * @var array<string, mixed>
     */
    private array $filtersBackup = [];

    private int $kelasA;
    private int $kelasB;
    private int $siswaA;
    private int $siswaB;
    private int $guruWali;
    private int $guruLain;
    private User $wali;

    protected function setUp(): void
    {
        parent::setUp();

        $this->filtersBackup = config('Filters')->globals;
        unset(config('Filters')->globals['before']['csrf']);

        $this->createFixtures();
        $this->actingAs($this->wali);
    }

    protected function tearDown(): void
    {
        config('Filters')->globals = $this->filtersBackup;

        parent::tearDown();
    }

    public function testAttendanceListIsScopedToWaliKelas(): void
    {
        $result = $this->post('teacher/attendance/get-list', [
            'id_kelas' => $this->kelasB,
            'kelas'    => '<script>alert(1)</script>',
            'tanggal'  => self::ATTENDANCE_DATE,
        ]);

        $result->assertStatus(200);
        $body = (string) $result->getBody();

        $this->assertStringContainsString('Siswa Kelas A', $body);
        $this->assertStringNotContainsString('Siswa Kelas B', $body);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $body);
    }

    public function testEditModalRejectsOtherClassStudent(): void
    {
        $this->post('teacher/attendance/get-edit-modal', [
            'id_presensi' => '-1',
            'id_siswa'    => $this->siswaB,
        ])->assertStatus(403);
    }

    public function testEditModalRejectsPresensiFromAnotherStudent(): void
    {
        $otherPresensiId = $this->createAttendance($this->siswaB, $this->kelasB);

        $this->post('teacher/attendance/get-edit-modal', [
            'id_presensi' => $otherPresensiId,
            'id_siswa'    => $this->siswaA,
        ])->assertStatus(403);
    }

    public function testEditModalAllowsOwnStudentAttendance(): void
    {
        $presensiId = $this->createAttendance($this->siswaA, $this->kelasA);

        $result = $this->post('teacher/attendance/get-edit-modal', [
            'id_presensi' => $presensiId,
            'id_siswa'    => $this->siswaA,
        ]);

        $result->assertStatus(200);
        $this->assertStringContainsString(
            'name="id_siswa" value="' . $this->siswaA . '"',
            (string) $result->getBody()
        );
    }

    public function testUpdateSingleRejectsOtherClassStudent(): void
    {
        $this->post('teacher/attendance/update-single', [
            'id_siswa'     => $this->siswaB,
            'id_kelas'     => $this->kelasA,
            'tanggal'      => self::ATTENDANCE_DATE,
            'id_kehadiran' => '1',
        ])->assertStatus(403);

        $count = $this->db->table('tb_presensi_siswa')
            ->where('id_siswa', $this->siswaB)
            ->countAllResults();

        $this->assertSame(0, $count);
    }

    public function testUpdateSingleUsesStudentClassAndIgnoresRequestedKelas(): void
    {
        $result = $this->post('teacher/attendance/update-single', [
            'id_siswa'     => $this->siswaA,
            'id_kelas'     => $this->kelasB,
            'tanggal'      => self::ATTENDANCE_DATE,
            'id_kehadiran' => '1',
        ]);

        $result->assertStatus(200);
        $result->assertJSONFragment(['status' => true]);

        $attendance = $this->db->table('tb_presensi_siswa')
            ->where('id_siswa', $this->siswaA)
            ->where('tanggal', self::ATTENDANCE_DATE)
            ->get()
            ->getRowArray();

        $this->assertNotNull($attendance);
        $this->assertSame($this->kelasA, (int) $attendance['id_kelas']);
    }

    public function testPerizinanRejectsOtherClassStudentPermit(): void
    {
        $permitId = $this->createPermit(['id_siswa' => $this->siswaB]);

        $this->post('teacher/perizinan/konfirmasi', [
            'id_perizinan' => $permitId,
            'status'       => 'Disetujui',
        ])->assertStatus(403);

        $permit = $this->db->table('tb_perizinan')
            ->where('id_perizinan', $permitId)
            ->get()
            ->getRowArray();

        $this->assertSame('Pending', $permit['status']);
        $this->assertSame(0, $this->countStudentAttendance($this->siswaB));
    }

    public function testPerizinanRejectsTeacherPermit(): void
    {
        $permitId = $this->createPermit(['id_guru' => $this->guruLain]);

        $this->post('teacher/perizinan/konfirmasi', [
            'id_perizinan' => $permitId,
            'status'       => 'Disetujui',
        ])->assertStatus(403);

        $permit = $this->db->table('tb_perizinan')
            ->where('id_perizinan', $permitId)
            ->get()
            ->getRowArray();

        $this->assertSame('Pending', $permit['status']);
        $this->assertSame(0, $this->countTeacherAttendance($this->guruLain));
    }

    public function testPerizinanAllowsOwnClassStudentPermit(): void
    {
        $permitId = $this->createPermit(['id_siswa' => $this->siswaA]);

        $result = $this->post('teacher/perizinan/konfirmasi', [
            'id_perizinan' => $permitId,
            'status'       => 'Disetujui',
        ]);

        $result->assertStatus(200);
        $result->assertJSONFragment(['status' => 'success']);

        $permit = $this->db->table('tb_perizinan')
            ->where('id_perizinan', $permitId)
            ->get()
            ->getRowArray();

        $this->assertSame('Disetujui', $permit['status']);
        $this->assertSame(1, $this->countStudentAttendance($this->siswaA));
    }

    public function testNonWaliGuruCannotAccessAttendanceEndpoints(): void
    {
        auth()->logout();
        $this->actingAs($this->makeUser('guru'));

        $this->post('teacher/attendance/get-list', [
            'id_kelas' => $this->kelasA,
            'kelas'    => 'A',
            'tanggal'  => self::ATTENDANCE_DATE,
        ])->assertStatus(403);

        $this->post('teacher/attendance/get-edit-modal', [
            'id_presensi' => '-1',
            'id_siswa'    => $this->siswaA,
        ])->assertStatus(403);

        $this->post('teacher/attendance/update-single', [
            'id_siswa'     => $this->siswaA,
            'id_kelas'     => $this->kelasA,
            'tanggal'      => self::ATTENDANCE_DATE,
            'id_kehadiran' => '1',
        ])->assertStatus(403);

        $this->post('teacher/perizinan/konfirmasi', [
            'id_perizinan' => $this->createPermit(['id_siswa' => $this->siswaA]),
            'status'       => 'Disetujui',
        ])->assertStatus(403);

        $permit = $this->db->table('tb_perizinan')
            ->where('id_siswa', $this->siswaA)
            ->get()
            ->getRowArray();

        $this->assertSame('Pending', $permit['status']);
    }

    private function createFixtures(): void
    {
        $this->db->table('tb_jurusan')->insert(['jurusan' => 'UJI-' . uniqid()]);
        $jurusanId = (int) $this->db->insertID();

        $this->db->table('tb_guru')->insert([
            'nuptk'         => uniqid(),
            'nama_guru'     => 'Guru Wali',
            'jenis_kelamin' => 'L',
            'alamat'        => 'Jl. Test',
            'no_hp'         => '081200000001',
            'unique_code'   => uniqid('guru-'),
        ]);
        $this->guruWali = (int) $this->db->insertID();

        $this->db->table('tb_guru')->insert([
            'nuptk'         => uniqid(),
            'nama_guru'     => 'Guru Lain',
            'jenis_kelamin' => 'L',
            'alamat'        => 'Jl. Test',
            'no_hp'         => '081200000002',
            'unique_code'   => uniqid('guru-'),
        ]);
        $this->guruLain = (int) $this->db->insertID();

        $this->kelasA = $this->createClass($jurusanId, $this->guruWali, 'A');
        $this->kelasB = $this->createClass($jurusanId, null, 'B');

        $this->siswaA = $this->createSiswa($this->kelasA, 'Siswa Kelas A');
        $this->siswaB = $this->createSiswa($this->kelasB, 'Siswa Kelas B');

        $this->wali = $this->assignGuruProfile($this->makeUser('guru'), $this->guruWali);
    }

    private function createClass(int $jurusanId, ?int $waliId, string $index): int
    {
        $this->db->table('tb_kelas')->insert([
            'tingkat'       => '10',
            'id_jurusan'    => $jurusanId,
            'index_kelas'   => $index,
            'id_wali_kelas' => $waliId,
        ]);

        return (int) $this->db->insertID();
    }

    private function createSiswa(int $kelasId, string $nama): int
    {
        $this->db->table('tb_siswa')->insert([
            'nis'           => uniqid(),
            'nama_siswa'    => $nama,
            'id_kelas'      => $kelasId,
            'jenis_kelamin' => 'L',
            'no_hp'         => '081200000003',
            'unique_code'   => uniqid('siswa-'),
        ]);

        return (int) $this->db->insertID();
    }

    private function createAttendance(int $siswaId, int $kelasId): int
    {
        $this->db->table('tb_presensi_siswa')->insert([
            'id_siswa'     => $siswaId,
            'id_kelas'     => $kelasId,
            'tanggal'      => self::ATTENDANCE_DATE,
            'id_kehadiran' => '1',
            'keterangan'   => '',
        ]);

        return (int) $this->db->insertID();
    }

    private function createPermit(array $overrides = []): int
    {
        $this->db->table('tb_perizinan')->insert(array_merge([
            'id_siswa'        => null,
            'id_guru'         => null,
            'tanggal_mulai'   => self::ATTENDANCE_DATE,
            'tanggal_selesai' => self::ATTENDANCE_DATE,
            'tipe_izin'       => 'Izin',
            'alasan'          => 'Test',
            'bukti'           => null,
            'status'          => 'Pending',
        ], $overrides));

        return (int) $this->db->insertID();
    }

    private function countStudentAttendance(int $siswaId): int
    {
        return $this->db->table('tb_presensi_siswa')
            ->where('id_siswa', $siswaId)
            ->countAllResults();
    }

    private function countTeacherAttendance(int $guruId): int
    {
        return $this->db->table('tb_presensi_guru')
            ->where('id_guru', $guruId)
            ->countAllResults();
    }

    private function makeUser(string $group): User
    {
        $provider = auth()->getProvider();
        $suffix   = bin2hex(random_bytes(4));

        $user = new User([
            'username' => $group . '_' . $suffix,
            'email'    => $group . '_' . $suffix . '@example.com',
            'password' => 'Password123!',
        ]);
        $user->active = 1;

        $provider->save($user);
        $created = $provider->findById($provider->getInsertID());
        $created->addGroup($group);

        return $created;
    }

    private function assignGuruProfile(User $user, int $guruId): User
    {
        $this->db->table('users')->where('id', $user->id)->update(['id_guru' => $guruId]);

        return auth()->getProvider()->findById($user->id);
    }
}
