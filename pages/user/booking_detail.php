<?php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
requireLogin();
requireCompleteProfile(); // TAMBAHKAN INI

$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare("SELECT b.*,l.nama_lapangan,l.jenis_lapangan,l.lokasi,l.harga_per_jam,p.status_pembayaran,p.metode_pembayaran,p.bukti_pembayaran,p.tanggal_bayar FROM booking b JOIN lapangan l ON l.lapangan_id=b.lapangan_id LEFT JOIN pembayaran p ON p.booking_id=b.booking_id WHERE b.booking_id=? AND b.user_id=?");
$stmt->execute([$id, $_SESSION['user_id']]);
$b = $stmt->fetch();
if (!$b) { header('Location: booking.php'); exit; }
$flash = getFlash();
$icons = ['Futsal'=>'⚽','Badminton'=>'🏸','Basket'=>'🏀','Tenis'=>'🎾'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Detail Booking — SportBook</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
<nav>
  <a class="logo" href="../../index.php">Sport<span>Book</span></a>
  <ul><li><a href="dashboard.php">Dashboard</a></li><li><a href="lapangan.php">Lapangan</a></li><li><a href="booking.php" class="active">Booking Saya</a></li></ul>
  <a href="../../auth/logout.php" class="btn btn-secondary btn-sm">Keluar</a>
</nav>
<div class="layout">
  <div class="sidebar">
    <div class="sidebar-section">Menu</div>
    <a href="dashboard.php">🏠 Dashboard</a>
    <a href="lapangan.php">🏟️ Cari Lapangan</a>
    <a href="booking.php" class="active">📋 Booking Saya</a>
    
    <div class="sidebar-section">Keamanan</div>
    <a href="2fa_settings.php">🔒 Autentikasi 2FA</a>
    
    <div class="sidebar-section">Akun</div>
    <a href="../../auth/logout.php">🚪 Keluar</a>
  </div>
  <div class="main-content">
    <div style="max-width:600px">
      <?php if ($flash): ?><div class="alert alert-<?= $flash['type']==='success'?'success':'error' ?>"><?= htmlspecialchars($flash['msg']) ?></div><?php endif; ?>
      <div class="page-header">
        <a href="booking.php" style="color:var(--muted);text-decoration:none;font-size:.9rem">← Riwayat Booking</a>
        <h1 style="margin-top:8px">Detail Booking #<?= $b['booking_id'] ?></h1>
      </div>

      <div class="card" style="margin-bottom:16px">
        <div style="display:flex;align-items:center;gap:16px;margin-bottom:16px">
          <div style="font-size:2.5rem"><?= $icons[$b['jenis_lapangan']] ?? '🏟️' ?></div>
          <div>
            <div style="font-family:'Syne',sans-serif;font-weight:700;font-size:1.1rem"><?= htmlspecialchars($b['nama_lapangan']) ?></div>
            <div style="color:var(--muted);font-size:.85rem"><?= htmlspecialchars($b['jenis_lapangan']) ?> • 📍 <?= htmlspecialchars($b['lokasi']) ?></div>
          </div>
        </div>
        <div style="display:grid;gap:10px;font-size:.9rem">
          <div style="display:flex;justify-content:space-between"><span style="color:var(--muted)">Status Booking</span><?= statusBadge($b['status_booking']) ?></div>
          <div style="display:flex;justify-content:space-between"><span style="color:var(--muted)">Tanggal</span><span><?= date('d M Y', strtotime($b['tanggal_booking'])) ?></span></div>
          <div style="display:flex;justify-content:space-between"><span style="color:var(--muted)">Waktu</span><span><?= substr($b['jam_mulai'],0,5) ?> – <?= substr($b['jam_selesai'],0,5) ?></span></div>
          <div style="display:flex;justify-content:space-between"><span style="color:var(--muted)">Harga/Jam</span><span><?= formatRupiah($b['harga_per_jam']) ?></span></div>
          <?php if ($b['catatan']): ?><div style="display:flex;justify-content:space-between"><span style="color:var(--muted)">Catatan</span><span><?= htmlspecialchars($b['catatan']) ?></span></div><?php endif; ?>
          <div style="display:flex;justify-content:space-between;border-top:1px solid var(--border);padding-top:10px;font-size:1rem">
            <span style="font-weight:600">Total Harga</span>
            <span style="color:var(--green);font-weight:700;font-size:1.1rem"><?= formatRupiah($b['total_harga']) ?></span>
          </div>
        </div>
      </div>

      <!-- Status Pembayaran -->
      <div class="card">
        <div class="card-title" style="margin-bottom:14px">Status Pembayaran</div>
        <?php if ($b['status_pembayaran'] === 'Lunas'): ?>
          <div class="alert alert-success">✅ Pembayaran Lunas — <?= date('d M Y', strtotime($b['tanggal_bayar'])) ?></div>
          <div style="font-size:.9rem;color:var(--muted)">Metode: <?= htmlspecialchars($b['metode_pembayaran']) ?></div>
        <?php elseif ($b['status_pembayaran'] === 'Pending'): ?>
          <div class="alert alert-warning">⏳ Menunggu konfirmasi admin</div>
          <div style="font-size:.9rem;color:var(--muted)">Metode: <?= htmlspecialchars($b['metode_pembayaran']) ?></div>
          <?php if ($b['bukti_pembayaran']): ?>
            <div style="margin-top:10px;font-size:.9rem">
              Bukti: <a href="../../uploads/bukti_pembayaran/<?= htmlspecialchars($b['bukti_pembayaran']) ?>" target="_blank" style="color:var(--blue)">Lihat File</a>
            </div>
          <?php endif; ?>
        <?php elseif ($b['status_booking'] !== 'Dibatalkan'): ?>
          <div style="color:var(--muted);margin-bottom:12px;font-size:.9rem">Belum ada pembayaran.</div>
          <a href="pembayaran.php?id=<?= $b['booking_id'] ?>" class="btn btn-primary">💳 Bayar Sekarang</a>
        <?php else: ?>
          <div style="color:var(--muted);font-size:.9rem">Booking ini dibatalkan.</div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
</body>
</html>