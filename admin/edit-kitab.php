<?php
// 1. Mulai sesi dan pasang keamanan khusus Admin
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// 2. Panggil file koneksi dari folder utama
require '../config.php';

// 3. Ambil daftar kategori kitab untuk pilihan dropdown
$query_kategori = "SELECT * FROM kategori_kitab ORDER BY nama_kategori ASC";
$hasil_kategori = mysqli_query($koneksi, $query_kategori);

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
    <title>Tambah Data Kitab - SiPinjam Kitab</title>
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
                    <h3 class="fw-bold mb-0 page-header-title">Form Tambah Data Kitab</h3>
                    <p class="text-muted mb-0 page-header-subtitle">Input koleksi kitab baru ke dalam katalog perpustakaan.</p>
                </div>
                <div class="flex-shrink-0">
                    <a href="data-kitab.php" class="btn btn-outline-secondary w-100 w-sm-auto">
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

            <!-- Card Form Input Data Kitab Baru -->
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-success text-white py-3">
                    <h6 class="mb-0 fw-bold"><i class="bi bi-journal-plus me-2"></i>Form Input Data Kitab Baru</h6>
                </div>
                <div class="card-body p-3 p-md-4">
                    <form action="../proses-input.php" method="POST">
                        <!-- Penanda tipe input untuk proses-input.php -->
                        <input type="hidden" name="tipe" value="kitab">

                        <div class="row g-3">
                            <div class="col-12 col-sm-5 col-lg-4">
                                <label for="kode_kitab" class="form-label fw-semibold">Kode Kitab <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="kode_kitab" name="kode_kitab" placeholder="Contoh: KTB-005" required>
                            </div>

                            <div class="col-12 col-sm-7 col-lg-8">
                                <label for="judul_kitab" class="form-label fw-semibold">Judul Kitab <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="judul_kitab" name="judul_kitab" placeholder="Contoh: Fathul Qorib" required>
                            </div>

                            <div class="col-12 col-md-6">
                                <label for="id_kategori" class="form-label fw-semibold">Kategori Kitab <span class="text-danger">*</span></label>
                                <select class="form-select" id="id_kategori" name="id_kategori" required>
                                    <option value="">-- Pilih Kategori --</option>
                                    <?php if ($hasil_kategori) : ?>
                                        <?php while ($kat = mysqli_fetch_assoc($hasil_kategori)) : ?>
                                            <option value="<?php echo $kat['id_kategori']; ?>">
                                                <?php echo htmlspecialchars((string) ($kat['nama_kategori'] ?? '')); ?>
                                            </option>
                                        <?php endwhile; ?>
                                    <?php endif; ?>
                                </select>
                            </div>

                            <div class="col-12 col-md-6">
                                <label for="pengarang" class="form-label fw-semibold">Pengarang / Muallif</label>
                                <input type="text" class="form-control" id="pengarang" name="pengarang" placeholder="Contoh: Syekh Ibnu Qosim Al-Ghazi">
                            </div>

                            <div class="col-12 col-md-6 col-lg-5">
                                <label for="penerbit" class="form-label fw-semibold">Penerbit</label>
                                <input type="text" class="form-control" id="penerbit" name="penerbit" placeholder="Contoh: Darul Kutub Al-Islamiyah">
                            </div>

                            <div class="col-6 col-md-6 col-lg-3">
                                <label for="tahun_terbit" class="form-label fw-semibold">Tahun Terbit</label>
                                <input type="number" class="form-control" id="tahun_terbit" name="tahun_terbit" min="1901" max="<?php echo date('Y'); ?>" placeholder="Contoh: 2020">
                            </div>

                            <div class="col-6 col-sm-6 col-lg-2">
                                <label for="stok_total" class="form-label fw-semibold">Jumlah Stok <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="stok_total" name="stok_total" min="0" value="1" required>
                            </div>

                            <div class="col-12 col-sm-6 col-lg-2">
                                <label for="lokasi_rak" class="form-label fw-semibold">Lokasi Rak</label>
                                <input type="text" class="form-control" id="lokasi_rak" name="lokasi_rak" placeholder="Contoh: Rak A-1">
                            </div>
                        </div>

                        <hr class="my-4">

                        <!-- Tombol Simpan & Batal -->
                        <div class="d-flex flex-column flex-sm-row gap-2">
                            <button type="submit" class="btn btn-success px-4">
                                <i class="bi bi-save me-1"></i> Simpan Data Kitab
                            </button>
                            <a href="data-kitab.php" class="btn btn-secondary px-4">Batal</a>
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