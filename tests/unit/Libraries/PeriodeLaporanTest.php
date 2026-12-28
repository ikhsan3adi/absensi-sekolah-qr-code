<?php

namespace Tests\Unit\Libraries;

use App\Libraries\PeriodeLaporan;
use CodeIgniter\Events\Events;
use CodeIgniter\I18n\Time;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * @internal
 */
final class PeriodeLaporanTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = true;
    protected $refresh     = true;
    protected $namespace   = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->aturHariKerja('1,2,3,4,5');
    }

    protected function tearDown(): void
    {
        Time::setTestNow();

        parent::tearDown();
    }

    /**
     * @dataProvider provideRentang
     */
    public function testRentangTanggal(string $jenis, string $tanggal, string $mulai, string $selesai, string $judul): void
    {
        $periode = PeriodeLaporan::dari($jenis, $tanggal);

        $this->assertSame([$mulai, $selesai], [$periode->mulai(), $periode->selesai()]);
        $this->assertSame($judul, $periode->judul());
    }

    public static function provideRentang(): iterable
    {
        yield 'harian' => ['harian', '2024-01-02', '2024-01-02', '2024-01-02', '2 Januari 2024'];
        yield 'bulanan, tahun kabisat' => ['bulanan', '2024-02', '2024-02-01', '2024-02-29', 'Februari'];
        yield 'triwulan melewati tahun' => ['triwulan', '2023-12', '2023-12-01', '2024-02-29', 'Desember 2023 - Februari 2024'];
        yield 'semester' => ['semester', '2024-07', '2024-07-01', '2024-12-31', 'Juli 2024 - Desember 2024'];
    }

    /**
     * @dataProvider provideMasukanTidakValid
     */
    public function testMasukanTidakValidDitolak($jenis, $tanggal): void
    {
        $this->assertNull(PeriodeLaporan::dari($jenis, $tanggal));
    }

    public static function provideMasukanTidakValid(): iterable
    {
        yield 'jenis tidak dikenal' => ['tahunan', '2024-01'];
        yield 'jenis berupa array' => [['harian'], '2024-01-02'];
        yield 'tanggal kosong' => ['bulanan', null];
        yield 'bulan 13' => ['bulanan', '2024-13'];
        yield 'tanggal tidak ada' => ['harian', '2024-02-30'];
        yield 'harian tanpa tanggal' => ['harian', '2024-02'];
        yield 'bulanan dengan tanggal' => ['bulanan', '2024-02-01'];
        yield 'teks relatif' => ['bulanan', 'tomorrow'];
    }

    public function testHariKerjaMengikutiPengaturan(): void
    {
        $this->assertCount(23, PeriodeLaporan::dari('bulanan', '2024-01')->hariKerja());
        $this->assertSame([], PeriodeLaporan::dari('harian', '2024-01-06')->hariKerja());

        $this->aturHariKerja('1,2,3,4,5,6');
        $this->assertCount(27, PeriodeLaporan::dari('bulanan', '2024-01')->hariKerja());
        $this->assertCount(1, PeriodeLaporan::dari('harian', '2024-01-06')->hariKerja());
    }

    public function testPengaturanHariKerjaDibacaSekali(): void
    {
        $jumlah = 0;
        $hitung = static function ($query) use (&$jumlah): void {
            $jumlah += (int) str_contains((string) $query, 'general_settings');
        };
        Events::on('DBQuery', $hitung);

        try {
            $hari = PeriodeLaporan::dari('semester', '2024-01')->hariKerja();
        } finally {
            Events::removeListener('DBQuery', $hitung);
        }

        $this->assertCount(130, $hari);
        $this->assertSame(1, $jumlah);
    }

    public function testLaporanDanIsWorkingDayMemakaiAturanYangSama(): void
    {
        foreach (['1, 3 ,6' => [1, 3, 6], '' => [1, 2, 3, 4, 5]] as $pengaturan => $hariKerja) {
            $this->aturHariKerja($pengaturan);
            $this->assertSame($hariKerja, workingDays());

            $laporan = array_map(
                static fn (Time $hari) => $hari->toDateString(),
                PeriodeLaporan::dari('bulanan', '2024-01')->hariKerja()
            );
            $januari = array_map(static fn (int $hari) => sprintf('2024-01-%02d', $hari), range(1, 31));
            $this->assertSame(array_values(array_filter($januari, 'isWorkingDay')), $laporan);
        }
    }

    public function testRekapMenghitungPerBulanSampaiHariIni(): void
    {
        Time::setTestNow('2024-02-02 10:00:00');
        $hariKerja = PeriodeLaporan::dari('triwulan', '2024-01')->hariKerja();

        $rekap = PeriodeLaporan::rekap($hariKerja, [
            '2024-01-02' => '1',
            '2024-01-03' => '2',
            '2024-01-04' => '3',
            '2024-01-05' => '4',
            '2024-01-06' => '1', // Sabtu, bukan hari kerja
            '2024-02-01' => null,
            '2024-02-02' => '1',
            '2024-02-05' => '3', // belum lewat
        ]);

        $this->assertSame([
            '2024-01' => [1 => 1, 2 => 1, 3 => 1, 4 => 20],
            '2024-02' => [1 => 1, 2 => 0, 3 => 0, 4 => 1],
            '2024-03' => [1 => 0, 2 => 0, 3 => 0, 4 => 0],
        ], $rekap);
    }

    private function aturHariKerja(string $hari): void
    {
        $this->db->table('general_settings')->replace([
            'id'          => 1,
            'school_name' => 'SMK Uji',
            'school_year' => '2023/2024',
            'hari_kerja'  => $hari,
        ]);
    }
}
