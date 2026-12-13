<?php
session_start();
// Cek session dan pastikan hanya 'santri' yang bisa mengakses
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'santri') {
    header("Location: ../login.php");
    exit();
}

require '../config.php';

$userId = (int) $_SESSION['user_id'];

// Ambil riwayat peminjaman milik santri yang login
$query = "SELECT transaksi_pinjam.*, kitab.judul_kitab, kitab.kode_kitab, kitab.lokasi_rak
          FROM transaksi_pinjam
          JOIN kitab ON transaksi_pinjam.id_kitab = kitab.id_kitab
          WHERE transaksi_pinjam.id_user = $userId
          ORDER BY transaksi_pinjam.created_at DESC";
$hasil_pinjam = mysqli_query($koneksi, $query);

// Ambil daftar kitab yang tersedia untuk katalog santri
$hasil_kitab = mysqli_query($koneksi, "SELECT kitab.*, kategori_kitab.nama_kategori
                                       FROM kitab
                                       JOIN kategori_kitab ON kitab.id_kategori = kategori_kitab.id_kategori
                                       ORDER BY kitab.judul_kitab ASC");
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard Santri - SiPinjam Kitab</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-success shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold" href="dashboard.php">SiPinjam Kitab | Santri</a>
            <div class="collapse navbar-collapse">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link text-warning" href="../logout.php">Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4 mb-5">
        <?php
        if (isset($_SESSION['pesan'])) {
            echo '<div class="alert alert-success alert-dismissible fade show" role="alert">';
            echo htmlspecialchars($_SESSION['pesan']);
            echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
            echo '</div>';
            unset($_SESSION['pesan']);
        }
        ?>

        <h3>Selamat Datang, <?php echo htmlspecialchars($_SESSION['nama_lengkap'] ?? ''); ?>!</h3>
        <p class="text-muted">Ajukan peminjaman kitab pesantren dan pantau status pengembalian Anda di sini.</p>

        <a href="input-pinjam.php" class="btn btn-success mb-3">+ Ajukan Peminjaman Kitab</a>
        <a href="laporan.php" class="btn btn-info mb-3 text-white">Lihat Grafik Laporan</a>

        <!-- Tabel Riwayat Peminjaman Santri -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0">Riwayat Peminjaman Saya</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Judul Kitab</th>
                                <th>Jml</th>
                                <th>Tgl Pinjam</th>
                                <th>Jatuh Tempo</th>
                                <th>Status</th>
                                <th>Catatan Pengurus</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($trx = mysqli_fetch_assoc($hasil_pinjam)) : ?>
                                <tr>
                                    <td>#<?php echo $trx['kode_transaksi']; ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($trx['judul_kitab'] ?? ''); ?></strong><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($trx['kode_kitab'] ?? ''); ?> | <?php echo htmlspecialchars($trx['lokasi_rak'] ?? '-'); ?></small>
                                    </td>
                                    <td><?php echo $trx['jumlah_pinjam']; ?></td>
                                    <td><?php echo date('d M Y', strtotime($trx['tanggal_pinjam'])); ?></td>
                                    <td><?php echo date('d M Y', strtotime($trx['tanggal_jatuh_tempo'])); ?></td>
                                    <td>
                                        <?php if ($trx['status'] == 'menunggu') : ?>
                                            <span class="badge bg-warning text-dark">Menunggu</span>
                                        <?php elseif ($trx['status'] == 'dipinjam') : ?>
                                            <span class="badge bg-primary">Dipinjam</span>
                                        <?php elseif ($trx['status'] == 'dikembalikan') : ?>
                                            <span class="badge bg-success">Dikembalikan</span>
                                        <?php else : ?>
                                            <span class="badge bg-danger">Terlambat</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php
                                        if (!empty($trx['keterangan'])) {
                                            echo '<small class="text-primary fst-italic">"' . htmlspecialchars($trx['keterangan']) . '"</small>';
                                        } else {
                                            echo '-';
                                        }
                                        ?>
                                    </td>
                                    <td>
                                        <?php if ($trx['status'] == 'menunggu') : ?>
                                            <a href="edit-pinjam.php?id=<?php echo $trx['id_transaksi']; ?>" class="btn btn-warning btn-sm">Edit</a>
                                            <a href="../hapus-pinjam.php?id=<?php echo $trx['id_transaksi']; ?>" class="btn btn-danger btn-sm"
                                               onclick="return confirm('Apakah Anda yakin ingin membatalkan pengajuan peminjaman ini?');">Hapus</a>
                                        <?php else : ?>
                                            <span class="text-muted small">Terkunci</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Katalog Kitab Perpustakaan -->
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0">Katalog Kitab Tersedia</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Judul Kitab</th>
                                <th>Kategori</th>
                                <th>Pengarang</th>
                                <th>Lokasi Rak</th>
                                <th>Stok Tersedia</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($k = mysqli_fetch_assoc($hasil_kitab)) : ?>
                                <tr>
                                    <td><code><?php echo htmlspecialchars($k['kode_kitab'] ?? ''); ?></code></td>
                                    <td><?php echo htmlspecialchars($k['judul_kitab'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($k['nama_kategori'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($k['pengarang'] ?? '-'); ?></td>
                                    <td><?php echo htmlspecialchars($k['lokasi_rak'] ?? '-'); ?></td>
                                    <td>
                                        <span class="badge <?php echo ($k['stok_tersedia'] > 0) ? 'bg-success' : 'bg-danger'; ?>">
                                            <?php echo $k['stok_tersedia']; ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>