<?php

use App\Controllers\Admin\QRGenerator;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

class QRGeneratorTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    // For Migrations
    protected $migrate     = true;
    protected $migrateOnce = true;
    protected $refresh     = true;
    protected $namespace   = null;
    protected $seed        = ['\App\Database\Seeds\GeneralSettingsSeeder'];
    protected $seedOnce    = true;

    protected int $kelasId;
    protected array $siswa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->db->table('tb_jurusan')->insert([
            'jurusan' => 'Z' . uniqid(),
        ]);
        $jurusanId = $this->db->insertID();

        $this->db->table('tb_kelas')->insert([
            'tingkat' => '10',
            'id_jurusan' => $jurusanId,
            'index_kelas' => 'A',
        ]);
        $this->kelasId = $this->db->insertID();

        $this->db->table('tb_siswa')->insert([
            'nis' => '12345' . random_int(10000, 99999),
            'nama_siswa' => 'John Doe',
            'id_kelas' => $this->kelasId,
            'jenis_kelamin' => 'L',
            'no_hp' => '081234567890',
            'unique_code' => uniqid('qr-'),
        ]);
        $siswaId = $this->db->insertID();

        $this->siswa = $this->db->table('tb_siswa')->where('id_siswa', $siswaId)->get()->getRowArray();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        foreach (glob(QRGenerator::STORAGE_PATH . 'tmp/test/*') ?: [] as $file) {
            @unlink($file);
        }
    }

    public function testGenerateQrCode(): void
    {
        $generator = new QRGenerator;
        $generator->setQrCodeFilePath(QRGenerator::STORAGE_PATH . "tmp/test/");

        $result = $generator->generate(
            $this->siswa['nama_siswa'],
            $this->siswa['nis'],
            $this->siswa['unique_code']
        );

        $this->assertIsString($result);
        $this->assertTrue(file_exists($result));
        $this->assertStringStartsWith(QRGenerator::STORAGE_PATH, $result);
        $this->assertStringNotContainsString(FCPATH, $result);
        $this->assertMatchesRegularExpression('/[0-9a-f]{40}\.png$/', $result);
    }

    public function testRegenerationOverwritesSameFile(): void
    {
        $generator = new QRGenerator;
        $generator->setQrCodeFilePath(QRGenerator::STORAGE_PATH . "tmp/test/");

        $first = $generator->generate(
            $this->siswa['nama_siswa'],
            $this->siswa['nis'],
            $this->siswa['unique_code']
        );

        touch($first, time() - 3600);

        $second = $generator->generate(
            $this->siswa['nama_siswa'],
            $this->siswa['nis'],
            $this->siswa['unique_code']
        );

        $this->assertSame($first, $second);
        $this->assertGreaterThan(time() - 60, filemtime($second));
    }

    public function testGeneratedFileNameDoesNotLeakIdentity(): void
    {
        $generator = new QRGenerator;
        $generator->setQrCodeFilePath(QRGenerator::STORAGE_PATH . "tmp/test/");

        $result = $generator->generate(
            $this->siswa['nama_siswa'],
            $this->siswa['nis'],
            $this->siswa['unique_code']
        );

        $basename = basename($result);

        $this->assertStringNotContainsString(strtolower(url_title($this->siswa['nama_siswa'])), $basename);
        $this->assertStringNotContainsString($this->siswa['nis'], $basename);
    }

    public function testZipEntriesUseMeaningfulNames(): void
    {
        $generator = new QRGenerator;
        $generator->setQrCodeFilePath(QRGenerator::STORAGE_PATH . "tmp/test/");

        $filePath = $generator->generate(
            $this->siswa['nama_siswa'],
            $this->siswa['nis'],
            $this->siswa['unique_code']
        );

        $method = new ReflectionMethod(QRGenerator::class, 'zipEntries');
        $method->setAccessible(true);

        $slugMethod = new ReflectionMethod(QRGenerator::class, 'getKelasJurusanSlug');
        $slugMethod->setAccessible(true);
        $kelasSlug = $slugMethod->invoke($generator, $this->siswa['id_kelas']) ?? 'tmp';
        $archive = QRGenerator::STORAGE_PATH . 'tmp/test/' . uniqid('zip-') . '.zip';
        $fileExt = pathinfo($filePath, PATHINFO_EXTENSION);

        $method->invoke($generator, [
            $filePath => "{$kelasSlug}/" . strtolower(url_title($this->siswa['nama_siswa'])) . '_' . strtolower(url_title($this->siswa['nis'])) . ".$fileExt",
        ], $archive);

        try {
            $zip = new ZipArchive();
            $this->assertTrue($zip->open($archive) === true);
            $this->assertSame(1, $zip->count());
            $this->assertStringContainsString(strtolower(url_title($this->siswa['nama_siswa'])), $zip->getNameIndex(0));
            $this->assertStringNotContainsString(sha1($this->siswa['unique_code']), $zip->getNameIndex(0));
            $zip->close();
        } finally {
            @unlink($archive);
        }
    }

    public function testPrintDataUriIsEmbedded(): void
    {
        $generator = new QRGenerator;
        $generator->setQrCodeFilePath(QRGenerator::STORAGE_PATH . "tmp/test/");

        $filePath = $generator->generate(
            $this->siswa['nama_siswa'],
            $this->siswa['nis'],
            $this->siswa['unique_code']
        );

        $method = new ReflectionMethod(QRGenerator::class, 'toDataUri');
        $method->setAccessible(true);

        $dataUri = $method->invoke($generator, $filePath);

        $this->assertStringStartsWith('data:image/png;base64,', $dataUri);
        $this->assertStringNotContainsString(FCPATH, $dataUri);
    }
}
