<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use CodeIgniter\I18n\Time;

use App\Libraries\PeriodeLaporan;
use App\Models\GuruModel;
use App\Models\KelasModel;
use App\Models\PresensiGuruModel;
use App\Models\SiswaModel;
use App\Models\PresensiSiswaModel;

class GenerateLaporan extends BaseController
{
   protected SiswaModel $siswaModel;
   protected KelasModel $kelasModel;

   protected GuruModel $guruModel;

   protected PresensiSiswaModel $presensiSiswaModel;
   protected PresensiGuruModel $presensiGuruModel;

   public function __construct()
   {
      $this->siswaModel = new SiswaModel();
      $this->kelasModel = new KelasModel();

      $this->guruModel = new GuruModel();

      $this->presensiSiswaModel = new PresensiSiswaModel();
      $this->presensiGuruModel = new PresensiGuruModel();
   }

   public function index()
   {
      $kelas = $this->kelasModel->getDataKelas();
      $guru = $this->guruModel->getAllGuru();

      $siswaPerKelas = [];

      foreach ($kelas as $value) {
         array_push($siswaPerKelas, $this->siswaModel->getSiswaByKelas($value['id_kelas']));
      }

      $data = [
         'title' => 'Generate Laporan',
         'ctx' => 'laporan',
         'siswaPerKelas' => $siswaPerKelas,
         'kelas' => $kelas,
         'guru' => $guru
      ];

      return view('admin/generate-laporan/generate-laporan', $data);
   }

   public function generateLaporanSiswa()
   {
      $idKelas = $this->request->getVar('kelas');
      $siswa = $this->siswaModel->getSiswaByKelas($idKelas);
      $type = $this->request->getVar('type');

      if (empty($siswa)) {
         session()->setFlashdata([
            'msg' => 'Data siswa kosong!',
            'error' => true
         ]);
         return redirect()->to('/admin/laporan');
      }

      $kelas = (array) $this->kelasModel->getKelas($idKelas);

      $periode = PeriodeLaporan::dari(
         $this->request->getVar('periode') ?? 'bulanan',
         $this->request->getVar('tanggalSiswa')
      );
      $hariKerja = $periode?->hariKerja();

      if (empty($hariKerja)) {
         session()->setFlashdata([
            'msg' => $periode ? 'Tidak ada hari kerja pada periode ini!' : 'Periode laporan tidak valid!',
            'error' => true
         ]);
         return redirect()->to('/admin/laporan');
      }

      $laki = 0;

      foreach ($siswa as $value) {
         if ($value['jenis_kelamin'] != 'Perempuan') {
            $laki++;
         }
      }

      $data = [
         'labelPeriode' => $periode->label(),
         'judulPeriode' => $periode->judul(),
         'kelas' => $kelas,
         'grup' => "kelas " . $kelas['kelas'],
      ];

      if ($periode->perluRekap()) {
         $view = 'admin/generate-laporan/laporan-rekap';
         $data += [
            'peran' => 'siswa',
            'hariKerja' => $hariKerja,
            'daftar' => array_map(fn ($s) => ['id' => $s['id_siswa'], 'nama' => $s['nama_siswa']], $siswa),
            'presensi' => $this->presensiSiswaModel->getKehadiranPerTanggal($idKelas, $periode->mulai(), $periode->selesai()),
            'jumlahLaki' => $laki,
         ];
      } else {
         $dataAbsen = [];

         foreach ($hariKerja as $value) {
            $absenByTanggal = $this->presensiSiswaModel
               ->getPresensiByKelasTanggal($idKelas, $value->toDateString());
            $absenByTanggal['lewat'] = $value->isAfter(Time::today());

            array_push($dataAbsen, $absenByTanggal);
         }

         $view = 'admin/generate-laporan/laporan-siswa';
         $data += [
            'tanggal' => $hariKerja,
            'listAbsen' => $dataAbsen,
            'listSiswa' => $siswa,
            'rekapSiswa' => [
               'laki' => $laki,
               'perempuan' => count($siswa) - $laki
            ],
         ];
      }

      if ($type == 'doc') {
         $this->response->setHeader('Content-type', 'application/vnd.ms-word');
         $this->response->setHeader(
            'Content-Disposition',
            'attachment;Filename=laporan_absen_' . $kelas['kelas'] . '_' . $periode->namaBerkas() . '.doc'
         );

         return view($view, $data);
      }

      return view($view, $data) . view('admin/generate-laporan/topdf');
   }

   public function generateLaporanGuru()
   {
      $guru = $this->guruModel->getAllGuru();
      $type = $this->request->getVar('type');

      if (empty($guru)) {
         session()->setFlashdata([
            'msg' => 'Data guru kosong!',
            'error' => true
         ]);
         return redirect()->to('/admin/laporan');
      }

      $periode = PeriodeLaporan::dari(
         $this->request->getVar('periode') ?? 'bulanan',
         $this->request->getVar('tanggalGuru')
      );
      $hariKerja = $periode?->hariKerja();

      if (empty($hariKerja)) {
         session()->setFlashdata([
            'msg' => $periode ? 'Tidak ada hari kerja pada periode ini!' : 'Periode laporan tidak valid!',
            'error' => true
         ]);
         return redirect()->to('/admin/laporan');
      }

      $laki = 0;

      foreach ($guru as $value) {
         if ($value['jenis_kelamin'] != 'Perempuan') {
            $laki++;
         }
      }

      $data = [
         'labelPeriode' => $periode->label(),
         'judulPeriode' => $periode->judul(),
         'grup' => 'guru',
      ];

      if ($periode->perluRekap()) {
         $view = 'admin/generate-laporan/laporan-rekap';
         $data += [
            'peran' => 'guru',
            'hariKerja' => $hariKerja,
            'daftar' => array_map(fn ($g) => ['id' => $g['id_guru'], 'nama' => $g['nama_guru']], $guru),
            'presensi' => $this->presensiGuruModel->getKehadiranPerTanggal($periode->mulai(), $periode->selesai()),
            'jumlahLaki' => $laki,
         ];
      } else {
         $dataAbsen = [];

         foreach ($hariKerja as $value) {
            $absenByTanggal = $this->presensiGuruModel
               ->getPresensiByTanggal($value->toDateString());
            $absenByTanggal['lewat'] = $value->isAfter(Time::today());

            array_push($dataAbsen, $absenByTanggal);
         }

         $view = 'admin/generate-laporan/laporan-guru';
         $data += [
            'tanggal' => $hariKerja,
            'listAbsen' => $dataAbsen,
            'listGuru' => $guru,
            'jumlahGuru' => [
               'laki' => $laki,
               'perempuan' => count($guru) - $laki
            ],
         ];
      }

      if ($type == 'doc') {
         $this->response->setHeader('Content-type', 'application/vnd.ms-word');
         $this->response->setHeader(
            'Content-Disposition',
            'attachment;Filename=laporan_absen_guru_' . $periode->namaBerkas() . '.doc'
         );

         return view($view, $data);
      }

      return view($view, $data) . view('admin/generate-laporan/topdf');
   }
}
