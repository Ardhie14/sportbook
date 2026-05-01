<?php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
requireLogin();
requireCompleteProfile(); // TAMBAHKAN INI

$lapangan_id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare("SELECT * FROM lapangan WHERE lapangan_id=? AND status_lapangan='Tersedia'");
$stmt->execute([$lapangan_id]);
$lapangan = $stmt->fetch();
if (!$lapangan) { header('Location: lapangan.php'); exit; }

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tanggal     = $_POST['tanggal_booking'] ?? '';
    $jam_mulai   = $_POST['jam_mulai'] ?? '';
    $jam_selesai = $_POST['jam_selesai'] ?? '';
    $catatan     = trim($_POST['catatan'] ?? '');

    if (!$tanggal)     $errors[] = 'Tanggal harus dipilih.';
    if (!$jam_mulai)   $errors[] = 'Jam mulai harus dipilih.';
    if (!$jam_selesai) $errors[] = 'Jam selesai harus dipilih.';
    if ($tanggal < date('Y-m-d')) $errors[] = 'Tanggal tidak boleh di masa lalu.';
    if ($jam_mulai >= $jam_selesai) $errors[] = 'Jam selesai harus lebih besar dari jam mulai.';

    if (!$errors) {
        // Cek konflik
        $konflik = db()->prepare("SELECT booking_id FROM booking WHERE lapangan_id=? AND tanggal_booking=? AND status_booking!='Dibatalkan' AND ((jam_mulai < ? AND jam_selesai > ?) OR (jam_mulai < ? AND jam_selesai > ?) OR (jam_mulai >= ? AND jam_selesai <= ?))");
        $konflik->execute([$lapangan_id,$tanggal,$jam_selesai,$jam_mulai,$jam_selesai,$jam_mulai,$jam_mulai,$jam_selesai]);
        if ($konflik->fetch()) {
            $errors[] = 'Slot waktu ini sudah dipesan. Silakan pilih waktu lain.';
        } else {
            // Hitung total
            $mulai    = strtotime("2000-01-01 $jam_mulai");
            $selesai  = strtotime("2000-01-01 $jam_selesai");
            $jam      = ($selesai - $mulai) / 3600;
            $total    = $jam * $lapangan['harga_per_jam'];

            $ins = db()->prepare("INSERT INTO booking (user_id,lapangan_id,tanggal_booking,jam_mulai,jam_selesai,total_harga,status_booking,catatan) VALUES (?,?,?,?,?,?,'Menunggu',?)");
            $ins->execute([$_SESSION['user_id'],$lapangan_id,$tanggal,$jam_mulai,$jam_selesai,$total,$catatan]);
            $booking_id = db()->lastInsertId();

            flash('success', 'Booking berhasil! Selesaikan pembayaran.');
            header("Location: pembayaran.php?id=$booking_id");
            exit;
        }
    }
}

$icons = ['Futsal'=>'⚽','Badminton'=>'🏸','Basket'=>'🏀','Tenis'=>'🎾'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Booking Lapangan — SportBook</title>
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
  <a href="../../auth/logout.php" class="btn btn-secondary btn-sm">Keluar</a>
</nav>

<div class="layout">
  <div class="sidebar">
    <div class="sidebar-section">Menu</div>
    <a href="dashboard.php">🏠 Dashboard</a>
    <a href="lapangan.php" class="active">🏟️ Cari Lapangan</a>
    <a href="booking.php">📋 Booking Saya</a>
    <div class="sidebar-section">Akun</div>
    <a href="../../auth/logout.php">🚪 Keluar</a>
  </div>

  <div class="main-content">
    <div style="max-width:600px">
      <div class="page-header">
        <a href="lapangan.php" style="color:var(--muted);text-decoration:none;font-size:.9rem">← Kembali</a>
        <h1 style="margin-top:8px">Form Booking</h1>
      </div>

      <!-- Info Lapangan -->
      <div class="card" style="margin-bottom:20px">
        <div style="display:flex;align-items:center;gap:16px">
          <div style="font-size:2.5rem"><?= $icons[$lapangan['jenis_lapangan']] ?? '🏟️' ?></div>
          <div>
            <div style="font-family:'Syne',sans-serif;font-weight:700;font-size:1.1rem"><?= htmlspecialchars($lapangan['nama_lapangan']) ?></div>
            <div style="color:var(--muted);font-size:.85rem"><?= htmlspecialchars($lapangan['jenis_lapangan']) ?> • <?= htmlspecialchars($lapangan['lokasi']) ?></div>
            <div style="color:var(--green);font-weight:600;margin-top:4px"><?= formatRupiah($lapangan['harga_per_jam']) ?>/jam</div>
          </div>
        </div>
      </div>

      <?php if ($errors): ?>
        <div class="alert alert-error"><?= implode('<br>', array_map('htmlspecialchars', $errors)) ?></div>
      <?php endif; ?>

      <div class="card">
        <form method="POST" id="bookForm">
          <div class="form-group">
            <label>Tanggal Booking</label>
            <input type="date" name="tanggal_booking" id="tanggal" value="<?= htmlspecialchars($_POST['tanggal_booking'] ?? '') ?>" min="<?= date('Y-m-d') ?>" required>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label>Jam Mulai</label>
              <input type="time" name="jam_mulai" id="jamMulai" value="<?= htmlspecialchars($_POST['jam_mulai'] ?? '') ?>" min="06:00" max="22:00" required>
            </div>
            <div class="form-group">
              <label>Jam Selesai</label>
              <input type="time" name="jam_selesai" id="jamSelesai" value="<?= htmlspecialchars($_POST['jam_selesai'] ?? '') ?>" min="07:00" max="23:00" required>
            </div>
          </div>
          <div class="form-group">
            <label>Catatan (opsional)</label>
            <textarea name="catatan" rows="3" placeholder="Tambahkan catatan jika perlu..."><?= htmlspecialchars($_POST['catatan'] ?? '') ?></textarea>
          </div>

          <!-- Preview Total -->
          <div id="previewTotal" style="display:none;background:var(--dark3);border:1px solid var(--border);border-radius:8px;padding:14px;margin-bottom:18px">
            <div style="display:flex;justify-content:space-between;margin-bottom:6px">
              <span style="color:var(--muted)">Durasi</span>
              <span id="previewDurasi">—</span>
            </div>
            <div style="display:flex;justify-content:space-between;font-weight:600">
              <span>Total Harga</span>
              <span id="previewHarga" style="color:var(--green)">—</span>
            </div>
          </div>

          <button type="submit" class="btn btn-primary btn-block">✅ Buat Booking</button>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
const hargaPerJam = <?= $lapangan['harga_per_jam'] ?>;
function hitungTotal() {
    const mulai   = document.getElementById('jamMulai').value;
    const selesai = document.getElementById('jamSelesai').value;
    if (!mulai || !selesai || mulai >= selesai) { document.getElementById('previewTotal').style.display='none'; return; }
    const jam = (new Date('2000-01-01 '+selesai) - new Date('2000-01-01 '+mulai)) / 3600000;
    const total = jam * hargaPerJam;
    document.getElementById('previewDurasi').textContent = jam + ' jam';
    document.getElementById('previewHarga').textContent = 'Rp ' + total.toLocaleString('id-ID');
    document.getElementById('previewTotal').style.display = 'block';
}
document.getElementById('jamMulai').addEventListener('change', hitungTotal);
document.getElementById('jamSelesai').addEventListener('change', hitungTotal);
</script>
</body>
</html>