<?= $this->extend('templates/admin_page_layout') ?>

<?= $this->section('content') ?>
<div class="content">
   <div class="container-fluid">
      <?php if (session()->getFlashdata('msg')): ?>
         <div class="alert alert-<?= session()->getFlashdata('error') ? 'danger' : 'success' ?>">
            <?= esc(session()->getFlashdata('msg')) ?>
         </div>
      <?php endif; ?>
      <div class="card">
         <div class="card-header card-header-primary">
            <h4 class="card-title"><b>Pindah Kelas</b></h4>
            <p class="card-category">Pindahkan banyak siswa sekaligus, misalnya saat kenaikan kelas</p>
         </div>
         <div class="card-body">
            <ul class="pl-3 mt-3">
               <li>Untuk kenaikan kelas, mulai dari tingkat paling atas agar siswa lama dan baru tidak tercampur.</li>
               <li>Cetak laporan kehadiran yang diperlukan sebelum memindahkan. Setelah pindah, riwayat kehadiran siswa muncul di laporan kelas barunya.</li>
               <li>QR Code dan kartu siswa tetap berlaku.</li>
            </ul>

            <form action="<?= base_url('admin/siswa/pindah-kelas'); ?>" method="get">
               <label for="kelasAsal">Kelas asal</label>
               <select name="id_kelas" id="kelasAsal" class="custom-select" onchange="this.form.submit()">
                  <option value="">-- Pilih kelas --</option>
                  <?php foreach ($kelas as $k): ?>
                     <option value="<?= $k['id_kelas']; ?>" <?= $k['id_kelas'] == $idKelas ? 'selected' : ''; ?>>
                        <?= esc($k['kelas']); ?> (<?= $jumlahSiswa[$k['id_kelas']] ?? 0; ?> siswa)
                     </option>
                  <?php endforeach; ?>
               </select>
            </form>

            <?php if ($idKelas && empty($siswa)): ?>
               <p class="text-center text-muted mt-4">Tidak ada siswa di kelas ini.</p>
            <?php elseif ($siswa): ?>
               <form action="<?= base_url('admin/siswa/pindah-kelas'); ?>" method="post" id="formPindahKelas" class="mt-4">
                  <?= csrf_field(); ?>
                  <input type="hidden" name="kelas_asal" value="<?= $idKelas; ?>">

                  <label for="kelasTujuan">Kelas tujuan</label>
                  <select name="kelas_tujuan" id="kelasTujuan" class="custom-select" required>
                     <option value="">-- Pilih kelas --</option>
                     <?php foreach ($kelas as $k): ?>
                        <?php if ($k['id_kelas'] != $idKelas): ?>
                           <option value="<?= $k['id_kelas']; ?>" data-nama="<?= esc($k['kelas'], 'attr'); ?>">
                              <?= esc($k['kelas']); ?> (<?= $jumlahSiswa[$k['id_kelas']] ?? 0; ?> siswa)
                           </option>
                        <?php endif; ?>
                     <?php endforeach; ?>
                  </select>

                  <p class="mt-4 mb-0">Hapus centang pada siswa yang tidak ikut pindah.</p>
                  <div class="table-responsive">
                     <table class="table table-hover">
                        <thead class="text-primary">
                           <tr>
                              <th width="20"><input type="checkbox" id="pilihSemua" aria-label="Pilih semua" checked></th>
                              <th><b>NIS</b></th>
                              <th><b>Nama Siswa</b></th>
                           </tr>
                        </thead>
                        <tbody>
                           <?php foreach ($siswa as $s): ?>
                              <tr>
                                 <td><input type="checkbox" name="id_siswa[]" id="siswa<?= $s['id_siswa']; ?>" value="<?= $s['id_siswa']; ?>" checked></td>
                                 <td><?= esc($s['nis']); ?></td>
                                 <td><label class="mb-0 text-dark" for="siswa<?= $s['id_siswa']; ?>"><?= esc($s['nama_siswa']); ?></label></td>
                              </tr>
                           <?php endforeach; ?>
                        </tbody>
                     </table>
                  </div>
                  <button type="submit" class="btn btn-primary" id="btnPindah">Pindahkan <?= count($siswa); ?> siswa</button>
                  <a href="<?= base_url('admin/siswa'); ?>" class="btn btn-secondary">Kembali</a>
               </form>
            <?php endif; ?>
         </div>
      </div>
   </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
   const pilihan = $('input[name="id_siswa[]"]');

   function perbaruiJumlah() {
      const jumlah = pilihan.filter(':checked').length;
      $('#btnPindah').text(`Pindahkan ${jumlah} siswa`).prop('disabled', jumlah === 0);
      $('#pilihSemua').prop('checked', jumlah === pilihan.length);
   }

   pilihan.on('change', perbaruiJumlah);

   // Jangan pakai 'change', Material Design memicunya terus selama form fokus
   $('#pilihSemua').on('click', function () {
      pilihan.prop('checked', this.checked);
      perbaruiJumlah();
   });

   $('#formPindahKelas').on('submit', function (e) {
      e.preventDefault();
      const tujuan = $('#kelasTujuan option:selected').attr('data-nama');

      swal({
         title: 'Pindahkan siswa?',
         text: `${pilihan.filter(':checked').length} siswa akan dipindahkan ke kelas ${tujuan}.`,
         icon: 'warning',
         buttons: ['Batal', 'Pindahkan'],
      }).then((setuju) => {
         if (setuju) this.submit();
      });
   });

   perbaruiJumlah();
</script>
<?= $this->endSection() ?>
