<?php
// 1. Mulai sesi dan pasang "Satpam" keamanan khusus Admin
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// 2. Panggil file koneksi dari folder utama (naik satu level)
require '../config.php';

// 3. Ambil data statistik untuk 4 kartu ringkasan perpustakaan
// Total stok kitab
$q_kitab = mysqli_query($koneksi, "SELECT COALESCE(SUM(stok_total), 0) AS total FROM kitab");
$total_kitab = mysqli_fetch_assoc($q_kitab)['total'];

// Total transaksi menunggu validasi
$q_menunggu = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM transaksi_pinjam WHERE status = 'menunggu'");
$total_menunggu = mysqli_fetch_assoc($q_menunggu)['total'];

// Total kitab sedang dipinjam
$q_dipinjam = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM transaksi_pinjam WHERE status = 'dipinjam'");
$total_dipinjam = mysqli_fetch_assoc($q_dipinjam)['total'];

// Total transaksi terlambat
$q_terlambat = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM transaksi_pinjam WHERE status = 'terlambat'");
$total_terlambat = mysqli_fetch_assoc($q_terlambat)['total'];

// 4. Ambil 10 transaksi terbaru (JOIN tabel transaksi_pinjam, users, dan kitab)
$query_transaksi = "SELECT transaksi_pinjam.*, users.nama_lengkap, kitab.judul_kitab 
                    FROM transaksi_pinjam
                    JOIN users ON transaksi_pinjam.id_user = users.id_user
                    JOIN kitab ON transaksi_pinjam.id_kitab = kitab.id_kitab
                    ORDER BY transaksi_pinjam.created_at DESC
                    LIMIT 10";
$hasil_transaksi = mysqli_query($koneksi, $query_transaksi);
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard Admin - SiPinjam Kitab</title>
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
            transform: translateY(-3px);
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
                    <a class="nav-link active" href="dashboard.php">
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
            <?php
            $src_foto = file_exists('foto-profil.jpeg')
                ? 'foto-profil.jpeg?v=' . filemtime('foto-profil.jpeg')
                : 'https://ui-avatars.com/api/?name=' . urlencode($_SESSION['nama_lengkap']) . '&background=0f5132&color=fff';
            ?>
            <div class="d-flex justify-content-end align-items-center bg-white px-3 py-2 mb-4 rounded-3 shadow-sm border-bottom no-print">
                <div class="dropdown">
                    <a href="#" class="d-flex align-items-center text-decoration-none text-dark" data-bs-toggle="dropdown" aria-expanded="false">
                        <img src="<?php echo $src_foto; ?>" alt="Foto Profil" class="rounded-circle me-3 border" style="width: 42px; height: 42px; object-fit: cover;">
                        <div class="text-start me-3 lh-sm">
                            <div class="fw-bold text-dark" style="font-size: 0.95rem;">
                                <?php echo htmlspecialchars($_SESSION['nama_lengkap']); ?>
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
                    <?php if (isset($_SESSION['pesan_error'])) : ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    <?php echo htmlspecialchars($_SESSION['pesan_error']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php unset($_SESSION['pesan_error']); ?>
            <?php endif; ?>
                    <h3 class="fw-bold mb-0">Dashboard Admin</h3>
                    <p class="text-muted mb-0">Ringkasan perpustakaan &mdash; Selamat datang, <strong><?php echo htmlspecialchars($_SESSION['nama_lengkap']); ?></strong>!</p>
                </div>
                <div>
                    <a href="input-kitab.php" class="btn btn-success">
                        <i class="bi bi-plus-circle me-1"></i> Tambah Kitab Baru
                    </a>
                </div>
            </div>

            <!-- Notifikasi Flash Message (sesuai Modul 5) -->
            <?php if (isset($_SESSION['pesan'])) : ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    <?php echo $_SESSION['pesan']; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php unset($_SESSION['pesan']); ?>
            <?php endif; ?>

            <!-- 4 Kartu Ringkasan Statistik -->
            <div class="row g-3 mb-4">
                <div class="col-sm-6 col-xl-3">
                    <div class="card stat-card shadow-sm bg-white">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted small mb-1 fw-semibold">Total Stok Kitab</p>
                                <h2 class="fw-bold mb-0 text-primary"><?php echo $total_kitab; ?></h2>
                            </div>
                            <div class="bg-primary bg-opacity-10 text-primary p-3 rounded-3">
                                <i class="bi bi-bookshelf fs-3"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-sm-6 col-xl-3">
                    <div class="card stat-card shadow-sm bg-white">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted small mb-1 fw-semibold">Menunggu Validasi</p>
                                <h2 class="fw-bold mb-0 text-warning"><?php echo $total_menunggu; ?></h2>
                            </div>
                            <div class="bg-warning bg-opacity-10 text-warning p-3 rounded-3">
                                <i class="bi bi-hourglass-split fs-3"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-sm-6 col-xl-3">
                    <div class="card stat-card shadow-sm bg-white">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted small mb-1 fw-semibold">Sedang Dipinjam</p>
                                <h2 class="fw-bold mb-0 text-success"><?php echo $total_dipinjam; ?></h2>
                            </div>
                            <div class="bg-success bg-opacity-10 text-success p-3 rounded-3">
                                <i class="bi bi-book fs-3"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-sm-6 col-xl-3">
                    <div class="card stat-card shadow-sm bg-white">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted small mb-1 fw-semibold">Terlambat Kembali</p>
                                <h2 class="fw-bold mb-0 text-danger"><?php echo $total_terlambat; ?></h2>
                            </div>
                            <div class="bg-danger bg-opacity-10 text-danger p-3 rounded-3">
                                <i class="bi bi-exclamation-octagon fs-3"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabel Transaksi Peminjaman Terbaru -->
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-bold"><i class="bi bi-clock-history me-2 text-success"></i>Transaksi Peminjaman Terbaru</h6>
                    <a href="validasi.php" class="btn btn-sm btn-outline-success">Lihat Semua</a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Kode</th>
                                    <th>Nama Santri</th>
                                    <th>Judul Kitab</th>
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
                                            <td><span class="fw-semibold">#<?php echo $row['kode_transaksi']; ?></span></td>
                                            <td><?php echo htmlspecialchars($row['nama_lengkap']); ?></td>
                                            <td><?php echo htmlspecialchars($row['judul_kitab']); ?></td>
                                            <td><?php echo date('d M Y', strtotime($row['tanggal_pinjam'])); ?></td>
                                            <td><?php echo date('d M Y', strtotime($row['tanggal_jatuh_tempo'])); ?></td>
                                            <td>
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
                                            <td>
                                                <a href="review-transaksi.php?id=<?php echo $row['id_transaksi']; ?>" class="btn btn-sm btn-primary">
                                                    <i class="bi bi-eye"></i> Review
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else : ?>
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-4">Belum ada data transaksi peminjaman.</td>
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
                        <div class="form-text" style="font-size: 0.72rem;">Format JPG/PNG/WEBP, maksimal 2 MB.</div>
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