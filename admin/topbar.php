<?php
if (!isset($src_foto)) {
    $src_foto = file_exists('foto-profil.jpeg')
        ? 'foto-profil.jpeg?v=' . filemtime('foto-profil.jpeg')
        : 'https://ui-avatars.com/api/?name=' . urlencode($_SESSION['nama_lengkap'] ?? 'Admin') . '&background=0f5132&color=fff';
}
?>
<!-- Topbar Responsif: Tombol Menu Hamburger (Mobile) + Profil Pengguna -->
<div class="d-flex justify-content-between justify-content-md-end align-items-center bg-white px-2 px-sm-3 py-2 mb-3 mb-md-4 rounded-3 shadow-sm border-bottom no-print gap-2">
    <!-- Tombol Hamburger & Brand khusus Mobile -->
    <div class="d-flex align-items-center gap-2 d-md-none" style="min-width: 0;">
        <button class="btn btn-outline-success btn-sm px-2 py-1"
                type="button"
                data-bs-toggle="offcanvas"
                data-bs-target="#adminSidebar"
                aria-controls="adminSidebar"
                aria-label="Buka Menu Navigasi">
            <i class="bi bi-list fs-4 lh-1"></i>
        </button>
        <div class="d-flex align-items-center text-success fw-bold text-truncate">
            <i class="bi bi-book-half me-1"></i>
            <span class="small text-truncate">SiPinjam Kitab</span>
        </div>
    </div>

    <!-- Dropdown Profil Pengguna -->
    <div class="dropdown flex-shrink-0">
        <a href="#" class="d-flex align-items-center text-decoration-none text-dark" data-bs-toggle="dropdown" aria-expanded="false">
            <img src="<?php echo $src_foto; ?>"
                 alt="Foto Profil"
                 class="rounded-circle me-1 me-sm-2 me-md-3 border topbar-avatar"
                 style="width: 42px; height: 42px; object-fit: cover;">
            <div class="text-start me-2 me-md-3 lh-sm d-none d-sm-block">
                <div class="fw-bold text-dark" style="font-size: 0.95rem;">
                    <?php echo htmlspecialchars($_SESSION['nama_lengkap'] ?? 'Administrator'); ?>
                </div>
                <small class="text-muted" style="font-size: 0.8rem;">
                    <?php echo (($_SESSION['role'] ?? '') == 'admin') ? 'Administrator' : 'Santri'; ?>
                </small>
            </div>
            <i class="bi bi-chevron-down text-muted small"></i>
        </a>

        <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2 py-2" style="min-width: 210px;">
            <li>
                <div class="dropdown-header d-sm-none pb-2 mb-1 border-bottom">
                    <div class="fw-bold text-dark"><?php echo htmlspecialchars($_SESSION['nama_lengkap'] ?? 'Administrator'); ?></div>
                    <small class="text-muted"><?php echo (($_SESSION['role'] ?? '') == 'admin') ? 'Administrator' : 'Santri'; ?></small>
                </div>
                <h6 class="dropdown-header fw-bold text-secondary d-none d-sm-block">Account</h6>
            </li>
            <li>
                <a class="dropdown-item py-2 d-flex align-items-center gap-2 text-secondary" href="#" data-bs-toggle="modal" data-bs-target="#modalGantiFoto">
                    <i class="bi bi-person fs-6"></i> Profil
                </a>
            </li>
            <li>
                <a class="dropdown-item py-2 d-flex align-items-center gap-2 text-secondary" href="../logout.php" onclick="return confirm('Yakin ingin keluar dari sistem?');">
                    <i class="bi bi-box-arrow-left fs-6"></i> Logout
                </a>
            </li>
        </ul>
    </div>
</div>
