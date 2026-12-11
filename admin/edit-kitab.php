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
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar Navigasi -->
        <nav class="col-md-3 col-lg-2 d-md-block sidebar p-3">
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
                    <a class="nav-link active" href="data-kitab.php">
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
                    <a class="nav-link" href="laporan.php">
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
                    <h3 class="fw-bold mb-0">Form Tambah Data Kitab</h3>
                    <p class="text-muted mb-0">Input koleksi kitab baru ke dalam katalog perpustakaan.</p>
                </div>
                <div class="mt-2 mt-md-0">
                    <a href="data-kitab.php" class="btn btn-outline-secondary">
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
                <div class="card-body p-4">
                    <form action="../proses-input.php" method="POST">
                        <!-- Penanda tipe input untuk proses-input.php -->
                        <input type="hidden" name="tipe" value="kitab">

                        <div class="row g-3">
                            <div class="col-md-4">
                                <label for="kode_kitab" class="form-label fw-semibold">Kode Kitab <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="kode_kitab" name="kode_kitab" placeholder="Contoh: KTB-005" required>
                            </div>

                            <div class="col-md-8">
                                <label for="judul_kitab" class="form-label fw-semibold">Judul Kitab <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="judul_kitab" name="judul_kitab" placeholder="Contoh: Fathul Qorib" required>
                            </div>

                            <div class="col-md-6">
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

                            <div class="col-md-6">
                                <label for="pengarang" class="form-label fw-semibold">Pengarang / Muallif</label>
                                <input type="text" class="form-control" id="pengarang" name="pengarang" placeholder="Contoh: Syekh Ibnu Qosim Al-Ghazi">
                            </div>

                            <div class="col-md-5">
                                <label for="penerbit" class="form-label fw-semibold">Penerbit</label>
                                <input type="text" class="form-control" id="penerbit" name="penerbit" placeholder="Contoh: Darul Kutub Al-Islamiyah">
                            </div>

                            <div class="col-md-3">
                                <label for="tahun_terbit" class="form-label fw-semibold">Tahun Terbit</label>
                                <input type="number" class="form-control" id="tahun_terbit" name="tahun_terbit" min="1901" max="<?php echo date('Y'); ?>" placeholder="Contoh: 2020">
                            </div>

                            <div class="col-md-2">
                                <label for="stok_total" class="form-label fw-semibold">Jumlah Stok <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="stok_total" name="stok_total" min="0" value="1" required>
                            </div>

                            <div class="col-md-2">
                                <label for="lokasi_rak" class="form-label fw-semibold">Lokasi Rak</label>
                                <input type="text" class="form-control" id="lokasi_rak" name="lokasi_rak" placeholder="Contoh: Rak A-1">
                            </div>
                        </div>

                        <hr class="my-4">

                        <!-- Tombol Simpan & Batal -->
                        <div class="d-flex gap-2">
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

<!-- Modal Ganti Foto Profil -->
<div class="modal fade" id="modalGantiFoto" tabindex="-1" aria-hidden="true">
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

<script>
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
</script>

<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>