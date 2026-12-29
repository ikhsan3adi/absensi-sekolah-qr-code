<?php

namespace App\Controllers\Admin;

use App\Models\SiswaModel;
use App\Models\KelasModel;

use App\Controllers\BaseController;
use App\Models\JurusanModel;
use App\Models\UploadModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class DataSiswa extends BaseController
{
   protected SiswaModel $siswaModel;
   protected KelasModel $kelasModel;
   protected JurusanModel $jurusanModel;

   protected $siswaValidationRules = [
      'nis' => [
         'rules' => 'required|max_length[20]|min_length[4]',
         'errors' => [
            'required' => 'NIS harus diisi.',
            'is_unique' => 'NIS ini telah terdaftar.',
            'min_length[4]' => 'Panjang NIS minimal 4 karakter'
         ]
      ],
      'nama' => [
         'rules' => 'required|min_length[3]',
         'errors' => [
            'required' => 'Nama harus diisi'
         ]
      ],
      'id_kelas' => [
         'rules' => 'required',
         'errors' => [
            'required' => 'Kelas harus diisi'
         ]
      ],
      'jk' => ['rules' => 'required', 'errors' => ['required' => 'Jenis kelamin wajib diisi']],
      'no_hp' => 'required|numeric|max_length[20]|min_length[5]',
      'rfid' => [
         'rules' => 'permit_empty|is_rfid_unique[,siswa]',
         'errors' => [
            'is_rfid_unique' => 'RFID code sudah digunakan.'
         ]
      ]
   ];

   public function __construct()
   {
      $this->siswaModel = new SiswaModel();
      $this->kelasModel = new KelasModel();
      $this->jurusanModel = new JurusanModel();
   }

   public function index()
   {
      $data = [
         'title' => 'Data Siswa',
         'ctx' => 'siswa',
         'tingkat' => $this->kelasModel->getDistinctTingkat(),
         'jurusan' => $this->jurusanModel->getDataJurusan(),
         'index_kelas' => $this->kelasModel->getDistinctIndexKelas()
      ];

      return view('admin/data/data-siswa', $data);
   }

   public function ambilDataSiswa()
   {
      $kelas = $this->request->getVar('kelas') ?? null;
      $jurusan = $this->request->getVar('jurusan') ?? null;
      $index = $this->request->getVar('index') ?? null;

      $result = $this->siswaModel->getAllSiswaWithKelas($kelas, $jurusan, $index);

      $data = [
         'data' => $result,
         'empty' => empty($result)
      ];

      return view('admin/data/list-data-siswa', $data);
   }

   public function formTambahSiswa()
   {
      $kelas = $this->kelasModel->getDataKelas();

      $data = [
         'ctx' => 'siswa',
         'kelas' => $kelas,
         'title' => 'Tambah Data Siswa'
      ];

      return view('admin/data/create/create-data-siswa', $data);
   }

   public function saveSiswa()
   {
      // validasi
      if (!$this->validate($this->siswaValidationRules)) {
         $kelas = $this->kelasModel->getDataKelas();

         $data = [
            'ctx' => 'siswa',
            'kelas' => $kelas,
            'title' => 'Tambah Data Siswa',
            'validation' => $this->validator,
            'oldInput' => $this->request->getVar()
         ];
         return view('/admin/data/create/create-data-siswa', $data);
      }

      // simpan
      $result = $this->siswaModel->createSiswa(
         nis: $this->request->getVar('nis'),
         nama: $this->request->getVar('nama'),
         idKelas: intval($this->request->getVar('id_kelas')),
         jenisKelamin: $this->request->getVar('jk'),
         noHp: $this->request->getVar('no_hp'),
         rfid: $this->request->getVar('rfid')
      );

      if ($result) {
         session()->setFlashdata([
            'msg' => 'Tambah data berhasil',
            'error' => false
         ]);
         return redirect()->to('/admin/siswa');
      }

      session()->setFlashdata([
         'msg' => 'Gagal menambah data',
         'error' => true
      ]);
      return redirect()->to('/admin/siswa/create');
   }

   public function formEditSiswa($id)
   {
      $siswa = $this->siswaModel->getSiswaById($id);
      $kelas = $this->kelasModel->getDataKelas();

      if (empty($siswa) || empty($kelas)) {
         throw new PageNotFoundException('Data siswa dengan id ' . $id . ' tidak ditemukan');
      }

      $data = [
         'data' => $siswa,
         'kelas' => $kelas,
         'ctx' => 'siswa',
         'title' => 'Edit Siswa',
      ];

      return view('admin/data/edit/edit-data-siswa', $data);
   }

   public function updateSiswa()
   {
      $idSiswa = $this->request->getVar('id');

      $this->siswaValidationRules['rfid']['rules'] = "permit_empty|is_rfid_unique[{$idSiswa},siswa]";

      $siswaLama = $this->siswaModel->getSiswaById($idSiswa);

      if ($siswaLama['nis'] != $this->request->getVar('nis')) {
         $this->siswaValidationRules['nis']['rules'] = 'required|max_length[20]|min_length[4]|is_unique[tb_siswa.nis]';
      }

      $this->siswaValidationRules['rfid']['rules'] = "permit_empty|is_rfid_unique[{$idSiswa},siswa]";

      // validasi
      if (!$this->validate($this->siswaValidationRules)) {
         $siswa = $this->siswaModel->getSiswaById($idSiswa);
         $kelas = $this->kelasModel->getDataKelas();

         $data = [
            'data' => $siswa,
            'kelas' => $kelas,
            'ctx' => 'siswa',
            'title' => 'Edit Siswa',
            'validation' => $this->validator,
            'oldInput' => $this->request->getVar()
         ];
         return view('/admin/data/edit/edit-data-siswa', $data);
      }

      // update
      $result = $this->siswaModel->updateSiswa(
         id: $idSiswa,
         nis: $this->request->getVar('nis'),
         nama: $this->request->getVar('nama'),
         idKelas: intval($this->request->getVar('id_kelas')),
         jenisKelamin: $this->request->getVar('jk'),
         noHp: $this->request->getVar('no_hp'),
         rfid: $this->request->getVar('rfid')
      );

      if ($result) {
         session()->setFlashdata([
            'msg' => 'Edit data berhasil',
            'error' => false
         ]);
         return redirect()->to('/admin/siswa');
      }

      session()->setFlashdata([
         'msg' => 'Gagal mengubah data',
         'error' => true
      ]);
      return redirect()->to('/admin/siswa/edit/' . $idSiswa);
   }

   public function formPindahKelas()
   {
      $idKelas = (int) $this->request->getGet('id_kelas');

      return view('admin/data/pindah-kelas', [
         'title' => 'Pindah Kelas',
         'ctx' => 'siswa',
         'kelas' => $this->kelasModel->getDataKelas(),
         'jumlahSiswa' => $this->siswaModel->getJumlahSiswaPerKelas(),
         'idKelas' => $idKelas,
         'siswa' => $idKelas ? $this->siswaModel->getSiswaByKelas($idKelas) : []
      ]);
   }

   public function pindahKelas()
   {
      $valid = $this->validate([
         'kelas_asal' => [
            'rules' => 'required|is_natural_no_zero',
            'errors' => [
               'required' => 'Pilih kelas asal.',
               'is_natural_no_zero' => 'Kelas asal tidak valid.'
            ]
         ],
         'kelas_tujuan' => [
            'rules' => 'required|is_natural_no_zero|differs[kelas_asal]|is_not_unique[tb_kelas.id_kelas]',
            'errors' => [
               'required' => 'Pilih kelas tujuan.',
               'is_natural_no_zero' => 'Kelas tujuan tidak valid.',
               'differs' => 'Kelas tujuan harus berbeda dari kelas asal.',
               'is_not_unique' => 'Kelas tujuan tidak ditemukan.'
            ]
         ],
         'id_siswa.*' => [
            'rules' => 'required|is_natural_no_zero',
            'errors' => [
               'required' => 'Pilih minimal satu siswa.',
               'is_natural_no_zero' => 'Data siswa tidak valid.'
            ]
         ]
      ]);

      $kelasAsal = (int) $this->request->getPost('kelas_asal');
      $halaman = redirect()->to(base_url('admin/siswa/pindah-kelas?id_kelas=' . $kelasAsal));

      if (!$valid) {
         return $halaman->with('error', true)->with('msg', implode(' ', array_unique($this->validator->getErrors())));
      }

      $kelasTujuan = (int) $this->request->getPost('kelas_tujuan');
      $jumlah = $this->siswaModel->pindahKelas($this->request->getPost('id_siswa'), $kelasAsal, $kelasTujuan);

      if ($jumlah === 0) {
         return $halaman->with('error', true)->with('msg', 'Tidak ada siswa yang dipindahkan.');
      }

      $namaKelas = $this->kelasModel->getKelas($kelasTujuan)->kelas;

      return $halaman->with('error', false)->with('msg', "{$jumlah} siswa dipindahkan ke kelas {$namaKelas}.");
   }

   public function delete($id)
   {
      $result = $this->siswaModel->delete($id);

      if ($result) {
         session()->setFlashdata([
            'msg' => 'Data berhasil dihapus',
            'error' => false
         ]);
         return redirect()->to('/admin/siswa');
      }

      session()->setFlashdata([
         'msg' => 'Gagal menghapus data',
         'error' => true
      ]);
      return redirect()->to('/admin/siswa');
   }

   /**
    * Delete Selected Posts
    */
   public function deleteSelectedSiswa()
   {
      $siswaIds = inputPost('siswa_ids');
      $this->siswaModel->deleteMultiSelected($siswaIds);
   }

   /*
    *-------------------------------------------------------------------------------------------------
    * IMPORT SISWA
    *-------------------------------------------------------------------------------------------------
    */

   /**
    * Bulk Post Upload
    */
   public function bulkPostSiswa()
   {
      $data['title'] = 'Import Siswa';
      $data['ctx'] = 'siswa';
      $data['kelas'] = $this->kelasModel->getDataKelas();

      return view('/admin/data/import-siswa', $data);
   }

   /**
    * Generate CSV Object Post
    */
   public function generateCSVObjectPost()
   {
      $uploadModel = new UploadModel();
      //delete old txt files
      $files = glob(FCPATH . 'uploads/tmp/*.txt');
      if (!empty($files)) {
         foreach ($files as $item) {
            @unlink($item);
         }
      }
      $file = $uploadModel->uploadCSVFile('file');
      if (!empty($file) && !empty($file['path'])) {
         $obj = $this->siswaModel->generateCSVObject($file['path']);
         if (!empty($obj)) {
            $data = [
               'result' => 1,
               'numberOfItems' => $obj->numberOfItems,
               'txtFileName' => $obj->txtFileName,
            ];
            echo json_encode($data);
            exit();
         }
      }
      echo json_encode(['result' => 0]);
   }

   /**
    * Import CSV Item Post
    */
   public function importCSVItemPost()
   {
      $txtFileName = inputPost('txtFileName');
      $index = inputPost('index');
      $siswa = $this->siswaModel->importCSVItem($txtFileName, $index);

      if (!empty($siswa) && !isset($siswa['status'])) {
         $data = [
            'result' => 1,
            'siswa' => $siswa,
            'index' => $index
         ];
         echo json_encode($data);
      } elseif (isset($siswa['status']) && $siswa['status'] === 'duplicate') {
         echo json_encode([
            'result' => 2,
            'message' => $siswa['message'],
            'index' => $index
         ]);
      } else {
         $data = [
            'result' => 0,
            'message' => $siswa['message'] ?? 'Gagal import data',
            'index' => $index
         ];
         echo json_encode($data);
      }
   }

   /**
    * Download CSV File Post
    */
   public function downloadCSVFilePost()
   {
      $submit = inputPost('submit');
      $response = \Config\Services::response();
      if ($submit == 'csv_siswa_template') {
         return $response->download(FCPATH . 'assets/file/csv_siswa_template.csv', null);
      } elseif ($submit == 'csv_guru_template') {
         return $response->download(FCPATH . 'assets/file/csv_guru_template.csv', null);
      }
   }
}
