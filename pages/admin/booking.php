<?php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
requireAdmin();

// Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id     = (int)($_POST['booking_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($action === 'konfirmasi') {
        db()->prepare("UPDATE booking SET status_booking='Dikonfirmasi' WHERE booking_id=?")->execute([$id]);
        flash('success', 'Booking #'.$id.' dikonfirmasi.');
    } elseif ($action === 'tolak') {
        db()->prepare("UPDATE booking SET status_booking='Dibatalkan' WHERE booking_id=?")->execute([$id]);
        flash('success', 'Booking #'.$id.' ditolak.');
    }
    header('Location: booking.php'); exit;
}

$status = $_GET['status'] ?? '';
$sql    = "SELECT b.*,u.nama as nama_user,u.no_hp,l.nama_lapangan,l.jenis_lapangan,p.status_pembayaran FROM booking b JOIN users u ON u.user_id=b.user_id JOIN lapangan l ON l.lapangan_id=b.lapangan_id LEFT JOIN pembayaran p ON p.booking_id=b.booking_id WHERE 1=1";
$params = [];
if ($status) { $sql .= " AND b.status_booking=?"; $params[] = $status; }
$sql .= " ORDER BY b.created_at DESC";
$stmt = db()->prepare($sql); $stmt->execute($params); $bookings = $stmt->fetchAll();
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Kelola Booking — Admin SportBook</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
<nav>
  <a class="logo" href="dashboard.php">Sport<span>Book</span> <span style="font-size:.7rem;background:rgba(0,200,83,0.15);color:var(--green);padding:2px 8px;border-radius:10px;font-family:'DM Sans',sans-serif">Admin</span></a>
  <ul>
    <li><a href="dashboard.php">Dashboard</a></li>
    <li><a href="booking.php" class="active">Booking</a></li>
    <li><a href="lapangan.php">Lapangan</a></li>
    <li><a href="users.php">Users</a></li>
  </ul>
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
    <?php if ($flash): ?><div class="alert alert-<?= $flash['type']==='success'?'success':'error' ?>"><?= htmlspecialchars($flash['msg']) ?></div><?php endif; ?>

    <div class="page-header">
      <h1>Kelola Booking 📋</h1>
      <p>Konfirmasi dan kelola semua booking</p>
    </div>

    <div style="display:flex;gap:8px;margin-bottom:20px;flex-wrap:wrap">
      <?php foreach ([''=>'Semua','Menunggu'=>'Menunggu','Dikonfirmasi'=>'Dikonfirmasi','Dibatalkan'=>'Dibatalkan'] as $v=>$l): ?>
        <a href="?status=<?= $v ?>" class="btn btn-sm <?= $status===$v?'btn-primary':'btn-secondary' ?>"><?= $l ?></a>
      <?php endforeach; ?>
    </div>

    <div class="card">
      <div class="table-wrap">
        <table>
          <thead><tr><th>#</th><th>User</th><th>Lapangan</th><th>Tanggal & Jam</th><th>Total</th><th>Status</th><th>Pembayaran</th><th>Aksi</th></tr></thead>
          <tbody>
          <?php if ($bookings): foreach ($bookings as $b): ?>
            <tr>
              <td style="color:var(--muted)"><?= $b['booking_id'] ?></td>
              <td>
                <div style="font-weight:500"><?= htmlspecialchars($b['nama_user']) ?></div>
                <div style="color:var(--muted);font-size:.8rem"><?= htmlspecialchars($b['no_hp'] ?? '-') ?></div>
              </td>
              <td>
                <div><?= htmlspecialchars($b['nama_lapangan']) ?></div>
                <div style="color:var(--muted);font-size:.8rem"><?= htmlspecialchars($b['jenis_lapangan']) ?></div>
              </td>
              <td>
                <div><?= date('d M Y', strtotime($b['tanggal_booking'])) ?></div>
                <div style="color:var(--muted);font-size:.8rem"><?= substr($b['jam_mulai'],0,5) ?>–<?= substr($b['jam_selesai'],0,5) ?></div>
              </td>
              <td style="color:var(--green);font-weight:600"><?= formatRupiah($b['total_harga']) ?></td>
              <td><?= statusBadge($b['status_booking']) ?></td>
              <td><?= $b['status_pembayaran'] ? statusBadge($b['status_pembayaran']) : '<span class="badge badge-muted">Belum</span>' ?></td>
              <td style="white-space:nowrap">
                <a href="booking_detail.php?id=<?= $b['booking_id'] ?>" class="btn btn-secondary btn-sm">Detail</a>
                <?php if ($b['status_booking']==='Menunggu'): ?>
                  <form method="POST" style="display:inline">
                    <input type="hidden" name="booking_id" value="<?= $b['booking_id'] ?>">
                    <input type="hidden" name="action" value="konfirmasi">
                    <button class="btn btn-primary btn-sm" onclick="return confirm('Konfirmasi booking ini?')">✓ OK</button>
                  </form>
                  <form method="POST" style="display:inline">
                    <input type="hidden" name="booking_id" value="<?= $b['booking_id'] ?>">
                    <input type="hidden" name="action" value="tolak">
                    <button class="btn btn-danger btn-sm" onclick="return confirm('Tolak booking ini?')">✗ Tolak</button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; else: ?>
            <tr><td colspan="8"><div class="empty-state"><div class="icon">📋</div><p>Tidak ada booking.</p></div></td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
</body>
</html>
