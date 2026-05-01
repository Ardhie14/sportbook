<?php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
requireLogin();
// requireCompleteProfile(); // ← HAPUS BARIS INI (JANGAN PAKAI)

if (isAdmin()) { header('Location: ../admin/dashboard.php'); exit; }

$uid = $_SESSION['user_id'];

// Stats
$totalBooking = db()->prepare("SELECT COUNT(*) FROM booking WHERE user_id=?");
$totalBooking->execute([$uid]); $totalBooking = $totalBooking->fetchColumn();

$aktif = db()->prepare("SELECT COUNT(*) FROM booking WHERE user_id=? AND status_booking='Dikonfirmasi'");
$aktif->execute([$uid]); $aktif = $aktif->fetchColumn();

$totalBayar = db()->prepare("SELECT COALESCE(SUM(p.jumlah_bayar),0) FROM pembayaran p JOIN booking b ON b.booking_id=p.booking_id WHERE b.user_id=? AND p.status_pembayaran='Lunas'");
$totalBayar->execute([$uid]); $totalBayar = $totalBayar->fetchColumn();

// Recent bookings
$bookings = db()->prepare("SELECT b.*, l.nama_lapangan, l.jenis_lapangan, p.status_pembayaran FROM booking b JOIN lapangan l ON l.lapangan_id=b.lapangan_id LEFT JOIN pembayaran p ON p.booking_id=b.booking_id WHERE b.user_id=? ORDER BY b.created_at DESC LIMIT 5");
$bookings->execute([$uid]); $bookings = $bookings->fetchAll();

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Dashboard — SportBook</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>

<nav>
  <a class="logo" href="../../index.php">Sport<span>Book</span></a>
  <ul>
    <li><a href="dashboard.php" class="active">Dashboard</a></li>
    <li><a href="lapangan.php">Lapangan</a></li>
    <li><a href="booking.php">Booking Saya</a></li>
  </ul>
  <div style="display:flex;align-items:center;gap:12px">
    <?php if ($_SESSION['avatar']): ?>
      <img src="<?= htmlspecialchars($_SESSION['avatar']) ?>" class="nav-avatar">
    <?php endif; ?>
    <span style="font-size:.9rem"><?= htmlspecialchars($_SESSION['nama']) ?></span>
    <a href="../../auth/logout.php" class="btn btn-secondary btn-sm">Keluar</a>
  </div>
</nav>

<div class="layout">
  <div class="sidebar">
    <div class="sidebar-section">Menu</div>
    <a href="dashboard.php" class="active">🏠 Dashboard</a>
    <a href="lapangan.php">🏟️ Cari Lapangan</a>
    <a href="booking.php">📋 Booking Saya</a>
    
    <div class="sidebar-section">Keamanan</div>
    <a href="2fa_settings.php">🔒 Autentikasi 2FA</a>
    
    <div class="sidebar-section">Akun</div>
    <a href="../../auth/logout.php">🚪 Keluar</a>
  </div>

  <div class="main-content">
    <?php if ($flash): ?>
      <div class="alert alert-<?= $flash['type']==='success'?'success':'error' ?>"><?= htmlspecialchars($flash['msg']) ?></div>
    <?php endif; ?>

    <div class="page-header">
      <h1>Selamat datang, <?= htmlspecialchars($_SESSION['nama']) ?>! 👋</h1>
      <p>Kelola booking lapangan olahraga kamu di sini.</p>
    </div>

    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-label">Total Booking</div>
        <div class="stat-value blue"><?= $totalBooking ?></div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Booking Aktif</div>
        <div class="stat-value green"><?= $aktif ?></div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Total Pembayaran</div>
        <div class="stat-value yellow"><?= formatRupiah($totalBayar) ?></div>
      </div>
    </div>

    <div style="display:flex;gap:12px;margin-bottom:28px">
      <a href="lapangan.php" class="btn btn-primary">🏟️ Booking Lapangan Baru</a>
      <a href="booking.php" class="btn btn-secondary">📋 Lihat Semua Booking</a>
    </div>

    <div class="card">
      <div class="card-header">
        <div class="card-title">Booking Terbaru</div>
        <a href="booking.php" class="btn btn-secondary btn-sm">Lihat Semua</a>
      </div>
      <?php if ($bookings): ?>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Lapangan</th><th>Tanggal</th><th>Jam</th><th>Total</th><th>Status</th><th>Aksi</th></tr></thead>
          <tbody>
          <?php foreach ($bookings as $b): ?>
            <tr>
              <td>
                <div style="font-weight:500"><?= htmlspecialchars($b['nama_lapangan']) ?></div>
                <div style="color:var(--muted);font-size:.8rem"><?= htmlspecialchars($b['jenis_lapangan']) ?></div>
              </td>
              <td><?= date('d M Y', strtotime($b['tanggal_booking'])) ?></td>
              <td><?= substr($b['jam_mulai'],0,5) ?> – <?= substr($b['jam_selesai'],0,5) ?></td>
              <td style="color:var(--green)"><?= formatRupiah($b['total_harga']) ?></td>
              <td><?= statusBadge($b['status_booking']) ?></td>
              <td><a href="booking_detail.php?id=<?= $b['booking_id'] ?>" class="btn btn-secondary btn-sm">Detail</a></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php else: ?>
        <div class="empty-state">
          <div class="icon">📋</div>
          <p>Belum ada booking. <a href="lapangan.php" style="color:var(--green)">Booking sekarang!</a></p>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
</body>
</html>