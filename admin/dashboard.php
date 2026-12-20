<?php
// 1. Mulai sesi dan pasang "Satpam" keamanan khusus Admin
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// 2. Panggil file koneksi dari folder utama (naik satu level)
require '../config.php';

// 3. Ambil data statistik untuk 4 kartu ringkasan perpustakaan
// Total stok kitab
$q_kitab = mysqli_query($koneksi, "SELECT COALESCE(SUM(stok_total), 0) AS total FROM kitab");
$total_kitab = mysqli_fetch_assoc($q_kitab)['total'];

// Total transaksi menunggu validasi
$q_menunggu = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM transaksi_pinjam WHERE status = 'menunggu'");
$total_menunggu = mysqli_fetch_assoc($q_menunggu)['total'];

// Total kitab sedang dipinjam
$q_dipinjam = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM transaksi_pinjam WHERE status = 'dipinjam'");
$total_dipinjam = mysqli_fetch_assoc($q_dipinjam)['total'];

// Total transaksi terlambat
$q_terlambat = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM transaksi_pinjam WHERE status = 'terlambat'");
$total_terlambat = mysqli_fetch_assoc($q_terlambat)['total'];

// 4. Ambil 10 transaksi terbaru (JOIN tabel transaksi_pinjam, users, dan kitab)
$query_transaksi = "SELECT transaksi_pinjam.*, users.nama_lengkap, kitab.judul_kitab 
                    FROM transaksi_pinjam
                    JOIN users ON transaksi_pinjam.id_user = users.id_user
                    JOIN kitab ON transaksi_pinjam.id_kitab = kitab.id_kitab
                    ORDER BY transaksi_pinjam.created_at DESC
                    LIMIT 10";
$hasil_transaksi = mysqli_query($koneksi, $query_transaksi);
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard Admin - SiPinjam Kitab</title>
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
                    <?php if (isset($_SESSION['pesan_error'])) : ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    <?php echo htmlspecialchars($_SESSION['pesan_error']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php unset($_SESSION['pesan_error']); ?>
            <?php endif; ?>
                    <h3 class="fw-bold mb-0 page-header-title">Dashboard Admin</h3>
                    <p class="text-muted mb-0 page-header-subtitle">Ringkasan perpustakaan &mdash; Selamat datang, <strong><?php echo htmlspecialchars($_SESSION['nama_lengkap']); ?></strong>!</p>
                </div>
                <div class="flex-shrink-0">
                    <a href="input-kitab.php" class="btn btn-success w-100 w-sm-auto">
                        <i class="bi bi-plus-circle me-1"></i> Tambah Kitab Baru
                    </a>
                </div>
            </div>

            <!-- Notifikasi Flash Message (sesuai Modul 5) -->
            <?php if (isset($_SESSION['pesan'])) : ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    <?php echo $_SESSION['pesan']; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php unset($_SESSION['pesan']); ?>
            <?php endif; ?>

            <!-- 4 Kartu Ringkasan Statistik -->
            <div class="row g-3 mb-4">
                <div class="col-sm-6 col-xl-3">
                    <div class="card stat-card shadow-sm bg-white">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted small mb-1 fw-semibold">Total Stok Kitab</p>
                                <h2 class="fw-bold mb-0 text-primary"><?php echo $total_kitab; ?></h2>
                            </div>
                            <div class="bg-primary bg-opacity-10 text-primary p-3 rounded-3">
                                <i class="bi bi-bookshelf fs-3"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-sm-6 col-xl-3">
                    <div class="card stat-card shadow-sm bg-white">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted small mb-1 fw-semibold">Menunggu Validasi</p>
                                <h2 class="fw-bold mb-0 text-warning"><?php echo $total_menunggu; ?></h2>
                            </div>
                            <div class="bg-warning bg-opacity-10 text-warning p-3 rounded-3">
                                <i class="bi bi-hourglass-split fs-3"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-sm-6 col-xl-3">
                    <div class="card stat-card shadow-sm bg-white">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted small mb-1 fw-semibold">Sedang Dipinjam</p>
                                <h2 class="fw-bold mb-0 text-success"><?php echo $total_dipinjam; ?></h2>
                            </div>
                            <div class="bg-success bg-opacity-10 text-success p-3 rounded-3">
                                <i class="bi bi-book fs-3"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-sm-6 col-xl-3">
                    <div class="card stat-card shadow-sm bg-white">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted small mb-1 fw-semibold">Terlambat Kembali</p>
                                <h2 class="fw-bold mb-0 text-danger"><?php echo $total_terlambat; ?></h2>
                            </div>
                            <div class="bg-danger bg-opacity-10 text-danger p-3 rounded-3">
                                <i class="bi bi-exclamation-octagon fs-3"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabel Transaksi Peminjaman Terbaru -->
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h6 class="mb-0 fw-bold"><i class="bi bi-clock-history me-2 text-success"></i>Transaksi Peminjaman Terbaru</h6>
                    <a href="validasi.php" class="btn btn-sm btn-outline-success">Lihat Semua</a>
                </div>
                <div class="card-body card-body-responsive">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle table-mobile-compact mb-0">
                            <thead class="table-light">
                                <tr class="text-nowrap">
                                    <th>Kode</th>
                                    <th>Nama Santri</th>
                                    <th>Judul Kitab</th>
                                    <th>Tgl Pinjam</th>
                                    <th>Jatuh Tempo</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($hasil_transaksi) > 0) : ?>
                                    <?php while ($row = mysqli_fetch_assoc($hasil_transaksi)) : ?>
                                        <tr>
                                            <td class="text-nowrap"><span class="fw-semibold">#<?php echo $row['kode_transaksi']; ?></span></td>
                                            <td class="text-nowrap"><?php echo htmlspecialchars($row['nama_lengkap']); ?></td>
                                            <td style="min-width: 160px;"><?php echo htmlspecialchars($row['judul_kitab']); ?></td>
                                            <td class="text-nowrap"><?php echo date('d M Y', strtotime($row['tanggal_pinjam'])); ?></td>
                                            <td class="text-nowrap"><?php echo date('d M Y', strtotime($row['tanggal_jatuh_tempo'])); ?></td>
                                            <td class="text-nowrap">
                                                <?php if ($row['status'] == 'menunggu') : ?>
                                                    <span class="badge bg-warning text-dark">Menunggu</span>
                                                <?php elseif ($row['status'] == 'dipinjam') : ?>
                                                    <span class="badge bg-primary">Dipinjam</span>
                                                <?php elseif ($row['status'] == 'dikembalikan') : ?>
                                                    <span class="badge bg-success">Dikembalikan</span>
                                                <?php else : ?>
                                                    <span class="badge bg-danger">Terlambat</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="table-actions-nowrap">
                                                <a href="review-transaksi.php?id=<?php echo $row['id_transaksi']; ?>" class="btn btn-sm btn-primary">
                                                    <i class="bi bi-eye"></i> Review
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else : ?>
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-4">Belum ada data transaksi peminjaman.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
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