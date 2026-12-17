<div class="card-body table-responsive">
   <?php if (!$empty): ?>
      <table id="tableSiswa" class="table table-hover">
         <thead class="text-primary">
            <th width="20"><input type="checkbox" class="checkbox-table" id="checkAll"></th>
            <th><b>No</b></th>
            <th><b>NIS</b></th>
            <th><b>Nama Siswa</b></th>
            <th><b>Jenis Kelamin</b></th>
            <th><b>Kelas</b></th>
            <th><b>No HP</b></th>
            <th><b>Poin</b></th>
            <th width="1%"><b>Aksi</b></th>
         </thead>
         <tbody>
            <?php $i = 1;
            foreach ($data as $value): ?>
               <tr>
                  <td><input type="checkbox" name="checkbox-table" class="checkbox-table" value="<?= $value['id_siswa']; ?>">
                  </td>
                  <td><?= $i; ?></td>
                  <td><?= esc($value['nis']); ?></td>
                  <td><b><?= esc($value['nama_siswa']); ?></b></td>
                  <td><?= esc($value['jenis_kelamin']); ?></td>
                  <td><?= esc($value['kelas']); ?></td>
                  <td><?= esc($value['no_hp']); ?></td>
                  <td>
                     <span class="badge badge-<?= $value['poin_pelanggaran'] > 0 ? 'warning' : 'default' ?>">
                        <?= esc($value['poin_pelanggaran']); ?>
                     </span>
                  </td>
                  <td>
                     <div class="d-flex justify-content-center">
                        <a title="Edit" href="<?= base_url('admin/siswa/edit/' . $value['id_siswa']); ?>"
                           class="btn btn-primary p-2" id="<?= esc($value['nis'], 'attr'); ?>">
                           <i class="material-icons">edit</i>
                        </a>
                        <form action="<?= base_url('admin/siswa/delete/' . $value['id_siswa']); ?>" method="post"
                           class="d-inline">
                           <?= csrf_field(); ?>
                           <input type="hidden" name="_method" value="DELETE">
                           <button title="Delete" onclick="return confirm('Konfirmasi untuk menghapus data');" type="submit"
                              class="btn btn-danger p-2" id="<?= esc($value['nis'], 'attr'); ?>">
                              <i class="material-icons">delete_forever</i>
                           </button>
                        </form>
                        <a title="Download QR Code"
                           href="<?= base_url('admin/qr/siswa/' . $value['id_siswa'] . '/download'); ?>"
                           class="btn btn-success p-2">
                           <i class="material-icons">qr_code</i>
                        </a>
                        <a title="Cetak QR Code"
                           href="<?= base_url('admin/qr/siswa/print-single/' . $value['id_siswa']); ?>"
                           class="btn btn-info p-2" target="_blank">
                           <i class="material-icons">print</i>
                        </a>
                     </div>
                  </td>
               </tr>
               <?php $i++;
            endforeach; ?>
         </tbody>
      </table>
      <script>$(document).ready(function(){$('#tableSiswa').DataTable({columnDefs:[{orderable:false,targets:[0,-1]}]});});</script>
   <?php else: ?>
      <div class="row">
         <div class="col">
            <h4 class="text-center text-danger">Data tidak ditemukan</h4>
         </div>
      </div>
   <?php endif; ?>
</div>