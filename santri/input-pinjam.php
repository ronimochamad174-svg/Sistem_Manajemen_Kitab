<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'santri') {
    header("Location: ../login.php");
    exit();
}

require '../config.php';

// Ambil kitab yang stoknya masih tersedia
$hasil_kitab = mysqli_query($koneksi, "SELECT * FROM kitab WHERE stok_tersedia > 0 ORDER BY judul_kitab ASC");
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Form Peminjaman Kitab - SiPinjam Kitab</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-7">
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
                    <div class="card-header bg-success text-white">
                        <h4 class="mb-0">Form Pengajuan Peminjaman Kitab</h4>
                    </div>
                    <div class="card-body">
                        <form action="../proses-input.php" method="POST">
                            <div class="mb-3">
                                <label class="form-label">Pilih Kitab</label>
                                <select class="form-select" name="id_kitab" required>
                                    <option value="">-- Pilih Kitab yang Tersedia --</option>
                                    <?php while ($kitab = mysqli_fetch_assoc($hasil_kitab)) : ?>
                                        <option value="<?php echo $kitab['id_kitab']; ?>">
                                            [<?php echo htmlspecialchars($kitab['kode_kitab'] ?? ''); ?>]
                                            <?php echo htmlspecialchars($kitab['judul_kitab'] ?? ''); ?>
                                            (Tersedia: <?php echo $kitab['stok_tersedia']; ?>)
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Jumlah Pinjam</label>
                                <input type="number" class="form-control" name="jumlah_pinjam" min="1" value="1" required>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Tanggal Pinjam</label>
                                    <input type="date" class="form-control" name="tanggal_pinjam" value="<?php echo date('Y-m-d'); ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Tanggal Jatuh Tempo</label>
                                    <input type="date" class="form-control" name="tanggal_jatuh_tempo" value="<?php echo date('Y-m-d', strtotime('+7 days')); ?>" required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Keterangan / Keperluan</label>
                                <textarea class="form-control" name="keterangan" rows="3" placeholder="Contoh: Untuk pengajian sorogan kelas 2"></textarea>
                            </div>

                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-success">Kirim Pengajuan</button>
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