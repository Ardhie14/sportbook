<?php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
requireLogin();

// ========== TAMBAHKAN INI - CEK ADMIN ==========
// Jika admin, langsung redirect ke dashboard admin
if (isAdmin()) {
    header('Location: ../admin/dashboard.php');
    exit;
}
// ========== END TAMBAHAN ==========

// Cek apakah user sudah lengkapi data
$uid = $_SESSION['user_id'];
$stmt = db()->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->execute([$uid]);
$user = $stmt->fetch();

// Jika sudah lengkapi data, redirect ke dashboard
if ($user['is_profile_complete'] == 1) {
    $redirect = isAdmin() ? '../admin/dashboard.php' : 'dashboard.php';
    header("Location: $redirect");
    exit;
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $no_hp = trim($_POST['no_hp'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    $tanggal_lahir = $_POST['tanggal_lahir'] ?? '';
    $jenis_kelamin = $_POST['jenis_kelamin'] ?? '';

    if (empty($no_hp)) {
        $errors[] = 'Nomor HP harus diisi.';
    }
    if (empty($alamat)) {
        $errors[] = 'Alamat harus diisi.';
    }
    if (empty($tanggal_lahir)) {
        $errors[] = 'Tanggal lahir harus diisi.';
    }
    if (empty($jenis_kelamin)) {
        $errors[] = 'Jenis kelamin harus dipilih.';
    }

    // Validasi umur minimal 13 tahun
    if (!empty($tanggal_lahir)) {
        $age = date_diff(date_create($tanggal_lahir), date_create('today'))->y;
        if ($age < 13) {
            $errors[] = 'Anda harus berusia minimal 13 tahun untuk menggunakan SportBook.';
        }
    }

    if (empty($errors)) {
        $update = db()->prepare("UPDATE users SET no_hp = ?, alamat = ?, tanggal_lahir = ?, jenis_kelamin = ?, is_profile_complete = 1 WHERE user_id = ?");
        $update->execute([$no_hp, $alamat, $tanggal_lahir, $jenis_kelamin, $uid]);
        
        // Update session
        $_SESSION['no_hp'] = $no_hp;
        $_SESSION['alamat'] = $alamat;
        
        $success = 'Data diri berhasil disimpan!';
        
        // Redirect setelah sukses
        header("Refresh: 2; URL=dashboard.php");
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Lengkapi Data Diri — SportBook</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../../assets/css/style.css">
<style>
body {
    background: linear-gradient(135deg, var(--dark) 0%, var(--dark2) 100%);
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
}
.profile-wrap {
    max-width: 550px;
    width: 100%;
}
.profile-card {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 20px;
    padding: 40px;
}
.avatar-section {
    text-align: center;
    margin-bottom: 30px;
}
.avatar-icon {
    width: 80px;
    height: 80px;
    background: linear-gradient(135deg, var(--green), var(--green2));
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 2.5rem;
    margin-bottom: 15px;
}
.avatar-icon img {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    object-fit: cover;
}
.welcome-text {
    text-align: center;
    margin-bottom: 30px;
}
.welcome-text h2 {
    font-family: 'Syne', sans-serif;
    margin-bottom: 8px;
}
.welcome-text p {
    color: var(--muted);
    font-size: 0.9rem;
}
.info-note {
    background: rgba(88, 166, 255, 0.1);
    border: 1px solid rgba(88, 166, 255, 0.2);
    border-radius: 10px;
    padding: 12px 16px;
    margin-bottom: 20px;
    font-size: 0.85rem;
    color: var(--blue);
}
.info-note .icon {
    margin-right: 8px;
}
</style>
</head>
<body>
<div class="profile-wrap">
    <div class="profile-card">
        <div class="avatar-section">
            <div class="avatar-icon">
                <?php if ($_SESSION['avatar']): ?>
                    <img src="<?= htmlspecialchars($_SESSION['avatar']) ?>" alt="Avatar">
                <?php else: ?>
                    👤
                <?php endif; ?>
            </div>
            <h3><?= htmlspecialchars($_SESSION['nama']) ?></h3>
            <p style="color: var(--muted); font-size: 0.85rem;"><?= htmlspecialchars($_SESSION['email']) ?></p>
        </div>

        <div class="welcome-text">
            <h2>Selamat datang! 🎉</h2>
            <p>Sebelum menggunakan SportBook, lengkapi data diri Anda terlebih dahulu.</p>
        </div>

        <div class="info-note">
            <span class="icon">ℹ️</span> Data ini diperlukan untuk proses booking dan komunikasi.
        </div>

        <?php if ($errors): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $err): ?>
                    <div>• <?= htmlspecialchars($err) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success">
                <?= htmlspecialchars($success) ?>
                <div style="margin-top: 8px; font-size: 0.85rem;">Mengalihkan ke dashboard...</div>
            </div>
        <?php endif; ?>

        <?php if (!$success): ?>
        <form method="POST">
            <div class="form-group">
                <label>Nomor HP <span style="color: var(--red);">*</span></label>
                <input type="tel" name="no_hp" value="<?= htmlspecialchars($_POST['no_hp'] ?? '') ?>" 
                       placeholder="0812-3456-7890" required>
                <small style="color: var(--muted); font-size: 0.7rem;">Gunakan nomor WhatsApp aktif untuk komunikasi</small>
            </div>

            <div class="form-group">
                <label>Alamat Lengkap <span style="color: var(--red);">*</span></label>
                <textarea name="alamat" rows="3" placeholder="Jl. ..." required><?= htmlspecialchars($_POST['alamat'] ?? '') ?></textarea>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Tanggal Lahir <span style="color: var(--red);">*</span></label>
                    <input type="date" name="tanggal_lahir" value="<?= htmlspecialchars($_POST['tanggal_lahir'] ?? '') ?>" 
                           max="<?= date('Y-m-d', strtotime('-13 years')) ?>" required>
                    <small style="color: var(--muted); font-size: 0.7rem;">Minimal 13 tahun</small>
                </div>

                <div class="form-group">
                    <label>Jenis Kelamin <span style="color: var(--red);">*</span></label>
                    <select name="jenis_kelamin" required>
                        <option value="">Pilih</option>
                        <option value="Laki-laki" <?= (isset($_POST['jenis_kelamin']) && $_POST['jenis_kelamin'] == 'Laki-laki') ? 'selected' : '' ?>>Laki-laki</option>
                        <option value="Perempuan" <?= (isset($_POST['jenis_kelamin']) && $_POST['jenis_kelamin'] == 'Perempuan') ? 'selected' : '' ?>>Perempuan</option>
                    </select>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block" style="margin-top: 10px;">
                ✅ Simpan & Lanjutkan
            </button>
        </form>
        <?php endif; ?>
    </div>
</div>
</body>
</html>