<?php
// 1. Mulai sesi dan pasang keamanan khusus Admin
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// 2. Panggil file koneksi dari folder utama
require '../config.php';

// 3. Tangkap ID transaksi dari URL (contoh: review-transaksi.php?id=2)
if (!isset($_GET['id'])) {
    header("Location: validasi.php");
    exit();
}
$id_transaksi = (int) $_GET['id'];

// 4. Ambil detail transaksi, GABUNGKAN dengan tabel users dan kitab
$query = "SELECT transaksi_pinjam.*, 
                 users.nama_lengkap, users.nis_nip, users.kamar_asrama, users.no_hp,
                 kitab.kode_kitab, kitab.judul_kitab, kitab.pengarang, kitab.lokasi_rak, kitab.stok_tersedia
          FROM transaksi_pinjam
          JOIN users ON transaksi_pinjam.id_user = users.id_user
          JOIN kitab ON transaksi_pinjam.id_kitab = kitab.id_kitab
          WHERE transaksi_pinjam.id_transaksi = $id_transaksi";
$result = mysqli_query($koneksi, $query);
$data   = $result ? mysqli_fetch_assoc($result) : null;

// Jika data tidak ditemukan, kembalikan ke halaman validasi
if (!$data) {
    $_SESSION['pesan_error'] = "Data transaksi tidak ditemukan.";
    header("Location: validasi.php");
    exit();
}

// Foto profil dengan cache-busting agar foto terbaru langsung tampil
$src_foto = file_exists('foto-profil.jpeg')
    ? 'foto-profil.jpeg?v=' . filemtime('foto-profil.jpeg')
    : 'https://ui-avatars.com/api/?name=' . urlencode($_SESSION['nama_lengkap'] ?? 'Admin') . '&background=0f5132&color=fff';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Detail & Validasi Transaksi - SiPinjam Kitab</title>
    <!-- Bootstrap 5 CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f4f6f9;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .sidebar {
            min-height: 100vh;
            background-color: #0f5132;
            color: #ffffff;
        }
        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.8);
            border-radius: 8px;
            margin-bottom: 4px;
            padding: 10px 14px;
        }
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            background-color: #198754;
            color: #ffffff;
            font-weight: 600;
        }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar Navigasi -->
        <nav class="col-md-3 col-lg-2 d-md-block sidebar p-3">
            <div class="d-flex align-items-center mb-4 pb-3 border-bottom border-success">
                <i class="bi bi-book-half fs-3 me-2 text-warning"></i>
                <div>
                    <h6 class="mb-0 fw-bold">SiPinjam Kitab</h6>
                    <small class="text-white-50">Panel Admin</small>
                </div>
            </div>

            <ul class="nav flex-column">
                <li class="nav-item">
                    <a class="nav-link" href="dashboard.php">
                        <i class="bi bi-speedometer2 me-2"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="data-kitab.php">
                        <i class="bi bi-journal-bookmark me-2"></i> Data Kitab
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link active" href="validasi.php">
                        <i class="bi bi-check2-square me-2"></i> Validasi Pinjam
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="pengembalian.php">
                        <i class="bi bi-arrow-return-left me-2"></i> Pengembalian
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="laporan.php">
                        <i class="bi bi-file-earmark-bar-graph me-2"></i> Laporan
                    </a>
                </li>
                <li class="nav-item mt-4 pt-3 border-top border-success">
                    <a class="nav-link text-warning" href="../logout.php" onclick="return confirm('Yakin ingin keluar dari sistem?');">
                        <i class="bi bi-box-arrow-left me-2"></i> Logout
                    </a>
                </li>
            </ul>
        </nav>

        <!-- Konten Utama -->
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
            <!-- Bar Profil Pengguna -->
            <div class="d-flex justify-content-end align-items-center bg-white px-3 py-2 mb-4 rounded-3 shadow-sm border-bottom no-print">
                <div class="dropdown">
                    <a href="#" class="d-flex align-items-center text-decoration-none text-dark" data-bs-toggle="dropdown" aria-expanded="false">
                        <img src="<?php echo $src_foto; ?>" alt="Foto Profil" class="rounded-circle me-3 border" style="width: 42px; height: 42px; object-fit: cover;">
                        <div class="text-start me-3 lh-sm">
                            <div class="fw-bold text-dark" style="font-size: 0.95rem;">
                                <?php echo htmlspecialchars($_SESSION['nama_lengkap'] ?? 'Administrator'); ?>
                            </div>
                            <small class="text-muted" style="font-size: 0.8rem;">
                                <?php echo ($_SESSION['role'] == 'admin') ? 'Administrator' : 'Santri'; ?>
                            </small>
                        </div>
                        <i class="bi bi-chevron-down text-muted small"></i>
                    </a>

                    <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2 py-2" style="min-width: 210px;">
                        <li><h6 class="dropdown-header fw-bold text-secondary">Pengaturan</h6></li>
                        <li>
                            <a class="dropdown-item py-2 d-flex align-items-center gap-2 text-secondary" href="#" data-bs-toggle="modal" data-bs-target="#modalGantiFoto">
                                <i class="bi bi-cloud-arrow-up fs-6"></i> Update
                            </a>
                        </li>
                        <li><hr class="dropdown-divider my-1"></li>
                        <li><h6 class="dropdown-header fw-bold text-secondary">Account</h6></li>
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

            <!-- Header Halaman -->
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-3 mb-4 border-bottom">
                <div>
                    <h3 class="fw-bold mb-0">Detail & Validasi Transaksi Peminjaman</h3>
                    <p class="text-muted mb-0">Kode Transaksi: <strong>#<?php echo $data['kode_transaksi']; ?></strong></p>
                </div>
                <div class="mt-2 mt-md-0">
                    <a href="validasi.php" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left me-1"></i> Kembali
                    </a>
                </div>
            </div>

            <!-- Notifikasi Flash Message -->
            <?php if (isset($_SESSION['pesan'])) : ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    <?php echo htmlspecialchars($_SESSION['pesan']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php unset($_SESSION['pesan']); ?>
            <?php endif; ?>

            <?php if (isset($_SESSION['pesan_error'])) : ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    <?php echo htmlspecialchars($_SESSION['pesan_error']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php unset($_SESSION['pesan_error']); ?>
            <?php endif; ?>

            <!-- Card Detail & Form Validasi -->
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-success text-white py-3">
                    <h6 class="mb-0 fw-bold"><i class="bi bi-clipboard-check me-2"></i>Validasi Peminjaman Kitab</h6>
                </div>
                <div class="card-body p-4">
                    <!-- Area Informasi (2 Kolom) -->
                    <div class="row mb-4">
                        <!-- Kolom Kiri: Data Peminjam -->
                        <div class="col-md-6 mb-3 mb-md-0">
                            <h5 class="text-success fw-bold mb-3"><i class="bi bi-person-badge me-2"></i>Data Peminjam</h5>
                            <table class="table table-borderless table-sm">
                                <tr>
                                    <td width="130" class="text-muted">Nama Santri</td>
                                    <td>: <strong><?php echo htmlspecialchars((string) ($data['nama_lengkap'] ?? '')); ?></strong></td>
                                </tr>
                                <tr>
                                    <td class="text-muted">NIS</td>
                                    <td>: <?php echo htmlspecialchars((string) ($data['nis_nip'] ?: '-')); ?></td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Kamar / Asrama</td>
                                    <td>: <?php echo htmlspecialchars((string) ($data['kamar_asrama'] ?: '-')); ?></td>
                                </tr>
                                <tr>
                                    <td class="text-muted">No. HP</td>
                                    <td>: <?php echo htmlspecialchars((string) ($data['no_hp'] ?: '-')); ?></td>
                                </tr>
                            </table>
                        </div>

                        <!-- Kolom Kanan: Rincian Kitab & Jadwal -->
                        <div class="col-md-6">
                            <h5 class="text-success fw-bold mb-3"><i class="bi bi-book me-2"></i>Rincian Kitab & Jadwal</h5>
                            <ul class="list-group">
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    Judul Kitab
                                    <span class="fw-semibold"><?php echo htmlspecialchars((string) ($data['judul_kitab'] ?? '')); ?></span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    Kode & Rak
                                    <span class="badge bg-secondary">
                                        <?php echo htmlspecialchars((string) ($data['kode_kitab'] ?? '')); ?> (<?php echo htmlspecialchars((string) ($data['lokasi_rak'] ?: '-')); ?>)
                                    </span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    Jumlah Pinjam (Stok Tersedia)
                                    <span class="badge bg-info text-dark">
                                        <?php echo (int) $data['jumlah_pinjam']; ?> Kitab (Stok: <?php echo (int) $data['stok_tersedia']; ?>)
                                    </span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    Tanggal Pinjam
                                    <span><?php echo date('d M Y', strtotime($data['tanggal_pinjam'])); ?></span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    Jatuh Tempo
                                    <span class="text-danger fw-semibold"><?php echo date('d M Y', strtotime($data['tanggal_jatuh_tempo'])); ?></span>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <hr>

                    <!-- Area Form Validasi -->
                    <form action="proses-review.php" method="POST">
                        <input type="hidden" name="id_transaksi" value="<?php echo (int) $data['id_transaksi']; ?>">

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Status Validasi</label>
                                <select class="form-select" name="status" required>
                                    <option value="menunggu" <?php if ($data['status'] == 'menunggu') echo 'selected'; ?>>Menunggu</option>
                                    <option value="dipinjam" <?php if ($data['status'] == 'dipinjam') echo 'selected'; ?>>Dipinjam (Disetujui)</option>
                                    <option value="dikembalikan" <?php if ($data['status'] == 'dikembalikan') echo 'selected'; ?>>Dikembalikan</option>
                                    <option value="terlambat" <?php if ($data['status'] == 'terlambat') echo 'selected'; ?>>Terlambat</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold">Tanggal Kembali (Isi jika dikembalikan)</label>
                                <input type="date" class="form-control" name="tanggal_kembali" value="<?php echo !empty($data['tanggal_kembali']) ? htmlspecialchars($data['tanggal_kembali']) : date('Y-m-d'); ?>">
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-bold">Keterangan / Catatan Admin</label>
                                <textarea class="form-control" name="keterangan" rows="3" placeholder="Tuliskan catatan validasi atau kondisi kitab saat dikembalikan..."><?php echo htmlspecialchars((string) ($data['keterangan'] ?? '')); ?></textarea>
                            </div>
                        </div>

                        <div class="d-flex gap-2 mt-4">
                            <button type="submit" class="btn btn-success px-4">
                                <i class="bi bi-check-circle me-1"></i> Simpan Validasi
                            </button>
                            <a href="validasi.php" class="btn btn-secondary px-4">Kembali</a>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Modal Ganti Foto Profil -->
<div class="modal fade" id="modalGantiFoto" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Ganti Foto Profil</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="proses-foto.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="halaman_asal" value="<?php echo htmlspecialchars(basename($_SERVER['PHP_SELF'])); ?>">
                <div class="modal-body text-center">
                    <img id="previewFotoProfil"
                         src="<?php echo $src_foto; ?>"
                         alt="Preview Foto"
                         class="rounded-circle mb-3 border"
                         style="width: 110px; height: 110px; object-fit: cover;">

                    <div class="text-start">
                        <label for="inputFotoProfil" class="form-label small fw-semibold">Pilih Foto Baru</label>
                        <input type="file" class="form-control form-control-sm" id="inputFotoProfil" name="foto_profil" accept=".jpg,.jpeg,.png,.webp" required>
                        <div class="form-text" style="font-size: 0.72rem;">Format JPG/PNG/WEBP, maksimal 5 MB.</div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success btn-sm">Simpan Foto</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    const inputFoto = document.getElementById('inputFotoProfil');
    const previewFoto = document.getElementById('previewFotoProfil');
    if (inputFoto && previewFoto) {
        inputFoto.addEventListener('change', function (e) {
            const file = e.target.files[0];
            if (file) {
                previewFoto.src = URL.createObjectURL(file);
            }
        });
    }
</script>

<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>