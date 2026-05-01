<?php
// auth/2fa_verify.php — Verifikasi kode 2FA
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/2fa.php';

// Cek apakah user dalam proses login 2FA
if (!isset($_SESSION['user_id_temp'])) {
    header('Location: login.php');
    exit;
}

$error = '';
$user_id = $_SESSION['user_id_temp'];
$nama = $_SESSION['nama_temp'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = trim($_POST['code'] ?? '');
    $secret = TwoFactorAuth::getSecret($user_id);
    
    if (empty($code)) {
        $error = 'Masukkan kode verifikasi.';
    } elseif (TwoFactorAuth::verifyCode($secret, $code)) {
        // Kode benar, complete login
        completeLogin();
        
        $redirect = $_SESSION['role'] === 'admin' ? '../pages/admin/dashboard.php' : '../pages/user/dashboard.php';
        header("Location: $redirect");
        exit;
    } else {
        $error = 'Kode verifikasi salah. Silakan coba lagi.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Verifikasi 2FA — SportBook</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/style.css">
<style>
body { display:flex; align-items:center; justify-content:center; min-height:100vh; }
.verify-wrap { width:100%; max-width:400px; padding:20px; }
.verify-box { background:var(--card); border:1px solid var(--border); border-radius:16px; padding:40px; text-align:center; }
.code-input { font-size:1.5rem; letter-spacing:8px; text-align:center; font-weight:600; }
.brand .logo { font-size:1.8rem; display:block; margin-bottom:6px; }
</style>
</head>
<body>
<div class="verify-wrap">
  <div class="verify-box">
    <div class="brand">
      <a class="logo" href="../index.php">Sport<span>Book</span></a>
      <p>Verifikasi Dua Langkah</p>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <p style="margin-bottom:20px;color:var(--muted)">
      Halo <strong><?= htmlspecialchars($nama) ?></strong>,<br>
      Masukkan kode 6 digit dari aplikasi authenticator Anda.
    </p>

    <form method="POST">
      <div class="form-group">
        <input type="text" name="code" class="code-input" placeholder="000000" maxlength="6" autocomplete="off" autofocus required>
      </div>
      <button type="submit" class="btn btn-primary btn-block">Verifikasi</button>
    </form>

    <div style="margin-top:20px;font-size:.85rem;color:var(--muted)">
      <a href="login.php" style="color:var(--green)">← Kembali ke Login</a>
    </div>
  </div>
</div>
</body>
</html>