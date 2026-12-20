<?php
// 1. Mulai sesi dan pasang "Satpam" keamanan khusus Admin
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// 2. Panggil file koneksi dari folder utama
require '../config.php';

// 3. Tangkap filter status dari URL (opsional)
$filter_status = isset($_GET['status']) ? mysqli_real_escape_string($koneksi, $_GET['status']) : 'semua';

// 4. Susun query JOIN tabel transaksi_pinjam, users, dan kitab
$query = "SELECT transaksi_pinjam.*, users.nama_lengkap, users.kamar_asrama, kitab.judul_kitab, kitab.kode_kitab
          FROM transaksi_pinjam
          JOIN users ON transaksi_pinjam.id_user = users.id_user
          JOIN kitab ON transaksi_pinjam.id_kitab = kitab.id_kitab";

// Tambahkan kondisi WHERE jika filter status dipilih
if ($filter_status != 'semua' && in_array($filter_status, ['menunggu', 'dipinjam', 'terlambat', 'dikembalikan'])) {
    $query .= " WHERE transaksi_pinjam.status = '$filter_status'";
}

$query .= " ORDER BY FIELD(transaksi_pinjam.status, 'menunggu', 'terlambat', 'dipinjam', 'dikembalikan'), transaksi_pinjam.created_at DESC";
$hasil_transaksi = mysqli_query($koneksi, $query);
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Validasi Peminjaman - SiPinjam Kitab</title>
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
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2 pb-3 mb-4 border-bottom">
                <div>
                    <h3 class="fw-bold mb-0 page-header-title">Validasi Peminjaman & Pengembalian</h3>
                    <p class="text-muted mb-0 page-header-subtitle">Periksa dan setujui pengajuan peminjaman kitab dari santri.</p>
                </div>
            </div>

            <!-- Notifikasi Flash Message -->
            <?php if (isset($_SESSION['pesan'])) : ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    <?php echo $_SESSION['pesan']; ?>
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

            <!-- Tombol Filter Status -->
            <div class="mb-3 d-flex flex-wrap gap-2">
                <a href="validasi.php?status=semua" class="btn btn-sm <?php echo ($filter_status == 'semua') ? 'btn-success' : 'btn-outline-secondary'; ?>">Semua</a>
                <a href="validasi.php?status=menunggu" class="btn btn-sm <?php echo ($filter_status == 'menunggu') ? 'btn-warning text-dark fw-semibold' : 'btn-outline-warning text-dark'; ?>">Menunggu</a>
                <a href="validasi.php?status=dipinjam" class="btn btn-sm <?php echo ($filter_status == 'dipinjam') ? 'btn-primary' : 'btn-outline-primary'; ?>">Dipinjam</a>
                <a href="validasi.php?status=terlambat" class="btn btn-sm <?php echo ($filter_status == 'terlambat') ? 'btn-danger' : 'btn-outline-danger'; ?>">Terlambat</a>
                <a href="validasi.php?status=dikembalikan" class="btn btn-sm <?php echo ($filter_status == 'dikembalikan') ? 'btn-success' : 'btn-outline-success'; ?>">Dikembalikan</a>
            </div>

            <!-- Tabel Daftar Transaksi -->
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body card-body-responsive">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle table-mobile-compact mb-0">
                            <thead class="table-light">
                                <tr class="text-nowrap">
                                    <th>Kode</th>
                                    <th>Nama Santri</th>
                                    <th>Kitab Dipinjam</th>
                                    <th>Jml</th>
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
                                            <td class="text-nowrap">
                                                <div class="fw-semibold"><?php echo htmlspecialchars($row['nama_lengkap']); ?></div>
                                                <small class="text-muted"><?php echo htmlspecialchars($row['kamar_asrama'] ?: '-'); ?></small>
                                            </td>
                                            <td style="min-width: 160px;">
                                                <div><?php echo htmlspecialchars($row['judul_kitab']); ?></div>
                                                <small class="text-muted"><?php echo htmlspecialchars($row['kode_kitab']); ?></small>
                                            </td>
                                            <td class="text-center text-nowrap"><?php echo $row['jumlah_pinjam']; ?></td>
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
                                                <a href="review-transaksi.php?id=<?php echo $row['id_transaksi']; ?>" class="btn btn-primary btn-sm">
                                                    <i class="bi bi-check2-circle me-1"></i> Review / Validasi
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else : ?>
                                    <tr>
                                        <td colspan="8" class="text-center text-muted py-4">Tidak ada data transaksi pada kategori ini.</td>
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