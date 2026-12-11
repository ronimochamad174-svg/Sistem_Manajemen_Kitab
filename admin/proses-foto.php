<?php
session_start();

// Session guard: pastikan hanya admin yang bisa mengubah foto
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// Tentukan halaman tujuan kembali secara aman
$halaman_asal = isset($_POST['halaman_asal']) ? basename($_POST['halaman_asal']) : 'dashboard.php';
if (empty($halaman_asal) || !file_exists(__DIR__ . '/' . $halaman_asal)) {
    $halaman_asal = 'dashboard.php';
}

// Cek apakah form mengirim file
if (!isset($_FILES['foto_profil'])) {
    $_SESSION['pesan_error'] = "File tidak terkirim! Pastikan tag <form> memiliki enctype=\"multipart/form-data\" dan ukuran foto tidak melebihi batas server (" . ini_get('post_max_size') . ").";
    header("Location: " . $halaman_asal);
    exit();
}

// Cek kode error upload bawaan PHP secara spesifik
$error_code = $_FILES['foto_profil']['error'];
if ($error_code !== UPLOAD_ERR_OK) {
    if ($error_code === UPLOAD_ERR_INI_SIZE || $error_code === UPLOAD_ERR_FORM_SIZE) {
        $_SESSION['pesan_error'] = "Ukuran foto melebihi batas maksimal server PHP (" . ini_get('upload_max_filesize') . "). Kecilkan ukuran foto terlebih dahulu.";
    } elseif ($error_code === UPLOAD_ERR_NO_FILE) {
        $_SESSION['pesan_error'] = "Silakan pilih file foto terlebih dahulu.";
    } else {
        $_SESSION['pesan_error'] = "Terjadi error saat upload foto (kode error PHP: $error_code).";
    }
    header("Location: " . $halaman_asal);
    exit();
}

$nama_file   = $_FILES['foto_profil']['name'];
$ukuran_file = $_FILES['foto_profil']['size'];
$tmp_file    = $_FILES['foto_profil']['tmp_name'];

$ekstensi_valid = ['jpg', 'jpeg', 'png', 'webp'];
$ekstensi       = strtolower(pathinfo($nama_file, PATHINFO_EXTENSION));

// Validasi ekstensi dan keaslian gambar
if (!in_array($ekstensi, $ekstensi_valid) || @getimagesize($tmp_file) === false) {
    $_SESSION['pesan_error'] = "Format file tidak valid! Gunakan gambar JPG, JPEG, PNG, atau WEBP.";
    header("Location: " . $halaman_asal);
    exit();
}

// Validasi ukuran maksimal 5 MB
if ($ukuran_file > 5 * 1024 * 1024) {
    $_SESSION['pesan_error'] = "Ukuran foto terlalu besar! Maksimal 5 MB.";
    header("Location: " . $halaman_asal);
    exit();
}

$target_file = __DIR__ . '/foto-profil.jpeg';

// Cek izin tulis folder admin
if (!is_writable(__DIR__)) {
    $_SESSION['pesan_error'] = "Folder admin tidak memiliki izin tulis (permission denied). Jalankan EnvKit sebagai Administrator.";
    header("Location: " . $halaman_asal);
    exit();
}

// Jika file lama ada, pastikan tidak read-only lalu hapus dulu agar aman di Windows
if (file_exists($target_file)) {
    @chmod($target_file, 0666);
    @unlink($target_file);
}

// Simpan foto baru
if (move_uploaded_file($tmp_file, $target_file)) {
    $_SESSION['pesan'] = "Foto profil berhasil diperbarui!";
} else {
    $_SESSION['pesan_error'] = "Gagal memindahkan file ke folder admin. Periksa izin folder atau antivirus.";
}

header("Location: " . $halaman_asal);
exit();
?>