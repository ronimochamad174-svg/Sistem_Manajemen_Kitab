<?php
<<<<<<< HEAD
// 1. Memulai sesi dan memanggil koneksi database
=======
>>>>>>> 7e380ad4ec26650bf4c8ef8009e7b65d73589db6
session_start();
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$tipe = isset($_POST['tipe']) ? $_POST['tipe'] : '';

<<<<<<< HEAD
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
=======
// 1. PROSES UPDATE DATA KITAB (KHUSUS ADMIN)
if ($tipe == 'kitab' && $_SESSION['role'] == 'admin') {
    $id_kitab      = $_POST['id_kitab'];
    $kode_kitab    = mysqli_real_escape_string($koneksi, $_POST['kode_kitab']);
    $judul_kitab   = mysqli_real_escape_string($koneksi, $_POST['judul_kitab']);
    $id_kategori   = $_POST['id_kategori'];
    $pengarang     = mysqli_real_escape_string($koneksi, $_POST['pengarang']);
    $penerbit      = mysqli_real_escape_string($koneksi, $_POST['penerbit']);
    $tahun_terbit  = !empty($_POST['tahun_terbit']) ? "'" . $_POST['tahun_terbit'] . "'" : "NULL";
    $stok_total    = $_POST['stok_total'];
    $stok_tersedia = $_POST['stok_tersedia'];
    $lokasi_rak    = mysqli_real_escape_string($koneksi, $_POST['lokasi_rak']);

>>>>>>> 7e380ad4ec26650bf4c8ef8009e7b65d73589db6
    if ($stok_tersedia > $stok_total) {
        $stok_tersedia = $stok_total;
    }

<<<<<<< HEAD
    $query = "UPDATE kitab SET 
              kode_kitab = '$kode_kitab',
              id_kategori = $id_kategori,
=======
    $query = "UPDATE kitab SET
              kode_kitab = '$kode_kitab',
              id_kategori = '$id_kategori',
>>>>>>> 7e380ad4ec26650bf4c8ef8009e7b65d73589db6
              judul_kitab = '$judul_kitab',
              pengarang = '$pengarang',
              penerbit = '$penerbit',
              tahun_terbit = $tahun_terbit,
<<<<<<< HEAD
              stok_total = $stok_total,
              stok_tersedia = $stok_tersedia,
              lokasi_rak = '$lokasi_rak'
              WHERE id_kitab = $id_kitab";

    if (mysqli_query($koneksi, $query)) {
        $_SESSION['pesan'] = "Data kitab berhasil diperbarui!";
=======
              stok_total = '$stok_total',
              stok_tersedia = '$stok_tersedia',
              lokasi_rak = '$lokasi_rak'
              WHERE id_kitab = $id_kitab";

    $result = mysqli_query($koneksi, $query);

    if ($result) {
        $_SESSION['pesan'] = "Data kitab berhasil diubah!";
>>>>>>> 7e380ad4ec26650bf4c8ef8009e7b65d73589db6
        header("Location: admin/data-kitab.php");
        exit();
    } else {
        echo "Error: Gagal mengupdate data kitab. " . mysqli_error($koneksi);
    }
}

<<<<<<< HEAD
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
=======
// 2. PROSES UPDATE PENGAJUAN PINJAM (KHUSUS SANTRI)
else if ($tipe == 'pinjam' && $_SESSION['role'] == 'santri') {
    $id_transaksi        = $_POST['id_transaksi'];
    $id_user             = $_SESSION['user_id'];
    $id_kitab            = $_POST['id_kitab'];
    $jumlah_pinjam       = $_POST['jumlah_pinjam'];
    $tanggal_pinjam      = $_POST['tanggal_pinjam'];
    $tanggal_jatuh_tempo = $_POST['tanggal_jatuh_tempo'];
    $keterangan          = mysqli_real_escape_string($koneksi, $_POST['keterangan']);

    // Cek ketersediaan stok kitab
    $cek_kitab  = mysqli_query($koneksi, "SELECT stok_tersedia FROM kitab WHERE id_kitab = $id_kitab");
    $data_kitab = mysqli_fetch_assoc($cek_kitab);

    if ($jumlah_pinjam <= 0 || $jumlah_pinjam > $data_kitab['stok_tersedia']) {
        $_SESSION['pesan_error'] = "Jumlah pinjam melebihi stok kitab yang tersedia!";
        header("Location: santri/edit-pinjam.php?id=$id_transaksi");
        exit();
    }

    // Update hanya jika milik santri dan status masih 'menunggu'
    $query = "UPDATE transaksi_pinjam SET
              id_kitab = '$id_kitab',
              jumlah_pinjam = '$jumlah_pinjam',
>>>>>>> 7e380ad4ec26650bf4c8ef8009e7b65d73589db6
              tanggal_pinjam = '$tanggal_pinjam',
              tanggal_jatuh_tempo = '$tanggal_jatuh_tempo',
              keterangan = '$keterangan'
              WHERE id_transaksi = $id_transaksi AND id_user = $id_user AND status = 'menunggu'";

<<<<<<< HEAD
    if (mysqli_query($koneksi, $query)) {
=======
    $result = mysqli_query($koneksi, $query);

    if ($result) {
>>>>>>> 7e380ad4ec26650bf4c8ef8009e7b65d73589db6
        $_SESSION['pesan'] = "Pengajuan peminjaman berhasil diubah!";
        header("Location: santri/dashboard.php");
        exit();
    } else {
<<<<<<< HEAD
        echo "Error: Gagal mengupdate pengajuan. " . mysqli_error($koneksi);
    }
} else {
    header("Location: index.php");
=======
        echo "Error: Gagal mengupdate data. " . mysqli_error($koneksi);
    }
}

// 3. PROSES AJUKAN PENGEMBALIAN KITAB (KHUSUS SANTRI)
else if ($tipe == 'ajukan_kembali' && $_SESSION['role'] == 'santri') {
    $id_transaksi = $_POST['id_transaksi'];
    $id_user      = $_SESSION['user_id'];
    $catatan_baru = "[Ajukan Pengembalian] Santri mengajukan pengembalian pada " . date('d M Y');

    $query = "UPDATE transaksi_pinjam SET
              keterangan = '$catatan_baru'
              WHERE id_transaksi = $id_transaksi AND id_user = $id_user AND (status = 'dipinjam' OR status = 'terlambat')";

    $result = mysqli_query($koneksi, $query);

    if ($result) {
        $_SESSION['pesan'] = "Pengajuan pengembalian berhasil dikirim! Silakan serahkan kitab ke pengurus.";
        header("Location: santri/dashboard.php");
        exit();
    } else {
        echo "Error: Gagal mengajukan pengembalian. " . mysqli_error($koneksi);
    }
} else {
    header("Location: login.php");
>>>>>>> 7e380ad4ec26650bf4c8ef8009e7b65d73589db6
    exit();
}
?>