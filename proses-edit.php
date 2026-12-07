<?php
// 1. Memulai sesi dan memanggil koneksi database
session_start();
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$tipe = isset($_POST['tipe']) ? $_POST['tipe'] : '';

// =======================================================
// A. PROSES UPDATE DATA KITAB (KHUSUS ADMIN)
// =======================================================
if ($tipe == 'kitab' && $_SESSION['role'] == 'admin') {
    $id_kitab      = (int) $_POST['id_kitab'];
    $kode_kitab    = mysqli_real_escape_string($koneksi, $_POST['kode_kitab']);
    $judul_kitab   = mysqli_real_escape_string($koneksi, $_POST['judul_kitab']);
    $id_kategori   = (int) $_POST['id_kategori'];
    $pengarang     = mysqli_real_escape_string($koneksi, $_POST['pengarang']);
    $penerbit      = mysqli_real_escape_string($koneksi, $_POST['penerbit']);
    $tahun_terbit  = !empty($_POST['tahun_terbit']) ? "'" . (int) $_POST['tahun_terbit'] . "'" : "NULL";
    $stok_total    = (int) $_POST['stok_total'];
    $stok_tersedia = (int) $_POST['stok_tersedia'];
    $lokasi_rak    = mysqli_real_escape_string($koneksi, $_POST['lokasi_rak']);

    // Pastikan stok_tersedia tidak melebihi stok_total (sesuai CHECK constraint database)
    if ($stok_tersedia > $stok_total) {
        $stok_tersedia = $stok_total;
    }

    $query = "UPDATE kitab SET 
              kode_kitab = '$kode_kitab',
              id_kategori = $id_kategori,
              judul_kitab = '$judul_kitab',
              pengarang = '$pengarang',
              penerbit = '$penerbit',
              tahun_terbit = $tahun_terbit,
              stok_total = $stok_total,
              stok_tersedia = $stok_tersedia,
              lokasi_rak = '$lokasi_rak'
              WHERE id_kitab = $id_kitab";

    if (mysqli_query($koneksi, $query)) {
        $_SESSION['pesan'] = "Data kitab berhasil diperbarui!";
        header("Location: admin/data-kitab.php");
        exit();
    } else {
        echo "Error: Gagal mengupdate data kitab. " . mysqli_error($koneksi);
    }
}

// =======================================================
// B. PROSES UPDATE PENGAJUAN PINJAM (KHUSUS SANTRI)
// =======================================================
else if ($tipe == 'pinjam' && $_SESSION['role'] == 'santri') {
    $id_transaksi        = (int) $_POST['id_transaksi'];
    $id_user             = (int) $_SESSION['user_id'];
    $id_kitab            = (int) $_POST['id_kitab'];
    $jumlah_pinjam       = (int) $_POST['jumlah_pinjam'];
    $tanggal_pinjam      = mysqli_real_escape_string($koneksi, $_POST['tanggal_pinjam']);
    $tanggal_jatuh_tempo = mysqli_real_escape_string($koneksi, $_POST['tanggal_jatuh_tempo']);
    $keterangan          = mysqli_real_escape_string($koneksi, $_POST['keterangan']);

    // Hanya bisa diedit jika milik santri tersebut dan status masih 'menunggu'
    $query = "UPDATE transaksi_pinjam SET 
              id_kitab = $id_kitab,
              jumlah_pinjam = $jumlah_pinjam,
              tanggal_pinjam = '$tanggal_pinjam',
              tanggal_jatuh_tempo = '$tanggal_jatuh_tempo',
              keterangan = '$keterangan'
              WHERE id_transaksi = $id_transaksi AND id_user = $id_user AND status = 'menunggu'";

    if (mysqli_query($koneksi, $query)) {
        $_SESSION['pesan'] = "Pengajuan peminjaman berhasil diubah!";
        header("Location: santri/dashboard.php");
        exit();
    } else {
        echo "Error: Gagal mengupdate pengajuan. " . mysqli_error($koneksi);
    }
} else {
    header("Location: index.php");
    exit();
}
?>