<?php
// 1. Mulai sesi dan pasang keamanan khusus Admin
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// 2. Panggil file koneksi dari folder utama
require '../config.php';

date_default_timezone_set('Asia/Jakarta');
$hari_ini = date('Y-m-d');

// 3. Ambil statistik ringkas pengembalian (3 kartu atas)
$q_aktif = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM transaksi_pinjam WHERE status = 'dipinjam'");
$total_aktif = $q_aktif ? (int) (mysqli_fetch_assoc($q_aktif)['total'] ?? 0) : 0;

$q_telat = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM transaksi_pinjam WHERE status = 'terlambat' OR (status = 'dipinjam' AND tanggal_jatuh_tempo < '$hari_ini')");
$total_telat = $q_telat ? (int) (mysqli_fetch_assoc($q_telat)['total'] ?? 0) : 0;

$q_kembali_hari_ini = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM transaksi_pinjam WHERE status = 'dikembalikan' AND tanggal_kembali = '$hari_ini'");
$total_kembali_hari_ini = $q_kembali_hari_ini ? (int) (mysqli_fetch_assoc($q_kembali_hari_ini)['total'] ?? 0) : 0;

// 4. Filter pencarian opsional (kode transaksi, nama santri, atau judul kitab)
$cari = isset($_GET['cari']) ? trim($_GET['cari']) : '';
$where_cari = '';
if ($cari !== '') {
    $cari_esc = mysqli_real_escape_string($koneksi, $cari);
    $where_cari = " AND (transaksi_pinjam.kode_transaksi LIKE '%$cari_esc%'
                    OR users.nama_lengkap LIKE '%$cari_esc%'
                    OR kitab.judul_kitab LIKE '%$cari_esc%'
                    OR kitab.kode_kitab LIKE '%$cari_esc%')";
}

// 5. Ambil daftar transaksi yang sedang dipinjam atau terlambat
$query_aktif = "SELECT transaksi_pinjam.*, users.nama_lengkap, users.kamar_asrama, kitab.judul_kitab, kitab.kode_kitab
                FROM transaksi_pinjam
                JOIN users ON transaksi_pinjam.id_user = users.id_user
                JOIN kitab ON transaksi_pinjam.id_kitab = kitab.id_kitab
                WHERE transaksi_pinjam.status IN ('dipinjam', 'terlambat') $where_cari
                ORDER BY transaksi_pinjam.tanggal_jatuh_tempo ASC";
$hasil_pinjam = mysqli_query($koneksi, $query_aktif);

// 6. Ambil 10 riwayat kitab yang sudah dikembalikan terbaru
$query_riwayat = "SELECT transaksi_pinjam.*, users.nama_lengkap, kitab.judul_kitab, kitab.kode_kitab
                  FROM transaksi_pinjam
                  JOIN users ON transaksi_pinjam.id_user = users.id_user
                  JOIN kitab ON transaksi_pinjam.id_kitab = kitab.id_kitab
                  WHERE transaksi_pinjam.status = 'dikembalikan'
                  ORDER BY transaksi_pinjam.tanggal_kembali DESC, transaksi_pinjam.id_transaksi DESC
                  LIMIT 10";
$hasil_riwayat = mysqli_query($koneksi, $query_riwayat);

// Foto profil dengan cache-busting agar perubahan foto langsung terlihat
$src_foto = file_exists('foto-profil.jpeg')
    ? 'foto-profil.jpeg?v=' . filemtime('foto-profil.jpeg')
    : 'https://ui-avatars.com/api/?name=' . urlencode($_SESSION['nama_lengkap'] ?? 'Admin') . '&background=0f5132&color=fff';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pengembalian Kitab - SiPinjam Kitab</title>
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
                    <h3 class="fw-bold mb-0 page-header-title">Pengembalian Kitab</h3>
                    <p class="text-muted mb-0 page-header-subtitle">Konfirmasi pengembalian kitab yang sedang dipinjam oleh santri dan pantau keterlambatan.</p>
                </div>
                <div class="flex-shrink-0">
                    <span class="badge bg-white text-dark border px-3 py-2 shadow-sm fw-normal">
                        <i class="bi bi-calendar3 me-1 text-success"></i> <?php echo date('d M Y', strtotime($hari_ini)); ?>
                    </span>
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

            <!-- 3 Kartu Ringkasan Pengembalian -->
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="card stat-card shadow-sm bg-white">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted small mb-1 fw-semibold">Sedang Dipinjam</p>
                                <h2 class="fw-bold mb-0 text-primary"><?php echo $total_aktif; ?></h2>
                            </div>
                            <div class="bg-primary bg-opacity-10 text-primary p-3 rounded-3">
                                <i class="bi bi-book fs-3"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card stat-card shadow-sm bg-white">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted small mb-1 fw-semibold">Melewati Jatuh Tempo</p>
                                <h2 class="fw-bold mb-0 text-danger"><?php echo $total_telat; ?></h2>
                            </div>
                            <div class="bg-danger bg-opacity-10 text-danger p-3 rounded-3">
                                <i class="bi bi-alarm fs-3"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card stat-card shadow-sm bg-white">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted small mb-1 fw-semibold">Kembali Hari Ini</p>
                                <h2 class="fw-bold mb-0 text-success"><?php echo $total_kembali_hari_ini; ?></h2>
                            </div>
                            <div class="bg-success bg-opacity-10 text-success p-3 rounded-3">
                                <i class="bi bi-check2-all fs-3"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabel Daftar Kitab Belum Kembali -->
            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h6 class="mb-0 fw-bold">
                        <i class="bi bi-list-check me-2 text-success"></i>Daftar Peminjaman Aktif (Belum Kembali)
                    </h6>
                    <form action="" method="GET" class="d-flex gap-2 search-form-responsive">
                        <input type="text" name="cari" class="form-control form-control-sm" placeholder="Cari kode / santri / kitab..." value="<?php echo htmlspecialchars($cari); ?>">
                        <button type="submit" class="btn btn-sm btn-success flex-shrink-0">
                            <i class="bi bi-search"></i>
                        </button>
                        <?php if ($cari !== '') : ?>
                            <a href="pengembalian.php" class="btn btn-sm btn-outline-secondary flex-shrink-0">Reset</a>
                        <?php endif; ?>
                    </form>
                </div>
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
                                    <th>Keterangan Waktu</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($hasil_pinjam && mysqli_num_rows($hasil_pinjam) > 0) : ?>
                                    <?php while ($row = mysqli_fetch_assoc($hasil_pinjam)) : ?>
                                        <?php
                                        $jatuh_tempo  = strtotime($row['tanggal_jatuh_tempo']);
                                        $sekarang     = strtotime($hari_ini);
                                        $selisih_hari = (int) floor(($sekarang - $jatuh_tempo) / (60 * 60 * 24));
                                        ?>
                                        <tr>
                                            <td class="text-nowrap"><span class="fw-semibold">#<?php echo $row['kode_transaksi']; ?></span></td>
                                            <td class="text-nowrap">
                                                <div class="fw-semibold"><?php echo htmlspecialchars($row['nama_lengkap'] ?? ''); ?></div>
                                                <small class="text-muted"><?php echo htmlspecialchars($row['kamar_asrama'] ?: '-'); ?></small>
                                            </td>
                                            <td style="min-width: 160px;">
                                                <div><?php echo htmlspecialchars($row['judul_kitab'] ?? ''); ?></div>
                                                <small class="text-muted"><?php echo htmlspecialchars($row['kode_kitab'] ?? ''); ?></small>
                                            </td>
                                            <td class="text-center text-nowrap"><?php echo (int) $row['jumlah_pinjam']; ?></td>
                                            <td class="text-nowrap"><?php echo date('d M Y', strtotime($row['tanggal_pinjam'])); ?></td>
                                            <td class="text-nowrap"><?php echo date('d M Y', $jatuh_tempo); ?></td>
                                            <td class="text-nowrap">
                                                <?php if ($selisih_hari > 0 || $row['status'] == 'terlambat') : ?>
                                                    <span class="badge bg-danger">
                                                        Terlambat <?php echo max(1, $selisih_hari); ?> hari
                                                    </span>
                                                <?php elseif ($selisih_hari == 0) : ?>
                                                    <span class="badge bg-warning text-dark">Jatuh Tempo Hari Ini</span>
                                                <?php else : ?>
                                                    <span class="badge bg-success">Sisa <?php echo abs($selisih_hari); ?> hari</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="table-actions-nowrap">
                                                <!-- Form tombol cepat untuk menerima pengembalian -->
                                                <form action="proses-review.php" method="POST" class="d-inline" onsubmit="return confirm('Konfirmasi kitab sudah dikembalikan dengan baik?');">
                                                    <input type="hidden" name="id_transaksi" value="<?php echo $row['id_transaksi']; ?>">
                                                    <input type="hidden" name="status" value="dikembalikan">
                                                    <input type="hidden" name="tanggal_kembali" value="<?php echo $hari_ini; ?>">
                                                    <input type="hidden" name="keterangan" value="Dikembalikan melalui menu Pengembalian">
                                                    <input type="hidden" name="redirect" value="pengembalian.php">
                                                    <button type="submit" class="btn btn-success btn-sm">
                                                        <i class="bi bi-check-lg me-1"></i> Kembalikan
                                                    </button>
                                                </form>
                                                <a href="review-transaksi.php?id=<?php echo $row['id_transaksi']; ?>" class="btn btn-outline-secondary btn-sm">
                                                    Detail
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else : ?>
                                    <tr>
                                        <td colspan="8" class="text-center text-muted py-4">
                                            <?php echo ($cari !== '') ? 'Data peminjaman tidak ditemukan untuk pencarian tersebut.' : 'Tidak ada kitab yang sedang dipinjam saat ini.'; ?>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Tabel Riwayat Pengembalian Terbaru -->
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h6 class="mb-0 fw-bold">
                        <i class="bi bi-clock-history me-2 text-primary"></i>Riwayat Pengembalian Terbaru
                    </h6>
                    <a href="laporan.php" class="btn btn-sm btn-outline-success">Lihat Laporan Lengkap</a>
                </div>
                <div class="card-body card-body-responsive">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle table-mobile-compact mb-0">
                            <thead class="table-light">
                                <tr class="text-nowrap">
                                    <th>Kode</th>
                                    <th>Nama Santri</th>
                                    <th>Judul Kitab</th>
                                    <th>Jml</th>
                                    <th>Tgl Pinjam</th>
                                    <th>Tgl Kembali</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($hasil_riwayat && mysqli_num_rows($hasil_riwayat) > 0) : ?>
                                    <?php while ($riw = mysqli_fetch_assoc($hasil_riwayat)) : ?>
                                        <tr>
                                            <td class="text-nowrap"><span class="fw-semibold">#<?php echo $riw['kode_transaksi']; ?></span></td>
                                            <td class="text-nowrap"><?php echo htmlspecialchars($riw['nama_lengkap'] ?? ''); ?></td>
                                            <td style="min-width: 160px;">
                                                <?php echo htmlspecialchars($riw['judul_kitab'] ?? ''); ?>
                                                <small class="text-muted d-block"><?php echo htmlspecialchars($riw['kode_kitab'] ?? ''); ?></small>
                                            </td>
                                            <td class="text-center text-nowrap"><?php echo (int) $riw['jumlah_pinjam']; ?></td>
                                            <td class="text-nowrap"><?php echo date('d M Y', strtotime($riw['tanggal_pinjam'])); ?></td>
                                            <td class="text-nowrap"><?php echo !empty($riw['tanggal_kembali']) ? date('d M Y', strtotime($riw['tanggal_kembali'])) : '-'; ?></td>
                                            <td class="text-nowrap"><span class="badge bg-success">Dikembalikan</span></td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else : ?>
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-4">Belum ada riwayat pengembalian kitab.</td>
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