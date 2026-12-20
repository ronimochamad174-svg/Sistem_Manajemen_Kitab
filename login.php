<?php
// 1. Mulai sesi
session_start();

// 2. Jika sudah login, langsung arahkan ke dashboard sesuai role
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] == 'admin') {
        header("Location: admin/dashboard.php");
        exit();
    } else if ($_SESSION['role'] == 'santri') {
        header("Location: santri/dashboard.php");
        exit();
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - SiPinjam Kitab</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #0f5132 0%, #198754 100%);
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .login-card {
            width: 100%;
            max-width: 420px;
            border: none;
            border-radius: 16px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
            overflow: hidden;
        }
        .login-header {
            background-color: #ffffff;
            padding: 32px 30px 16px;
            text-align: center;
        }
        .brand-icon {
            width: 64px;
            height: 64px;
            background-color: #e8f5e9;
            color: #198754;
            border-radius: 16px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            margin-bottom: 14px;
        }
        .login-body {
            background-color: #ffffff;
            padding: 16px 32px 32px;
        }
        .btn-login {
            background-color: #198754;
            border: none;
            padding: 11px;
            font-weight: 600;
            border-radius: 10px;
        }
        .btn-login:hover {
            background-color: #146c43;
        }
        .form-control {
            padding: 10px 14px;
            border-radius: 10px;
        }
        .input-group-text {
            border-radius: 10px 0 0 10px;
            background-color: #f8f9fa;
        }
        .input-group .form-control {
            border-radius: 0 10px 10px 0;
        }
        @media (max-width: 479.98px) {
            .login-header {
                padding: 24px 20px 12px;
            }
            .login-body {
                padding: 12px 20px 24px;
            }
            .form-control {
                font-size: 16px;
            }
        }
    </style>
</head>
<body>

    <div class="card login-card mx-3">
        <div class="login-header">
            <div class="brand-icon">
                <i class="bi bi-book-half"></i>
            </div>
            <h4 class="fw-bold text-dark mb-1">SiPinjam Kitab</h4>
            <p class="text-muted small mb-0">Sistem Peminjaman Kitab Pesantren</p>
        </div>

        <div class="login-body">
            <!-- Notifikasi Error Login (sesuai pola modul) -->
            <?php if (isset($_GET['error'])) : ?>
                <div class="alert alert-danger alert-dismissible fade show small" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                    <?php
                    if ($_GET['error'] == 'notfound') {
                        echo "Username tidak ditemukan!";
                    } else if ($_GET['error'] == 'wrongpassword') {
                        echo "Password yang Anda masukkan salah!";
                    } else {
                        echo "Silakan login terlebih dahulu!";
                    }
                    ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <!-- Form Login -->
            <form action="proses-login.php" method="POST">
                <div class="mb-3">
                    <label for="username" class="form-label small fw-semibold text-secondary">Username</label>
                    <div class="input-group">
                        <span class="input-group-text text-muted"><i class="bi bi-person"></i></span>
                        <input type="text" class="form-control" id="username" name="username" placeholder="Masukkan username" required autofocus>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="password" class="form-label small fw-semibold text-secondary">Password</label>
                    <div class="input-group">
                        <span class="input-group-text text-muted"><i class="bi bi-lock"></i></span>
                        <input type="password" class="form-control" id="password" name="password" placeholder="Masukkan password" required>
                    </div>
                </div>

                <div class="d-grid">
                    <button type="submit" class="btn btn-success btn-login">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Masuk
                    </button>
                </div>
            </form>

            <div class="text-center mt-4">
                <small class="text-muted">&copy; <?php echo date('Y'); ?> Perpustakaan Pesantren</small>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>