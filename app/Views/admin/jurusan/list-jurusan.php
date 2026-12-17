<div class="card-body table-responsive">
  <table id="tableJurusan" class="table table-hover">
    <thead class="text-primary">
      <th><b>No</b></th>
      <th><b>Jurusan</b></th>
      <th><b>Aksi</b></th>
    </thead>
    <tbody>
      <?php $i = 1;
      foreach ($data as $value): ?>
        <tr>
          <td><?= $i; ?></td>
          <td><?= esc($value['jurusan']); ?></td>
          <td>
            <a href="<?= base_url('admin/jurusan/edit/' . $value['id']); ?>" type="button" class="btn btn-primary p-2" id="<?= $value['id']; ?>">
              <i class="material-icons">edit</i>
            </a>
            <button onclick='deleteItem("admin/jurusan/deleteJurusanPost","<?= $value["id"]; ?>","Konfirmasi untuk menghapus data");' class="btn btn-danger p-2" id="<?= $value['id']; ?>">
              <i class="material-icons">delete_forever</i>
            </button>
          </td>
        </tr>
        <?php $i++;
      endforeach; ?>
    </tbody>
  </table>
  <script>$(document).ready(function(){$('#tableJurusan').DataTable({columnDefs:[{orderable:false,targets:[-1]}]});});</script>
</div>