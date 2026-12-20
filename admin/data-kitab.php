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
                    <h3 class="fw-bold mb-0 page-header-title">Manajemen Data Kitab & Santri</h3>
                    <p class="text-muted mb-0 page-header-subtitle">Kelola koleksi kitab perpustakaan dan pantau daftar santri terdaftar.</p>
                </div>
                <div class="flex-shrink-0">
                    <a href="input-kitab.php" class="btn btn-success w-100 w-sm-auto">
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

            <?php if (isset($_SESSION['pesan_error'])) : ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    <?php echo htmlspecialchars($_SESSION['pesan_error']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php unset($_SESSION['pesan_error']); ?>
            <?php endif; ?>

            <!-- Tab Navigasi Kitab & Santri -->
            <ul class="nav nav-tabs mb-3 flex-nowrap overflow-auto" id="dataTab" role="tablist">
                <li class="nav-item text-nowrap" role="presentation">
                    <button class="nav-link active fw-semibold text-success" id="kitab-tab" data-bs-toggle="tab" data-bs-target="#tab-kitab" type="button" role="tab">
                        <i class="bi bi-book me-1"></i> Data Kitab
                    </button>
                </li>
                <li class="nav-item text-nowrap" role="presentation">
                    <button class="nav-link fw-semibold text-success" id="santri-tab" data-bs-toggle="tab" data-bs-target="#tab-santri" type="button" role="tab">
                        <i class="bi bi-people me-1"></i> Data Santri
                    </button>
                </li>
            </ul>

            <div class="tab-content" id="dataTabContent">
                <!-- Tab 1: Tabel Data Kitab -->
                <div class="tab-pane fade show active" id="tab-kitab" role="tabpanel">
                    <div class="card border-0 shadow-sm rounded-3">
                        <div class="card-body card-body-responsive">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle table-mobile-compact mb-0">
                                    <thead class="table-light">
                                        <tr class="text-nowrap">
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
                                                    <td class="text-nowrap"><span class="badge bg-secondary"><?php echo htmlspecialchars($kitab['kode_kitab']); ?></span></td>
                                                    <td class="fw-semibold" style="min-width: 160px;"><?php echo htmlspecialchars($kitab['judul_kitab']); ?></td>
                                                    <td class="text-nowrap"><?php echo htmlspecialchars($kitab['nama_kategori']); ?></td>
                                                    <td style="min-width: 170px;">
                                                        <?php echo htmlspecialchars($kitab['pengarang'] ?: '-'); ?>
                                                        <br><small class="text-muted"><?php echo htmlspecialchars($kitab['penerbit'] ?: '-'); ?> (<?php echo $kitab['tahun_terbit'] ?: '-'; ?>)</small>
                                                    </td>
                                                    <td class="text-nowrap">
                                                        <span class="badge <?php echo ($kitab['stok_tersedia'] > 0) ? 'bg-success' : 'bg-danger'; ?>">
                                                            <?php echo $kitab['stok_tersedia']; ?> / <?php echo $kitab['stok_total']; ?>
                                                        </span>
                                                    </td>
                                                    <td class="text-nowrap"><?php echo htmlspecialchars($kitab['lokasi_rak'] ?: '-'); ?></td>
                                                    <td class="table-actions-nowrap">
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
                        <div class="card-body card-body-responsive">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle table-mobile-compact mb-0">
                                    <thead class="table-light">
                                        <tr class="text-nowrap">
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
                                                    <td class="text-nowrap"><?php echo htmlspecialchars($santri['nis_nip'] ?: '-'); ?></td>
                                                    <td class="fw-semibold text-nowrap"><?php echo htmlspecialchars($santri['nama_lengkap']); ?></td>
                                                    <td class="text-nowrap"><?php echo htmlspecialchars($santri['username']); ?></td>
                                                    <td class="text-nowrap"><?php echo htmlspecialchars($santri['kamar_asrama'] ?: '-'); ?></td>
                                                    <td class="text-nowrap"><?php echo htmlspecialchars($santri['no_hp'] ?: '-'); ?></td>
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
<?php include __DIR__ . '/modal-foto.php'; ?>
<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>