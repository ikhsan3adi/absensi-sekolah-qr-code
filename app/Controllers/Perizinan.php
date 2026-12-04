<?php

namespace App\Controllers;

use App\Models\SiswaModel;
use App\Models\PerizinanModel;
use CodeIgniter\I18n\Time;

class Perizinan extends BaseController
{
    protected $siswaModel;
    protected $perizinanModel;

    public function __construct()
    {
        $this->siswaModel = new SiswaModel();
        $this->perizinanModel = new PerizinanModel();
        helper(['form', 'url']);
    }

    public function index()
    {
        $data = [
            'title' => 'Pengajuan Izin/Sakit Digital',
        ];
        return view('perizinan/form_pengajuan', $data);
    }

    public function getSiswaByNis()
    {
        $ip = service('request')->getIPAddress();
        $throttler = \Config\Services::throttler();

        if ($throttler->check('izin-get-' . md5($ip), 10, MINUTE) === false) {
            return $this->response->setStatusCode(429)->setJSON([
                'status' => 'error',
                'message' => 'Terlalu banyak permintaan. Silakan coba lagi nanti.'
            ]);
        }

        $type = request()->getPost('type');
        $type = is_string($type) ? $type : '';
        $idNumber = request()->getPost('nis');
        $idNumber = is_string($idNumber) ? trim($idNumber) : '';

        if ($idNumber === '' || ! in_array($type, ['siswa', 'guru'], true)) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Nomor identitas tidak valid.'
            ]);
        }

        if ($type === 'guru') {
            $guruModel = new \App\Models\GuruModel();
            $result = $guruModel->where('nuptk', $idNumber)->first();
            $nama = $result['nama_guru'] ?? null;
        } else {
            $result = $this->siswaModel->where('nis', $idNumber)->first();
            $nama = $result['nama_siswa'] ?? null;
        }

        if ($nama === null) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => ($type === 'guru' ? 'Guru dengan NUPTK' : 'Siswa dengan NIS') . ' tersebut tidak ditemukan.'
            ]);
        }

        log_message('info', 'Perizinan identity lookup: type={type} number_hash={hash} ip={ip}', [
            'type' => $type,
            'hash' => substr(hash('sha256', $idNumber), 0, 16),
            'ip' => $ip
        ]);

        return $this->response->setJSON([
            'status' => 'success',
            'data' => [
                'nama' => maskName($nama),
            ]
        ]);
    }

    public function submit()
    {
        $ip = service('request')->getIPAddress();
        $throttler = \Config\Services::throttler();

        if ($throttler->check('izin-submit-' . md5($ip), 5, MINUTE) === false) {
            return redirect()->back()->with('errors', ['submit' => 'Terlalu banyak pengajuan. Silakan coba lagi nanti.']);
        }

        $type = request()->getPost('type');
        $type = is_string($type) ? $type : '';
        $idNumber = request()->getPost('nis');
        $idNumber = is_string($idNumber) ? trim($idNumber) : '';

        if (! in_array($type, ['siswa', 'guru'], true)) {
            return redirect()->back()->withInput()->with('errors', ['type' => 'Jenis pengguna tidak valid.']);
        }

        if ($idNumber === '') {
            return redirect()->back()->withInput()->with('errors', ['nis' => 'Nomor identitas wajib diisi.']);
        }

        $targetId = $this->resolveTargetId($type, $idNumber);

        if (empty($targetId)) {
            return redirect()->back()->withInput()->with('errors', ['nis' => 'Nomor identitas tidak ditemukan.']);
        }

        $submittedTarget = request()->getPost('id_target');
        if ($submittedTarget !== null && $submittedTarget !== '' && (string) $submittedTarget !== (string) $targetId) {
            return redirect()->back()->withInput()->with('errors', ['nis' => 'Data identitas tidak konsisten.']);
        }

        $today = Time::now()->toDateString();
        $pending = $this->perizinanModel
            ->where($type === 'guru' ? 'id_guru' : 'id_siswa', $targetId)
            ->where('status', 'Pending')
            ->where('created_at >=', $today . ' 00:00:00')
            ->where('created_at <=', $today . ' 23:59:59')
            ->countAllResults();

        if ($pending >= 3) {
            return redirect()->back()->withInput()->with('errors', ['nis' => 'Sudah ada pengajuan pending hari ini untuk nomor tersebut.']);
        }

        $validationRules = [
            'nis' => 'required',
            'tanggal_mulai' => 'required|valid_date',
            'tanggal_selesai' => 'required|valid_date',
            'tipe_izin' => 'required|in_list[Sakit,Izin]',
            'alasan' => 'required',
            'bukti' => 'uploaded[bukti]|max_size[bukti,2048]|is_image[bukti]|mime_in[bukti,image/jpg,image/jpeg,image/png]',
        ];

        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $file = request()->getFile('bukti');
        $newName = $file->getRandomName();
        $file->move(FCPATH . 'uploads/perizinan', $newName);

        $data = [
            'tanggal_mulai' => request()->getPost('tanggal_mulai'),
            'tanggal_selesai' => request()->getPost('tanggal_selesai'),
            'tipe_izin' => request()->getPost('tipe_izin'),
            'alasan' => request()->getPost('alasan'),
            'bukti' => $newName,
            'status' => 'Pending',
        ];

        if ($type === 'guru') {
            $data['id_guru'] = $targetId;
        } else {
            $data['id_siswa'] = $targetId;
        }

        $this->perizinanModel->insert($data);

        return redirect()->to(base_url('izin'))->with('success', 'Pengajuan izin berhasil dikirim. Silakan tunggu konfirmasi dari Admin.');
    }

    /**
     * Resolve the internal target id from the submitted identity number.
     * Never trust a client-supplied id for this purpose.
     */
    protected function resolveTargetId(string $type, string $idNumber): ?int
    {
        if ($type === 'guru') {
            $guruModel = new \App\Models\GuruModel();
            $target = $guruModel->where('nuptk', $idNumber)->first();
            return isset($target['id_guru']) ? (int) $target['id_guru'] : null;
        }

        $target = $this->siswaModel->where('nis', $idNumber)->first();
        return isset($target['id_siswa']) ? (int) $target['id_siswa'] : null;
    }
}
