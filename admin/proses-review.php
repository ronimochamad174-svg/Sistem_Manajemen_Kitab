<?php
// 1. Mulai sesi dan panggil koneksi
session_start();
require '../config.php';

// 2. Cek keamanan akses khusus Admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// 3. Tangkap data dari form review-transaksi.php atau tombol cepat pengembalian.php
$id_transaksi    = (int) $_POST['id_transaksi'];
$status_baru     = mysqli_real_escape_string($koneksi, $_POST['status']);
$keterangan      = mysqli_real_escape_string($koneksi, $_POST['keterangan'] ?? '');
$tanggal_kembali = !empty($_POST['tanggal_kembali']) ? mysqli_real_escape_string($koneksi, $_POST['tanggal_kembali']) : NULL;
$redirect_to     = isset($_POST['redirect']) ? $_POST['redirect'] : 'validasi.php';

// 4. Ambil data transaksi lama untuk mengecek perubahan status & stok kitab
$q_lama = mysqli_query($koneksi, "SELECT * FROM transaksi_pinjam WHERE id_transaksi = $id_transaksi");
$lama   = mysqli_fetch_assoc($q_lama);

if (!$lama) {
    header("Location: $redirect_to");
    exit();
}

$status_lama   = $lama['status'];
$id_kitab      = (int) $lama['id_kitab'];
$jumlah_pinjam = (int) $lama['jumlah_pinjam'];

// 5. Logika otomatis update stok_tersedia di tabel kitab
// Jika status berubah dari 'menunggu' menjadi 'dipinjam' atau 'terlambat' -> kurangi stok
if ($status_lama == 'menunggu' && ($status_baru == 'dipinjam' || $status_baru == 'terlambat')) {
    mysqli_query($koneksi, "UPDATE kitab SET stok_tersedia = GREATEST(0, stok_tersedia - $jumlah_pinjam) WHERE id_kitab = $id_kitab");
}
// Jika status berubah dari 'dipinjam'/'terlambat' menjadi 'dikembalikan' -> kembalikan stok
else if (($status_lama == 'dipinjam' || $status_lama == 'terlambat') && $status_baru == 'dikembalikan') {
    mysqli_query($koneksi, "UPDATE kitab SET stok_tersedia = LEAST(stok_total, stok_tersedia + $jumlah_pinjam) WHERE id_kitab = $id_kitab");
}

// 6. Susun query UPDATE tabel transaksi_pinjam
if ($status_baru == 'dikembalikan') {
    $tgl_kembali_sql = $tanggal_kembali ? "'$tanggal_kembali'" : "'" . date('Y-m-d') . "'";
} else {
    $tgl_kembali_sql = "NULL";
}

$query = "UPDATE transaksi_pinjam SET 
          status = '$status_baru',
          tanggal_kembali = $tgl_kembali_sql,
          keterangan = '$keterangan'
          WHERE id_transaksi = $id_transaksi";

if (mysqli_query($koneksi, $query)) {
    $_SESSION['pesan'] = "Transaksi berhasil divalidasi menjadi status: " . strtoupper($status_baru) . "!";
    header("Location: $redirect_to");
    exit();
} else {
    echo "Gagal update validasi: " . mysqli_error($koneksi);
}
?>