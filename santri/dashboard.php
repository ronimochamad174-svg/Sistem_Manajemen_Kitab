<?php
session_start();
// Cek session dan pastikan hanya 'santri' yang bisa mengakses
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'santri') {
    header("Location: ../login.php");
    exit();
}

require '../config.php';

$userId = $_SESSION['user_id'];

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

// Cek apakah santri sudah memiliki foto profil
$file_foto   = "foto-profil-" . $userId . ".jpeg";
$foto_profil = file_exists($file_foto)
    ? $file_foto . "?v=" . filemtime($file_foto)
    : "https://ui-avatars.com/api/?name=" . urlencode($_SESSION['nama_lengkap']) . "&background=198754&color=fff";
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard Santri - SiPinjam Kitab</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/responsive.css" rel="stylesheet">
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-success shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold" href="dashboard.php">SiPinjam Kitab | Santri</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSantri" aria-controls="navbarSantri" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarSantri">
                <ul class="navbar-nav ms-auto align-items-start align-items-lg-center mt-2 mt-lg-0">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center text-white" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <img src="<?php echo $foto_profil; ?>" alt="Foto Profil" class="rounded-circle me-2 border border-light" width="32" height="32" style="object-fit: cover;">
                            <span class="text-truncate"><?php echo htmlspecialchars($_SESSION['nama_lengkap']); ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-lg-end">
                            <li><a class="dropdown-item" href="profil.php">Profil &amp; Ganti Foto</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item text-danger" href="../logout.php" onclick="return confirm('Apakah Anda yakin ingin keluar?');">
                                    Logout
                                </a>
                            </li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4 mb-5">
        <?php
        // Cek apakah ada pesan notifikasi sukses di session
        if (isset($_SESSION['pesan'])) {
            echo '<div class="alert alert-success alert-dismissible fade show" role="alert">';
            echo htmlspecialchars($_SESSION['pesan']);
            echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
            echo '</div>';
            unset($_SESSION['pesan']);
        }

        // Cek apakah ada pesan notifikasi error di session
        if (isset($_SESSION['pesan_error'])) {
            echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">';
            echo htmlspecialchars($_SESSION['pesan_error']);
            echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
            echo '</div>';
            unset($_SESSION['pesan_error']);
        }
        ?>

        <h3 class="page-header-title">Selamat Datang, <?php echo htmlspecialchars($_SESSION['nama_lengkap']); ?>!</h3>
        <p class="text-muted page-header-subtitle">Ajukan peminjaman kitab pesantren dan pantau status pengembalian Anda di sini.</p>

        <div class="d-grid d-sm-flex flex-sm-wrap gap-2 mb-4">
            <a href="input-pinjam.php" class="btn btn-success">+ Ajukan Peminjaman Kitab</a>
            <a href="laporan.php" class="btn btn-info text-white">Lihat Grafik Laporan</a>
            <a href="profil.php" class="btn btn-outline-secondary">Profil Saya</a>
        </div>

        <!-- Tabel Riwayat Peminjaman Santri -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0">Riwayat Peminjaman Saya</h5>
            </div>
            <div class="card-body card-body-responsive">
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle table-mobile-compact mb-0">
                        <thead>
                            <tr class="text-nowrap">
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
                                    <td class="text-nowrap">#<?php echo $trx['kode_transaksi']; ?></td>
                                    <td style="min-width: 170px;">
                                        <strong><?php echo htmlspecialchars($trx['judul_kitab']); ?></strong><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($trx['kode_kitab']); ?> | <?php echo htmlspecialchars($trx['lokasi_rak'] ?? '-'); ?></small>
                                    </td>
                                    <td class="text-center text-nowrap"><?php echo $trx['jumlah_pinjam']; ?></td>
                                    <td class="text-nowrap"><?php echo date('d M Y', strtotime($trx['tanggal_pinjam'])); ?></td>
                                    <td class="text-nowrap"><?php echo date('d M Y', strtotime($trx['tanggal_jatuh_tempo'])); ?></td>
                                    <td class="text-nowrap">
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
                                    <td style="min-width: 150px;">
                                        <?php
                                        if (!empty($trx['keterangan'])) {
                                            echo '<small class="text-primary fst-italic">"' . htmlspecialchars($trx['keterangan']) . '"</small>';
                                        } else {
                                            echo '-';
                                        }
                                        ?>
                                    </td>
                                    <td class="table-actions-nowrap">
                                        <?php if ($trx['status'] == 'menunggu') : ?>
                                            <a href="edit-pinjam.php?id=<?php echo $trx['id_transaksi']; ?>" class="btn btn-warning btn-sm">Edit</a>
                                            <a href="../proses-hapus.php?tipe=pinjam&id=<?php echo $trx['id_transaksi']; ?>" class="btn btn-danger btn-sm"
                                               onclick="return confirm('Apakah Anda yakin ingin membatalkan pengajuan peminjaman ini?');">Hapus</a>
                                        <?php elseif ($trx['status'] == 'dipinjam' || $trx['status'] == 'terlambat') : ?>
                                            <?php if (strpos($trx['keterangan'] ?? '', '[Ajukan Pengembalian]') !== false) : ?>
                                                <span class="badge bg-info text-dark">Menunggu Konfirmasi Kembali</span>
                                            <?php else : ?>
                                                <form action="../proses-edit.php" method="POST" class="d-inline" onsubmit="return confirm('Ajukan pengembalian kitab ini ke pengurus?');">
                                                    <input type="hidden" name="tipe" value="ajukan_kembali">
                                                    <input type="hidden" name="id_transaksi" value="<?php echo $trx['id_transaksi']; ?>">
                                                    <button type="submit" class="btn btn-success btn-sm">Ajukan Pengembalian</button>
                                                </form>
                                            <?php endif; ?>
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
            <div class="card-body card-body-responsive">
                <div class="table-responsive">
                    <table class="table table-hover align-middle table-mobile-compact mb-0">
                        <thead>
                            <tr class="text-nowrap">
                                <th>Kode</th>
                                <th>Judul Kitab</th>
                                <th>Kategori</th>
                                <th>Pengarang</th>
                                <th>Lokasi Rak</th>
                                <th>Stok Tersedia</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($k = mysqli_fetch_assoc($hasil_kitab)) : ?>
                                <tr>
                                    <td class="text-nowrap"><code><?php echo htmlspecialchars($k['kode_kitab']); ?></code></td>
                                    <td style="min-width: 160px;"><?php echo htmlspecialchars($k['judul_kitab']); ?></td>
                                    <td class="text-nowrap"><?php echo htmlspecialchars($k['nama_kategori']); ?></td>
                                    <td style="min-width: 140px;"><?php echo htmlspecialchars($k['pengarang'] ?? '-'); ?></td>
                                    <td class="text-nowrap"><?php echo htmlspecialchars($k['lokasi_rak'] ?? '-'); ?></td>
                                    <td class="text-center text-nowrap">
                                        <span class="badge <?php echo ($k['stok_tersedia'] > 0) ? 'bg-success' : 'bg-danger'; ?>">
                                            <?php echo $k['stok_tersedia']; ?>
                                        </span>
                                    </td>
                                    <td class="table-actions-nowrap">
                                        <?php if ($k['stok_tersedia'] > 0) : ?>
                                            <a href="input-pinjam.php?id_kitab=<?php echo $k['id_kitab']; ?>" class="btn btn-success btn-sm">Pinjam</a>
                                        <?php else : ?>
                                            <button class="btn btn-secondary btn-sm" disabled>Habis</button>
                                        <?php endif; ?>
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