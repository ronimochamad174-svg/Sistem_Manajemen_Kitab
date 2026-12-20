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
    <link href="../assets/css/responsive.css" rel="stylesheet">
    <style>
        body {
            background-color: #f4f6f9;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar Navigasi -->
        <?php include __DIR__ . '/sidebar.php'; ?>

        <!-- Konten Utama -->
        <main class="col-12 col-md-9 ms-md-auto col-lg-10 px-3 px-md-4 py-3 py-md-4">
            <!-- Bar Profil Pengguna -->
            <?php include __DIR__ . '/topbar.php'; ?>

            <!-- Header Halaman -->
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-stretch align-items-sm-center gap-2 pb-3 mb-4 border-bottom">
                <div>
                    <h3 class="fw-bold mb-0 page-header-title">Detail & Validasi Transaksi Peminjaman</h3>
                    <p class="text-muted mb-0 page-header-subtitle">Kode Transaksi: <strong>#<?php echo $data['kode_transaksi']; ?></strong></p>
                </div>
                <div class="flex-shrink-0">
                    <a href="validasi.php" class="btn btn-outline-secondary w-100 w-sm-auto">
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
                <div class="card-body p-3 p-md-4">
                    <!-- Area Informasi (2 Kolom) -->
                    <div class="row g-3 mb-4">
                        <!-- Kolom Kiri: Data Peminjam -->
                        <div class="col-12 col-lg-6">
                            <h5 class="text-success fw-bold mb-3"><i class="bi bi-person-badge me-2"></i>Data Peminjam</h5>
                            <div class="table-responsive">
                                <table class="table table-borderless table-sm mb-0">
                                    <tr>
                                        <td class="text-muted text-nowrap align-top" style="width: 120px;">Nama Santri</td>
                                        <td class="break-word-mobile">: <strong><?php echo htmlspecialchars((string) ($data['nama_lengkap'] ?? '')); ?></strong></td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted text-nowrap align-top">NIS</td>
                                        <td>: <?php echo htmlspecialchars((string) ($data['nis_nip'] ?: '-')); ?></td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted text-nowrap align-top">Kamar / Asrama</td>
                                        <td class="break-word-mobile">: <?php echo htmlspecialchars((string) ($data['kamar_asrama'] ?: '-')); ?></td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted text-nowrap align-top">No. HP</td>
                                        <td>: <?php echo htmlspecialchars((string) ($data['no_hp'] ?: '-')); ?></td>
                                    </tr>
                                </table>
                            </div>
                        </div>

                        <!-- Kolom Kanan: Rincian Kitab & Jadwal -->
                        <div class="col-12 col-lg-6">
                            <h5 class="text-success fw-bold mb-3"><i class="bi bi-book me-2"></i>Rincian Kitab & Jadwal</h5>
                            <ul class="list-group">
                                <li class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-1">
                                    <span class="text-muted small">Judul Kitab</span>
                                    <span class="fw-semibold text-end break-word-mobile"><?php echo htmlspecialchars((string) ($data['judul_kitab'] ?? '')); ?></span>
                                </li>
                                <li class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-1">
                                    <span class="text-muted small">Kode & Rak</span>
                                    <span class="badge bg-secondary">
                                        <?php echo htmlspecialchars((string) ($data['kode_kitab'] ?? '')); ?> (<?php echo htmlspecialchars((string) ($data['lokasi_rak'] ?: '-')); ?>)
                                    </span>
                                </li>
                                <li class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-1">
                                    <span class="text-muted small">Jumlah Pinjam (Stok Tersedia)</span>
                                    <span class="badge bg-info text-dark">
                                        <?php echo (int) $data['jumlah_pinjam']; ?> Kitab (Stok: <?php echo (int) $data['stok_tersedia']; ?>)
                                    </span>
                                </li>
                                <li class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-1">
                                    <span class="text-muted small">Tanggal Pinjam</span>
                                    <span><?php echo date('d M Y', strtotime($data['tanggal_pinjam'])); ?></span>
                                </li>
                                <li class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-1">
                                    <span class="text-muted small">Jatuh Tempo</span>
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

                        <div class="d-flex flex-column flex-sm-row gap-2 mt-4">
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

<?php include __DIR__ . '/modal-foto.php'; ?>

<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>