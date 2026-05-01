<?php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
requireLogin();
// requireCompleteProfile(); // HAPUS ATAU KOMENTAR BARIS INI

$jenis  = $_GET['jenis'] ?? '';
$search = $_GET['search'] ?? '';

$sql    = "SELECT * FROM lapangan WHERE status_lapangan='Tersedia'";
$params = [];
if ($jenis)  { $sql .= " AND jenis_lapangan=?"; $params[] = $jenis; }
if ($search) { $sql .= " AND nama_lapangan LIKE ?"; $params[] = "%$search%"; }
$sql .= " ORDER BY jenis_lapangan, nama_lapangan";

$stmt = db()->prepare($sql); $stmt->execute($params); $lapangans = $stmt->fetchAll();
$jenisList = db()->query("SELECT DISTINCT jenis_lapangan FROM lapangan WHERE status_lapangan='Tersedia' ORDER BY jenis_lapangan")->fetchAll(PDO::FETCH_COLUMN);

$icons = ['Futsal'=>'⚽','Badminton'=>'🏸','Basket'=>'🏀','Tenis'=>'🎾','Voli'=>'🏐'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Cari Lapangan — SportBook</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
<nav>
  <a class="logo" href="../../index.php">Sport<span>Book</span></a>
  <ul>
    <li><a href="dashboard.php">Dashboard</a></li>
    <li><a href="lapangan.php" class="active">Lapangan</a></li>
    <li><a href="booking.php">Booking Saya</a></li>
  </ul>
  <div style="display:flex;align-items:center;gap:12px">
    <?php if ($_SESSION['avatar']): ?><img src="<?= htmlspecialchars($_SESSION['avatar']) ?>" class="nav-avatar"><?php endif; ?>
    <a href="../../auth/logout.php" class="btn btn-secondary btn-sm">Keluar</a>
  </div>
</nav>

<div class="layout">
  <div class="sidebar">
    <div class="sidebar-section">Menu</div>
    <a href="dashboard.php">🏠 Dashboard</a>
    <a href="lapangan.php" class="active">🏟️ Cari Lapangan</a>
    <a href="booking.php">📋 Booking Saya</a>
    
    <div class="sidebar-section">Keamanan</div>
    <a href="2fa_settings.php">🔒 Autentikasi 2FA</a>
    
    <div class="sidebar-section">Akun</div>
    <a href="../../auth/logout.php">🚪 Keluar</a>
  </div>

  <div class="main-content">
    <div class="page-header">
      <h1>Pilih Lapangan 🏟️</h1>
      <p>Temukan lapangan olahraga favoritmu</p>
    </div>

    <!-- Filter -->
    <form method="GET" style="display:flex;gap:12px;margin-bottom:24px;flex-wrap:wrap">
      <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Cari nama lapangan..." style="width:auto;flex:1;min-width:200px">
      <select name="jenis" style="width:auto">
        <option value="">Semua Jenis</option>
        <?php foreach ($jenisList as $j): ?>
          <option value="<?= $j ?>" <?= $jenis===$j?'selected':'' ?>><?= $j ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-primary">Filter</button>
      <?php if ($jenis||$search): ?>
        <a href="lapangan.php" class="btn btn-secondary">Reset</a>
      <?php endif; ?>
    </form>

    <?php if ($lapangans): ?>
    <div class="lapangan-grid">
      <?php foreach ($lapangans as $l): ?>
        <div class="lapangan-card">
          <div class="lapangan-icon"><?= $icons[$l['jenis_lapangan']] ?? '🏟️' ?></div>
          <div class="lapangan-body">
            <div class="lapangan-nama"><?= htmlspecialchars($l['nama_lapangan']) ?></div>
            <div class="lapangan-jenis"><?= htmlspecialchars($l['jenis_lapangan']) ?></div>
            <div class="lapangan-harga"><?= formatRupiah($l['harga_per_jam']) ?>/jam</div>
            <div style="color:var(--muted);font-size:.82rem;margin-bottom:12px">📍 <?= htmlspecialchars($l['lokasi']) ?></div>
            <?php if ($l['keterangan']): ?>
              <div style="color:var(--muted);font-size:.82rem;margin-bottom:12px"><?= htmlspecialchars($l['keterangan']) ?></div>
            <?php endif; ?>
            <a href="booking_form.php?id=<?= $l['lapangan_id'] ?>" class="btn btn-primary btn-block btn-sm">Booking Sekarang</a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
      <div class="empty-state">
        <div class="icon">🔍</div>
        <h3>Lapangan tidak ditemukan</h3>
        <p>Coba ubah filter pencarian kamu</p>
      </div>
    <?php endif; ?>
  </div>
</div>
</body>
</html>