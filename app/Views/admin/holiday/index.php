<?= $this->extend('templates/admin_page_layout') ?>

<?= $this->section('content') ?>
<div class="content">
    <div class="container-fluid">
        <?php if (session()->getFlashdata('error')): ?>
            <div class="alert alert-danger"><?= session()->getFlashdata('error') ?></div>
        <?php endif; ?>
        <?php if (session()->getFlashdata('success')): ?>
            <div class="alert alert-success"><?= session()->getFlashdata('success') ?></div>
        <?php endif; ?>
        <div class="row">
            <!-- Form Tambah -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header card-header-primary">
                        <h4 class="card-title">Tambah Hari Libur</h4>
                        <p class="card-category">Tandai tanggal libur sekolah</p>
                    </div>
                    <div class="card-body">
                        <form action="<?= base_url('admin/holiday/save') ?>" method="post" class="mt-3">
                            <?= csrf_field() ?>
                            <div class="form-group mb-4">
                                <label class="label-control">Tanggal Mulai</label>
                                <input type="date" name="tanggal_mulai" class="form-control" required value="<?= date('Y-m-d') ?>">
                            </div>
                            <div class="form-group mb-4">
                                <label class="label-control">Tanggal Selesai</label>
                                <input type="date" name="tanggal_selesai" class="form-control" required value="<?= date('Y-m-d') ?>">
                                <small class="text-muted">Gunakan tanggal yang sama jika hanya libur 1 hari.</small>
                            </div>
                            <div class="form-group mb-4">
                                <label class="bmd-label-floating">Keterangan (Contoh: Libur Semester Ganjil)</label>
                                <input type="text" name="keterangan" class="form-control" required>
                            </div>
                            <button type="submit" class="btn btn-primary btn-block">Simpan</button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Tabel Daftar -->
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header card-header-info d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="card-title">Daftar Hari Libur</h4>
                            <p class="card-category">Bulan: <?= date('F', mktime(0, 0, 0, $selectedMonth, 10)) ?> <?= $selectedYear ?></p>
                        </div>
                        <div>
                            <a href="<?= base_url('admin/holiday/generate-weekend') ?>" class="btn btn-white btn-sm text-info mr-2">
                                <i class="material-icons">calendar_today</i> Generate Hari Non-Kerja
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <!-- Filter Bulan -->
                        <form action="<?= base_url('admin/holiday') ?>" method="get" class="row mb-4">
                            <div class="col-md-5">
                                <select name="month" class="custom-select">
                                    <?php for($m=1; $m<=12; $m++): ?>
                                        <option value="<?= sprintf('%02d', $m) ?>" <?= $selectedMonth == $m ? 'selected' : '' ?>>
                                            <?= date('F', mktime(0, 0, 0, $m, 10)) ?>
                                        </option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <select name="year" class="custom-select">
                                    <?php for($y=date('Y')-1; $y<=date('Y')+2; $y++): ?>
                                        <option value="<?= $y ?>" <?= $selectedYear == $y ? 'selected' : '' ?>><?= $y ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <button type="submit" class="btn btn-info btn-block mt-0">Filter</button>
                            </div>
                        </form>

                        <form id="formBulkDelete" action="<?= base_url('admin/holiday/bulk-delete') ?>" method="post">
                            <?= csrf_field() ?>
                            <div class="mb-3">
                                <button type="button" id="btnBulkDelete" class="btn btn-danger btn-sm" disabled>
                                    <i class="material-icons">delete_sweep</i> Hapus Terpilih
                                </button>
                            </div>

                            <div class="table-responsive">
                                <table id="tableHoliday" class="table table-hover">
                                    <thead class="text-info">
                                      <tr>
                                        <th width="40">
                                            <div class="form-check">
                                                <label class="form-check-label">
                                                    <input class="form-check-input" type="checkbox" id="checkAll">
                                                    <span class="form-check-sign"><span class="check"></span></span>
                                                </label>
                                            </div>
                                        </th>
                                        <th>No</th>
                                        <th>Tanggal</th>
                                        <th>Keterangan</th>
                                        <th>Aksi</th>
                                      </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($holidays)): ?>
                                            <tr>
                                                <td colspan="5" class="text-center">Tidak ada hari libur di bulan ini.</td>
                                            </tr>
                                        <?php endif; ?>
                                        <?php foreach ($holidays as $index => $h): ?>
                                            <tr>
                                                <td>
                                                    <div class="form-check">
                                                        <label class="form-check-label">
                                                            <input class="form-check-input holiday-checkbox" type="checkbox" name="holiday_ids[]" value="<?= $h['id'] ?>">
                                                            <span class="form-check-sign"><span class="check"></span></span>
                                                        </label>
                                                    </div>
                                                </td>
                                                <td><?= $index + 1 ?></td>
                                                <td><b><?= date('d/m/Y', strtotime($h['tanggal'])) ?></b></td>
                                                <td><?= esc($h['keterangan']) ?></td>
                                                <td>
                                                    <button type="button" class="btn btn-info btn-link btn-sm btn-edit" title="Ubah" data-id="<?= $h['id'] ?>" data-tanggal="<?= esc($h['tanggal'], 'attr') ?>" data-keterangan="<?= esc($h['keterangan'], 'attr') ?>">
                                                        <i class="material-icons">edit</i>
                                                    </button>
                                                    <button type="button" class="btn btn-danger btn-link btn-sm btn-delete-single" data-id="<?= $h['id'] ?>">
                                                        <i class="material-icons">delete</i>
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalEditHoliday" tabindex="-1" role="dialog" aria-labelledby="modalEditHolidayLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form action="<?= base_url('admin/holiday/update') ?>" method="post" class="modal-content">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="editId">
            <div class="modal-header">
                <h5 class="modal-title" id="modalEditHolidayLabel">Ubah Hari Libur</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="editTanggal">Tanggal</label>
                    <input type="date" name="tanggal" id="editTanggal" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label for="editKeterangan">Keterangan</label>
                    <input type="text" name="keterangan" id="editKeterangan" class="form-control" maxlength="255" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    function toggleBulkButton() {
        const checkedCount = $('.holiday-checkbox:checked').length;
        const btn = $('#btnBulkDelete');
        btn.prop('disabled', checkedCount === 0);
        if (checkedCount > 0) {
            btn.html(`<i class="material-icons">delete_sweep</i> Hapus Terpilih (${checkedCount})`);
        } else {
            btn.html(`<i class="material-icons">delete_sweep</i> Hapus Terpilih`);
        }
    }

    $(document).ready(function() {
        $('#tableHoliday').DataTable({
            columnDefs: [{ orderable: false, targets: [0, -1] }],
            order: [[2, 'desc']]
        });

        // Check All
        $('#checkAll').on('change', function() {
            $('.holiday-checkbox').prop('checked', this.checked);
            toggleBulkButton();
        });

        // Individual checkbox (delegated karena DataTable)
        $(document).on('change', '.holiday-checkbox', toggleBulkButton);

        // Bulk Delete
        $('#btnBulkDelete').on('click', function() {
            swal({
                title: "Hapus Masal?",
                text: "Hari libur yang dipilih akan dihapus dan presensi akan kembali aktif pada tanggal tersebut.",
                icon: "warning",
                buttons: ["Batal", "Hapus Semua"],
                dangerMode: true,
            }).then((willDelete) => {
                if (willDelete) {
                    $('#formBulkDelete').submit();
                }
            });
        });

        $(document).on('click', '.btn-edit', function() {
            $('#editId').val($(this).attr('data-id'));
            $('#editTanggal').val($(this).attr('data-tanggal'));
            $('#editKeterangan').val($(this).attr('data-keterangan'));
            $('#modalEditHoliday').modal('show');
        });

        // Single Delete (delegated karena DataTable)
        $(document).on('click', '.btn-delete-single', function() {
            const id = $(this).data('id');
            swal({
                title: "Hapus Hari Libur?",
                text: "Sistem akan kembali mengaktifkan presensi di tanggal ini.",
                icon: "warning",
                buttons: ["Batal", "Hapus"],
                dangerMode: true,
            }).then((willDelete) => {
                if (willDelete) {
                    const form = document.createElement('form');
                    form.action = '<?= base_url('admin/holiday/delete') ?>' + '/' + id;
                    form.method = 'POST';
                    form.innerHTML = '<?= csrf_field() ?><input type="hidden" name="_method" value="DELETE">';
                    document.body.appendChild(form);
                    form.submit();
                }
            });
        });
    });
</script>
<?= $this->endSection() ?>
