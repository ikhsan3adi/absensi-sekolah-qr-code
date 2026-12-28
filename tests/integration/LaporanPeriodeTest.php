<?php

namespace Tests\Integration;

use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Laporan harian, bulanan, triwulan, dan semester untuk admin dan wali kelas.
 *
 * @internal
 */
final class LaporanPeriodeTest extends CIUnitTestCase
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

    /**
     * @var array<string, mixed>
     */
    private array $filtersBackup = [];

    private int $guru;
    private string $namaGuru;
    private int $kelas;

    protected function setUp(): void
    {
        parent::setUp();

        $this->filtersBackup = config('Filters')->globals;
        unset(config('Filters')->globals['before']['csrf']);

        $this->createFixtures();
    }

    protected function tearDown(): void
    {
        config('Filters')->globals = $this->filtersBackup;

        parent::tearDown();
    }

    public function testHarianHanyaBerisiSatuTanggal(): void
    {
        $body = $this->laporan('siswa', 'harian', '2024-01-02');

        $this->assertStringContainsString('Tanggal : 2 Januari 2024', $body);
        $this->assertStringContainsString('colspan="1">Hari/Tanggal', $body);
        $this->assertSame(['1', 'Siswa Uji', 'H', '1', '-', '-', '-'], $this->baris($body, 'Siswa Uji'));
    }

    public function testTanpaPeriodeTetapBulanan(): void
    {
        $body = $this->laporan('siswa', null, '2024-01');

        $this->assertStringContainsString('Bulan : Januari', $body);
        $this->assertStringContainsString('colspan="23">Hari/Tanggal', $body);
        $this->assertSame(['1', '1', '-', '21'], array_slice($this->baris($body, 'Siswa Uji'), -4));
    }

    public function testTriwulanMenampilkanTotalPerBulan(): void
    {
        $body = $this->laporan('siswa', 'triwulan', '2024-01');

        $this->assertStringContainsString('Triwulan : Januari 2024 - Maret 2024', $body);
        $this->assertStringNotContainsString('Siswa Lain', $body);
        $this->assertSame([
            '1', 'Siswa Uji',
            '1', '1', '-', '21', // Januari, 23 hari kerja
            '-', '-', '1', '20', // Februari, 21 hari kerja
            '-', '-', '-', '21', // Maret, 21 hari kerja
            '1', '1', '1', '62',
        ], $this->baris($body, 'Siswa Uji'));
    }

    public function testSemesterGuru(): void
    {
        $body = $this->laporan('guru', 'semester', '2024-01');

        $this->assertStringContainsString('REKAP KEHADIRAN GURU', $body);
        $baris = $this->baris($body, $this->namaGuru);
        $this->assertCount(2 + 7 * 4, $baris);
        $this->assertSame(['1', '-', '-', '129'], array_slice($baris, -4));
    }

    public function testWaliKelasMendapatRekapKelasnya(): void
    {
        $user = $this->makeUser('guru');
        $this->db->table('users')->where('id', $user->id)->update(['id_guru' => $this->guru]);
        $this->actingAs(auth()->getProvider()->findById($user->id));

        $this->get('teacher/laporan')->assertSee('Semester (6 bulan)');

        $result = $this->post('teacher/laporan/generate', ['periode' => 'triwulan', 'bulan' => '2024-01', 'type' => 'doc']);

        $result->assertStatus(200);
        $result->assertHeader('Content-Disposition');
        $this->assertStringContainsString('triwulan_Januari-2024.doc', $result->response()->getHeaderLine('Content-Disposition'));
        $this->assertSame(['1', '1', '1', '62'], array_slice($this->baris((string) $result->getBody(), 'Siswa Uji'), -4));
    }

    /**
     * @dataProvider provideDitolak
     */
    public function testPeriodeTanpaLaporanDitolak(string $periode, string $tanggal, string $pesan): void
    {
        $this->actingAs($this->makeUser('superadmin'));

        foreach (['siswa' => 'tanggalSiswa', 'guru' => 'tanggalGuru'] as $jenis => $input) {
            $this->post("admin/laporan/{$jenis}", ['periode' => $periode, $input => $tanggal, 'kelas' => $this->kelas])
                ->assertRedirect();
            $this->assertSame($pesan, session()->getFlashdata('msg'));
        }
    }

    public static function provideDitolak(): iterable
    {
        yield 'hari libur' => ['harian', '2024-01-06', 'Tidak ada hari kerja pada periode ini!'];
        yield 'tanggal salah' => ['harian', '2024-02-30', 'Periode laporan tidak valid!'];
        yield 'periode salah' => ['tahunan', '2024-01', 'Periode laporan tidak valid!'];
    }

    private function laporan(string $jenis, ?string $periode, string $tanggal): string
    {
        $this->actingAs($this->makeUser('superadmin'));
        $result = $this->post("admin/laporan/{$jenis}", array_filter([
            'periode'                                              => $periode,
            $jenis === 'siswa' ? 'tanggalSiswa' : 'tanggalGuru' => $tanggal,
            'kelas'                                                => $this->kelas,
            'type'                                                 => 'pdf',
        ]));
        $result->assertStatus(200);

        return (string) $result->getBody();
    }

    /**
     * @return string[] isi sel pada baris milik $nama
     */
    private function baris(string $html, string $nama): array
    {
        foreach (explode('<tr', $html) as $baris) {
            if (str_contains($baris, $nama)) {
                preg_match_all('/<td[^>]*>(.*?)<\/td>/s', $baris, $sel);

                return array_map(static fn ($isi) => trim(strip_tags($isi)), $sel[1]);
            }
        }

        $this->fail("{$nama} tidak ada di laporan");
    }

    private function createFixtures(): void
    {
        $this->db->table('tb_jurusan')->insert(['jurusan' => 'UJI-' . uniqid()]);
        $jurusan = (int) $this->db->insertID();

        $this->namaGuru = uniqid('Guru ');
        $this->db->table('tb_guru')->insert([
            'nuptk'         => uniqid(),
            'nama_guru'     => $this->namaGuru,
            'jenis_kelamin' => 'Perempuan',
            'alamat'        => 'Jl. Test',
            'no_hp'         => '081200000001',
            'unique_code'   => uniqid('guru-'),
        ]);
        $this->guru = (int) $this->db->insertID();

        $this->kelas = $this->createClass($jurusan, $this->guru, 'A');
        $lain        = $this->createClass($jurusan, null, 'B');
        $siswa       = $this->createSiswa($this->kelas, 'Siswa Uji');
        $siswaLain   = $this->createSiswa($lain, 'Siswa Lain');

        foreach (['2023-12-29' => 1, '2024-01-02' => 1, '2024-01-03' => 2, '2024-01-06' => 1, '2024-02-01' => 3, '2024-04-01' => 1] as $tanggal => $status) {
            $this->createAttendance($siswa, $this->kelas, $tanggal, $status);
        }
        $this->createAttendance($siswaLain, $lain, '2024-01-04', 1);
        $this->db->table('tb_presensi_guru')->insert([
            'id_guru'      => $this->guru,
            'tanggal'      => '2024-06-28',
            'id_kehadiran' => 1,
            'keterangan'   => '',
        ]);
    }

    private function createClass(int $jurusan, ?int $wali, string $index): int
    {
        $this->db->table('tb_kelas')->insert([
            'tingkat'       => '10',
            'id_jurusan'    => $jurusan,
            'index_kelas'   => $index,
            'id_wali_kelas' => $wali,
        ]);

        return (int) $this->db->insertID();
    }

    private function createSiswa(int $kelas, string $nama): int
    {
        $this->db->table('tb_siswa')->insert([
            'nis'           => uniqid(),
            'nama_siswa'    => $nama,
            'id_kelas'      => $kelas,
            'jenis_kelamin' => 'Laki-laki',
            'no_hp'         => '081200000003',
            'unique_code'   => uniqid('siswa-'),
        ]);

        return (int) $this->db->insertID();
    }

    private function createAttendance(int $siswa, int $kelas, string $tanggal, int $status): void
    {
        $this->db->table('tb_presensi_siswa')->insert([
            'id_siswa'     => $siswa,
            'id_kelas'     => $kelas,
            'tanggal'      => $tanggal,
            'id_kehadiran' => $status,
            'keterangan'   => '',
        ]);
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
}
