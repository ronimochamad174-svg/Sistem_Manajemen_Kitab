<?php
// 1. Mulai sesi untuk membaca status login pengguna
session_start();

// 2. Cek apakah pengguna sudah login (punya session user_id)
if (isset($_SESSION['user_id'])) {
    // Arahkan ke dashboard masing-masing sesuai role
    if ($_SESSION['role'] == 'admin') {
        header("Location: admin/dashboard.php");
        exit();
    } else if ($_SESSION['role'] == 'santri') {
        header("Location: santri/dashboard.php");
        exit();
    }
}

// 3. Jika belum login, arahkan ke halaman login
header("Location: login.php");
exit();
?>