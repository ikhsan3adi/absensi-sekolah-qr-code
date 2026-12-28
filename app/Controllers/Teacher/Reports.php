<?php

namespace App\Controllers\Teacher;

use App\Controllers\BaseController;
use CodeIgniter\I18n\Time;

use App\Libraries\PeriodeLaporan;
use App\Models\KelasModel;
use App\Models\SiswaModel;
use App\Models\PresensiSiswaModel;

class Reports extends BaseController
{
    protected SiswaModel $siswaModel;
    protected KelasModel $kelasModel;
    protected PresensiSiswaModel $presensiSiswaModel;

    public function __construct()
    {
        $this->siswaModel = new SiswaModel();
        $this->kelasModel = new KelasModel();
        $this->presensiSiswaModel = new PresensiSiswaModel();
    }

    public function index()
    {
        $user = user();
        if (!is_guru()) {
            return redirect()->to('admin')->with('error', 'Anda bukan Guru.');
        }

        $kelas = $this->kelasModel->getKelasByWali($user->id_guru);

        if (empty($kelas)) {
            return redirect()->to('teacher/dashboard')->with('error', 'Kelas belum ditugaskan.');
        }

        $data = [
            'title' => 'Laporan Presensi Kelas',
            'ctx' => 'teacher-laporan',
            'kelas' => $kelas
        ];

        return view('teacher/reports', $data);
    }

    public function generate()
    {
        $user = user();
        $kelas = $this->kelasModel->getKelasByWali($user->id_guru);

        if (empty($kelas)) {
            return redirect()->to('teacher/dashboard');
        }

        $idKelas = $kelas['id_kelas'];
        $siswa = $this->siswaModel->getSiswaByKelas($idKelas);
        $type = $this->request->getVar('type');

        if (empty($siswa)) {
            return redirect()->back()->with('error', 'Data siswa kosong!');
        }

        $kelasData = (array) $this->kelasModel->getKelas($idKelas);
        $periode = PeriodeLaporan::dari(
            $this->request->getVar('periode') ?? 'bulanan',
            $this->request->getVar('bulan')
        );
        $hariKerja = $periode?->hariKerja();

        if (empty($hariKerja)) {
            return redirect()->back()->with(
                'error',
                $periode ? 'Tidak ada hari kerja pada periode ini!' : 'Periode laporan tidak valid!'
            );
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
            'kelas' => $kelasData,
            'grup' => "kelas " . $kelasData['kelas'],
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
                $absenByTanggal = $this->presensiSiswaModel->getPresensiByKelasTanggal($idKelas, $value->toDateString());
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
                'attachment;Filename=laporan_absen_' . $kelasData['kelas'] . '_' . $periode->namaBerkas() . '.doc'
            );
            return view($view, $data);
        }

        return view($view, $data) . view('admin/generate-laporan/topdf');
    }
}
