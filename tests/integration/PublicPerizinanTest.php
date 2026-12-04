<?php

namespace Tests\Integration;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use CodeIgniter\Test\TestResponse;
use Config\Services;
use ReflectionMethod;

/**
 * Regression tests for the public /izin portal.
 *
 * Covers the unauthenticated identity oracle (get-siswa) and the missing
 * binding between the submitted identity number and the stored target id
 * (submit).
 *
 * @internal
 */
final class PublicPerizinanTest extends CIUnitTestCase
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

    /**
     * @var array<string, mixed>
     */
    private array $filtersBackup = [];

    private int $kelasId;
    private int $siswaId;
    private int $guruId;

    private string $siswaNis  = '900001';
    private string $siswaNama = 'Ahmad Fauzi';
    private string $guruNuptk = '910001';

    protected function setUp(): void
    {
        parent::setUp();

        // CSRF is orthogonal to these tests: remove it so POST requests
        // reach the controller.
        $this->filtersBackup = config('Filters')->globals;
        unset(config('Filters')->globals['before']['csrf']);

        // The throttler keeps its own shared instance which may still hold a
        // cache from a previous test. Rebuild it against the current cache.
        cache()->clean();
        Services::resetSingle('throttler');

        // Keep identity numbers unique per test: migrations run once for the
        // whole class, so rows from earlier tests may still be present.
        $this->siswaNis  = (string) random_int(10000000, 99999999);
        $this->guruNuptk = (string) random_int(10000000, 99999999);

        $this->createFixtures();
    }

    protected function tearDown(): void
    {
        config('Filters')->globals = $this->filtersBackup;
        cache()->clean();
        Services::resetSingle('throttler');

        parent::tearDown();
    }

    public function testGetSiswaMasksNameAndOmitsInternalId(): void
    {
        $result = $this->post('izin/get-siswa', [
            'type' => 'siswa',
            'nis'  => $this->siswaNis,
        ]);

        $result->assertStatus(200);

        $json = $this->jsonBody($result);

        $this->assertSame('success', $json['status']);
        $this->assertArrayHasKey('nama', $json['data']);
        $this->assertArrayNotHasKey('id', $json['data']);
        $this->assertSame('A**** F****', $json['data']['nama']);
    }

    public function testGetSiswaMasksTeacherName(): void
    {
        $result = $this->post('izin/get-siswa', [
            'type' => 'guru',
            'nis'  => $this->guruNuptk,
        ]);

        $result->assertStatus(200);

        $json = $this->jsonBody($result);

        $this->assertSame('success', $json['status']);
        $this->assertArrayNotHasKey('id', $json['data']);
        $this->assertSame('B*** S******', $json['data']['nama']);
    }

    public function testGetSiswaIsRateLimited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post('izin/get-siswa', [
                'type' => 'siswa',
                'nis'  => $this->siswaNis,
            ])->assertStatus(200);
        }

        $this->post('izin/get-siswa', [
            'type' => 'siswa',
            'nis'  => $this->siswaNis,
        ])->assertStatus(429);
    }

    public function testSubmitRejectsUnknownIdentity(): void
    {
        $this->post('izin/submit', $this->submitPayload(['nis' => '000000']))
            ->assertRedirect();

        $this->assertSame(0, $this->permitCountForSiswa());
    }

    public function testSubmitRejectsMismatchedIdTarget(): void
    {
        $this->post('izin/submit', $this->submitPayload(['id_target' => '999999']))
            ->assertRedirect();

        $this->assertSame(0, $this->permitCountForSiswa());
    }

    public function testSubmitRejectsWhenPendingCapReached(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->createPendingPermit($this->siswaId);
        }

        $this->post('izin/submit', $this->submitPayload())->assertRedirect();

        $this->assertSame(3, $this->permitCountForSiswa());
    }

    public function testSubmitIsRateLimited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('izin/submit', $this->submitPayload(['nis' => '000000']))
                ->assertRedirect();
        }

        $result = $this->post('izin/submit', $this->submitPayload(['nis' => '000000']));

        $result->assertRedirect();

        $errors = session()->getFlashdata('errors');
        $this->assertArrayHasKey('submit', $errors);
        $this->assertStringContainsString('Terlalu banyak', (string) $errors['submit']);
    }

    public function testResolveTargetIdUsesIdentityNumber(): void
    {
        $controller = new \App\Controllers\Perizinan();
        $method     = new ReflectionMethod($controller, 'resolveTargetId');
        $method->setAccessible(true);

        $this->assertSame($this->siswaId, $method->invoke($controller, 'siswa', $this->siswaNis));
        $this->assertSame($this->guruId, $method->invoke($controller, 'guru', $this->guruNuptk));
        $this->assertNull($method->invoke($controller, 'siswa', 'does-not-exist'));
    }

    /**
     * Extract the JSON object from the response body. The debug toolbar may
     * wrap JSON responses in an HTML document during tests.
     *
     * @return array<string, mixed>
     */
    private function jsonBody(TestResponse $result): array
    {
        $body = (string) $result->getBody();

        if (preg_match('/(\{.*\})/s', $body, $matches) === 1) {
            $body = $matches[1];
        }

        return json_decode($body, true) ?? [];
    }

    /**
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed>
     */
    private function submitPayload(array $overrides = []): array
    {
        return array_merge([
            'type'            => 'siswa',
            'nis'             => $this->siswaNis,
            'tanggal_mulai'   => '2026-01-05',
            'tanggal_selesai' => '2026-01-09',
            'tipe_izin'       => 'Sakit',
            'alasan'          => 'forged',
        ], $overrides);
    }

    private function permitCountForSiswa(): int
    {
        return $this->db->table('tb_perizinan')
            ->where('id_siswa', $this->siswaId)
            ->countAllResults();
    }

    private function createPendingPermit(int $siswaId): void
    {
        $this->db->table('tb_perizinan')->insert([
            'id_siswa'        => $siswaId,
            'tanggal_mulai'   => date('Y-m-d'),
            'tanggal_selesai' => date('Y-m-d'),
            'tipe_izin'       => 'Sakit',
            'alasan'          => 'Test',
            'status'          => 'Pending',
            'created_at'      => date('Y-m-d H:i:s'),
            'updated_at'      => date('Y-m-d H:i:s'),
        ]);
    }

    private function createFixtures(): void
    {
        $this->db->table('tb_jurusan')->insert(['jurusan' => 'UJI-' . uniqid()]);
        $jurusanId = (int) $this->db->insertID();

        $this->db->table('tb_guru')->insert([
            'nuptk'         => $this->guruNuptk,
            'nama_guru'     => 'Budi Santoso',
            'jenis_kelamin' => 'L',
            'alamat'        => 'Jl. Test',
            'no_hp'         => '081200000001',
            'unique_code'   => uniqid('guru-'),
        ]);
        $this->guruId = (int) $this->db->insertID();

        $this->db->table('tb_kelas')->insert([
            'tingkat'       => '10',
            'id_jurusan'    => $jurusanId,
            'index_kelas'   => 'A',
            'id_wali_kelas' => $this->guruId,
        ]);
        $this->kelasId = (int) $this->db->insertID();

        $this->db->table('tb_siswa')->insert([
            'nis'           => $this->siswaNis,
            'nama_siswa'    => $this->siswaNama,
            'id_kelas'      => $this->kelasId,
            'jenis_kelamin' => 'L',
            'no_hp'         => '081200000002',
            'unique_code'   => uniqid('siswa-'),
        ]);
        $this->siswaId = (int) $this->db->insertID();
    }
}
