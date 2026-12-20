<?php
session_start();

// Session guard: pastikan hanya admin yang bisa mengubah foto
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// Tentukan halaman tujuan kembali secara aman (pertahankan query string seperti ?id=...)
$halaman_asal_raw = isset($_POST['halaman_asal']) ? trim($_POST['halaman_asal']) : 'dashboard.php';
$parsed_asal      = parse_url($halaman_asal_raw);
$file_asal        = isset($parsed_asal['path']) ? basename($parsed_asal['path']) : 'dashboard.php';
if (empty($file_asal) || !file_exists(__DIR__ . '/' . $file_asal)) {
    $halaman_asal = 'dashboard.php';
} else {
    $halaman_asal = $file_asal . (!empty($parsed_asal['query']) ? '?' . $parsed_asal['query'] : '');
}

$target_file = __DIR__ . '/foto-profil.jpeg';
$temp_target = __DIR__ . '/foto-profil-tmp-' . uniqid('', true) . '.jpeg';
$ekstensi_valid = ['jpg', 'jpeg', 'png', 'webp'];
$maks_ukuran    = 2 * 1024 * 1024; // 2 MB

// Jalur utama: upload via base64 agar tidak bergantung pada upload_tmp_dir server PHP
if (isset($_POST['foto_base64']) && $_POST['foto_base64'] !== '') {
    $data_uri  = $_POST['foto_base64'];
    $nama_file = isset($_POST['foto_nama']) ? trim($_POST['foto_nama']) : 'foto.jpeg';

    if (!preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,(.+)$/i', $data_uri, $matches)) {
        $_SESSION['pesan_error'] = "Format file tidak valid! Gunakan gambar JPG, JPEG, PNG, atau WEBP.";
        header("Location: " . $halaman_asal);
        exit();
    }

    $ekstensi    = strtolower(pathinfo($nama_file, PATHINFO_EXTENSION));
    $binary_data = base64_decode($matches[2], true);

    if (!in_array($ekstensi, $ekstensi_valid) || $binary_data === false || @getimagesizefromstring($binary_data) === false) {
        $_SESSION['pesan_error'] = "Format file tidak valid! Gunakan gambar JPG, JPEG, PNG, atau WEBP.";
        header("Location: " . $halaman_asal);
        exit();
    }

    if (strlen($binary_data) > $maks_ukuran) {
        $_SESSION['pesan_error'] = "Ukuran foto terlalu besar! Maksimal 2 MB.";
        header("Location: " . $halaman_asal);
        exit();
    }

    if (@file_put_contents($temp_target, $binary_data) === false) {
        $_SESSION['pesan_error'] = "Gagal menyimpan foto profil ke folder admin. Periksa izin folder.";
        header("Location: " . $halaman_asal);
        exit();
    }
} elseif (isset($_FILES['foto_profil'])) {
    // Jalur cadangan: multipart/form-data standar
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
    $ekstensi    = strtolower(pathinfo($nama_file, PATHINFO_EXTENSION));

    if (!in_array($ekstensi, $ekstensi_valid) || @getimagesize($tmp_file) === false) {
        $_SESSION['pesan_error'] = "Format file tidak valid! Gunakan gambar JPG, JPEG, PNG, atau WEBP.";
        header("Location: " . $halaman_asal);
        exit();
    }

    if ($ukuran_file > $maks_ukuran) {
        $_SESSION['pesan_error'] = "Ukuran foto terlalu besar! Maksimal 2 MB.";
        header("Location: " . $halaman_asal);
        exit();
    }

    if (!@move_uploaded_file($tmp_file, $temp_target)) {
        $_SESSION['pesan_error'] = "Gagal menyimpan foto profil ke folder admin. Pastikan folder tidak diblokir antivirus atau read-only.";
        header("Location: " . $halaman_asal);
        exit();
    }
} else {
    $_SESSION['pesan_error'] = "Silakan pilih file foto terlebih dahulu.";
    header("Location: " . $halaman_asal);
    exit();
}

// Ganti file lama secara aman setelah file baru siap
if (file_exists($target_file)) {
    @chmod($target_file, 0666);
    @unlink($target_file);
}

if (@rename($temp_target, $target_file)) {
    $_SESSION['pesan'] = "Foto profil berhasil diperbarui!";
} else {
    @unlink($temp_target);
    $_SESSION['pesan_error'] = "Gagal mengganti file foto profil lama. Periksa izin file atau antivirus.";
}

header("Location: " . $halaman_asal);
exit();
?>