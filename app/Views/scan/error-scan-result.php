<h3 class="text-danger"><?= esc($msg); ?></h3>

<?php

use App\Libraries\enums\TipeUser;

if (empty($type)) {
   return;
} else {
   switch ($type) {
      case TipeUser::Siswa: ?>
         <div class="row w-100">
            <div class="col">
               <p>Nama : <b><?= esc($data['nama_siswa']); ?></b></p>
               <p>NIS : <b><?= esc($data['nis']); ?></b></p>
               <p>Kelas : <b><?= esc($data['kelas']); ?></b></p>
            </div>
            <div class="col">
                <p>Jam masuk : <b class="text-info"><?= esc($presensi['jam_masuk'] ?? '-'); ?></b></p>
                <p>Jam pulang : <b class="text-info"><?= esc($presensi['jam_keluar'] ?? '-'); ?></b></p>
            </div>
         </div>
         <?php break;

      case TipeUser::Guru: ?>
         <div class="row w-100">
            <div class="col">
               <p>Nama : <b><?= esc($data['nama_guru']); ?></b></p>
               <p>NUPTK : <b><?= esc($data['nuptk']); ?></b></p>
               <p>No HP : <b><?= esc($data['no_hp']); ?></b></p>
            </div>
            <div class="col">
                <p>Jam masuk : <b class="text-info"><?= esc($presensi['jam_masuk'] ?? '-'); ?></b></p>
                <p>Jam pulang : <b class="text-info"><?= esc($presensi['jam_keluar'] ?? '-'); ?></b></p>
            </div>
         </div>
         <?php break;

      default: ?>
         <p class="text-danger">Tipe tidak valid</p>
         <?php break;
   }
}

?>
