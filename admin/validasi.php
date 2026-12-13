<?php
// 1. Mulai sesi dan pasang "Satpam" keamanan khusus Admin
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// 2. Panggil file koneksi dari folder utama
require '../config.php';

// 3. Tangkap filter status dari URL (opsional)
$filter_status = isset($_GET['status']) ? mysqli_real_escape_string($koneksi, $_GET['status']) : 'semua';

// 4. Susun query JOIN tabel transaksi_pinjam, users, dan kitab
$query = "SELECT transaksi_pinjam.*, users.nama_lengkap, users.kamar_asrama, kitab.judul_kitab, kitab.kode_kitab
          FROM transaksi_pinjam
          JOIN users ON transaksi_pinjam.id_user = users.id_user
          JOIN kitab ON transaksi_pinjam.id_kitab = kitab.id_kitab";

// Tambahkan kondisi WHERE jika filter status dipilih
if ($filter_status != 'semua' && in_array($filter_status, ['menunggu', 'dipinjam', 'terlambat', 'dikembalikan'])) {
    $query .= " WHERE transaksi_pinjam.status = '$filter_status'";
}

$query .= " ORDER BY FIELD(transaksi_pinjam.status, 'menunggu', 'terlambat', 'dipinjam', 'dikembalikan'), transaksi_pinjam.created_at DESC";
$hasil_transaksi = mysqli_query($koneksi, $query);
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Validasi Peminjaman - SiPinjam Kitab</title>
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
                    <a class="nav-link" href="data-kitab.php">
                        <i class="bi bi-journal-bookmark me-2"></i> Data Kitab
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link active" href="validasi.php">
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
            </div>S
            <!-- Header Halaman -->
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-3 mb-4 border-bottom">
                <div>
                    <h3 class="fw-bold mb-0">Validasi Peminjaman & Pengembalian</h3>
                    <p class="text-muted mb-0">Periksa dan setujui pengajuan peminjaman kitab dari santri.</p>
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

            <!-- Tombol Filter Status -->
            <div class="mb-3 d-flex flex-wrap gap-2">
                <a href="validasi.php?status=semua" class="btn btn-sm <?php echo ($filter_status == 'semua') ? 'btn-success' : 'btn-outline-secondary'; ?>">Semua</a>
                <a href="validasi.php?status=menunggu" class="btn btn-sm <?php echo ($filter_status == 'menunggu') ? 'btn-warning text-dark fw-semibold' : 'btn-outline-warning text-dark'; ?>">Menunggu</a>
                <a href="validasi.php?status=dipinjam" class="btn btn-sm <?php echo ($filter_status == 'dipinjam') ? 'btn-primary' : 'btn-outline-primary'; ?>">Dipinjam</a>
                <a href="validasi.php?status=terlambat" class="btn btn-sm <?php echo ($filter_status == 'terlambat') ? 'btn-danger' : 'btn-outline-danger'; ?>">Terlambat</a>
                <a href="validasi.php?status=dikembalikan" class="btn btn-sm <?php echo ($filter_status == 'dikembalikan') ? 'btn-success' : 'btn-outline-success'; ?>">Dikembalikan</a>
            </div>

            <!-- Tabel Daftar Transaksi -->
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Kode</th>
                                    <th>Nama Santri</th>
                                    <th>Kitab Dipinjam</th>
                                    <th>Jml</th>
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
                                            <td>
                                                <div class="fw-semibold"><?php echo htmlspecialchars($row['nama_lengkap']); ?></div>
                                                <small class="text-muted"><?php echo htmlspecialchars($row['kamar_asrama'] ?: '-'); ?></small>
                                            </td>
                                            <td>
                                                <div><?php echo htmlspecialchars($row['judul_kitab']); ?></div>
                                                <small class="text-muted"><?php echo htmlspecialchars($row['kode_kitab']); ?></small>
                                            </td>
                                            <td><?php echo $row['jumlah_pinjam']; ?></td>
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
                                                <a href="review-transaksi.php?id=<?php echo $row['id_transaksi']; ?>" class="btn btn-primary btn-sm">
                                                    <i class="bi bi-check2-circle me-1"></i> Review / Validasi
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else : ?>
                                    <tr>
                                        <td colspan="8" class="text-center text-muted py-4">Tidak ada data transaksi pada kategori ini.</td>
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