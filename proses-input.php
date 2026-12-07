<?php
// 1. Memulai sesi dan memanggil koneksi database
session_start();
require 'config.php';

// Cek apakah pengguna sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Tangkap tipe input ('kitab' atau 'pinjam')
$tipe = isset($_POST['tipe']) ? $_POST['tipe'] : '';

// =======================================================
// A. PROSES TAMBAH DATA KITAB (KHUSUS ADMIN)
// =======================================================
if ($tipe == 'kitab' && $_SESSION['role'] == 'admin') {
    $kode_kitab    = mysqli_real_escape_string($koneksi, $_POST['kode_kitab']);
    $judul_kitab   = mysqli_real_escape_string($koneksi, $_POST['judul_kitab']);
    $id_kategori   = (int) $_POST['id_kategori'];
    $pengarang     = mysqli_real_escape_string($koneksi, $_POST['pengarang']);
    $penerbit      = mysqli_real_escape_string($koneksi, $_POST['penerbit']);
    $tahun_terbit  = !empty($_POST['tahun_terbit']) ? "'" . (int) $_POST['tahun_terbit'] . "'" : "NULL";
    $stok_total    = (int) $_POST['stok_total'];
    $stok_tersedia = $stok_total; // Saat baru ditambah, stok tersedia = stok total
    $lokasi_rak    = mysqli_real_escape_string($koneksi, $_POST['lokasi_rak']);

    $query = "INSERT INTO kitab 
              (kode_kitab, id_kategori, judul_kitab, pengarang, penerbit, tahun_terbit, stok_total, stok_tersedia, lokasi_rak) 
              VALUES 
              ('$kode_kitab', $id_kategori, '$judul_kitab', '$pengarang', '$penerbit', $tahun_terbit, $stok_total, $stok_tersedia, '$lokasi_rak')";

    if (mysqli_query($koneksi, $query)) {
        $_SESSION['pesan'] = "Data kitab berhasil ditambahkan!";
        header("Location: admin/data-kitab.php");
        exit();
    } else {
        echo "Error: Gagal menyimpan data kitab. " . mysqli_error($koneksi);
    }
}

// =======================================================
// B. PROSES PENGAJUAN PEMINJAMAN KITAB (KHUSUS SANTRI)
// =======================================================
else if ($tipe == 'pinjam' && $_SESSION['role'] == 'santri') {
    $id_user             = (int) $_SESSION['user_id'];
    $id_kitab            = (int) $_POST['id_kitab'];
    $jumlah_pinjam       = (int) $_POST['jumlah_pinjam'];
    $tanggal_pinjam      = mysqli_real_escape_string($koneksi, $_POST['tanggal_pinjam']);
    $tanggal_jatuh_tempo = mysqli_real_escape_string($koneksi, $_POST['tanggal_jatuh_tempo']);
    $keterangan          = mysqli_real_escape_string($koneksi, $_POST['keterangan']);

    // Buat kode transaksi angka unik (sesuai tipe INT di database sipinjam)
    $kode_transaksi = (int) (date('ymd') . rand(100, 999));

    $query = "INSERT INTO transaksi_pinjam 
              (kode_transaksi, id_user, id_kitab, jumlah_pinjam, tanggal_pinjam, tanggal_jatuh_tempo, status, keterangan) 
              VALUES 
              ($kode_transaksi, $id_user, $id_kitab, $jumlah_pinjam, '$tanggal_pinjam', '$tanggal_jatuh_tempo', 'menunggu', '$keterangan')";

    if (mysqli_query($koneksi, $query)) {
        $_SESSION['pesan'] = "Pengajuan peminjaman berhasil dikirim! Menunggu validasi Admin.";
        header("Location: santri/dashboard.php");
        exit();
    } else {
        echo "Error: Gagal mengajukan peminjaman. " . mysqli_error($koneksi);
    }
} else {
    header("Location: index.php");
    exit();
}
?>