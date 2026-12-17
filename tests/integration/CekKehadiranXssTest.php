<?php

namespace Tests\Integration;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Regression tests for stored XSS in the public attendance portal.
 *
 * A student name containing markup must be HTML-encoded on the
 * unauthenticated /cek-kehadiran/view output instead of executing.
 *
 * @internal
 */
final class CekKehadiranXssTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = true;
    protected $refresh     = true;
    protected $namespace   = null;
    protected $seed        = [
        '\App\Database\Seeds\GeneralSettingsSeeder',
    ];
    protected $seedOnce = true;

    private int $kelasId;
    private string $siswaNis;
    private string $siswaNoHp;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siswaNis  = (string) random_int(10000000, 99999999);
        $this->siswaNoHp = (string) random_int(100000000, 999999999);

        $this->createFixtures();
    }

    public function testStudentNameIsEncodedOnPublicPortal(): void
    {
        $payload = '<script>alert(document.domain)</script>';

        $this->db->table('tb_siswa')
            ->where('id_siswa', $this->currentSiswaId())
            ->update(['nama_siswa' => $payload]);

        $result = $this->post('cek-kehadiran/view', [
            'nis'   => $this->siswaNis,
            'no_hp' => $this->siswaNoHp,
        ]);

        $result->assertStatus(200);

        $body = (string) $result->getBody();

        $this->assertStringNotContainsString($payload, $body);
        $this->assertStringContainsString('&lt;script&gt;alert(document.domain)&lt;/script&gt;', $body);
    }

    public function testBenignStudentNameIsRendered(): void
    {
        $result = $this->post('cek-kehadiran/view', [
            'nis'   => $this->siswaNis,
            'no_hp' => $this->siswaNoHp,
        ]);

        $result->assertStatus(200);
        $this->assertStringContainsString('Ahmad Fauzi', (string) $result->getBody());
    }

    private function currentSiswaId(): int
    {
        return (int) $this->db->table('tb_siswa')
            ->where('nis', $this->siswaNis)
            ->get()
            ->getRow()
            ->id_siswa;
    }

    private function createFixtures(): void
    {
        $this->db->table('tb_jurusan')->insert(['jurusan' => 'UJI-' . uniqid()]);
        $jurusanId = (int) $this->db->insertID();

        $this->db->table('tb_guru')->insert([
            'nuptk'         => (string) random_int(10000000, 99999999),
            'nama_guru'     => 'Budi Santoso',
            'jenis_kelamin' => 'L',
            'alamat'        => 'Jl. Test',
            'no_hp'         => '081200000001',
            'unique_code'   => uniqid('guru-'),
        ]);
        $guruId = (int) $this->db->insertID();

        $this->db->table('tb_kelas')->insert([
            'tingkat'       => '10',
            'id_jurusan'    => $jurusanId,
            'index_kelas'   => 'A',
            'id_wali_kelas' => $guruId,
        ]);
        $this->kelasId = (int) $this->db->insertID();

        $this->db->table('tb_siswa')->insert([
            'nis'           => $this->siswaNis,
            'nama_siswa'    => 'Ahmad Fauzi',
            'id_kelas'      => $this->kelasId,
            'jenis_kelamin' => 'L',
            'no_hp'         => $this->siswaNoHp,
            'unique_code'   => uniqid('siswa-'),
        ]);
    }
}
