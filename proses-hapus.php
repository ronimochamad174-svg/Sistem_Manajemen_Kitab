<?php
// 1. Memulai sesi dan memanggil koneksi database
session_start();
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$tipe = isset($_GET['tipe']) ? $_GET['tipe'] : '';
$id   = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// =======================================================
// A. PROSES HAPUS DATA KITAB (KHUSUS ADMIN)
// =======================================================
if ($tipe == 'kitab' && $_SESSION['role'] == 'admin') {
    $query = "DELETE FROM kitab WHERE id_kitab = $id";

    if (mysqli_query($koneksi, $query)) {
        $_SESSION['pesan'] = "Data kitab berhasil dihapus!";
        header("Location: admin/data-kitab.php");
        exit();
    } else {
        // Jika kitab masih dipakai di tabel transaksi_pinjam (Foreign Key)
        $_SESSION['pesan'] = "Gagal menghapus kitab! Kitab masih tercatat dalam riwayat transaksi.";
        header("Location: admin/data-kitab.php");
        exit();
    }
}

// =======================================================
// B. PROSES BATALKAN PENGAJUAN PINJAM (KHUSUS SANTRI)
// =======================================================
else if ($tipe == 'pinjam' && $_SESSION['role'] == 'santri') {
    $id_user = (int) $_SESSION['user_id'];
    $query = "DELETE FROM transaksi_pinjam WHERE id_transaksi = $id AND id_user = $id_user AND status = 'menunggu'";

    if (mysqli_query($koneksi, $query)) {
        $_SESSION['pesan'] = "Pengajuan peminjaman berhasil dibatalkan!";
        header("Location: santri/dashboard.php");
        exit();
    } else {
        echo "Error: Gagal membatalkan pengajuan. " . mysqli_error($koneksi);
    }
} else {
    header("Location: index.php");
    exit();
}
?>