<?php if (empty($presensi)): ?>
   <p class="text-muted mb-0">Belum ada siswa yang absen hari ini.</p>
<?php else: ?>
   <ul class="list-unstyled mb-0">
      <?php foreach ($presensi as $p): ?>
         <li class="d-flex justify-content-between py-1 border-bottom">
            <span class="mr-2">
               <b><?= esc($p['nama_siswa']); ?></b><br>
               <small class="text-muted"><?= esc(trim("{$p['tingkat']} {$p['jurusan']} {$p['index_kelas']}")); ?></small>
            </span>
            <span class="text-info"><?= esc($p['jam']); ?></span>
         </li>
      <?php endforeach; ?>
   </ul>
<?php endif; ?>
