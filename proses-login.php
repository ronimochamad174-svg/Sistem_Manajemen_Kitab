<?php
// 1. Memulai sesi dan memanggil koneksi database
session_start();
require 'config.php';

// 2. Menangkap input dari form login
$username = mysqli_real_escape_string($koneksi, $_POST['username']);
$password = $_POST['password'];

// 3. Membuat perintah SQL untuk mencari user berdasarkan username
$query = "SELECT * FROM users WHERE username = '$username'";
$result = mysqli_query($koneksi, $query);

// 4. Memeriksa apakah user ditemukan
if (mysqli_num_rows($result) === 1) {
    $user = mysqli_fetch_assoc($result);

    // 5. Verifikasi password yang diinput dengan hash password di database
    if (password_verify($password, $user['password'])) {
        // Simpan status login ke dalam session
        $_SESSION['user_id']      = $user['id_user'];
        $_SESSION['username']     = $user['username'];
        $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
        $_SESSION['role']         = $user['role'];

        // 6. Arahkan pengguna berdasarkan perannya (role)
        if ($_SESSION['role'] == 'admin') {
            header("Location: admin/dashboard.php");
        } else if ($_SESSION['role'] == 'santri') {
            header("Location: santri/dashboard.php");
        } else {
            header("Location: login.php?error=invalidrole");
        }
        exit();
    } else {
        // Jika password salah, kembalikan ke login dengan pesan error
        header("Location: login.php?error=wrongpassword");
        exit();
    }
} else {
    // Jika username tidak ditemukan, kembalikan ke login dengan pesan error
    header("Location: login.php?error=notfound");
    exit();
}
?>