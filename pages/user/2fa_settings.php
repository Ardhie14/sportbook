<?php
// pages/user/2fa_settings.php — Pengaturan 2FA untuk user
require_once '../../config/db.php';
require_once '../../includes/auth.php';
require_once '../../includes/2fa.php';
requireLogin();
// requireCompleteProfile(); // HAPUS BARIS INI

$uid = $_SESSION['user_id'];

$stmt = db()->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->execute([$uid]);
$user = $stmt->fetch();

if (!$user) {
    flash('error', 'User tidak ditemukan.');
    header('Location: dashboard.php');
    exit;
}

$message = '';
$error = '';
$twofa_enabled = TwoFactorAuth::isTwoFAEnabled($uid);
$secret = null;

// Proses enable 2FA
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'enable') {
        $code = trim($_POST['code'] ?? '');
        $secret = $_POST['secret'] ?? '';
        
        if (empty($code)) {
            $error = 'Masukkan kode verifikasi.';
        } elseif (TwoFactorAuth::verifyCode($secret, $code)) {
            TwoFactorAuth::enableTwoFA($uid, $secret);
            $message = '2FA berhasil diaktifkan!';
            $twofa_enabled = true;
        } else {
            $error = 'Kode verifikasi salah. Silakan coba lagi.';
        }
    } elseif ($action === 'disable') {
        $code = trim($_POST['code'] ?? '');
        $current_secret = TwoFactorAuth::getSecret($uid);
        
        if (empty($code)) {
            $error = 'Masukkan kode verifikasi untuk menonaktifkan 2FA.';
        } elseif (TwoFactorAuth::verifyCode($current_secret, $code)) {
            TwoFactorAuth::disableTwoFA($uid);
            $message = '2FA berhasil dinonaktifkan!';
            $twofa_enabled = false;
        } else {
            $error = 'Kode verifikasi salah.';
        }
    }
}

// Generate secret baru untuk enable
if (!$twofa_enabled) {
    $secret = TwoFactorAuth::generateSecret();
    $qrUrl = TwoFactorAuth::getQRCodeUrl($_SESSION['email'], $secret, 'SportBook');
}

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Pengaturan 2FA — SportBook</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../../assets/css/style.css">
<style>
.qr-code { text-align: center; padding: 20px; background: white; border-radius: 12px; margin: 16px 0; }
.qr-code img { max-width: 200px; margin: 0 auto; }
.secret-key { background: var(--dark3); padding: 12px; border-radius: 8px; text-align: center; font-family: monospace; font-size: 1.2rem; letter-spacing: 2px; margin: 12px 0; }
</style>
</head>
<body>
<nav>
  <a class="logo" href="dashboard.php">Sport<span>Book</span></a>
  <ul>
    <li><a href="dashboard.php">Dashboard</a></li>
    <li><a href="lapangan.php">Lapangan</a></li>
    <li><a href="booking.php">Booking Saya</a></li>
    <li><a href="2fa_settings.php" class="active">Keamanan</a></li>
  </ul>
  <a href="../../auth/logout.php" class="btn btn-secondary btn-sm">Keluar</a>
</nav>

<div class="layout">
  <div class="sidebar">
    <div class="sidebar-section">Menu</div>
    <a href="dashboard.php">🏠 Dashboard</a>
    <a href="lapangan.php">🏟️ Cari Lapangan</a>
    <a href="booking.php">📋 Booking Saya</a>
    <div class="sidebar-section">Keamanan</div>
    <a href="2fa_settings.php" class="active">🔒 Autentikasi 2FA</a>
    <div class="sidebar-section">Akun</div>
    <a href="../../auth/logout.php">🚪 Keluar</a>
  </div>

  <div class="main-content">
    <div style="max-width: 600px;">
      <?php if ($message): ?>
        <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
      <?php endif; ?>
      <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>
      <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>"><?= htmlspecialchars($flash['msg']) ?></div>
      <?php endif; ?>

      <div class="page-header">
        <h1>🔒 Autentikasi Dua Langkah (2FA)</h1>
        <p>Tingkatkan keamanan akun Anda dengan 2FA</p>
      </div>

      <div class="card">
        <div class="card-title" style="margin-bottom: 16px;">
          Status 2FA: <?= $twofa_enabled ? '<span class="badge badge-success">Aktif</span>' : '<span class="badge badge-muted">Nonaktif</span>' ?>
        </div>

        <?php if (!$twofa_enabled): ?>
          <p style="margin-bottom: 16px; color: var(--muted);">
            2FA menambahkan lapisan keamanan ekstra ke akun Anda. Setelah diaktifkan, Anda akan diminta memasukkan kode 6 digit dari aplikasi authenticator setiap kali login.
          </p>

          <div class="qr-code">
            <img src="<?= $qrUrl ?>" alt="QR Code for 2FA">
          </div>

          <div class="secret-key">
            <?= chunk_split($secret, 4, ' ') ?>
          </div>

          <p style="font-size: 0.85rem; color: var(--muted); text-align: center; margin-bottom: 16px;">
            Scan QR code di atas dengan Google Authenticator atau aplikasi sejenis.<br>
            Atau masukkan kode rahasia secara manual.
          </p>

          <form method="POST">
            <input type="hidden" name="action" value="enable">
            <input type="hidden" name="secret" value="<?= $secret ?>">
            <div class="form-group">
              <label>Kode Verifikasi dari Aplikasi Authenticator</label>
              <input type="text" name="code" placeholder="000000" maxlength="6" required autocomplete="off">
            </div>
            <button type="submit" class="btn btn-primary btn-block">Aktifkan 2FA</button>
          </form>
        <?php else: ?>
          <div class="alert alert-warning" style="margin-bottom: 16px;">
            ⚠️ <strong>Peringatan:</strong> Jika Anda kehilangan akses ke aplikasi authenticator, Anda tidak akan bisa login. Pastikan untuk menyimpan kode cadangan (jika ada).
          </div>

          <form method="POST" onsubmit="return confirm('Nonaktifkan 2FA? Akun Anda akan kurang aman.')">
            <input type="hidden" name="action" value="disable">
            <div class="form-group">
              <label>Masukkan kode 2FA untuk konfirmasi</label>
              <input type="text" name="code" placeholder="000000" maxlength="6" required autocomplete="off">
            </div>
            <button type="submit" class="btn btn-danger btn-block">Nonaktifkan 2FA</button>
          </form>
        <?php endif; ?>
      </div>

      <div class="card" style="margin-top: 16px;">
        <div class="card-title" style="margin-bottom: 12px;">📱 Aplikasi yang Direkomendasikan</div>
        <ul style="color: var(--muted); padding-left: 20px;">
          <li><strong>Google Authenticator</strong> (Android/iOS)</li>
          <li><strong>Microsoft Authenticator</strong> (Android/iOS)</li>
          <li><strong>Authy</strong> (Multi-platform)</li>
          <li><strong>1Password</strong> atau <strong>Bitwarden</strong> (Password Manager dengan 2FA)</li>
        </ul>
      </div>
    </div>
  </div>
</div>
</body>
</html>