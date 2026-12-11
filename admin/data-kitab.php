<?php
// 1. Mulai sesi dan pasang "Satpam" keamanan khusus Admin
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// 2. Panggil file koneksi dari folder utama
require '../config.php';

// 3. Ambil data kitab digabung dengan kategori_kitab (SQL JOIN sesuai Modul 6)
$query_kitab = "SELECT kitab.*, kategori_kitab.nama_kategori 
                FROM kitab 
                JOIN kategori_kitab ON kitab.id_kategori = kategori_kitab.id_kategori 
                ORDER BY kitab.id_kitab DESC";
$hasil_kitab = mysqli_query($koneksi, $query_kitab);

// 4. Ambil data santri dari tabel users
$query_santri = "SELECT * FROM users WHERE role = 'santri' ORDER BY nama_lengkap ASC";
$hasil_santri = mysqli_query($koneksi, $query_santri);
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manajemen Data Kitab & Santri - SiPinjam Kitab</title>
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
                    <h3 class="fw-bold mb-0">Manajemen Data Kitab & Santri</h3>
                    <p class="text-muted mb-0">Kelola koleksi kitab perpustakaan dan pantau daftar santri terdaftar.</p>
                </div>
                <div>
                    <a href="input-kitab.php" class="btn btn-success">
                        <i class="bi bi-plus-circle me-1"></i> Tambah Data Kitab
                    </a>
                </div>
            </div>

            <!-- Notifikasi Flash Message -->
            <?php if (isset($_SESSION['pesan'])) : ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    <?php echo $_SESSION['pesan']; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php unset($_SESSION['pesan']); ?>
            <?php endif; ?>

            <!-- Tab Navigasi Kitab & Santri -->
            <ul class="nav nav-tabs mb-3" id="dataTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active fw-semibold text-success" id="kitab-tab" data-bs-toggle="tab" data-bs-target="#tab-kitab" type="button" role="tab">
                        <i class="bi bi-book me-1"></i> Data Kitab
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-semibold text-success" id="santri-tab" data-bs-toggle="tab" data-bs-target="#tab-santri" type="button" role="tab">
                        <i class="bi bi-people me-1"></i> Data Santri
                    </button>
                </li>
            </ul>

            <div class="tab-content" id="dataTabContent">
                <!-- Tab 1: Tabel Data Kitab -->
                <div class="tab-pane fade show active" id="tab-kitab" role="tabpanel">
                    <div class="card border-0 shadow-sm rounded-3">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Kode</th>
                                            <th>Judul Kitab</th>
                                            <th>Kategori</th>
                                            <th>Pengarang / Penerbit</th>
                                            <th>Stok (Tersedia/Total)</th>
                                            <th>Lokasi Rak</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (mysqli_num_rows($hasil_kitab) > 0) : ?>
                                            <?php while ($kitab = mysqli_fetch_assoc($hasil_kitab)) : ?>
                                                <tr>
                                                    <td><span class="badge bg-secondary"><?php echo htmlspecialchars($kitab['kode_kitab']); ?></span></td>
                                                    <td class="fw-semibold"><?php echo htmlspecialchars($kitab['judul_kitab']); ?></td>
                                                    <td><?php echo htmlspecialchars($kitab['nama_kategori']); ?></td>
                                                    <td>
                                                        <?php echo htmlspecialchars($kitab['pengarang'] ?: '-'); ?>
                                                        <br><small class="text-muted"><?php echo htmlspecialchars($kitab['penerbit'] ?: '-'); ?> (<?php echo $kitab['tahun_terbit'] ?: '-'; ?>)</small>
                                                    </td>
                                                    <td>
                                                        <span class="badge <?php echo ($kitab['stok_tersedia'] > 0) ? 'bg-success' : 'bg-danger'; ?>">
                                                            <?php echo $kitab['stok_tersedia']; ?> / <?php echo $kitab['stok_total']; ?>
                                                        </span>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($kitab['lokasi_rak'] ?: '-'); ?></td>
                                                    <td>
                                                        <a href="edit-kitab.php?id=<?php echo $kitab['id_kitab']; ?>" class="btn btn-warning btn-sm">
                                                            <i class="bi bi-pencil-square"></i> Edit
                                                        </a>
                                                        <a href="../proses-hapus.php?tipe=kitab&id=<?php echo $kitab['id_kitab']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Apakah Anda yakin ingin menghapus data kitab ini?');">
                                                            <i class="bi bi-trash"></i> Hapus
                                                        </a>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        <?php else : ?>
                                            <tr>
                                                <td colspan="7" class="text-center text-muted py-4">Belum ada data kitab yang tersimpan.</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tab 2: Tabel Data Santri -->
                <div class="tab-pane fade" id="tab-santri" role="tabpanel">
                    <div class="card border-0 shadow-sm rounded-3">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle">
                                    <thead class="table-light">
                                        <tr>
                                            <th>NIS</th>
                                            <th>Nama Lengkap</th>
                                            <th>Username</th>
                                            <th>Kamar / Asrama</th>
                                            <th>No. HP</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (mysqli_num_rows($hasil_santri) > 0) : ?>
                                            <?php while ($santri = mysqli_fetch_assoc($hasil_santri)) : ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($santri['nis_nip'] ?: '-'); ?></td>
                                                    <td class="fw-semibold"><?php echo htmlspecialchars($santri['nama_lengkap']); ?></td>
                                                    <td><?php echo htmlspecialchars($santri['username']); ?></td>
                                                    <td><?php echo htmlspecialchars($santri['kamar_asrama'] ?: '-'); ?></td>
                                                    <td><?php echo htmlspecialchars($santri['no_hp'] ?: '-'); ?></td>
                                                </tr>
                                            <?php endwhile; ?>
                                        <?php else : ?>
                                            <tr>
                                                <td colspan="5" class="text-center text-muted py-4">Belum ada data santri yang terdaftar.</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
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