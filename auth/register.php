<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
requireGuest();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama     = trim($_POST['nama'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $no_hp    = trim($_POST['no_hp'] ?? '');
    $alamat   = trim($_POST['alamat'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['password_confirm'] ?? '';

    if (!$nama)   $errors[] = 'Nama harus diisi.';
    if (!$email)  $errors[] = 'Email harus diisi.';
    if (!$no_hp)  $errors[] = 'No HP harus diisi.';
    if (strlen($password) < 6) $errors[] = 'Password minimal 6 karakter.';
    if ($password !== $confirm) $errors[] = 'Konfirmasi password tidak cocok.';

    if (!$errors) {
        // Cek email duplikat
        $check = db()->prepare("SELECT user_id FROM users WHERE email = ?");
        $check->execute([$email]);
        if ($check->fetch()) {
            $errors[] = 'Email sudah terdaftar.';
        } else {
            // INSERT tanpa is_profile_complete
            $stmt = db()->prepare("INSERT INTO users (nama, email, password, no_hp, alamat, role, tanggal_daftar) VALUES (?,?,?,?,?,'user',?)");
            $stmt->execute([$nama, $email, password_hash($password, PASSWORD_DEFAULT), $no_hp, $alamat, date('Y-m-d')]);
            
            flash('success', 'Registrasi berhasil! Silakan login.');
            header('Location: login.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Register — SportBook</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/style.css">
<style>
body { display:flex; align-items:center; justify-content:center; min-height:100vh; padding:20px; }
.register-wrap { width:100%; max-width:480px; }
.register-box { background:var(--card); border:1px solid var(--border); border-radius:16px; padding:40px; }
.brand { text-align:center; margin-bottom:28px; }
.brand .logo { font-size:1.8rem; display:block; margin-bottom:6px; }
.brand p { color:var(--muted); font-size:.9rem; }
.login-link { text-align:center; font-size:.9rem; color:var(--muted); margin-top:20px; }
.login-link a { color:var(--green); text-decoration:none; }
</style>
</head>
<body>
<div class="register-wrap">
  <div class="register-box">
    <div class="brand">
      <a class="logo" href="../index.php">Sport<span>Book</span></a>
      <p>Buat akun baru</p>
    </div>

    <?php if ($errors): ?>
      <div class="alert alert-error"><?= implode('<br>', array_map('htmlspecialchars', $errors)) ?></div>
    <?php endif; ?>

    <form method="POST">
      <div class="form-row">
        <div class="form-group">
          <label>Nama Lengkap</label>
          <input type="text" name="nama" value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>" placeholder="Nama kamu" required>
        </div>
        <div class="form-group">
          <label>No. HP</label>
          <input type="text" name="no_hp" value="<?= htmlspecialchars($_POST['no_hp'] ?? '') ?>" placeholder="08xx-xxxx-xxxx" required>
        </div>
      </div>
      <div class="form-group">
        <label>Email</label>
        <input type="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" placeholder="email@example.com" required>
      </div>
      <div class="form-group">
        <label>Alamat (opsional)</label>
        <input type="text" name="alamat" value="<?= htmlspecialchars($_POST['alamat'] ?? '') ?>" placeholder="Jl. ...">
      </div>
      <div class="form-row">
        <div class="form-group">
          <label>Password</label>
          <input type="password" name="password" placeholder="Min 6 karakter" required>
        </div>
        <div class="form-group">
          <label>Konfirmasi Password</label>
          <input type="password" name="password_confirm" placeholder="Ulangi password" required>
        </div>
      </div>
      <button type="submit" class="btn btn-primary btn-block">Daftar Sekarang</button>
    </form>

    <div class="login-link">Sudah punya akun? <a href="login.php">Masuk</a></div>
  </div>
</div>
</body>
</html>