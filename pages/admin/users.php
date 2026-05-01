<?php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id     = (int)$_POST['user_id'];
    if ($action === 'delete' && $id !== (int)$_SESSION['user_id']) {
        db()->prepare("DELETE FROM users WHERE user_id=? AND role='user'")->execute([$id]);
        flash('success', 'User berhasil dihapus.');
    } elseif ($action === 'reset_password') {
        $newPass = password_hash('sportbook123', PASSWORD_DEFAULT);
        db()->prepare("UPDATE users SET password=? WHERE user_id=?")->execute([$newPass,$id]);
        flash('success', 'Password di-reset ke: sportbook123');
    }
    header('Location: users.php'); exit;
}

$search = $_GET['search'] ?? '';
$sql    = "SELECT u.*,(SELECT COUNT(*) FROM booking WHERE user_id=u.user_id) as total_booking FROM users u WHERE u.role='user'";
$params = [];
if ($search) { $sql .= " AND (u.nama LIKE ? OR u.email LIKE ?)"; $params = ["%$search%","%$search%"]; }
$sql .= " ORDER BY u.created_at DESC";
$stmt = db()->prepare($sql); $stmt->execute($params); $users = $stmt->fetchAll();
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Kelola Users — Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
<nav>
  <a class="logo" href="dashboard.php">Sport<span>Book</span> <span style="font-size:.7rem;background:rgba(0,200,83,0.15);color:var(--green);padding:2px 8px;border-radius:10px;font-family:'DM Sans',sans-serif">Admin</span></a>
  <ul><li><a href="dashboard.php">Dashboard</a></li><li><a href="booking.php">Booking</a></li><li><a href="lapangan.php">Lapangan</a></li><li><a href="users.php" class="active">Users</a></li></ul>
  <a href="../../auth/logout.php" class="btn btn-secondary btn-sm">Keluar</a>
</nav>
<div class="layout">
  <div class="sidebar">
    <div class="sidebar-section">Admin Panel</div>
    <a href="dashboard.php">📊 Dashboard</a>
    <a href="booking.php">📋 Kelola Booking</a>
    <a href="pembayaran.php">💳 Pembayaran</a>
    <a href="lapangan.php">🏟️ Kelola Lapangan</a>
    <a href="users.php" class="active">👥 Kelola Users</a>
    <div class="sidebar-section">Sistem</div>
    <a href="../../auth/logout.php">🚪 Keluar</a>
  </div>
  <div class="main-content">
    <?php if ($flash): ?><div class="alert alert-<?= $flash['type']==='success'?'success':'error' ?>"><?= htmlspecialchars($flash['msg']) ?></div><?php endif; ?>
    <div class="page-header">
      <h1>Kelola Users 👥</h1>
      <p>Manajemen user terdaftar</p>
    </div>

    <form method="GET" style="display:flex;gap:12px;margin-bottom:20px">
      <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Cari nama atau email..." style="flex:1;max-width:360px">
      <button type="submit" class="btn btn-primary">Cari</button>
      <?php if ($search): ?><a href="users.php" class="btn btn-secondary">Reset</a><?php endif; ?>
    </form>

    <div class="card">
      <div class="table-wrap">
        <table>
          <thead><tr><th>#</th><th>Nama</th><th>Email</th><th>No HP</th><th>Login via</th><th>Tgl Daftar</th><th>Booking</th><th>Aksi</th></tr></thead>
          <tbody>
          <?php if ($users): foreach ($users as $u): ?>
            <tr>
              <td style="color:var(--muted)"><?= $u['user_id'] ?></td>
              <td>
                <div style="display:flex;align-items:center;gap:8px">
                  <?php if ($u['google_avatar']): ?>
                    <img src="<?= htmlspecialchars($u['google_avatar']) ?>" style="width:28px;height:28px;border-radius:50%">
                  <?php else: ?>
                    <div style="width:28px;height:28px;border-radius:50%;background:var(--dark3);display:flex;align-items:center;justify-content:center;font-size:.8rem"><?= strtoupper(substr($u['nama'],0,1)) ?></div>
                  <?php endif; ?>
                  <span><?= htmlspecialchars($u['nama']) ?></span>
                </div>
              </td>
              <td style="color:var(--muted)"><?= htmlspecialchars($u['email']) ?></td>
              <td style="color:var(--muted)"><?= htmlspecialchars($u['no_hp'] ?? '-') ?></td>
              <td><?= $u['google_id'] ? '<span class="badge badge-success">Google</span>' : '<span class="badge badge-muted">Email</span>' ?></td>
              <td><?= $u['tanggal_daftar'] ? date('d M Y', strtotime($u['tanggal_daftar'])) : '-' ?></td>
              <td style="text-align:center"><?= $u['total_booking'] ?></td>
              <td style="white-space:nowrap">
                <form method="POST" style="display:inline" onsubmit="return confirm('Reset password user ini ke sportbook123?')">
                  <input type="hidden" name="action" value="reset_password">
                  <input type="hidden" name="user_id" value="<?= $u['user_id'] ?>">
                  <button class="btn btn-secondary btn-sm">🔑 Reset PW</button>
                </form>
                <form method="POST" style="display:inline" onsubmit="return confirm('Hapus user ini?')">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="user_id" value="<?= $u['user_id'] ?>">
                  <button class="btn btn-danger btn-sm">🗑️</button>
                </form>
              </td>
            </tr>
          <?php endforeach; else: ?>
            <tr><td colspan="8"><div class="empty-state"><div class="icon">👥</div><p>Tidak ada user ditemukan.</p></div></td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
</body>
</html>
