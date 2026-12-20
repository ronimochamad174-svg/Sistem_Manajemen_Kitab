<?php
session_start();
require '../config.php';

// Cek keamanan
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'santri') {
    header("Location: ../login.php");
    exit();
}

$tgl_awal  = isset($_GET['tgl_awal']) ? mysqli_real_escape_string($koneksi, $_GET['tgl_awal']) : date('Y-m-01');
$tgl_akhir = isset($_GET['tgl_akhir']) ? mysqli_real_escape_string($koneksi, $_GET['tgl_akhir']) : date('Y-m-d');

$id_user = (int) $_SESSION['user_id'];

// QUERY AGREGASI
$query = "SELECT
    SUM(CASE WHEN status = 'menunggu' THEN 1 ELSE 0 END) AS total_menunggu,
    SUM(CASE WHEN status = 'dipinjam' THEN 1 ELSE 0 END) AS total_dipinjam,
    SUM(CASE WHEN status = 'dikembalikan' THEN 1 ELSE 0 END) AS total_dikembalikan,
    SUM(CASE WHEN status = 'terlambat' THEN 1 ELSE 0 END) AS total_terlambat,
    SUM(jumlah_pinjam) AS total_eksemplar
    FROM transaksi_pinjam
    WHERE id_user = $id_user
    AND tanggal_pinjam BETWEEN '$tgl_awal' AND '$tgl_akhir'";

$result = mysqli_query($koneksi, $query);
$data = mysqli_fetch_assoc($result);

$menunggu     = $data['total_menunggu'] ?? 0;
$dipinjam     = $data['total_dipinjam'] ?? 0;
$dikembalikan = $data['total_dikembalikan'] ?? 0;
$terlambat    = $data['total_terlambat'] ?? 0;
$eksemplar    = $data['total_eksemplar'] ?? 0;
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan & Grafik Peminjaman - SiPinjam Kitab</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/responsive.css" rel="stylesheet">
</head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-success mb-4">
        <div class="container">
            <a class="navbar-brand fs-6" href="dashboard.php">&larr; Kembali ke Dashboard</a>
        </div>
    </nav>

    <div class="container mb-5">
        <h3 class="page-header-title">Laporan Rekapitulasi Peminjaman Kitab</h3>
        <p class="page-header-subtitle">Lihat statistik peminjaman kitab kamu dalam rentang waktu tertentu.</p>

        <div class="card mb-4">
            <div class="card-body bg-white">
                <form action="" method="GET" class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label">Dari Tanggal</label>
                        <input type="date" class="form-control" name="tgl_awal" value="<?php echo htmlspecialchars($tgl_awal); ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Sampai Tanggal</label>
                        <input type="date" class="form-control" name="tgl_akhir" value="<?php echo htmlspecialchars($tgl_akhir); ?>" required>
                    </div>
                    <div class="col-md-4">
                        <button type="submit" class="btn btn-primary w-100">Tampilkan Data</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-12 col-lg-8">
                <div class="card shadow-sm h-100">
                    <div class="card-header bg-white fw-semibold">Grafik Status Peminjaman Kitab</div>
                    <div class="card-body card-body-responsive">
                        <div class="chart-wrapper-santri">
                            <canvas id="grafikPinjam"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-lg-4">
                <div class="card shadow-sm h-100">
                    <div class="card-header bg-white fw-semibold">Ringkasan</div>
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item d-flex justify-content-between">
                            Menunggu <span><?php echo $menunggu; ?>x</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            Sedang Dipinjam <span><?php echo $dipinjam; ?>x</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            Sudah Dikembalikan <span><?php echo $dikembalikan; ?>x</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            Terlambat <span><?php echo $terlambat; ?>x</span>
                        </li>
                        <li class="list-group-item bg-info bg-opacity-10 fw-bold">
                            Total Kitab Dipinjam <br>
                            <span class="fs-5"><?php echo $eksemplar; ?> Eksemplar</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const ctx = document.getElementById('grafikPinjam');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: ['Menunggu', 'Dipinjam', 'Dikembalikan', 'Terlambat'],
                datasets: [{
                    label: 'Jumlah Transaksi',
                    data: [
                        <?php echo $menunggu; ?>,
                        <?php echo $dipinjam; ?>,
                        <?php echo $dikembalikan; ?>,
                        <?php echo $terlambat; ?>
                    ],
                    borderWidth: 1,
                    backgroundColor: [
                        'rgba(255, 206, 86, 0.6)',
                        'rgba(54, 162, 235, 0.6)',
                        'rgba(75, 192, 192, 0.6)',
                        'rgba(255, 99, 132, 0.6)'
                    ]
                }]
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