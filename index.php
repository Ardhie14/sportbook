<?php
require_once 'config/db.php';
require_once 'includes/auth.php';

$lapangans  = db()->query("SELECT * FROM lapangan WHERE status_lapangan='Tersedia' ORDER BY jenis_lapangan LIMIT 6")->fetchAll();
$totalBooking= db()->query("SELECT COUNT(*) FROM booking WHERE status_booking='Dikonfirmasi'")->fetchColumn();
$totalUser  = db()->query("SELECT COUNT(*) FROM users WHERE role='user'")->fetchColumn();
$totalLap   = db()->query("SELECT COUNT(*) FROM lapangan WHERE status_lapangan='Tersedia'")->fetchColumn();
$icons = ['Futsal'=>'⚽','Badminton'=>'🏸','Basket'=>'🏀','Tenis'=>'🎾','Voli'=>'🏐'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>SportBook — E-Booking Lapangan Olahraga</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:ital,wght@0,300;0,400;0,500;1,400&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
<style>
.hero{min-height:100vh;display:flex;align-items:center;padding:120px 5% 80px;background:radial-gradient(ellipse 80% 60% at 50% -10%,rgba(0,200,83,0.12) 0%,transparent 70%);position:relative;overflow:hidden}
.hero-content{max-width:640px}
.hero-tag{display:inline-block;background:rgba(0,200,83,0.1);border:1px solid rgba(0,200,83,0.3);color:var(--green);padding:6px 16px;border-radius:20px;font-size:.85rem;margin-bottom:20px}
.hero h1{font-family:'Syne',sans-serif;font-size:3.4rem;font-weight:800;line-height:1.1;margin-bottom:20px}
.hero h1 span{color:var(--green)}
.hero p{color:var(--muted);font-size:1.1rem;line-height:1.6;margin-bottom:32px;max-width:520px}
.hero-btns{display:flex;gap:14px;flex-wrap:wrap}
.section{padding:80px 5%}
.section-title{font-family:'Syne',sans-serif;font-size:2rem;font-weight:800;text-align:center;margin-bottom:8px}
.section-sub{color:var(--muted);text-align:center;font-size:.95rem;margin-bottom:48px}
.stats-row{display:grid;grid-template-columns:repeat(3,1fr);gap:20px;margin-bottom:80px}
.stat-item{text-align:center;background:var(--card);border:1px solid var(--border);border-radius:12px;padding:28px}
.stat-num{font-family:'Syne',sans-serif;font-size:2.4rem;font-weight:800;color:var(--green)}
.stat-lbl{color:var(--muted);font-size:.9rem;margin-top:4px}
.how-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:20px}
.how-card{text-align:center;padding:28px 20px}
.how-icon{font-size:2.5rem;margin-bottom:14px}
.how-title{font-family:'Syne',sans-serif;font-weight:700;margin-bottom:8px}
.how-desc{color:var(--muted);font-size:.88rem;line-height:1.5}
footer{border-top:1px solid var(--border);padding:24px 5%;text-align:center;color:var(--muted);font-size:.85rem}
</style>
</head>
<body>
<nav>
  <a class="logo" href="index.php">Sport<span>Book</span></a>
  <ul>
    <li><a href="#lapangan">Lapangan</a></li>
    <li><a href="#cara-booking">Cara Booking</a></li>
  </ul>
  <div style="display:flex;gap:10px">
    <?php if (isLoggedIn()): ?>
      <?php $dest = isAdmin() ? 'pages/admin/dashboard.php' : 'pages/user/dashboard.php'; ?>
      <a href="<?= $dest ?>" class="btn btn-primary">Dashboard</a>
    <?php else: ?>
      <a href="auth/login.php" class="btn btn-secondary">Masuk</a>
      <a href="auth/register.php" class="btn btn-primary">Daftar</a>
    <?php endif; ?>
  </div>
</nav>

<!-- Hero -->
<section class="hero">
  <div class="hero-content">
    <div class="hero-tag">🏟️ Platform Booking Lapangan #1</div>
    <h1>Booking Lapangan<br><span>Lebih Mudah</span><br>& Cepat</h1>
    <p>SportBook memudahkan kamu memesan lapangan olahraga favorit kapan saja dan di mana saja. Futsal, Badminton, Basket, dan banyak lagi!</p>
    <div class="hero-btns">
      <a href="<?= isLoggedIn() ? (isAdmin()?'pages/admin/dashboard.php':'pages/user/lapangan.php') : 'auth/register.php' ?>" class="btn btn-primary" style="font-size:1rem;padding:14px 28px">🚀 Mulai Booking</a>
      <a href="#lapangan" class="btn btn-secondary" style="font-size:1rem;padding:14px 28px">Lihat Lapangan</a>
    </div>
  </div>
</section>

<!-- Stats -->
<div class="section" style="padding-top:0">
  <div class="stats-row">
    <div class="stat-item"><div class="stat-num"><?= $totalBooking ?>+</div><div class="stat-lbl">Booking Selesai</div></div>
    <div class="stat-item"><div class="stat-num"><?= $totalLap ?></div><div class="stat-lbl">Lapangan Tersedia</div></div>
    <div class="stat-item"><div class="stat-num"><?= $totalUser ?>+</div><div class="stat-lbl">User Aktif</div></div>
  </div>
</div>

<!-- Lapangan -->
<section class="section" id="lapangan" style="padding-top:0">
  <div class="section-title">Pilihan Lapangan</div>
  <div class="section-sub">Temukan lapangan olahraga terbaik sesuai kebutuhanmu</div>
  <div class="lapangan-grid">
    <?php foreach ($lapangans as $l): ?>
      <div class="lapangan-card">
        <div class="lapangan-icon"><?= $icons[$l['jenis_lapangan']] ?? '🏟️' ?></div>
        <div class="lapangan-body">
          <div class="lapangan-nama"><?= htmlspecialchars($l['nama_lapangan']) ?></div>
          <div class="lapangan-jenis"><?= htmlspecialchars($l['jenis_lapangan']) ?></div>
          <div class="lapangan-harga"><?= formatRupiah($l['harga_per_jam']) ?>/jam</div>
          <div style="color:var(--muted);font-size:.82rem;margin-bottom:12px">📍 <?= htmlspecialchars($l['lokasi']) ?></div>
          <a href="<?= isLoggedIn() ? 'pages/user/booking_form.php?id='.$l['lapangan_id'] : 'auth/login.php' ?>" class="btn btn-primary btn-block btn-sm">Booking Sekarang</a>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  <?php if (isLoggedIn()): ?><div style="text-align:center;margin-top:28px"><a href="pages/user/lapangan.php" class="btn btn-secondary">Lihat Semua Lapangan →</a></div><?php endif; ?>
</section>

<!-- Cara Booking -->
<section class="section" id="cara-booking" style="background:var(--dark2)">
  <div class="section-title">Cara Booking</div>
  <div class="section-sub">Proses booking cepat dalam 4 langkah mudah</div>
  <div class="how-grid">
    <div class="how-card"><div class="how-icon">👤</div><div class="how-title">1. Daftar / Login</div><div class="how-desc">Buat akun gratis atau masuk dengan Google</div></div>
    <div class="how-card"><div class="how-icon">🏟️</div><div class="how-title">2. Pilih Lapangan</div><div class="how-desc">Pilih jenis lapangan dan waktu yang diinginkan</div></div>
    <div class="how-card"><div class="how-icon">📋</div><div class="how-title">3. Buat Booking</div><div class="how-desc">Isi form booking dan konfirmasi pesanan</div></div>
    <div class="how-card"><div class="how-icon">💳</div><div class="how-title">4. Bayar</div><div class="how-desc">Upload bukti bayar dan tunggu konfirmasi admin</div></div>
  </div>
</section>

<footer>
  <p>© <?= date('Y') ?> <strong>SportBook</strong> — Kelompok 7 | Pemrograman Web 2</p>
  <p style="margin-top:6px">Ahmad Saefuloh • Ayi Abdul Muhyi • Donni Kurniawan • M. Fahmi Fachrudin • Rafly Kuswanda P. • Tengku Ardhi N.</p>
</footer>
</body>
</html>
