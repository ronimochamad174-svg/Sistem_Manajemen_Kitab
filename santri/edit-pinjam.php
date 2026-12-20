<?php
session_start();
// Cek session dan pastikan hanya 'santri' yang bisa mengakses
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'santri') {
    header("Location: ../login.php");
    exit();
}

require '../config.php';

if (!isset($_GET['id'])) {
    header("Location: dashboard.php");
    exit();
}

$id_user      = $_SESSION['user_id'];
$id_transaksi = $_GET['id'];

// Ambil data transaksi lama milik santri yang masih berstatus 'menunggu'
$query  = "SELECT * FROM transaksi_pinjam WHERE id_transaksi = $id_transaksi AND id_user = $id_user AND status = 'menunggu'";
$result = mysqli_query($koneksi, $query);
$trx    = mysqli_fetch_assoc($result);

if (!$trx) {
    header("Location: dashboard.php");
    exit();
}

// Ambil kitab yang tersedia termasuk kitab yang sedang dipilih saat ini
$id_kitab_lama = $trx['id_kitab'];
$hasil_kitab   = mysqli_query($koneksi, "SELECT * FROM kitab WHERE stok_tersedia > 0 OR id_kitab = $id_kitab_lama ORDER BY judul_kitab ASC");
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Pengajuan Peminjaman - SiPinjam Kitab</title>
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
        <div class="row justify-content-center">
            <div class="col-12 col-md-9 col-lg-7">
                <?php
                if (isset($_SESSION['pesan_error'])) {
                    echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">';
                    echo htmlspecialchars($_SESSION['pesan_error']);
                    echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
                    echo '</div>';
                    unset($_SESSION['pesan_error']);
                }
                ?>
                <div class="card shadow-sm">
                    <div class="card-header bg-warning text-dark">
                        <h4 class="mb-0 fs-5">Edit Pengajuan Peminjaman Kitab</h4>
                    </div>
                    <div class="card-body card-body-responsive">
                        <form action="../proses-edit.php" method="POST">
                            <!-- Input tersembunyi tipe proses dan ID transaksi -->
                            <input type="hidden" name="tipe" value="pinjam">
                            <input type="hidden" name="id_transaksi" value="<?php echo $trx['id_transaksi']; ?>">

                            <div class="mb-3">
                                <label class="form-label">Pilih Kitab</label>
                                <select class="form-select" name="id_kitab" required>
                                    <?php while ($kitab = mysqli_fetch_assoc($hasil_kitab)) : ?>
                                        <option value="<?php echo $kitab['id_kitab']; ?>" <?php if ($trx['id_kitab'] == $kitab['id_kitab']) echo 'selected'; ?>>
                                            [<?php echo htmlspecialchars($kitab['kode_kitab']); ?>]
                                            <?php echo htmlspecialchars($kitab['judul_kitab']); ?>
                                            (Tersedia: <?php echo $kitab['stok_tersedia']; ?>)
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Jumlah Pinjam</label>
                                <input type="number" class="form-control" name="jumlah_pinjam" min="1" required value="<?php echo $trx['jumlah_pinjam']; ?>">
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Tanggal Pinjam</label>
                                    <input type="date" class="form-control" name="tanggal_pinjam" required value="<?php echo htmlspecialchars($trx['tanggal_pinjam']); ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Tanggal Jatuh Tempo</label>
                                    <input type="date" class="form-control" name="tanggal_jatuh_tempo" required value="<?php echo htmlspecialchars($trx['tanggal_jatuh_tempo']); ?>">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Keterangan / Keperluan</label>
                                <textarea class="form-control" name="keterangan" rows="3"><?php echo htmlspecialchars($trx['keterangan'] ?? ''); ?></textarea>
                            </div>

                            <div class="d-flex flex-column flex-sm-row gap-2">
                                <button type="submit" class="btn btn-warning">Simpan Perubahan</button>
                                <a href="dashboard.php" class="btn btn-secondary">Kembali</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>