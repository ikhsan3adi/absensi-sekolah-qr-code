<?php

namespace App\Libraries;

use CodeIgniter\I18n\Time;
use Config\School;

/**
 * Rentang tanggal sebuah laporan: satu hari, atau beberapa bulan penuh
 * dihitung dari bulan yang dipilih.
 */
class PeriodeLaporan
{
   private const JUMLAH_BULAN = ['bulanan' => 1, 'triwulan' => 3, 'semester' => 6];

   private function __construct(
      private string $jenis,
      private Time $mulai,
      private Time $selesai
   ) {
   }

   /**
    * @param mixed $jenis   harian, bulanan, triwulan, atau semester
    * @param mixed $tanggal Y-m-d untuk harian, Y-m untuk yang lain
    *
    * @return self|null null jika masukan tidak valid
    */
   public static function dari($jenis, $tanggal): ?self
   {
      if (!is_string($jenis) || !is_string($tanggal)) {
         return null;
      }

      $harian = $jenis === 'harian';
      if (!$harian && !isset(self::JUMLAH_BULAN[$jenis])) {
         return null;
      }

      $lengkap = $harian ? $tanggal : $tanggal . '-01';
      if (
         !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $lengkap, $bagian)
         || !checkdate((int) $bagian[2], (int) $bagian[3], (int) $bagian[1])
      ) {
         return null;
      }

      $mulai = new Time($lengkap, locale: 'id');
      $selesai = $harian ? $mulai : $mulai->addMonths(self::JUMLAH_BULAN[$jenis])->subDays(1);

      return new self($jenis, $mulai, $selesai);
   }

   /**
    * Triwulan dan semester terlalu lebar untuk satu kolom per hari,
    * jadi laporannya berisi total per bulan.
    */
   public function perluRekap(): bool
   {
      return in_array($this->jenis, ['triwulan', 'semester'], true);
   }

   /**
    * @return Time[]
    */
   public function hariKerja(): array
   {
      // Dibaca sekali di sini karena isWorkingDay() membaca database setiap dipanggil
      $pengaturan = (new School())::$generalSettings;
      $hariKerja  = array_map('trim', explode(',', ($pengaturan->hari_kerja ?? '') ?: '1,2,3,4,5'));

      $hari = [];
      for ($tanggal = $this->mulai; !$tanggal->isAfter($this->selesai); $tanggal = $tanggal->addDays(1)) {
         if (in_array($tanggal->format('N'), $hariKerja, true)) {
            $hari[] = $tanggal;
         }
      }

      return $hari;
   }

   public function label(): string
   {
      return ['harian' => 'Tanggal', 'bulanan' => 'Bulan', 'triwulan' => 'Triwulan', 'semester' => 'Semester'][$this->jenis];
   }

   public function judul(): string
   {
      if ($this->jenis === 'harian') {
         return $this->mulai->toLocalizedString('d MMMM y');
      }
      if ($this->jenis === 'bulanan') {
         return $this->mulai->toLocalizedString('MMMM');
      }

      return $this->mulai->toLocalizedString('MMMM y') . ' - ' . $this->selesai->toLocalizedString('MMMM y');
   }

   public function namaBerkas(): string
   {
      if ($this->jenis === 'harian') {
         return $this->mulai->toDateString();
      }

      return ($this->perluRekap() ? $this->jenis . '_' : '') . $this->mulai->toLocalizedString('MMMM-Y');
   }

   public function mulai(): string
   {
      return $this->mulai->toDateString();
   }

   public function selesai(): string
   {
      return $this->selesai->toDateString();
   }

   /**
    * Jumlah tiap status kehadiran per bulan untuk satu orang. Hari kerja yang
    * sudah lewat tanpa data presensi dihitung tanpa keterangan, sama seperti
    * laporan bulanan.
    *
    * @param Time[]               $hariKerja
    * @param array<string, mixed> $presensi id_kehadiran per tanggal (Y-m-d)
    *
    * @return array<string, array<int, int>> [Y-m => [id_kehadiran => jumlah]]
    */
   public static function rekap(array $hariKerja, array $presensi): array
   {
      $rekap = [];
      foreach ($hariKerja as $hari) {
         $bulan = $hari->format('Y-m');
         $rekap[$bulan] ??= [1 => 0, 2 => 0, 3 => 0, 4 => 0];

         if (!$hari->isAfter(Time::today())) {
            $rekap[$bulan][(int) ($presensi[$hari->toDateString()] ?? 4)]++;
         }
      }

      return $rekap;
   }
}
