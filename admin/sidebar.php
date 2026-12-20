<?php
// Tentukan halaman aktif untuk highlight menu sidebar
$halaman_aktif = $active_menu ?? basename($_SERVER['PHP_SELF']);
?>
<!-- Sidebar Navigasi Responsif (Offcanvas di Mobile, Tetap di Desktop) -->
<aside class="col-md-3 col-lg-2 px-0 sidebar admin-sidebar offcanvas-md offcanvas-start no-print"
       tabindex="-1"
       id="adminSidebar"
       aria-labelledby="adminSidebarLabel">
    <div class="offcanvas-header border-bottom border-success px-3 py-3 d-md-none">
        <div class="d-flex align-items-center text-white" id="adminSidebarLabel">
            <i class="bi bi-book-half fs-3 me-2 text-warning"></i>
            <div>
                <h6 class="mb-0 fw-bold">SiPinjam Kitab</h6>
                <small class="text-white-50">Panel Admin</small>
            </div>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#adminSidebar" aria-label="Tutup Menu"></button>
    </div>

    <div class="offcanvas-body d-flex flex-column p-3">
        <div class="d-none d-md-flex align-items-center mb-4 pb-3 border-bottom border-success">
            <i class="bi bi-book-half fs-3 me-2 text-warning"></i>
            <div>
                <h6 class="mb-0 fw-bold">SiPinjam Kitab</h6>
                <small class="text-white-50">Panel Admin</small>
            </div>
        </div>

        <ul class="nav flex-column flex-grow-1">
            <li class="nav-item">
                <a class="nav-link <?php echo ($halaman_aktif === 'dashboard.php') ? 'active' : ''; ?>" href="dashboard.php">
                    <i class="bi bi-speedometer2 me-2"></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo in_array($halaman_aktif, ['data-kitab.php', 'input-kitab.php', 'edit-kitab.php']) ? 'active' : ''; ?>" href="data-kitab.php">
                    <i class="bi bi-journal-bookmark me-2"></i> Data Kitab
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo in_array($halaman_aktif, ['validasi.php', 'review-transaksi.php']) ? 'active' : ''; ?>" href="validasi.php">
                    <i class="bi bi-check2-square me-2"></i> Validasi Pinjam
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo ($halaman_aktif === 'pengembalian.php') ? 'active' : ''; ?>" href="pengembalian.php">
                    <i class="bi bi-arrow-return-left me-2"></i> Pengembalian
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo ($halaman_aktif === 'laporan.php') ? 'active' : ''; ?>" href="laporan.php">
                    <i class="bi bi-file-earmark-bar-graph me-2"></i> Laporan
                </a>
            </li>
            <li class="nav-item mt-4 pt-3 border-top border-success">
                <a class="nav-link text-warning" href="../logout.php" onclick="return confirm('Yakin ingin keluar dari sistem?');">
                    <i class="bi bi-box-arrow-left me-2"></i> Logout
                </a>
            </li>
        </ul>
    </div>
</aside>
