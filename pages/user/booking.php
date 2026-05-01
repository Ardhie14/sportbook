<?php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
requireLogin();
// requireCompleteProfile(); // HAPUS ATAU KOMENTAR BARIS INI

$uid = $_SESSION['user_id'];
$status = $_GET['status'] ?? '';

$sql = "SELECT b.*,l.nama_lapangan,l.jenis_lapangan,p.status_pembayaran FROM booking b JOIN lapangan l ON l.lapangan_id=b.lapangan_id LEFT JOIN pembayaran p ON p.booking_id=b.booking_id WHERE b.user_id=?";
$params = [$uid];
if ($status) { $sql .= " AND b.status_booking=?"; $params[] = $status; }
$sql .= " ORDER BY b.created_at DESC";
$stmt = db()->prepare($sql); $stmt->execute($params); $bookings = $stmt->fetchAll();

// Cancel action
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['cancel_id'])) {
    $cid = (int)$_POST['cancel_id'];
    db()->prepare("UPDATE booking SET status_booking='Dibatalkan' WHERE booking_id=? AND user_id=? AND status_booking='Menunggu'")->execute([$cid,$uid]);
    flash('success','Booking berhasil dibatalkan.');
    header('Location: booking.php'); exit;
}
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Booking Saya — SportBook</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
<nav>
  <a class="logo" href="../../index.php">Sport<span>Book</span></a>
  <ul>
    <li><a href="dashboard.php">Dashboard</a></li>
    <li><a href="lapangan.php">Lapangan</a></li>
    <li><a href="booking.php" class="active">Booking Saya</a></li>
  </ul>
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
    <?php if ($flash): ?><div class="alert alert-<?= $flash['type']==='success'?'success':'error' ?>"><?= htmlspecialchars($flash['msg']) ?></div><?php endif; ?>

    <div class="page-header-row page-header">
      <div>
        <h1>Booking Saya 📋</h1>
        <p>Riwayat dan status booking kamu</p>
      </div>
      <a href="lapangan.php" class="btn btn-primary">+ Booking Baru</a>
    </div>

    <!-- Filter status -->
    <div style="display:flex;gap:8px;margin-bottom:20px;flex-wrap:wrap">
      <?php foreach ([''=>'Semua','Menunggu'=>'Menunggu','Dikonfirmasi'=>'Dikonfirmasi','Dibatalkan'=>'Dibatalkan'] as $v=>$l): ?>
        <a href="?status=<?= $v ?>" class="btn btn-sm <?= $status===$v?'btn-primary':'btn-secondary' ?>"><?= $l ?></a>
      <?php endforeach; ?>
    </div>

    <div class="card">
      <?php if ($bookings): ?>
      <div class="table-wrap">
        <table>
          <thead><tr><th>#</th><th>Lapangan</th><th>Tanggal</th><th>Jam</th><th>Total</th><th>Status Booking</th><th>Pembayaran</th><th>Aksi</th></tr></thead>
          <tbody>
          <?php foreach ($bookings as $b): ?>
            <tr>
              <td style="color:var(--muted)"><?= $b['booking_id'] ?></td>
              <td>
                <div style="font-weight:500"><?= htmlspecialchars($b['nama_lapangan']) ?></div>
                <div style="color:var(--muted);font-size:.8rem"><?= htmlspecialchars($b['jenis_lapangan']) ?></div>
              </td>
              <td><?= date('d M Y', strtotime($b['tanggal_booking'])) ?></td>
              <td style="white-space:nowrap"><?= substr($b['jam_mulai'],0,5) ?>–<?= substr($b['jam_selesai'],0,5) ?></td>
              <td style="color:var(--green);font-weight:600"><?= formatRupiah($b['total_harga']) ?></td>
              <td><?= statusBadge($b['status_booking']) ?></td>
              <td><?= $b['status_pembayaran'] ? statusBadge($b['status_pembayaran']) : '<span class="badge badge-muted">Belum Bayar</span>' ?></td>
              <td style="white-space:nowrap">
                <a href="booking_detail.php?id=<?= $b['booking_id'] ?>" class="btn btn-secondary btn-sm">Detail</a>
                <?php if ($b['status_booking']==='Menunggu' && !$b['status_pembayaran']): ?>
                  <a href="pembayaran.php?id=<?= $b['booking_id'] ?>" class="btn btn-primary btn-sm">Bayar</a>
                <?php endif; ?>
                <?php if ($b['status_booking']==='Menunggu'): ?>
                  <form method="POST" style="display:inline" onsubmit="return confirm('Batalkan booking ini?')">
                    <input type="hidden" name="cancel_id" value="<?= $b['booking_id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm">Batal</button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php else: ?>
        <div class="empty-state">
          <div class="icon">📋</div>
          <h3>Belum ada booking</h3>
          <p><a href="lapangan.php" style="color:var(--green)">Booking lapangan sekarang!</a></p>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
</body>
</html>