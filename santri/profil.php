<?php
session_start();
// Cek session dan pastikan hanya 'santri' yang bisa mengakses
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'santri') {
    header("Location: ../login.php");
    exit();
}

require '../config.php';

$id_user = $_SESSION['user_id'];
$query   = "SELECT * FROM users WHERE id_user = $id_user";
$result  = mysqli_query($koneksi, $query);
$user    = mysqli_fetch_assoc($result);

$file_foto   = "foto-profil-" . $id_user . ".jpeg";
$foto_profil = file_exists($file_foto)
    ? $file_foto . "?v=" . filemtime($file_foto)
    : "https://ui-avatars.com/api/?name=" . urlencode($user['nama_lengkap']) . "&background=198754&color=fff";
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Profil Santri - SiPinjam Kitab</title>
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
            <div class="col-12 col-md-10 col-lg-8">
                <?php
                if (isset($_SESSION['pesan'])) {
                    echo '<div class="alert alert-success alert-dismissible fade show" role="alert">';
                    echo htmlspecialchars($_SESSION['pesan']);
                    echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
                    echo '</div>';
                    unset($_SESSION['pesan']);
                }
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
                        <h5 class="mb-0">Profil Santri</h5>
                    </div>
                    <div class="card-body card-body-responsive">
                        <div class="row align-items-center g-4">
                            <div class="col-12 col-md-5 text-center">
                                <img id="previewFotoSantri" src="<?php echo $foto_profil; ?>" alt="Foto Profil" class="rounded-circle border mb-3" width="130" height="130" style="object-fit: cover;">

                                <form id="formFotoSantri" action="proses-foto.php" method="POST">
                                    <input type="hidden" name="foto_base64" id="inputFotoBase64">
                                    <input type="hidden" name="foto_nama" id="inputFotoNama">
                                    <div class="mb-2 text-start">
                                        <label class="form-label small fw-bold">Ganti Foto Profil</label>
                                        <input type="file" class="form-control form-control-sm" id="inputFotoSantri" accept=".jpg,.jpeg,.png" required>
                                    </div>
                                    <button type="submit" class="btn btn-success btn-sm w-100">Simpan Foto</button>
                                </form>
                                <hr class="d-md-none mt-4 mb-0">
                            </div>

                            <div class="col-12 col-md-7">
                                <h5 class="text-success mb-3">Data Santri</h5>
                                <div class="table-responsive">
                                    <table class="table table-borderless table-sm mb-0">
                                        <tr>
                                            <td class="text-nowrap align-top" style="width: 120px;">Nama Lengkap</td>
                                            <td class="break-word-mobile">: <strong><?php echo htmlspecialchars($user['nama_lengkap']); ?></strong></td>
                                        </tr>
                                        <tr>
                                            <td class="text-nowrap align-top">NIS</td>
                                            <td>: <?php echo htmlspecialchars($user['nis_nip'] ?? '-'); ?></td>
                                        </tr>
                                        <tr>
                                            <td class="text-nowrap align-top">Username</td>
                                            <td class="break-word-mobile">: <?php echo htmlspecialchars($user['username']); ?></td>
                                        </tr>
                                        <tr>
                                            <td class="text-nowrap align-top">Kamar / Asrama</td>
                                            <td class="break-word-mobile">: <?php echo htmlspecialchars($user['kamar_asrama'] ?? '-'); ?></td>
                                        </tr>
                                        <tr>
                                            <td class="text-nowrap align-top">No. HP</td>
                                            <td>: <?php echo htmlspecialchars($user['no_hp'] ?? '-'); ?></td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (function () {
            const formFoto = document.getElementById('formFotoSantri');
            const inputFoto = document.getElementById('inputFotoSantri');
            const previewFoto = document.getElementById('previewFotoSantri');
            const inputFotoBase64 = document.getElementById('inputFotoBase64');
            const inputFotoNama = document.getElementById('inputFotoNama');

            function bacaFileFoto(file, callback) {
                const reader = new FileReader();
                reader.onload = function (ev) {
                    inputFotoBase64.value = ev.target.result;
                    inputFotoNama.value = file.name;
                    if (callback) callback();
                };
                reader.readAsDataURL(file);
            }

            if (inputFoto && previewFoto) {
                inputFoto.addEventListener('change', function (e) {
                    const file = e.target.files[0];
                    if (file) {
                        previewFoto.src = URL.createObjectURL(file);
                        inputFotoBase64.value = '';
                        inputFotoNama.value = '';
                        bacaFileFoto(file);
                    }
                });
            }

            if (formFoto && inputFoto) {
                formFoto.addEventListener('submit', function (e) {
                    const file = inputFoto.files[0];
                    if (!file) {
                        e.preventDefault();
                        alert('Silakan pilih file foto terlebih dahulu.');
                        return;
                    }
                    if (file.size > 2 * 1024 * 1024) {
                        e.preventDefault();
                        alert('Ukuran foto terlalu besar! Maksimal 2 MB.');
                        return;
                    }
                    if (!inputFotoBase64.value || inputFotoNama.value !== file.name) {
                        e.preventDefault();
                        bacaFileFoto(file, function () {
                            formFoto.submit();
                        });
                    }
                });
            }
        })();
    </script>
</body>
</html>