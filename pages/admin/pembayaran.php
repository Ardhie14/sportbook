<?php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pid    = (int)$_POST['pembayaran_id'];
    $action = $_POST['action'] ?? '';
    if ($action === 'lunas') {
        $p = db()->prepare("SELECT booking_id FROM pembayaran WHERE pembayaran_id=?");
        $p->execute([$pid]); $row = $p->fetch();
        db()->prepare("UPDATE pembayaran SET status_pembayaran='Lunas',tanggal_bayar=? WHERE pembayaran_id=?")->execute([date('Y-m-d'),$pid]);
        db()->prepare("UPDATE booking SET status_booking='Dikonfirmasi' WHERE booking_id=?")->execute([$row['booking_id']]);
        flash('success','Pembayaran dikonfirmasi lunas.');
    } elseif ($action === 'tolak') {
        db()->prepare("UPDATE pembayaran SET status_pembayaran='Ditolak' WHERE pembayaran_id=?")->execute([$pid]);
        flash('warning','Pembayaran ditolak.');
    }
    header('Location: pembayaran.php'); exit;
}

$status = $_GET['status'] ?? '';
$sql = "SELECT p.*,b.tanggal_booking,b.jam_mulai,b.jam_selesai,b.total_harga,b.status_booking,u.nama as nama_user,l.nama_lapangan FROM pembayaran p JOIN booking b ON b.booking_id=p.booking_id JOIN users u ON u.user_id=b.user_id JOIN lapangan l ON l.lapangan_id=b.lapangan_id WHERE 1=1";
$params = [];
if ($status) { $sql .= " AND p.status_pembayaran=?"; $params[] = $status; }
$sql .= " ORDER BY p.created_at DESC";
$stmt = db()->prepare($sql); $stmt->execute($params); $list = $stmt->fetchAll();
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Kelola Pembayaran — Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
<nav>
  <a class="logo" href="dashboard.php">Sport<span>Book</span> <span style="font-size:.7rem;background:rgba(0,200,83,0.15);color:var(--green);padding:2px 8px;border-radius:10px;font-family:'DM Sans',sans-serif">Admin</span></a>
  <ul><li><a href="dashboard.php">Dashboard</a></li><li><a href="booking.php">Booking</a></li><li><a href="lapangan.php">Lapangan</a></li><li><a href="users.php">Users</a></li></ul>
  <a href="../../auth/logout.php" class="btn btn-secondary btn-sm">Keluar</a>
</nav>
<div class="layout">
  <div class="sidebar">
    <div class="sidebar-section">Admin Panel</div>
    <a href="dashboard.php">📊 Dashboard</a>
    <a href="booking.php">📋 Kelola Booking</a>
    <a href="pembayaran.php" class="active">💳 Pembayaran</a>
    <a href="lapangan.php">🏟️ Kelola Lapangan</a>
    <a href="users.php">👥 Kelola Users</a>
    <div class="sidebar-section">Sistem</div>
    <a href="../../auth/logout.php">🚪 Keluar</a>
  </div>
  <div class="main-content">
    <?php if ($flash): ?><div class="alert alert-<?= $flash['type']==='success'?'success':'warning' ?>"><?= htmlspecialchars($flash['msg']) ?></div><?php endif; ?>
    <div class="page-header">
      <h1>Kelola Pembayaran 💳</h1>
      <p>Verifikasi bukti pembayaran dari user</p>
    </div>

    <div style="display:flex;gap:8px;margin-bottom:20px;flex-wrap:wrap">
      <?php foreach ([''=>'Semua','Pending'=>'Pending','Lunas'=>'Lunas','Ditolak'=>'Ditolak'] as $v=>$l): ?>
        <a href="?status=<?= $v ?>" class="btn btn-sm <?= $status===$v?'btn-primary':'btn-secondary' ?>"><?= $l ?></a>
      <?php endforeach; ?>
    </div>

    <div class="card">
      <div class="table-wrap">
        <table>
          <thead><tr><th>#</th><th>User</th><th>Lapangan</th><th>Tanggal</th><th>Metode</th><th>Jumlah</th><th>Bukti</th><th>Status</th><th>Aksi</th></tr></thead>
          <tbody>
          <?php if ($list): foreach ($list as $p): ?>
            <tr>
              <td style="color:var(--muted)"><?= $p['pembayaran_id'] ?></td>
              <td><?= htmlspecialchars($p['nama_user']) ?></td>
              <td><?= htmlspecialchars($p['nama_lapangan']) ?></td>
              <td><?= date('d M Y', strtotime($p['tanggal_booking'])) ?></td>
              <td><?= htmlspecialchars($p['metode_pembayaran']) ?></td>
              <td style="color:var(--green);font-weight:600"><?= formatRupiah($p['jumlah_bayar']) ?></td>
              <td>
                <?php if ($p['bukti_pembayaran']): ?>
                  <?php $ext = strtolower(pathinfo($p['bukti_pembayaran'], PATHINFO_EXTENSION)); ?>
                  <?php if (in_array($ext,['jpg','jpeg','png'])): ?>
                    <a href="../../uploads/bukti_pembayaran/<?= htmlspecialchars($p['bukti_pembayaran']) ?>" target="_blank">
                      <img src="../../uploads/bukti_pembayaran/<?= htmlspecialchars($p['bukti_pembayaran']) ?>" style="width:48px;height:48px;object-fit:cover;border-radius:4px;border:1px solid var(--border)">
                    </a>
                  <?php else: ?>
                    <a href="../../uploads/bukti_pembayaran/<?= htmlspecialchars($p['bukti_pembayaran']) ?>" target="_blank" style="color:var(--blue);font-size:.82rem">PDF</a>
                  <?php endif; ?>
                <?php else: ?>
                  <span style="color:var(--muted);font-size:.82rem">—</span>
                <?php endif; ?>
              </td>
              <td><?= statusBadge($p['status_pembayaran']) ?></td>
              <td style="white-space:nowrap">
                <?php if ($p['status_pembayaran']==='Pending'): ?>
                  <form method="POST" style="display:inline" onsubmit="return confirm('Konfirmasi lunas?')">
                    <input type="hidden" name="pembayaran_id" value="<?= $p['pembayaran_id'] ?>">
                    <input type="hidden" name="action" value="lunas">
                    <button class="btn btn-primary btn-sm">✓ Lunas</button>
                  </form>
                  <form method="POST" style="display:inline" onsubmit="return confirm('Tolak pembayaran ini?')">
                    <input type="hidden" name="pembayaran_id" value="<?= $p['pembayaran_id'] ?>">
                    <input type="hidden" name="action" value="tolak">
                    <button class="btn btn-danger btn-sm">✗ Tolak</button>
                  </form>
                <?php else: ?>
                  <span style="color:var(--muted);font-size:.82rem">—</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; else: ?>
            <tr><td colspan="9"><div class="empty-state"><div class="icon">💳</div><p>Tidak ada data pembayaran.</p></div></td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
</body>
</html>
