<?php
require_once 'auth.php';

if (isset($_SESSION['id_user'])) { header("Location: index.php"); exit; }

$error = '';
if (isset($_POST['login'])) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = mysqli_prepare($koneksi, "SELECT id_user, nama_lengkap, username, password, role FROM users WHERE username = ?");
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if ($data && password_verify($password, $data['password'])) {
        session_regenerate_id(true);
        $_SESSION['id_user']      = $data['id_user'];
        $_SESSION['username']     = $data['username'];
        $_SESSION['nama_lengkap'] = $data['nama_lengkap'];
        $_SESSION['role']         = $data['role'];
        header("Location: index.php");
        exit;
    }
    $error = "Username atau password salah.";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - LabNet Sekolah</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <script>try{var t=localStorage.getItem('tema')||(matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light');document.documentElement.setAttribute('data-bs-theme',t);}catch(err){}</script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 16px;
               font-family: 'Inter', system-ui, sans-serif;
               background: radial-gradient(circle at 15% 10%, rgba(14,154,167,.25), transparent 45%),
                           linear-gradient(135deg, #0f4c75 0%, #1b6ca8 60%, #0e9aa7 100%); }
        .login-card { width: 100%; max-width: 400px; border: 0; border-radius: 20px; box-shadow: 0 20px 60px rgba(0,0,0,.3); }
        .logo { width: 60px; height: 60px; border-radius: 16px; color: #fff; font-size: 28px;
                background: linear-gradient(135deg, #0f4c75, #0e9aa7); display: inline-flex; align-items: center; justify-content: center; }
        .form-control { border-radius: 10px; padding: 10px 12px; }
        .btn-masuk { border: 0; border-radius: 10px; background: linear-gradient(135deg, #0f4c75, #0e9aa7); color: #fff; font-weight: 600; }
        .btn-masuk:hover { color: #fff; filter: brightness(1.08); }
    </style>
</head>
<body>
<div class="card login-card p-4 p-sm-5">
    <div class="text-center mb-3">
        <div class="logo mb-2"><i class="bi bi-hdd-network"></i></div>
        <h4 class="fw-bold mb-0">LabNet Sekolah</h4>
        <small class="text-muted">Sistem Peminjaman Laboratorium Jaringan</small>
    </div>
    <?php if ($error): ?><div class="alert alert-danger py-2"><?php echo e($error); ?></div><?php endif; ?>
    <form method="POST">
        <div class="mb-3">
            <label class="form-label fw-bold" for="username">Username</label>
            <input type="text" class="form-control" id="username" name="username" required autofocus>
        </div>
        <div class="mb-3">
            <label class="form-label fw-bold" for="password">Password</label>
            <input type="password" class="form-control" id="password" name="password" required>
        </div>
        <button type="submit" name="login" class="btn btn-masuk w-100 py-2">Masuk</button>
    </form>
</div>
</body>
</html>
