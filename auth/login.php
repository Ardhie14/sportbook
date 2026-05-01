<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/2fa.php';
requireGuest();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email && $password) {
        $stmt = db()->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && $user['password'] && password_verify($password, $user['password'])) {
            // Cek apakah user memiliki 2FA enabled
            if (isset($user['twofa_enabled']) && $user['twofa_enabled'] == 1) {
                loginUserWithTwoFA($user);
                header('Location: 2fa_verify.php');
                exit;
            } else {
                loginUser($user);
                
                // Cek apakah profile sudah lengkap
                if ($user['is_profile_complete'] != 1) {
                    header('Location: ../pages/user/complete_profile.php');
                    exit;
                }
                
                $redirect = $user['role'] === 'admin' ? '../pages/admin/dashboard.php' : '../pages/user/dashboard.php';
                header("Location: $redirect");
                exit;
            }
        } else {
            $error = 'Email atau password salah.';
        }
    } else {
        $error = 'Isi semua field terlebih dahulu.';
    }
}

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login — SportBook</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/style.css">
<style>
body { display:flex; align-items:center; justify-content:center; min-height:100vh; }
.login-wrap { width:100%; max-width:420px; padding:20px; }
.login-box { background:var(--card); border:1px solid var(--border); border-radius:16px; padding:40px; }
.brand { text-align:center; margin-bottom:28px; }
.brand .logo { font-size:1.8rem; display:block; margin-bottom:6px; }
.brand p { color:var(--muted); font-size:.9rem; }
.divider { display:flex; align-items:center; gap:12px; margin:16px 0; color:var(--muted); font-size:.85rem; }
.divider::before,.divider::after { content:''; flex:1; height:1px; background:var(--border); }
.btn-google { display:flex; align-items:center; justify-content:center; gap:10px; width:100%; background:#fff; color:#3c4043; border:none; border-radius:8px; padding:12px; font-family:'DM Sans',sans-serif; font-size:.95rem; font-weight:500; cursor:pointer; text-decoration:none; transition:box-shadow .2s; margin-bottom:8px; }
.btn-google:hover { box-shadow:0 2px 8px rgba(0,0,0,0.3); }
.register-link { text-align:center; font-size:.9rem; color:var(--muted); margin-top:20px; }
.register-link a { color:var(--green); text-decoration:none; }
.info-2fa { text-align:center; font-size:.75rem; color:var(--muted); margin-top:16px; padding-top:12px; border-top:1px solid var(--border); }
.info-2fa a { color:var(--green); text-decoration:none; }
</style>
</head>
<body>
<div class="login-wrap">
  <div class="login-box">
    <div class="brand">
      <a class="logo" href="../index.php">Sport<span>Book</span></a>
      <p>Masuk ke akun kamu</p>
    </div>

    <?php if ($flash): ?>
      <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>"><?= htmlspecialchars($flash['msg']) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
      <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">
      <div class="form-group">
        <label>Email</label>
        <input type="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" placeholder="email@example.com" required>
      </div>
      <div class="form-group">
        <label>Password</label>
        <input type="password" name="password" placeholder="Minimal 6 karakter" required>
      </div>
      <button type="submit" class="btn btn-primary btn-block">Masuk</button>
    </form>

    <div class="divider">atau</div>

    <a href="google_redirect.php" class="btn-google">
      <svg width="20" height="20" viewBox="0 0 48 48">
        <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/>
        <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/>
        <path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/>
        <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/>
      </svg>
      Masuk dengan Google
    </a>

    <div class="register-link">Belum punya akun? <a href="register.php">Daftar sekarang</a></div>
    
    <div class="info-2fa">
      🔒 <a href="#">Apa itu Autentikasi Dua Langkah?</a> — Tingkatkan keamanan akun Anda
    </div>
  </div>
</div>
</body>
</html>