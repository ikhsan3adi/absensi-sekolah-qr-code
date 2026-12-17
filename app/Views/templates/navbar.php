<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-transparent navbar-absolute fixed-top">
   <div class="container-fluid">
      <div class="navbar-wrapper">
         <p class="navbar-brand my-auto"><b><?= esc($title); ?></b></p>
      </div>
      <button class="navbar-toggler" type="button" data-toggle="collapse" aria-controls="navigation-index" aria-expanded="false" aria-label="Toggle navigation">
         <span class="sr-only">Toggle navigation</span>
         <span class="navbar-toggler-icon icon-bar"></span>
         <span class="navbar-toggler-icon icon-bar"></span>
         <span class="navbar-toggler-icon icon-bar"></span>
      </button>
      <div class="collapse navbar-collapse justify-content-end">
         <!-- <form class="navbar-form">
                <div class="input-group no-border">
                    <input type="text" value="" class="form-control" placeholder="Search...">
                    <button type="submit" class="btn btn-white btn-round btn-just-icon">
                        <i class="material-icons">search</i>
                        <div class="ripple-container"></div>
                    </button>
                </div>
            </form> -->
         <ul class="navbar-nav">
            <!-- <li class="nav-item">
               <a class="nav-link" href="<?= base_url('admin/dashboard'); ?>">
                  <i class="material-icons">dashboard</i>
                  <p class="d-lg-none d-md-block">
                     Dashboard
                  </p>
               </a>
            </li> -->
            <li class="nav-item dropdown">
               <a class="nav-link" href="javascript:;" id="navbarDropdownScan" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                  <i class="material-icons">qr_code</i>
                  <p class="d-lg-none d-md-block">
                     Scan
                  </p>
               </a>
               <div class="dropdown-menu dropdown-menu-right" aria-labelledby="navbarDropdownScan">
                  <a class="dropdown-item" href="<?= base_url('scan/masuk'); ?>">Absen masuk</a>
                  <a class="dropdown-item" href="<?= base_url('scan/pulang'); ?>">Absen pulang</a>
               </div>
            </li>
            <li class="nav-item dropdown">
               <a class="nav-link <?= is_superadmin() ? 'text-danger' : ''; ?>" href="javascript:;" id="navbarDropdownProfile" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                  <i class="material-icons">person</i>
                  <p class="d-lg-none d-md-block">
                     Account
                  </p>
                  <span>User : <?= esc(user()->username); ?></span>
               </a>
               <div class="dropdown-menu dropdown-menu-right" aria-labelledby="navbarDropdownProfile">
                  <a class="dropdown-item" href="#">
                     Email: <?= esc(user()->email); ?>
                  </a>
                  <div class="dropdown-item">
                     <div>Role:</div>
                     <?php foreach (user()->getGroups() ?? [] as $g): ?>
                        <?php
                           $badge = match($g) {
                              'superadmin' => 'danger',
                              'admin'      => 'success',
                              'kepsek'     => 'warning',
                              'scanner'    => 'info',
                              'guru'       => 'secondary',
                              default      => 'secondary',
                           };
                        ?>
                        <span class="h6 badge badge-<?= $badge ?> text-capitalize mx-1 my-auto"><?= getUserRole($g) ?></span>
                     <?php endforeach; ?>
                     <?php if (is_wali_kelas()): ?>
                        <span class="h6 badge badge-primary text-capitalize mx-1 my-auto">Wali Kelas</span>
                     <?php endif; ?>
                  </div>
                  <div class="dropdown-divider"></div>
                  <a class="dropdown-item" href="<?= base_url('/logout'); ?>">
                     Log Out
                  </a>
               </div>
            </li>
         </ul>
      </div>
   </div>
</nav>
<!-- End Navbar -->
