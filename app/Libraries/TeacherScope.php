<?php

namespace App\Libraries;

use App\Models\KelasModel;
use App\Models\SiswaModel;

class TeacherScope
{
    private KelasModel $kelasModel;
    private SiswaModel $siswaModel;

    public function __construct(?KelasModel $kelasModel = null, ?SiswaModel $siswaModel = null)
    {
        $this->kelasModel = $kelasModel ?? new KelasModel();
        $this->siswaModel = $siswaModel ?? new SiswaModel();
    }

    public function getWaliKelas(): ?array
    {
        if (! is_guru()) {
            return null;
        }

        return $this->getWaliKelasFor(user()->id_guru);
    }

    public function getWaliKelasFor($idGuru): ?array
    {
        if (empty($idGuru)) {
            return null;
        }

        $kelas = $this->kelasModel->getKelasByWali($idGuru);

        return empty($kelas) ? null : $kelas;
    }

    public function getStudentInKelas($idSiswa, array $kelas): ?array
    {
        $siswa = $this->siswaModel->getSiswaById(cleanNumber($idSiswa));

        if (empty($siswa) || (int) $siswa['id_kelas'] !== (int) $kelas['id_kelas']) {
            return null;
        }

        return $siswa;
    }
}
