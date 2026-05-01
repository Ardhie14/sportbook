<?php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
requireLogin();
requireCompleteProfile(); // TAMBAHKAN INI

$booking_id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare("SELECT b.*,l.nama_lapangan,l.jenis_lapangan,l.lokasi,p.status_pembayaran,p.bukti_pembayaran,p.metode_pembayaran FROM booking b JOIN lapangan l ON l.lapangan_id=b.lapangan_id LEFT JOIN pembayaran p ON p.booking_id=b.booking_id WHERE b.booking_id=? AND b.user_id=?");
$stmt->execute([$booking_id, $_SESSION['user_id']]);
$booking = $stmt->fetch();
if (!$booking) { header('Location: booking.php'); exit; }

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $metode = $_POST['metode'] ?? '';
    if (!$metode) $errors[] = 'Pilih metode pembayaran.';
    if (empty($_FILES['bukti']['name'])) $errors[] = 'Upload bukti pembayaran.';

    if (!$errors) {
        $ext  = strtolower(pathinfo($_FILES['bukti']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','pdf'];
        if (!in_array($ext, $allowed)) { $errors[] = 'Format file tidak didukung (jpg/png/pdf).'; }
        elseif ($_FILES['bukti']['size'] > 2*1024*1024) { $errors[] = 'Ukuran file maksimal 2MB.'; }
        else {
            $filename = 'bukti_' . $booking_id . '_' . time() . '.' . $ext;
            $dest = '../../uploads/bukti_pembayaran/' . $filename;
            move_uploaded_file($_FILES['bukti']['tmp_name'], $dest);

            // Upsert pembayaran
            $cek = db()->prepare("SELECT pembayaran_id FROM pembayaran WHERE booking_id=?");
            $cek->execute([$booking_id]);
            if ($cek->fetch()) {
                db()->prepare("UPDATE pembayaran SET metode_pembayaran=?,bukti_pembayaran=?,status_pembayaran='Pending' WHERE booking_id=?")
                   ->execute([$metode,$filename,$booking_id]);
            } else {
                db()->prepare("INSERT INTO pembayaran (booking_id,metode_pembayaran,jumlah_bayar,bukti_pembayaran,status_pembayaran) VALUES (?,?,?,?,'Pending')")
                   ->execute([$booking_id,$metode,$booking['total_harga'],$filename]);
            }
            flash('success', 'Bukti pembayaran berhasil dikirim! Menunggu konfirmasi admin.');
            header("Location: booking_detail.php?id=$booking_id"); exit;
        }
    }
}
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Pembayaran — SportBook</title>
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
    <div style="max-width:560px">
      <div class="page-header">
        <a href="booking_detail.php?id=<?= $booking_id ?>" style="color:var(--muted);text-decoration:none;font-size:.9rem">← Kembali</a>
        <h1 style="margin-top:8px">Pembayaran</h1>
      </div>

      <!-- Ringkasan Booking -->
      <div class="card" style="margin-bottom:20px">
        <div class="card-title" style="margin-bottom:14px">Ringkasan Booking #<?= $booking_id ?></div>
        <div style="display:grid;gap:8px;font-size:.9rem">
          <div style="display:flex;justify-content:space-between"><span style="color:var(--muted)">Lapangan</span><span><?= htmlspecialchars($booking['nama_lapangan']) ?></span></div>
          <div style="display:flex;justify-content:space-between"><span style="color:var(--muted)">Tanggal</span><span><?= date('d M Y', strtotime($booking['tanggal_booking'])) ?></span></div>
          <div style="display:flex;justify-content:space-between"><span style="color:var(--muted)">Jam</span><span><?= substr($booking['jam_mulai'],0,5) ?> – <?= substr($booking['jam_selesai'],0,5) ?></span></div>
          <div style="display:flex;justify-content:space-between;border-top:1px solid var(--border);padding-top:8px;margin-top:4px">
            <span style="font-weight:600">Total</span>
            <span style="color:var(--green);font-weight:700;font-size:1.1rem"><?= formatRupiah($booking['total_harga']) ?></span>
          </div>
        </div>
      </div>

      <?php if ($booking['status_pembayaran'] === 'Lunas'): ?>
        <div class="alert alert-success">✅ Pembayaran sudah dikonfirmasi oleh admin!</div>
      <?php elseif ($booking['status_pembayaran'] === 'Pending'): ?>
        <div class="alert alert-warning">⏳ Bukti pembayaran sudah dikirim. Menunggu konfirmasi admin.</div>
      <?php else: ?>
        <?php if ($flash): ?><div class="alert alert-<?= $flash['type']==='success'?'success':'error' ?>"><?= htmlspecialchars($flash['msg']) ?></div><?php endif; ?>
        <?php if ($errors): ?><div class="alert alert-error"><?= implode('<br>', array_map('htmlspecialchars', $errors)) ?></div><?php endif; ?>

        <div class="card">
          <div class="card-title" style="margin-bottom:20px">Upload Bukti Pembayaran</div>

          <!-- Info Rekening -->
          <div style="background:var(--dark3);border-radius:8px;padding:16px;margin-bottom:20px;font-size:.88rem">
            <div style="color:var(--muted);margin-bottom:8px;font-size:.8rem;text-transform:uppercase;letter-spacing:.05em">Transfer ke:</div>
            <div style="margin-bottom:4px">🏦 <b>BCA</b> — 1234567890 a.n. SportBook</div>
            <div style="margin-bottom:4px">🏦 <b>Mandiri</b> — 0987654321 a.n. SportBook</div>
            <div>📱 <b>GoPay/OVO</b> — 0812-3456-7890</div>
          </div>

          <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
              <label>Metode Pembayaran</label>
              <select name="metode" required>
                <option value="">-- Pilih Metode --</option>
                <option value="Transfer BCA">Transfer BCA</option>
                <option value="Transfer Mandiri">Transfer Mandiri</option>
                <option value="GoPay">GoPay</option>
                <option value="OVO">OVO</option>
                <option value="DANA">DANA</option>
                <option value="Tunai">Tunai</option>
              </select>
            </div>
            <div class="form-group">
              <label>Bukti Pembayaran (JPG/PNG/PDF, max 2MB)</label>
              <input type="file" name="bukti" accept=".jpg,.jpeg,.png,.pdf" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block">📤 Kirim Bukti Pembayaran</button>
          </form>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
</body>
</html>