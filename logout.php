<?php
// 1. Mulai sesi agar bisa dimanipulasi
session_start();

// 2. Bersihkan dan hancurkan seluruh data sesi pengguna
session_unset();
session_destroy();

// 3. Arahkan kembali ke halaman login
header("Location: login.php");
exit();
?>
