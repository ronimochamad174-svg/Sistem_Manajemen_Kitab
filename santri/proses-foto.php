<?php
session_start();

// Cek keamanan akses santri
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'santri') {
    header("Location: ../login.php");
    exit();
}

$id_user = $_SESSION['user_id'];

// Cek apakah file berhasil diunggah
if (isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] == 0) {
    $nama_file   = $_FILES['foto_profil']['name'];
    $ukuran_file = $_FILES['foto_profil']['size'];
    $tmp_file    = $_FILES['foto_profil']['tmp_name'];

    $ekstensi = strtolower(pathinfo($nama_file, PATHINFO_EXTENSION));

    // Validasi ekstensi file
    if ($ekstensi != 'jpg' && $ekstensi != 'jpeg' && $ekstensi != 'png') {
        $_SESSION['pesan_error'] = "Format file harus JPG, JPEG, atau PNG!";
        header("Location: profil.php");
        exit();
    }

    // Validasi ukuran maksimal 2 MB
    if ($ukuran_file > 2097152) {
        $_SESSION['pesan_error'] = "Ukuran foto terlalu besar! Maksimal 2 MB.";
        header("Location: profil.php");
        exit();
    }

    $tujuan = "foto-profil-" . $id_user . ".jpeg";

    if (move_uploaded_file($tmp_file, $tujuan)) {
        $_SESSION['pesan'] = "Foto profil berhasil diperbarui!";
    } else {
        $_SESSION['pesan_error'] = "Gagal menyimpan foto profil.";
    }
} else {
    $_SESSION['pesan_error'] = "Upload gagal! Pastikan ukuran foto di bawah 2 MB dan folder temp PHP aktif.";
}

header("Location: profil.php");
exit();
?>