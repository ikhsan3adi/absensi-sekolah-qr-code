<?php

namespace App\Controllers\Teacher;

use App\Controllers\BaseController;
use App\Libraries\TeacherScope;
use App\Models\KelasModel;
use App\Models\SiswaModel;
use App\Models\PresensiSiswaModel;
use CodeIgniter\I18n\Time;

use App\Models\KehadiranModel;

class Dashboard extends BaseController
{
    protected KelasModel $kelasModel;
    protected SiswaModel $siswaModel;
    protected PresensiSiswaModel $presensiSiswaModel;
    protected KehadiranModel $kehadiranModel;
    protected TeacherScope $teacherScope;

    public function __construct()
    {
        $this->kelasModel = new KelasModel();
        $this->siswaModel = new SiswaModel();
        $this->presensiSiswaModel = new PresensiSiswaModel();
        $this->kehadiranModel = new KehadiranModel();
        $this->teacherScope = new TeacherScope($this->kelasModel, $this->siswaModel);
    }

    public function index()
    {
        $user = user();
        if (!is_guru()) {
            return redirect()->to('admin')->with('error', 'Anda bukan Guru.');
        }

        // Get class where the teacher is Wali Kelas
        $kelas = $this->kelasModel->getKelasByWali($user->id_guru);

        if (empty($kelas)) {
            $data = [
                'title' => 'Dashboard Wali Kelas',
                'ctx' => 'teacher-dashboard',
                'no_class' => true
            ];
            return view('teacher/dashboard', $data);
        }

        $now = Time::now();
        $today = $now->toDateString();

        // Basic stats
        $data = [
            'title' => 'Dashboard Wali Kelas',
            'ctx' => 'teacher-dashboard',
            'kelas' => $kelas,
            'summary' => [
                'total_siswa' => $this->siswaModel->getSiswaCountByKelas($kelas['id_kelas']),
                'hadir_hari_ini' => count($this->presensiSiswaModel->getPresensiByKehadiran('1', $today, $kelas['id_kelas'])),
                'sakit_hari_ini' => count($this->presensiSiswaModel->getPresensiByKehadiran('2', $today, $kelas['id_kelas'])),
                'izin_hari_ini' => count($this->presensiSiswaModel->getPresensiByKehadiran('3', $today, $kelas['id_kelas'])),
                'alfa_hari_ini' => count($this->presensiSiswaModel->getPresensiByKehadiran('4', $today, $kelas['id_kelas']))
            ]
        ];

        // Weekly chart data using getAttendanceTrend
        $dateRange = [];
        $chartLabelColors = [];
        $holidayModel = new \App\Models\HariLiburModel();
        for ($i = 6; $i >= 0; $i--) {
            $date = $now->subDays($i)->toDateString();
            $isHoliday = $holidayModel->isHoliday($date);
            if ($i == 0) {
                $formattedDate = "Hari ini";
            } else {
                $t = $now->subDays($i);
                $formattedDate = "{$t->getDay()} " . substr($t->toFormattedDateString(), 0, 3);
            }
            array_push($dateRange, $formattedDate);
            array_push($chartLabelColors, $isHoliday ? '#f44336' : '#333');
        }

        // Get attendance trend for all 4 statuses
        $grafikKehadiran = $this->presensiSiswaModel->getAttendanceTrend(7, $kelas['id_kelas']);

        $data['dateRange'] = $dateRange;
        $data['chartLabelColors'] = $chartLabelColors;
        $data['grafikKehadiran'] = $grafikKehadiran;

        // Get top late students in this class
        $data['topLateStudents'] = $this->siswaModel->where('id_kelas', $kelas['id_kelas'])
            ->where('poin_pelanggaran >', 0)
            ->orderBy('poin_pelanggaran', 'DESC')
            ->limit(5)
            ->findAll();

        $data['absenteeAlerts'] = $this->presensiSiswaModel->getConsecutiveAbsences(3, $kelas['id_kelas']);

        return view('teacher/dashboard', $data);
    }

    public function getLiveStats()
    {
        $user = user();
        $kelas = $this->kelasModel->getKelasByWali($user->id_guru);
        
        if (empty($kelas)) {
            return $this->response->setJSON(['error' => 'No class assigned']);
        }

        $now = \CodeIgniter\I18n\Time::now();
        $today = $now->toDateString();

        $summary = [
            'hadir' => count($this->presensiSiswaModel->getPresensiByKehadiran('1', $today, $kelas['id_kelas'])),
            'sakit' => count($this->presensiSiswaModel->getPresensiByKehadiran('2', $today, $kelas['id_kelas'])),
            'izin' => count($this->presensiSiswaModel->getPresensiByKehadiran('3', $today, $kelas['id_kelas'])),
            'alfa' => count($this->presensiSiswaModel->getPresensiByKehadiran('4', $today, $kelas['id_kelas']))
        ];

        $schoolConfigurations = new \Config\School();
        $generalSettings = $schoolConfigurations::$generalSettings;
        $jamPulangStandard = $generalSettings->jam_pulang_standard ?? '14:00:00';
        $isAfterSchool = $now->toTimeString() > $jamPulangStandard;

        return $this->response->setJSON([
            'stats' => $summary,
            'isAfterSchool' => $isAfterSchool,
            'lastUpdate' => $now->toTimeString()
        ]);
    }

    /**
     * Show attendance management page for the Wali Kelas.
     */
    public function attendance()
    {
        $user = user();
        if (!is_guru()) {
            return redirect()->to('teacher/dashboard')->with('error', 'Anda bukan Guru.');
        }

        $kelas = $this->kelasModel->getKelasByWali($user->id_guru);
        if (empty($kelas)) {
            return redirect()->to('teacher/dashboard')->with('error', 'Anda belum ditugaskan sebagai Wali Kelas.');
        }

        $data = [
            'title' => 'Manajemen Kehadiran',
            'ctx' => 'teacher-attendance',
            'kelas' => $kelas,
            'date' => Time::now()->toDateString()
        ];

        return view('teacher/attendance', $data);
    }

    public function getAttendanceList()
    {
        $kelas = $this->teacherScope->getWaliKelas();

        if ($kelas === null) {
            return $this->response->setStatusCode(403)->setBody('Forbidden');
        }

        $tanggal = $this->request->getVar('tanggal');

        if (! is_string($tanggal) || ! $this->isValidDate($tanggal)) {
            return $this->response->setStatusCode(400)->setBody('Tanggal tidak valid.');
        }

        $result = $this->presensiSiswaModel->getPresensiByKelasTanggal($kelas['id_kelas'], $tanggal);
        $lewat = Time::parse($tanggal)->isAfter(Time::today());

        $data = [
            'data' => $result,
            'kelas' => $kelas['kelas'],
            'lewat' => $lewat
        ];

        return view('teacher/absen/list_absen_siswa', $data);
    }

    public function getEditModal()
    {
        $kelas = $this->teacherScope->getWaliKelas();

        if ($kelas === null) {
            return $this->response->setStatusCode(403)->setBody('Forbidden');
        }

        $siswa = $this->teacherScope->getStudentInKelas(
            $this->request->getVar('id_siswa'),
            $kelas
        );

        if ($siswa === null) {
            return $this->response->setStatusCode(403)->setBody('Forbidden');
        }

        $idPresensi = cleanNumber($this->request->getVar('id_presensi'));
        $presensi = null;

        if ($idPresensi > 0) {
            $presensi = $this->presensiSiswaModel->getPresensiById($idPresensi);

            if ($presensi && (int) $presensi['id_siswa'] !== (int) $siswa['id_siswa']) {
                return $this->response->setStatusCode(403)->setBody('Forbidden');
            }
        }

        $data = [
            'presensi' => $presensi,
            'listKehadiran' => $this->kehadiranModel->getAllKehadiran(),
            'data' => $siswa
        ];

        return view('teacher/absen/modal_ubah_kehadiran', $data);
    }

    public function updateSingleAttendance()
    {
        $kelas = $this->teacherScope->getWaliKelas();

        if ($kelas === null) {
            return $this->response->setStatusCode(403)->setJSON([
                'status' => 'error',
                'message' => 'Forbidden'
            ]);
        }

        $siswa = $this->teacherScope->getStudentInKelas(
            $this->request->getVar('id_siswa'),
            $kelas
        );

        if ($siswa === null) {
            return $this->response->setStatusCode(403)->setJSON([
                'status' => 'error',
                'message' => 'Forbidden'
            ]);
        }

        $idKehadiran = $this->request->getVar('id_kehadiran');
        $idSiswa = $siswa['id_siswa'];
        $idKelas = $siswa['id_kelas'];
        $tanggal = $this->request->getVar('tanggal');
        $jamMasuk = $this->request->getVar('jam_masuk');
        $jamKeluar = $this->request->getVar('jam_keluar');
        $keterangan = $this->request->getVar('keterangan');

        // Check if attendance exists
        $cek = $this->presensiSiswaModel->cekAbsen($idSiswa, $tanggal);
        $oldData = $cek ? $this->presensiSiswaModel->find($cek) : null;

        // Update or Insert (updatePresensi handles logic if first arg is ID or null/false)
        /* 
           wait, presensiSiswaModel->updatePresensi(idPresensi, ...)
           cekAbsen returns ID if exists, OR false.
           If false, we pass null to create new.
        */
        $result = $this->presensiSiswaModel->updatePresensi(
            $cek == false ? null : $cek,
            $idSiswa,
            $idKelas,
            $tanggal,
            $idKehadiran,
            $jamMasuk ?: null,
            $jamKeluar ?: null,
            $keterangan
        );

        $response['nama_siswa'] = $siswa['nama_siswa'];
        $response['status'] = $result ? true : false;

        if ($result) {
            $auditLogModel = new \App\Models\AuditLogModel();
            $newData = [
                'id_kehadiran' => $idKehadiran,
                'jam_masuk' => $jamMasuk,
                'jam_keluar' => $jamKeluar,
                'keterangan' => $keterangan
            ];
            $auditLogModel->log("Wali Kelas Ubah Kehadiran: {$response['nama_siswa']}", "tb_presensi_siswa", $cek ?: null, $oldData, $newData);
        }

        return $this->response->setJSON($response);
    }
}
