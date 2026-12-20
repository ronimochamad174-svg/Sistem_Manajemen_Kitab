<?php
session_start();

// Cek keamanan akses santri
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'santri') {
    header("Location: ../login.php");
    exit();
}

$id_user        = (int) $_SESSION['user_id'];
$tujuan         = __DIR__ . "/foto-profil-" . $id_user . ".jpeg";
$temp_tujuan    = __DIR__ . "/foto-profil-" . $id_user . "-tmp-" . uniqid('', true) . ".jpeg";
$ekstensi_valid = ['jpg', 'jpeg', 'png'];
$maks_ukuran    = 2097152; // 2 MB

// Jalur utama: upload via base64 agar tidak bergantung pada upload_tmp_dir server PHP
if (isset($_POST['foto_base64']) && $_POST['foto_base64'] !== '') {
    $data_uri  = $_POST['foto_base64'];
    $nama_file = isset($_POST['foto_nama']) ? trim($_POST['foto_nama']) : 'foto.jpeg';

    if (!preg_match('/^data:image\/(jpeg|jpg|png);base64,(.+)$/i', $data_uri, $matches)) {
        $_SESSION['pesan_error'] = "Format file harus gambar JPG, JPEG, atau PNG!";
        header("Location: profil.php");
        exit();
    }

    $ekstensi    = strtolower(pathinfo($nama_file, PATHINFO_EXTENSION));
    $binary_data = base64_decode($matches[2], true);

    if (!in_array($ekstensi, $ekstensi_valid) || $binary_data === false || @getimagesizefromstring($binary_data) === false) {
        $_SESSION['pesan_error'] = "Format file harus gambar JPG, JPEG, atau PNG!";
        header("Location: profil.php");
        exit();
    }

    if (strlen($binary_data) > $maks_ukuran) {
        $_SESSION['pesan_error'] = "Ukuran foto terlalu besar! Maksimal 2 MB.";
        header("Location: profil.php");
        exit();
    }

    if (@file_put_contents($temp_tujuan, $binary_data) === false) {
        $_SESSION['pesan_error'] = "Gagal menyimpan foto profil.";
        header("Location: profil.php");
        exit();
    }
} elseif (isset($_FILES['foto_profil'])) {
    // Jalur cadangan: multipart/form-data standar
    $error_code = $_FILES['foto_profil']['error'];
    if ($error_code !== UPLOAD_ERR_OK) {
        if ($error_code === UPLOAD_ERR_INI_SIZE || $error_code === UPLOAD_ERR_FORM_SIZE) {
            $_SESSION['pesan_error'] = "Ukuran foto melebihi batas maksimal server PHP (" . ini_get('upload_max_filesize') . "). Kecilkan ukuran foto terlebih dahulu.";
        } elseif ($error_code === UPLOAD_ERR_NO_FILE) {
            $_SESSION['pesan_error'] = "Silakan pilih file foto terlebih dahulu.";
        } else {
            $_SESSION['pesan_error'] = "Terjadi error saat upload foto (kode error PHP: $error_code).";
        }
        header("Location: profil.php");
        exit();
    }

    $nama_file   = $_FILES['foto_profil']['name'];
    $ukuran_file = $_FILES['foto_profil']['size'];
    $tmp_file    = $_FILES['foto_profil']['tmp_name'];
    $ekstensi    = strtolower(pathinfo($nama_file, PATHINFO_EXTENSION));

    if (!in_array($ekstensi, $ekstensi_valid) || @getimagesize($tmp_file) === false) {
        $_SESSION['pesan_error'] = "Format file harus gambar JPG, JPEG, atau PNG!";
        header("Location: profil.php");
        exit();
    }

    if ($ukuran_file > $maks_ukuran) {
        $_SESSION['pesan_error'] = "Ukuran foto terlalu besar! Maksimal 2 MB.";
        header("Location: profil.php");
        exit();
    }

    if (!@move_uploaded_file($tmp_file, $temp_tujuan)) {
        $_SESSION['pesan_error'] = "Gagal menyimpan foto profil.";
        header("Location: profil.php");
        exit();
    }
} else {
    $_SESSION['pesan_error'] = "Silakan pilih file foto terlebih dahulu.";
    header("Location: profil.php");
    exit();
}

if (file_exists($tujuan)) {
    @chmod($tujuan, 0666);
    @unlink($tujuan);
}

if (@rename($temp_tujuan, $tujuan)) {
    $_SESSION['pesan'] = "Foto profil berhasil diperbarui!";
} else {
    @unlink($temp_tujuan);
    $_SESSION['pesan_error'] = "Gagal mengganti file foto profil lama.";
}

header("Location: profil.php");
exit();
?>