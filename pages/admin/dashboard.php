<?php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
requireAdmin();

// Stats
$totalBooking   = db()->query("SELECT COUNT(*) FROM booking")->fetchColumn();
$menunggu       = db()->query("SELECT COUNT(*) FROM booking WHERE status_booking='Menunggu'")->fetchColumn();
$dikonfirmasi   = db()->query("SELECT COUNT(*) FROM booking WHERE status_booking='Dikonfirmasi'")->fetchColumn();
$totalUser      = db()->query("SELECT COUNT(*) FROM users WHERE role='user'")->fetchColumn();
$totalLapangan  = db()->query("SELECT COUNT(*) FROM lapangan")->fetchColumn();
$totalPendapatan= db()->query("SELECT COALESCE(SUM(jumlah_bayar),0) FROM pembayaran WHERE status_pembayaran='Lunas'")->fetchColumn();
$pendingBayar   = db()->query("SELECT COUNT(*) FROM pembayaran WHERE status_pembayaran='Pending'")->fetchColumn();

// Booking terbaru
$bookings = db()->query("SELECT b.*,u.nama as nama_user,l.nama_lapangan,p.status_pembayaran FROM booking b JOIN users u ON u.user_id=b.user_id JOIN lapangan l ON l.lapangan_id=b.lapangan_id LEFT JOIN pembayaran p ON p.booking_id=b.booking_id ORDER BY b.created_at DESC LIMIT 8")->fetchAll();
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin Dashboard — SportBook</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
<nav>
  <a class="logo" href="dashboard.php">Sport<span>Book</span> <span style="font-size:.7rem;background:rgba(0,200,83,0.15);color:var(--green);padding:2px 8px;border-radius:10px;font-family:'DM Sans',sans-serif;font-weight:500">Admin</span></a>
  <ul>
    <li><a href="dashboard.php" class="active">Dashboard</a></li>
    <li><a href="booking.php">Booking</a></li>
    <li><a href="lapangan.php">Lapangan</a></li>
    <li><a href="users.php">Users</a></li>
  </ul>
  <div style="display:flex;align-items:center;gap:10px">
    <span style="font-size:.85rem;color:var(--muted)"><?= htmlspecialchars($_SESSION['nama']) ?></span>
    <a href="../../auth/logout.php" class="btn btn-secondary btn-sm">Keluar</a>
  </div>
</nav>

<div class="layout">
  <div class="sidebar">
    <div class="sidebar-section">Admin Panel</div>
    <a href="dashboard.php" class="active">📊 Dashboard</a>
    <a href="booking.php">📋 Kelola Booking <?php if($menunggu>0): ?><span style="background:var(--yellow);color:#000;font-size:.7rem;padding:1px 6px;border-radius:10px;margin-left:4px"><?=$menunggu?></span><?php endif; ?></a>
    <a href="pembayaran.php">💳 Pembayaran <?php if($pendingBayar>0): ?><span style="background:var(--yellow);color:#000;font-size:.7rem;padding:1px 6px;border-radius:10px;margin-left:4px"><?=$pendingBayar?></span><?php endif; ?></a>
    <a href="lapangan.php">🏟️ Kelola Lapangan</a>
    <a href="users.php">👥 Kelola Users</a>
    <div class="sidebar-section">Sistem</div>
    <a href="../../auth/logout.php">🚪 Keluar</a>
  </div>

  <div class="main-content">
    <?php if ($flash): ?><div class="alert alert-<?= $flash['type']==='success'?'success':'error' ?>"><?= htmlspecialchars($flash['msg']) ?></div><?php endif; ?>

    <div class="page-header">
      <h1>Dashboard Admin 📊</h1>
      <p>Ringkasan aktivitas SportBook</p>
    </div>

    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-label">Total Booking</div>
        <div class="stat-value blue"><?= $totalBooking ?></div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Menunggu Konfirmasi</div>
        <div class="stat-value yellow"><?= $menunggu ?></div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Booking Aktif</div>
        <div class="stat-value green"><?= $dikonfirmasi ?></div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Total Pendapatan</div>
        <div class="stat-value green" style="font-size:1.2rem"><?= formatRupiah($totalPendapatan) ?></div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Total User</div>
        <div class="stat-value blue"><?= $totalUser ?></div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Total Lapangan</div>
        <div class="stat-value"><?= $totalLapangan ?></div>
      </div>
    </div>

    <!-- Quick Actions -->
    <div style="display:flex;gap:12px;margin-bottom:28px;flex-wrap:wrap">
      <a href="booking.php?status=Menunggu" class="btn btn-primary">⚡ Konfirmasi Booking</a>
      <a href="pembayaran.php?status=Pending" class="btn btn-secondary">💳 Cek Pembayaran</a>
      <a href="lapangan.php?action=add" class="btn btn-secondary">+ Tambah Lapangan</a>
    </div>

    <div class="card">
      <div class="card-header">
        <div class="card-title">Booking Terbaru</div>
        <a href="booking.php" class="btn btn-secondary btn-sm">Lihat Semua</a>
      </div>
      <div class="table-wrap">
        <table>
          <thead><tr><th>#</th><th>User</th><th>Lapangan</th><th>Tanggal</th><th>Total</th><th>Status</th><th>Pembayaran</th><th>Aksi</th></tr></thead>
          <tbody>
          <?php foreach ($bookings as $b): ?>
            <tr>
              <td style="color:var(--muted)"><?= $b['booking_id'] ?></td>
              <td><?= htmlspecialchars($b['nama_user']) ?></td>
              <td><?= htmlspecialchars($b['nama_lapangan']) ?></td>
              <td><?= date('d M', strtotime($b['tanggal_booking'])) ?> <?= substr($b['jam_mulai'],0,5) ?>–<?= substr($b['jam_selesai'],0,5) ?></td>
              <td style="color:var(--green)"><?= formatRupiah($b['total_harga']) ?></td>
              <td><?= statusBadge($b['status_booking']) ?></td>
              <td><?= $b['status_pembayaran'] ? statusBadge($b['status_pembayaran']) : '<span class="badge badge-muted">Belum</span>' ?></td>
              <td><a href="booking_detail.php?id=<?= $b['booking_id'] ?>" class="btn btn-secondary btn-sm">Detail</a></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
</body>
</html>
