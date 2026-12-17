<?php

use App\Libraries\enums\TipeUser;

switch ($type) {
   case TipeUser::Siswa:
      ?>
      <h3 class="text-success">Absen <?= esc($waktu); ?> berhasil</h3>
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

   case TipeUser::Guru:
      ?>
      <h3 class="text-success">Absen <?= esc($waktu); ?> berhasil</h3>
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

   default:
      ?>
      <h3 class="text-danger">Tipe tidak valid</h3>
      <?php
      break;
}

?>
