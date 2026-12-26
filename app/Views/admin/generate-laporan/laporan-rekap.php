<?= $this->extend('templates/laporan') ?>

<?= $this->section('content') ?>
<?php
$status = [1 => ['H', 'lightgreen'], 2 => ['S', 'yellow'], 3 => ['I', 'yellow'], 4 => ['A', 'red']];
$bulan = [];
foreach ($hariKerja as $hari) {
   $bulan[$hari->format('Y-m')] = $hari->toLocalizedString('MMMM y');
}
?>
<table>
   <tr>
      <td><img src="<?= getLogo(); ?>" width="100px" height="100px"></img></td>
      <td width="100%">
         <h2 align="center">REKAP KEHADIRAN <?= esc(strtoupper($peran)); ?></h2>
         <h4 align="center"><?= esc($generalSettings->school_name); ?></h4>
         <h4 align="center">TAHUN PELAJARAN <?= esc($generalSettings->school_year); ?></h4>
      </td>
      <td>
         <div style="width:100px"></div>
      </td>
   </tr>
</table>
<span><?= esc($labelPeriode); ?> : <?= esc($judulPeriode); ?></span>
<?php if (isset($kelas)): ?>
   <span style="position: absolute;right: 0;">Kelas : <?= esc($kelas['kelas']); ?></span>
<?php endif; ?>
<table align="center" border="1">
   <tr>
      <th rowspan="2">No</th>
      <th rowspan="2" width="1000px">Nama</th>
      <?php foreach ($bulan as $nama): ?>
         <th colspan="4"><?= esc($nama); ?></th>
      <?php endforeach; ?>
      <th colspan="4">Total</th>
   </tr>
   <tr>
      <?php for ($i = 0; $i <= count($bulan); $i++): ?>
         <?php foreach ($status as [$huruf, $warna]): ?>
            <th align="center" style="background-color:<?= $warna; ?>;"><?= $huruf; ?></th>
         <?php endforeach; ?>
      <?php endfor; ?>
   </tr>
   <?php foreach ($daftar as $i => $orang): ?>
      <?php $rekap = \App\Libraries\PeriodeLaporan::rekap($hariKerja, $presensi[$orang['id']] ?? []); ?>
      <tr>
         <td align="center"><?= $i + 1; ?></td>
         <td><?= esc($orang['nama']); ?></td>
         <?php foreach ($rekap as $jumlah): ?>
            <?php foreach ($status as $id => $_): ?>
               <td align="center"><?= $jumlah[$id] ?: '-'; ?></td>
            <?php endforeach; ?>
         <?php endforeach; ?>
         <?php foreach ($status as $id => $_): ?>
            <td align="center"><b><?= array_sum(array_column($rekap, $id)) ?: '-'; ?></b></td>
         <?php endforeach; ?>
      </tr>
   <?php endforeach; ?>
</table>
<br></br>
<table>
   <tr>
      <td>Jumlah <?= esc($peran); ?></td>
      <td>: <?= count($daftar); ?></td>
   </tr>
   <tr>
      <td>Laki-laki</td>
      <td>: <?= $jumlahLaki; ?></td>
   </tr>
   <tr>
      <td>Perempuan</td>
      <td>: <?= count($daftar) - $jumlahLaki; ?></td>
   </tr>
</table>
<?= $this->endSection() ?>
