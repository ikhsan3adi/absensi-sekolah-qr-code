<?php

namespace Tests\Integration;

use App\Models\SiswaModel;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class PindahKelasTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = true;
    protected $refresh     = true;
    protected $namespace   = null;
    protected $seed        = ['\App\Database\Seeds\GeneralSettingsSeeder'];
    protected $seedOnce    = true;

    /**
     * @var array<string, mixed>
     */
    private array $filtersBackup = [];

    private int $kelasAsal;
    private int $kelasTujuan;

    /**
     * @var list<int>
     */
    private array $siswa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->filtersBackup = config('Filters')->globals;
        unset(config('Filters')->globals['before']['csrf']);

        $this->db->table('tb_jurusan')->insert(['jurusan' => 'UJI-' . uniqid()]);
        $jurusan = (int) $this->db->insertID();

        $this->kelasAsal   = $this->createKelas('X', $jurusan);
        $this->kelasTujuan = $this->createKelas('XI', $jurusan);
        $this->siswa       = [
            $this->createSiswa('Ani', $this->kelasAsal),
            $this->createSiswa('Budi', $this->kelasAsal),
            $this->createSiswa('Cici', $this->kelasAsal),
        ];
    }

    protected function tearDown(): void
    {
        config('Filters')->globals = $this->filtersBackup;

        parent::tearDown();
    }

    public function testMovesOnlySelectedStudents(): void
    {
        $this->actingAs($this->makeUser('superadmin'));

        $result = $this->pindah(['id_siswa' => [$this->siswa[0], $this->siswa[2]]]);

        $result->assertSessionHas('error', false);
        $this->assertKelas($this->kelasTujuan, $this->siswa[0]);
        $this->assertKelas($this->kelasAsal, $this->siswa[1]);
        $this->assertKelas($this->kelasTujuan, $this->siswa[2]);
    }

    public function testQrCodeStaysTheSame(): void
    {
        $sebelum = model(SiswaModel::class)->find($this->siswa[0])['unique_code'];
        $this->actingAs($this->makeUser('superadmin'));

        $this->pindah();

        $this->assertSame($sebelum, model(SiswaModel::class)->find($this->siswa[0])['unique_code']);
    }

    public function testIgnoresStudentsFromOtherClasses(): void
    {
        $kelasLain = $this->createKelas('XII', (int) $this->db->table('tb_kelas')->where('id_kelas', $this->kelasAsal)->get()->getRow()->id_jurusan);
        $siswaLain = $this->createSiswa('Dedi', $kelasLain);
        $this->actingAs($this->makeUser('superadmin'));

        $this->pindah(['id_siswa' => [$siswaLain]])->assertSessionHas('error', true);

        $this->assertKelas($kelasLain, $siswaLain);
    }

    /**
     * @dataProvider provideInvalidInput
     */
    public function testRejectsInvalidInput(array $input): void
    {
        $this->actingAs($this->makeUser('superadmin'));

        if (($input['kelas_tujuan'] ?? null) === 'asal') {
            $input['kelas_tujuan'] = $this->kelasAsal;
        }

        $this->pindah($input)->assertSessionHas('error', true);

        foreach ($this->siswa as $id) {
            $this->assertKelas($this->kelasAsal, $id);
        }
    }

    public static function provideInvalidInput(): iterable
    {
        return [
            'tanpa siswa'            => [['id_siswa' => null]],
            'siswa bukan array'      => [['id_siswa' => '1']],
            'id siswa bukan angka'   => [['id_siswa' => ['abc']]],
            'tanpa kelas tujuan'     => [['kelas_tujuan' => '']],
            'kelas tujuan tidak ada' => [['kelas_tujuan' => 999999]],
            'kelas tujuan sama'      => [['kelas_tujuan' => 'asal']],
        ];
    }

    public function testPageListsStudentsOfSelectedClass(): void
    {
        $this->createSiswa('<script>alert(1)</script>', $this->kelasAsal);
        $this->createSiswa('Siswa Kelas Tujuan', $this->kelasTujuan);
        $this->actingAs($this->makeUser('superadmin'));

        $result = $this->get('admin/siswa/pindah-kelas?id_kelas=' . $this->kelasAsal);

        $result->assertStatus(200);
        $result->assertSee('Budi');
        $result->assertDontSee('Siswa Kelas Tujuan');
        $this->assertStringNotContainsString('<script>alert(1)</script>', $result->getBody());
    }

    public function testUserWithoutPermissionCannotMoveStudents(): void
    {
        foreach (['admin', 'scanner'] as $group) {
            $this->actingAs($this->makeUser($group));

            $this->pindah()->assertRedirect();

            $this->assertKelas($this->kelasAsal, $this->siswa[0]);
        }
    }

    private function pindah(array $input = [])
    {
        return $this->post('admin/siswa/pindah-kelas', $input + [
            'kelas_asal'   => $this->kelasAsal,
            'kelas_tujuan' => $this->kelasTujuan,
            'id_siswa'     => $this->siswa,
        ]);
    }

    private function assertKelas(int $idKelas, int $idSiswa): void
    {
        $this->seeInDatabase('tb_siswa', ['id_siswa' => $idSiswa, 'id_kelas' => $idKelas]);
    }

    private function createKelas(string $tingkat, int $jurusan): int
    {
        $this->db->table('tb_kelas')->insert(['tingkat' => $tingkat, 'id_jurusan' => $jurusan, 'index_kelas' => 'A']);

        return (int) $this->db->insertID();
    }

    private function createSiswa(string $nama, int $idKelas): int
    {
        $this->db->table('tb_siswa')->insert([
            'nis'           => uniqid(),
            'nama_siswa'    => $nama,
            'id_kelas'      => $idKelas,
            'jenis_kelamin' => 'Laki-laki',
            'no_hp'         => '081200000000',
            'unique_code'   => uniqid('siswa-', true),
        ]);

        return (int) $this->db->insertID();
    }

    private function makeUser(string $group): User
    {
        $provider = auth()->getProvider();
        $name     = $group . '_' . bin2hex(random_bytes(4));

        $user = new User(['username' => $name, 'email' => $name . '@example.com', 'password' => 'Password123!']);
        $user->active = 1;
        $provider->save($user);

        $created = $provider->findById($provider->getInsertID());
        $created->addGroup($group);

        return $created;
    }
}
