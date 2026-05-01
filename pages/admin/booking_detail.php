<?php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
requireAdmin();

$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare("SELECT b.*,u.nama as nama_user,u.email as email_user,u.no_hp,l.nama_lapangan,l.jenis_lapangan,l.lokasi,l.harga_per_jam,p.status_pembayaran,p.metode_pembayaran,p.bukti_pembayaran,p.tanggal_bayar,p.pembayaran_id FROM booking b JOIN users u ON u.user_id=b.user_id JOIN lapangan l ON l.lapangan_id=b.lapangan_id LEFT JOIN pembayaran p ON p.booking_id=b.booking_id WHERE b.booking_id=?");
$stmt->execute([$id]); $b = $stmt->fetch();
if (!$b) { header('Location: booking.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'konfirmasi') {
        db()->prepare("UPDATE booking SET status_booking='Dikonfirmasi' WHERE booking_id=?")->execute([$id]);
        flash('success','Booking dikonfirmasi.');
    } elseif ($action === 'tolak') {
        db()->prepare("UPDATE booking SET status_booking='Dibatalkan' WHERE booking_id=?")->execute([$id]);
        flash('success','Booking ditolak.');
    } elseif ($action === 'lunas' && $b['pembayaran_id']) {
        db()->prepare("UPDATE pembayaran SET status_pembayaran='Lunas',tanggal_bayar=? WHERE pembayaran_id=?")->execute([date('Y-m-d'),$b['pembayaran_id']]);
        db()->prepare("UPDATE booking SET status_booking='Dikonfirmasi' WHERE booking_id=?")->execute([$id]);
        flash('success','Pembayaran dikonfirmasi lunas.');
    }
    header("Location: booking_detail.php?id=$id"); exit;
}
$flash = getFlash();
$icons = ['Futsal'=>'⚽','Badminton'=>'🏸','Basket'=>'🏀','Tenis'=>'🎾'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Detail Booking #<?= $id ?> — Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
<nav>
  <a class="logo" href="dashboard.php">Sport<span>Book</span> <span style="font-size:.7rem;background:rgba(0,200,83,0.15);color:var(--green);padding:2px 8px;border-radius:10px;font-family:'DM Sans',sans-serif">Admin</span></a>
  <ul><li><a href="dashboard.php">Dashboard</a></li><li><a href="booking.php" class="active">Booking</a></li><li><a href="lapangan.php">Lapangan</a></li><li><a href="users.php">Users</a></li></ul>
  <a href="../../auth/logout.php" class="btn btn-secondary btn-sm">Keluar</a>
</nav>
<div class="layout">
  <div class="sidebar">
    <div class="sidebar-section">Admin Panel</div>
    <a href="dashboard.php">📊 Dashboard</a>
    <a href="booking.php" class="active">📋 Kelola Booking</a>
    <a href="pembayaran.php">💳 Pembayaran</a>
    <a href="lapangan.php">🏟️ Kelola Lapangan</a>
    <a href="users.php">👥 Kelola Users</a>
    <div class="sidebar-section">Sistem</div>
    <a href="../../auth/logout.php">🚪 Keluar</a>
  </div>
  <div class="main-content">
    <div style="max-width:640px">
      <?php if ($flash): ?><div class="alert alert-<?= $flash['type']==='success'?'success':'error' ?>"><?= htmlspecialchars($flash['msg']) ?></div><?php endif; ?>
      <div class="page-header">
        <a href="booking.php" style="color:var(--muted);text-decoration:none;font-size:.9rem">← Semua Booking</a>
        <h1 style="margin-top:8px">Detail Booking #<?= $id ?></h1>
      </div>

      <div class="card" style="margin-bottom:16px">
        <div class="card-title" style="margin-bottom:16px">Info Booking</div>
        <div style="display:grid;gap:10px;font-size:.9rem">
          <div style="display:flex;justify-content:space-between"><span style="color:var(--muted)">Status</span><?= statusBadge($b['status_booking']) ?></div>
          <div style="display:flex;justify-content:space-between"><span style="color:var(--muted)">Lapangan</span><span><?= htmlspecialchars($b['nama_lapangan']) ?> (<?= $b['jenis_lapangan'] ?>)</span></div>
          <div style="display:flex;justify-content:space-between"><span style="color:var(--muted)">Tanggal</span><span><?= date('d M Y', strtotime($b['tanggal_booking'])) ?></span></div>
          <div style="display:flex;justify-content:space-between"><span style="color:var(--muted)">Waktu</span><span><?= substr($b['jam_mulai'],0,5) ?> – <?= substr($b['jam_selesai'],0,5) ?></span></div>
          <div style="display:flex;justify-content:space-between;border-top:1px solid var(--border);padding-top:10px"><span style="font-weight:600">Total</span><span style="color:var(--green);font-weight:700"><?= formatRupiah($b['total_harga']) ?></span></div>
        </div>
      </div>

      <div class="card" style="margin-bottom:16px">
        <div class="card-title" style="margin-bottom:16px">Info User</div>
        <div style="display:grid;gap:8px;font-size:.9rem">
          <div style="display:flex;justify-content:space-between"><span style="color:var(--muted)">Nama</span><span><?= htmlspecialchars($b['nama_user']) ?></span></div>
          <div style="display:flex;justify-content:space-between"><span style="color:var(--muted)">Email</span><span><?= htmlspecialchars($b['email_user']) ?></span></div>
          <div style="display:flex;justify-content:space-between"><span style="color:var(--muted)">No HP</span><span><?= htmlspecialchars($b['no_hp'] ?? '-') ?></span></div>
        </div>
      </div>

      <div class="card" style="margin-bottom:16px">
        <div class="card-title" style="margin-bottom:16px">Pembayaran</div>
        <?php if ($b['status_pembayaran']): ?>
          <div style="display:grid;gap:8px;font-size:.9rem;margin-bottom:14px">
            <div style="display:flex;justify-content:space-between"><span style="color:var(--muted)">Status</span><?= statusBadge($b['status_pembayaran']) ?></div>
            <div style="display:flex;justify-content:space-between"><span style="color:var(--muted)">Metode</span><span><?= htmlspecialchars($b['metode_pembayaran']) ?></span></div>
            <?php if ($b['tanggal_bayar']): ?><div style="display:flex;justify-content:space-between"><span style="color:var(--muted)">Tgl Bayar</span><span><?= date('d M Y', strtotime($b['tanggal_bayar'])) ?></span></div><?php endif; ?>
          </div>
          <?php if ($b['bukti_pembayaran']): ?>
            <div style="margin-bottom:14px">
              <span style="color:var(--muted);font-size:.85rem">Bukti Pembayaran:</span><br>
              <?php $ext = pathinfo($b['bukti_pembayaran'], PATHINFO_EXTENSION); ?>
              <?php if (in_array(strtolower($ext), ['jpg','jpeg','png'])): ?>
                <img src="../../uploads/bukti_pembayaran/<?= htmlspecialchars($b['bukti_pembayaran']) ?>" style="max-width:100%;border-radius:8px;margin-top:8px;border:1px solid var(--border)">
              <?php else: ?>
                <a href="../../uploads/bukti_pembayaran/<?= htmlspecialchars($b['bukti_pembayaran']) ?>" target="_blank" class="btn btn-secondary btn-sm" style="margin-top:8px">📄 Lihat PDF</a>
              <?php endif; ?>
            </div>
          <?php endif; ?>
          <?php if ($b['status_pembayaran']==='Pending'): ?>
            <form method="POST" onsubmit="return confirm('Konfirmasi pembayaran ini sebagai Lunas?')">
              <input type="hidden" name="action" value="lunas">
              <button class="btn btn-primary">✅ Konfirmasi Lunas</button>
            </form>
          <?php endif; ?>
        <?php else: ?>
          <div style="color:var(--muted);font-size:.9rem">Belum ada pembayaran dari user.</div>
        <?php endif; ?>
      </div>

      <?php if ($b['status_booking']==='Menunggu'): ?>
        <div style="display:flex;gap:10px">
          <form method="POST" onsubmit="return confirm('Konfirmasi booking ini?')">
            <input type="hidden" name="action" value="konfirmasi">
            <button class="btn btn-primary">✅ Konfirmasi Booking</button>
          </form>
          <form method="POST" onsubmit="return confirm('Tolak booking ini?')">
            <input type="hidden" name="action" value="tolak">
            <button class="btn btn-danger">✗ Tolak Booking</button>
          </form>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
</body>
</html>
