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

// Daftar nama bulan Indonesia
$nama_bulan = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];
$nama_bulan_singkat = [
    1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
    5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
    9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
];

// 3. Filter periode bulanan & jenis laporan (bulan = 0 berarti semua bulan dalam 1 tahun)
$tahun = isset($_GET['tahun']) ? (int) $_GET['tahun'] : (int) date('Y');
if ($tahun < 2000 || $tahun > 2100) {
    $tahun = (int) date('Y');
}

$bulan = isset($_GET['bulan']) ? (int) $_GET['bulan'] : (int) date('n');
if ($bulan < 0 || $bulan > 12) {
    $bulan = (int) date('n');
}

$jenis = (isset($_GET['jenis']) && in_array($_GET['jenis'], ['semua', 'pengembalian']))
    ? $_GET['jenis']
    : 'pengembalian';

// Hitung navigasi kontinu (bulan sebelumnya & bulan berikutnya)
if ($bulan == 0) {
    $prev_bulan = 0;
    $prev_tahun = $tahun - 1;
    $next_bulan = 0;
    $next_tahun = $tahun + 1;
    $label_periode = "Semua Bulan (Januari - Desember $tahun)";
} else {
    $prev_bulan = ($bulan == 1) ? 12 : $bulan - 1;
    $prev_tahun = ($bulan == 1) ? $tahun - 1 : $tahun;
    $next_bulan = ($bulan == 12) ? 1 : $bulan + 1;
    $next_tahun = ($bulan == 12) ? $tahun + 1 : $tahun;
    $label_periode = $nama_bulan[$bulan] . " " . $tahun;
}

// 4. Siapkan data rekap bulanan kontinu (Januari s.d. Desember pada tahun terpilih)
$rekap_bulanan = [];
for ($m = 1; $m <= 12; $m++) {
    $rekap_bulanan[$m] = [
        'total_pinjam'      => 0,
        'menunggu'          => 0,
        'dipinjam'          => 0,
        'terlambat'         => 0,
        'eksemplar_pinjam'  => 0,
        'total_kembali'     => 0,
        'eksemplar_kembali' => 0,
        'tepat_waktu'       => 0,
        'telat_kembali'     => 0
    ];
}

// 4a. Agregasi aktivitas peminjaman per bulan berdasarkan tanggal_pinjam
$q_pinjam_bulanan = "SELECT MONTH(tanggal_pinjam) AS bln,
                            COUNT(*) AS total_pinjam,
                            SUM(CASE WHEN status = 'menunggu' THEN 1 ELSE 0 END) AS menunggu,
                            SUM(CASE WHEN status = 'dipinjam' THEN 1 ELSE 0 END) AS dipinjam,
                            SUM(CASE WHEN status = 'terlambat' THEN 1 ELSE 0 END) AS terlambat,
                            COALESCE(SUM(jumlah_pinjam), 0) AS eksemplar_pinjam
                     FROM transaksi_pinjam
                     WHERE YEAR(tanggal_pinjam) = $tahun
                     GROUP BY MONTH(tanggal_pinjam)";
$res_pinjam_bulanan = mysqli_query($koneksi, $q_pinjam_bulanan);
if ($res_pinjam_bulanan) {
    while ($r = mysqli_fetch_assoc($res_pinjam_bulanan)) {
        $b = (int) $r['bln'];
        if ($b >= 1 && $b <= 12) {
            $rekap_bulanan[$b]['total_pinjam']     = (int) $r['total_pinjam'];
            $rekap_bulanan[$b]['menunggu']         = (int) $r['menunggu'];
            $rekap_bulanan[$b]['dipinjam']         = (int) $r['dipinjam'];
            $rekap_bulanan[$b]['terlambat']        = (int) $r['terlambat'];
            $rekap_bulanan[$b]['eksemplar_pinjam'] = (int) $r['eksemplar_pinjam'];
        }
    }
}

// 4b. Agregasi pengembalian kitab per bulan berdasarkan tanggal_kembali
$q_kembali_bulanan = "SELECT MONTH(COALESCE(tanggal_kembali, tanggal_pinjam)) AS bln,
                             COUNT(*) AS total_kembali,
                             COALESCE(SUM(jumlah_pinjam), 0) AS eksemplar_kembali,
                             SUM(CASE WHEN tanggal_kembali IS NOT NULL AND tanggal_kembali <= tanggal_jatuh_tempo THEN 1 ELSE 0 END) AS tepat_waktu,
                             SUM(CASE WHEN tanggal_kembali IS NOT NULL AND tanggal_kembali > tanggal_jatuh_tempo THEN 1 ELSE 0 END) AS telat_kembali
                      FROM transaksi_pinjam
                      WHERE status = 'dikembalikan'
                        AND YEAR(COALESCE(tanggal_kembali, tanggal_pinjam)) = $tahun
                      GROUP BY MONTH(COALESCE(tanggal_kembali, tanggal_pinjam))";
$res_kembali_bulanan = mysqli_query($koneksi, $q_kembali_bulanan);
if ($res_kembali_bulanan) {
    while ($r = mysqli_fetch_assoc($res_kembali_bulanan)) {
        $b = (int) $r['bln'];
        if ($b >= 1 && $b <= 12) {
            $rekap_bulanan[$b]['total_kembali']     = (int) $r['total_kembali'];
            $rekap_bulanan[$b]['eksemplar_kembali'] = (int) $r['eksemplar_kembali'];
            $rekap_bulanan[$b]['tepat_waktu']       = (int) $r['tepat_waktu'];
            $rekap_bulanan[$b]['telat_kembali']     = (int) $r['telat_kembali'];
        }
    }
}

// 5. Hitung total ringkasan untuk periode aktif (1 bulan terpilih atau seluruh tahun)
$stat_total_pinjam      = 0;
$stat_total_kembali     = 0;
$stat_eksemplar_kembali = 0;
$stat_tepat_waktu       = 0;
$stat_dipinjam_aktif    = 0;
$stat_terlambat         = 0;

if ($bulan == 0) {
    for ($m = 1; $m <= 12; $m++) {
        $stat_total_pinjam      += $rekap_bulanan[$m]['total_pinjam'];
        $stat_total_kembali     += $rekap_bulanan[$m]['total_kembali'];
        $stat_eksemplar_kembali += $rekap_bulanan[$m]['eksemplar_kembali'];
        $stat_tepat_waktu       += $rekap_bulanan[$m]['tepat_waktu'];
        $stat_dipinjam_aktif    += $rekap_bulanan[$m]['dipinjam'];
        $stat_terlambat         += $rekap_bulanan[$m]['terlambat'];
    }
} else {
    $stat_total_pinjam      = $rekap_bulanan[$bulan]['total_pinjam'];
    $stat_total_kembali     = $rekap_bulanan[$bulan]['total_kembali'];
    $stat_eksemplar_kembali = $rekap_bulanan[$bulan]['eksemplar_kembali'];
    $stat_tepat_waktu       = $rekap_bulanan[$bulan]['tepat_waktu'];
    $stat_dipinjam_aktif    = $rekap_bulanan[$bulan]['dipinjam'];
    $stat_terlambat         = $rekap_bulanan[$bulan]['terlambat'];
}

// 6. Query detail daftar pengembalian / transaksi sesuai filter periode & jenis
if ($jenis == 'pengembalian') {
    $where_detail = "WHERE transaksi_pinjam.status = 'dikembalikan'
                     AND YEAR(COALESCE(transaksi_pinjam.tanggal_kembali, transaksi_pinjam.tanggal_pinjam)) = $tahun";
    if ($bulan > 0) {
        $where_detail .= " AND MONTH(COALESCE(transaksi_pinjam.tanggal_kembali, transaksi_pinjam.tanggal_pinjam)) = $bulan";
    }
    $order_detail = "ORDER BY transaksi_pinjam.tanggal_kembali DESC, transaksi_pinjam.id_transaksi DESC";
} else {
    $where_detail = "WHERE YEAR(transaksi_pinjam.tanggal_pinjam) = $tahun";
    if ($bulan > 0) {
        $where_detail .= " AND MONTH(transaksi_pinjam.tanggal_pinjam) = $bulan";
    }
    $order_detail = "ORDER BY transaksi_pinjam.tanggal_pinjam DESC, transaksi_pinjam.id_transaksi DESC";
}

$query_detail = "SELECT transaksi_pinjam.*, users.nama_lengkap, users.kamar_asrama, kitab.judul_kitab, kitab.kode_kitab
                 FROM transaksi_pinjam
                 JOIN users ON transaksi_pinjam.id_user = users.id_user
                 JOIN kitab ON transaksi_pinjam.id_kitab = kitab.id_kitab
                 $where_detail
                 $order_detail";
$hasil_detail = mysqli_query($koneksi, $query_detail);

// Siapkan array data grafik Chart.js (12 bulan kontinu)
$arr_chart_pinjam    = [];
$arr_chart_kembali   = [];
$arr_chart_terlambat = [];
for ($m = 1; $m <= 12; $m++) {
    $arr_chart_pinjam[]    = $rekap_bulanan[$m]['total_pinjam'];
    $arr_chart_kembali[]   = $rekap_bulanan[$m]['total_kembali'];
    $arr_chart_terlambat[] = $rekap_bulanan[$m]['terlambat'];
}

// Daftar pilihan tahun untuk dropdown filter
$tahun_sekarang = (int) date('Y');
$daftar_tahun   = range($tahun_sekarang + 1, $tahun_sekarang - 4);
if (!in_array($tahun, $daftar_tahun)) {
    $daftar_tahun[] = $tahun;
    rsort($daftar_tahun);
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
    <title>Laporan &amp; Rekapitulasi Bulanan - SiPinjam Kitab</title>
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
        .stat-card {
            border: none;
            border-radius: 12px;
            transition: transform 0.2s;
        }
        .stat-card:hover {
            transform: translateY(-2px);
        }
        .row-bulan-aktif {
            background-color: #e8f5ee !important;
            font-weight: 600;
        }
        /* Pengaturan khusus saat dicetak ke PDF */
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background-color: #ffffff;
            }
            main {
                width: 100% !important;
                max-width: 100% !important;
                flex: 0 0 100% !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .card {
                box-shadow: none !important;
                border: 1px solid #dee2e6 !important;
                break-inside: avoid;
            }
        }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar Navigasi (disembunyikan saat cetak PDF) -->
        <nav class="col-md-3 col-lg-2 d-md-block sidebar p-3 no-print">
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
                    <a class="nav-link" href="validasi.php">
                        <i class="bi bi-check2-square me-2"></i> Validasi Pinjam
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="pengembalian.php">
                        <i class="bi bi-arrow-return-left me-2"></i> Pengembalian
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link active" href="laporan.php">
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
                    <h3 class="fw-bold mb-0">Laporan Pengembalian &amp; Peminjaman Kitab</h3>
                    <p class="text-muted mb-0">
                        Periode: <strong><?php echo htmlspecialchars($label_periode); ?></strong>
                        &mdash; Mode: <strong><?php echo ($jenis == 'pengembalian') ? 'Khusus Pengembalian Kitab' : 'Semua Transaksi'; ?></strong>
                    </p>
                </div>
                <div class="d-flex gap-2 mt-2 mt-md-0 no-print">
                    <button type="button" onclick="window.print()" class="btn btn-danger">
                        <i class="bi bi-file-earmark-pdf me-1"></i> Cetak Laporan (PDF)
                    </button>
                </div>
            </div>

            <!-- Notifikasi Flash Message -->
            <?php if (isset($_SESSION['pesan'])) : ?>
                <div class="alert alert-success alert-dismissible fade show no-print" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    <?php echo htmlspecialchars($_SESSION['pesan']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php unset($_SESSION['pesan']); ?>
            <?php endif; ?>

            <?php if (isset($_SESSION['pesan_error'])) : ?>
                <div class="alert alert-danger alert-dismissible fade show no-print" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    <?php echo htmlspecialchars($_SESSION['pesan_error']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php unset($_SESSION['pesan_error']); ?>
            <?php endif; ?>

            <!-- Panel Filter Bulanan Kontinu -->
            <div class="card border-0 shadow-sm rounded-3 mb-4 no-print">
                <div class="card-body bg-white rounded-3">
                    <!-- Navigasi Cepat Bulan Sebelumnya / Bulan Ini / Bulan Berikutnya -->
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 mb-3 border-bottom">
                        <div class="btn-group btn-group-sm" role="group">
                            <a href="laporan.php?bulan=<?php echo $prev_bulan; ?>&tahun=<?php echo $prev_tahun; ?>&jenis=<?php echo $jenis; ?>"
                               class="btn btn-outline-success">
                                <i class="bi bi-chevron-left me-1"></i>
                                <?php echo ($bulan == 0) ? "Tahun $prev_tahun" : $nama_bulan_singkat[$prev_bulan] . " $prev_tahun"; ?>
                            </a>
                            <a href="laporan.php?bulan=<?php echo (int) date('n'); ?>&tahun=<?php echo (int) date('Y'); ?>&jenis=<?php echo $jenis; ?>"
                               class="btn btn-success">
                                <i class="bi bi-calendar-check me-1"></i> Bulan Ini
                            </a>
                            <a href="laporan.php?bulan=<?php echo $next_bulan; ?>&tahun=<?php echo $next_tahun; ?>&jenis=<?php echo $jenis; ?>"
                               class="btn btn-outline-success">
                                <?php echo ($bulan == 0) ? "Tahun $next_tahun" : $nama_bulan_singkat[$next_bulan] . " $next_tahun"; ?>
                                <i class="bi bi-chevron-right ms-1"></i>
                            </a>
                        </div>

                        <!-- Pilih Mode Tampilan Detail -->
                        <div class="btn-group btn-group-sm" role="group">
                            <a href="laporan.php?bulan=<?php echo $bulan; ?>&tahun=<?php echo $tahun; ?>&jenis=pengembalian"
                               class="btn <?php echo ($jenis == 'pengembalian') ? 'btn-success' : 'btn-outline-secondary'; ?>">
                                <i class="bi bi-arrow-return-left me-1"></i> Laporan Pengembalian
                            </a>
                            <a href="laporan.php?bulan=<?php echo $bulan; ?>&tahun=<?php echo $tahun; ?>&jenis=semua"
                               class="btn <?php echo ($jenis == 'semua') ? 'btn-success' : 'btn-outline-secondary'; ?>">
                                <i class="bi bi-journal-text me-1"></i> Semua Transaksi
                            </a>
                        </div>
                    </div>

                    <!-- Form Filter Bulan & Tahun -->
                    <form action="" method="GET" class="row g-3 align-items-end">
                        <input type="hidden" name="jenis" value="<?php echo htmlspecialchars($jenis); ?>">

                        <div class="col-md-5">
                            <label class="form-label fw-semibold small">Pilih Bulan</label>
                            <select class="form-select" name="bulan">
                                <option value="0" <?php if ($bulan == 0) echo 'selected'; ?>>
                                    -- Semua Bulan (Kontinu Jan - Des <?php echo $tahun; ?>) --
                                </option>
                                <?php foreach ($nama_bulan as $num => $nm) : ?>
                                    <option value="<?php echo $num; ?>" <?php if ($bulan == $num) echo 'selected'; ?>>
                                        <?php echo $nm; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Pilih Tahun</label>
                            <select class="form-select" name="tahun">
                                <?php foreach ($daftar_tahun as $thn_opt) : ?>
                                    <option value="<?php echo $thn_opt; ?>" <?php if ($tahun == $thn_opt) echo 'selected'; ?>>
                                        <?php echo $thn_opt; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-3">
                            <button type="submit" class="btn btn-success w-100">
                                <i class="bi bi-funnel me-1"></i> Tampilkan Laporan
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- 4 Kartu Ringkasan Periode Aktif -->
            <div class="row g-3 mb-4">
                <div class="col-sm-6 col-xl-3">
                    <div class="card stat-card shadow-sm bg-white h-100">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted small mb-1 fw-semibold">Kitab Dikembalikan</p>
                                <h2 class="fw-bold mb-0 text-success"><?php echo $stat_total_kembali; ?></h2>
                                <small class="text-muted"><?php echo $stat_eksemplar_kembali; ?> eksemplar kembali</small>
                            </div>
                            <div class="bg-success bg-opacity-10 text-success p-3 rounded-3">
                                <i class="bi bi-check2-all fs-3"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-sm-6 col-xl-3">
                    <div class="card stat-card shadow-sm bg-white h-100">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted small mb-1 fw-semibold">Kembali Tepat Waktu</p>
                                <h2 class="fw-bold mb-0 text-info"><?php echo $stat_tepat_waktu; ?></h2>
                                <small class="text-muted">Dari <?php echo $stat_total_kembali; ?> pengembalian</small>
                            </div>
                            <div class="bg-info bg-opacity-10 text-info p-3 rounded-3">
                                <i class="bi bi-clock-history fs-3"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-sm-6 col-xl-3">
                    <div class="card stat-card shadow-sm bg-white h-100">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted small mb-1 fw-semibold">Total Peminjaman</p>
                                <h2 class="fw-bold mb-0 text-primary"><?php echo $stat_total_pinjam; ?></h2>
                                <small class="text-muted">Aktif dipinjam: <?php echo $stat_dipinjam_aktif; ?></small>
                            </div>
                            <div class="bg-primary bg-opacity-10 text-primary p-3 rounded-3">
                                <i class="bi bi-book fs-3"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-sm-6 col-xl-3">
                    <div class="card stat-card shadow-sm bg-white h-100">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted small mb-1 fw-semibold">Status Terlambat</p>
                                <h2 class="fw-bold mb-0 text-danger"><?php echo $stat_terlambat; ?></h2>
                                <small class="text-muted">Perlu perhatian pengurus</small>
                            </div>
                            <div class="bg-danger bg-opacity-10 text-danger p-3 rounded-3">
                                <i class="bi bi-exclamation-octagon fs-3"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Grafik Tren Kontinu 12 Bulan (Jan - Des) -->
            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-bold">
                        <i class="bi bi-graph-up-arrow me-2 text-success"></i>Grafik Tren Peminjaman &amp; Pengembalian Bulanan (Tahun <?php echo $tahun; ?>)
                    </h6>
                    <span class="badge bg-light text-dark border">Kontinu 12 Bulan</span>
                </div>
                <div class="card-body">
                    <div style="height: 270px;">
                        <canvas id="grafikBulananKontinu"></canvas>
                    </div>
                </div>
            </div>

            <!-- Tabel Rekapitulasi Bulanan Kontinu (Januari s.d. Desember) -->
            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-bold">
                        <i class="bi bi-calendar-range me-2 text-success"></i>Rekapitulasi Bulanan Kontinu Tahun <?php echo $tahun; ?>
                    </h6>
                    <a href="laporan.php?bulan=0&tahun=<?php echo $tahun; ?>&jenis=<?php echo $jenis; ?>"
                       class="btn btn-sm btn-outline-success no-print">
                        Tampilkan Semua Bulan
                    </a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle mb-0 text-center">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-start">Bulan</th>
                                    <th>Total Pinjam</th>
                                    <th>Menunggu</th>
                                    <th>Dipinjam</th>
                                    <th>Dikembalikan</th>
                                    <th>Tepat Waktu</th>
                                    <th>Terlambat</th>
                                    <th>Eksemplar Kembali</th>
                                    <th class="no-print">Detail</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $sum_pinjam = 0; $sum_menunggu = 0; $sum_dipinjam = 0;
                                $sum_kembali = 0; $sum_tepat = 0; $sum_telat = 0; $sum_eks_kembali = 0;

                                for ($m = 1; $m <= 12; $m++) :
                                    $rb = $rekap_bulanan[$m];
                                    $sum_pinjam      += $rb['total_pinjam'];
                                    $sum_menunggu    += $rb['menunggu'];
                                    $sum_dipinjam    += $rb['dipinjam'];
                                    $sum_kembali     += $rb['total_kembali'];
                                    $sum_tepat       += $rb['tepat_waktu'];
                                    $sum_telat       += $rb['terlambat'];
                                    $sum_eks_kembali += $rb['eksemplar_kembali'];
                                    $is_aktif = ($bulan == $m);
                                ?>
                                    <tr class="<?php echo $is_aktif ? 'row-bulan-aktif' : ''; ?>">
                                        <td class="text-start">
                                            <?php echo $nama_bulan[$m] . " " . $tahun; ?>
                                            <?php if ($is_aktif) : ?>
                                                <span class="badge bg-success ms-1">Aktif</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo $rb['total_pinjam']; ?></td>
                                        <td><?php echo $rb['menunggu']; ?></td>
                                        <td><?php echo $rb['dipinjam']; ?></td>
                                        <td class="text-success fw-semibold"><?php echo $rb['total_kembali']; ?></td>
                                        <td><?php echo $rb['tepat_waktu']; ?></td>
                                        <td class="<?php echo ($rb['terlambat'] > 0) ? 'text-danger fw-semibold' : ''; ?>">
                                            <?php echo $rb['terlambat']; ?>
                                        </td>
                                        <td><?php echo $rb['eksemplar_kembali']; ?></td>
                                        <td class="no-print">
                                            <a href="laporan.php?bulan=<?php echo $m; ?>&tahun=<?php echo $tahun; ?>&jenis=<?php echo $jenis; ?>#detail-laporan"
                                               class="btn btn-sm <?php echo $is_aktif ? 'btn-success' : 'btn-outline-secondary'; ?>">
                                                Lihat
                                            </a>
                                        </td>
                                    </tr>
                                <?php endfor; ?>
                            </tbody>
                            <tfoot class="table-light fw-bold">
                                <tr>
                                    <td class="text-start">Total Tahun <?php echo $tahun; ?></td>
                                    <td><?php echo $sum_pinjam; ?></td>
                                    <td><?php echo $sum_menunggu; ?></td>
                                    <td><?php echo $sum_dipinjam; ?></td>
                                    <td class="text-success"><?php echo $sum_kembali; ?></td>
                                    <td><?php echo $sum_tepat; ?></td>
                                    <td class="text-danger"><?php echo $sum_telat; ?></td>
                                    <td><?php echo $sum_eks_kembali; ?></td>
                                    <td class="no-print">-</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Tabel Rincian Laporan Pengembalian / Transaksi -->
            <div class="card border-0 shadow-sm rounded-3" id="detail-laporan">
                <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h6 class="mb-0 fw-bold">
                        <i class="bi bi-table me-2 text-success"></i>
                        <?php echo ($jenis == 'pengembalian') ? 'Rincian Laporan Pengembalian Kitab' : 'Rincian Semua Transaksi Peminjaman & Pengembalian'; ?>
                        &mdash; <?php echo htmlspecialchars($label_periode); ?>
                    </h6>
                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">
                        <?php echo ($hasil_detail) ? mysqli_num_rows($hasil_detail) : 0; ?> data
                    </span>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>No</th>
                                    <th>Kode</th>
                                    <th>Nama Santri</th>
                                    <th>Judul Kitab</th>
                                    <th>Jml</th>
                                    <th>Tgl Pinjam</th>
                                    <th>Jatuh Tempo</th>
                                    <th>Tgl Kembali</th>
                                    <th>Ketepatan / Status</th>
                                    <th>Catatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($hasil_detail && mysqli_num_rows($hasil_detail) > 0) : ?>
                                    <?php $no = 1; while ($row = mysqli_fetch_assoc($hasil_detail)) : ?>
                                        <?php
                                        $ket_waktu = '-';
                                        if ($row['status'] == 'dikembalikan' && !empty($row['tanggal_kembali'])) {
                                            $ts_tempo   = strtotime($row['tanggal_jatuh_tempo']);
                                            $ts_kembali = strtotime($row['tanggal_kembali']);
                                            $selisih    = (int) floor(($ts_kembali - $ts_tempo) / (60 * 60 * 24));
                                            if ($selisih > 0) {
                                                $ket_waktu = '<span class="badge bg-warning text-dark">Kembali Telat ' . $selisih . ' hr</span>';
                                            } else {
                                                $ket_waktu = '<span class="badge bg-success">Tepat Waktu</span>';
                                            }
                                        }
                                        ?>
                                        <tr>
                                            <td><?php echo $no++; ?></td>
                                            <td><strong>#<?php echo $row['kode_transaksi']; ?></strong></td>
                                            <td>
                                                <div><?php echo htmlspecialchars((string) ($row['nama_lengkap'] ?? '')); ?></div>
                                                <small class="text-muted"><?php echo htmlspecialchars((string) ($row['kamar_asrama'] ?: '-')); ?></small>
                                            </td>
                                            <td>
                                                <div><?php echo htmlspecialchars((string) ($row['judul_kitab'] ?? '')); ?></div>
                                                <small class="text-muted"><?php echo htmlspecialchars((string) ($row['kode_kitab'] ?? '')); ?></small>
                                            </td>
                                            <td class="text-center"><?php echo (int) $row['jumlah_pinjam']; ?></td>
                                            <td class="text-nowrap"><?php echo date('d M Y', strtotime($row['tanggal_pinjam'])); ?></td>
                                            <td class="text-nowrap"><?php echo date('d M Y', strtotime($row['tanggal_jatuh_tempo'])); ?></td>
                                            <td class="text-nowrap">
                                                <?php echo !empty($row['tanggal_kembali']) ? date('d M Y', strtotime($row['tanggal_kembali'])) : '-'; ?>
                                            </td>
                                            <td class="text-nowrap">
                                                <?php if ($row['status'] == 'dikembalikan') : ?>
                                                    <?php echo $ket_waktu; ?>
                                                <?php elseif ($row['status'] == 'menunggu') : ?>
                                                    <span class="badge bg-warning text-dark">Menunggu</span>
                                                <?php elseif ($row['status'] == 'dipinjam') : ?>
                                                    <span class="badge bg-primary">Dipinjam</span>
                                                <?php else : ?>
                                                    <span class="badge bg-danger">Terlambat</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <small class="text-muted"><?php echo htmlspecialchars((string) ($row['keterangan'] ?: '-')); ?></small>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else : ?>
                                    <tr>
                                        <td colspan="10" class="text-center text-muted py-4">
                                            Belum ada data <?php echo ($jenis == 'pengembalian') ? 'pengembalian kitab' : 'transaksi'; ?> pada periode <?php echo htmlspecialchars($label_periode); ?>.
                                        </td>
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

<!-- Modal Ganti Foto Profil -->
<div class="modal fade no-print" id="modalGantiFoto" tabindex="-1" aria-hidden="true">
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

<!-- Bootstrap 5 JS & Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    // Preview foto profil sebelum disimpan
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

    // Grafik Tren Peminjaman & Pengembalian Bulanan Kontinu (Jan - Des)
    const ctx = document.getElementById('grafikBulananKontinu');
    new Chart(ctx, {
        data: {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
            datasets: [
                {
                    type: 'bar',
                    label: 'Total Peminjaman',
                    data: [<?php echo implode(', ', $arr_chart_pinjam); ?>],
                    backgroundColor: 'rgba(13, 110, 253, 0.7)',
                    borderRadius: 4
                },
                {
                    type: 'bar',
                    label: 'Sudah Dikembalikan',
                    data: [<?php echo implode(', ', $arr_chart_kembali); ?>],
                    backgroundColor: 'rgba(25, 135, 84, 0.8)',
                    borderRadius: 4
                },
                {
                    type: 'line',
                    label: 'Terlambat',
                    data: [<?php echo implode(', ', $arr_chart_terlambat); ?>],
                    borderColor: 'rgba(220, 53, 69, 0.9)',
                    backgroundColor: 'rgba(220, 53, 69, 0.15)',
                    borderWidth: 2,
                    tension: 0.3,
                    fill: false
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    }
                }
            }
        }
    });
</script>
</body>
</html>