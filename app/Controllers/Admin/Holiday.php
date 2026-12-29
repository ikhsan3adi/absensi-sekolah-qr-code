<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\HariLiburModel;

class Holiday extends BaseController
{
    protected $holidayModel;

    public function __construct()
    {
        $this->holidayModel = new HariLiburModel();
    }

    public function index()
    {
        if ($denied = $this->denyUnlessPermitted()) {
            return $denied;
        }

        [$month, $year] = $this->bulanDipilih();

        $data = [
            'title' => 'Manajemen Hari Libur',
            'ctx' => 'holiday',
            'holidays' => $this->holidayModel->getHolidaysByMonth($month, $year),
            'selectedMonth' => $month,
            'selectedYear' => $year
        ];

        return view('admin/holiday/index', $data);
    }

    public function generateWeekend()
    {
        if ($denied = $this->denyUnlessPermitted()) {
            return $denied;
        }

        [$month, $year] = $this->bulanDipilih();

        $daysInMonth = date('t', strtotime("$year-$month-01"));
        $count = 0;

        for ($day = 1; $day <= $daysInMonth; $day++) {
            $date = sprintf('%04d-%02d-%02d', $year, $month, $day);

            if (!isWorkingDay($date)) {
                if (!$this->holidayModel->where('tanggal', $date)->first()) {
                    $dayOfWeek = date('w', strtotime($date));
                    $dayNames = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', "Jum'at", 'Sabtu'];
                    $this->holidayModel->insert([
                        'tanggal' => $date,
                        'keterangan' => 'Hari ' . $dayNames[$dayOfWeek]
                    ]);
                    $count++;
                }
            }
        }

        return $this->keBulan("$year-$month-01")->with('success', "$count hari non-kerja berhasil ditambahkan.");
    }

    public function save()
    {
        if ($denied = $this->denyUnlessPermitted()) {
            return $denied;
        }

        $tanggal_mulai = request()->getPost('tanggal_mulai');
        $tanggal_selesai = request()->getPost('tanggal_selesai');
        $keterangan = request()->getPost('keterangan');

        if (!$tanggal_mulai || !$tanggal_selesai) {
            return redirect()->back()->with('error', 'Tanggal mulai dan selesai harus diisi.');
        }

        // Iterasi dari tanggal_mulai sampai tanggal_selesai
        $start = new \DateTime($tanggal_mulai);
        $end = new \DateTime($tanggal_selesai);
        
        if ($start > $end) {
            return redirect()->back()->with('error', 'Tanggal mulai tidak boleh lebih besar dari tanggal selesai.');
        }

        $interval = new \DateInterval('P1D');
        $period = new \DatePeriod($start, $interval, $end->modify('+1 day'));

        $count = 0;
        foreach ($period as $date) {
            $tgl = $date->format('Y-m-d');
            
            // Cek jika belum ada, maka insert
            if (!$this->holidayModel->where('tanggal', $tgl)->first()) {
                $this->holidayModel->insert([
                    'tanggal' => $tgl,
                    'keterangan' => $keterangan
                ]);
                $count++;
            }
        }

        return $this->keBulan($tanggal_mulai)->with('success', "$count hari libur berhasil ditambahkan.");
    }

    public function update()
    {
        if ($denied = $this->denyUnlessPermitted()) {
            return $denied;
        }

        $id = (int) request()->getPost('id');

        if ($this->holidayModel->find($id) === null) {
            return redirect()->to(base_url('admin/holiday'))->with('error', 'Hari libur tidak ditemukan.');
        }

        $valid = $this->validate([
            'tanggal' => [
                'rules'  => "required|valid_date[Y-m-d]|is_unique[tb_hari_libur.tanggal,id,{$id}]",
                'errors' => [
                    'required'   => 'Tanggal harus diisi.',
                    'valid_date' => 'Tanggal tidak valid.',
                    'is_unique'  => 'Tanggal tersebut sudah terdaftar sebagai hari libur.',
                ],
            ],
            'keterangan' => [
                'rules'  => 'required|max_length[255]',
                'errors' => [
                    'required'   => 'Keterangan harus diisi.',
                    'max_length' => 'Keterangan maksimal 255 karakter.',
                ],
            ],
        ]);

        if (!$valid) {
            return redirect()->back()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $data = $this->validator->getValidated();
        $this->holidayModel->update($id, $data);

        return $this->keBulan($data['tanggal'])->with('success', 'Hari libur berhasil diubah.');
    }

    public function delete($id)
    {
        if ($denied = $this->denyUnlessPermitted()) {
            return $denied;
        }

        $holiday = $this->holidayModel->find((int) $id);
        $this->holidayModel->delete((int) $id);

        return $this->keBulan($holiday['tanggal'] ?? 'today')->with('success', 'Hari libur berhasil dihapus.');
    }

    public function bulkDelete()
    {
        if ($denied = $this->denyUnlessPermitted()) {
            return $denied;
        }

        $ids = request()->getPost('holiday_ids');
        if (empty($ids)) {
            return redirect()->back()->with('error', 'Pilih hari libur yang ingin dihapus.');
        }

        $holiday = $this->holidayModel->whereIn('id', $ids)->first();
        $this->holidayModel->whereIn('id', $ids)->delete();

        return $this->keBulan($holiday['tanggal'] ?? 'today')->with('success', count($ids) . ' hari libur berhasil dihapus.');
    }

    /** @return array{0: int, 1: int} bulan dan tahun dari query string */
    private function bulanDipilih(): array
    {
        $month = (int) request()->getGet('month');
        $year = (int) request()->getGet('year');

        return [
            $month >= 1 && $month <= 12 ? $month : (int) date('n'),
            $year >= 1970 && $year <= 9999 ? $year : (int) date('Y'),
        ];
    }

    private function keBulan(string $tanggal)
    {
        $waktu = strtotime($tanggal);

        return redirect()->to(base_url('admin/holiday?month=' . date('m', $waktu) . '&year=' . date('Y', $waktu)));
    }

    private function denyUnlessPermitted()
    {
        helper('user_helper');
        $user = user();
        if ($user !== null && $user->can('holiday.manage')) {
            return null;
        }

        return $this->response->setStatusCode(403)->setBody('Forbidden');
    }
}
