<?php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
requireAdmin();

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$edit_id = (int)($_GET['id'] ?? 0);

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama   = trim($_POST['nama_lapangan'] ?? '');
    $jenis  = trim($_POST['jenis_lapangan'] ?? '');
    $lokasi = trim($_POST['lokasi'] ?? '');
    $harga  = (int)str_replace(['.','Rp',' '], '', $_POST['harga_per_jam'] ?? '0');
    $status = $_POST['status_lapangan'] ?? 'Tersedia';
    $ket    = trim($_POST['keterangan'] ?? '');

    if ($action === 'add') {
        db()->prepare("INSERT INTO lapangan (nama_lapangan,jenis_lapangan,lokasi,harga_per_jam,status_lapangan,keterangan) VALUES (?,?,?,?,?,?)")
           ->execute([$nama,$jenis,$lokasi,$harga,$status,$ket]);
        flash('success', "Lapangan '$nama' berhasil ditambahkan.");
    } elseif ($action === 'edit') {
        $id = (int)$_POST['id'];
        db()->prepare("UPDATE lapangan SET nama_lapangan=?,jenis_lapangan=?,lokasi=?,harga_per_jam=?,status_lapangan=?,keterangan=? WHERE lapangan_id=?")
           ->execute([$nama,$jenis,$lokasi,$harga,$status,$ket,$id]);
        flash('success', "Lapangan berhasil diupdate.");
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        db()->prepare("DELETE FROM lapangan WHERE lapangan_id=?")->execute([$id]);
        flash('success', 'Lapangan berhasil dihapus.');
    }
    header('Location: lapangan.php'); exit;
}

// Ambil data untuk edit
$editData = null;
if ($action === 'edit' && $edit_id) {
    $stmt = db()->prepare("SELECT * FROM lapangan WHERE lapangan_id=?");
    $stmt->execute([$edit_id]); $editData = $stmt->fetch();
}

$lapangans = db()->query("SELECT *,(SELECT COUNT(*) FROM booking WHERE lapangan_id=lapangan.lapangan_id AND status_booking!='Dibatalkan') as total_booking FROM lapangan ORDER BY jenis_lapangan,nama_lapangan")->fetchAll();
$flash = getFlash();
$jenisList = ['Futsal','Badminton','Basket','Tenis','Voli','Renang','Lainnya'];
$icons = ['Futsal'=>'⚽','Badminton'=>'🏸','Basket'=>'🏀','Tenis'=>'🎾','Voli'=>'🏐'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Kelola Lapangan — Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../../assets/css/style.css">
<style>
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,0.7);z-index:1000;align-items:center;justify-content:center}
.modal-overlay.open{display:flex}
.modal{background:var(--card);border:1px solid var(--border);border-radius:16px;padding:28px;width:100%;max-width:500px;max-height:90vh;overflow-y:auto}
</style>
</head>
<body>
<nav>
  <a class="logo" href="dashboard.php">Sport<span>Book</span> <span style="font-size:.7rem;background:rgba(0,200,83,0.15);color:var(--green);padding:2px 8px;border-radius:10px;font-family:'DM Sans',sans-serif">Admin</span></a>
  <ul><li><a href="dashboard.php">Dashboard</a></li><li><a href="booking.php">Booking</a></li><li><a href="lapangan.php" class="active">Lapangan</a></li><li><a href="users.php">Users</a></li></ul>
  <a href="../../auth/logout.php" class="btn btn-secondary btn-sm">Keluar</a>
</nav>
<div class="layout">
  <div class="sidebar">
    <div class="sidebar-section">Admin Panel</div>
    <a href="dashboard.php">📊 Dashboard</a>
    <a href="booking.php">📋 Kelola Booking</a>
    <a href="pembayaran.php">💳 Pembayaran</a>
    <a href="lapangan.php" class="active">🏟️ Kelola Lapangan</a>
    <a href="users.php">👥 Kelola Users</a>
    <div class="sidebar-section">Sistem</div>
    <a href="../../auth/logout.php">🚪 Keluar</a>
  </div>
  <div class="main-content">
    <?php if ($flash): ?><div class="alert alert-<?= $flash['type']==='success'?'success':'error' ?>"><?= htmlspecialchars($flash['msg']) ?></div><?php endif; ?>

    <div class="page-header-row page-header">
      <div>
        <h1>Kelola Lapangan 🏟️</h1>
        <p>Tambah, edit, dan hapus data lapangan</p>
      </div>
      <button class="btn btn-primary" onclick="openModal('addModal')">+ Tambah Lapangan</button>
    </div>

    <div class="card">
      <div class="table-wrap">
        <table>
          <thead><tr><th>Lapangan</th><th>Jenis</th><th>Lokasi</th><th>Harga/Jam</th><th>Status</th><th>Total Booking</th><th>Aksi</th></tr></thead>
          <tbody>
          <?php foreach ($lapangans as $l): ?>
            <tr>
              <td>
                <div style="display:flex;align-items:center;gap:8px">
                  <span style="font-size:1.4rem"><?= $icons[$l['jenis_lapangan']] ?? '🏟️' ?></span>
                  <span style="font-weight:500"><?= htmlspecialchars($l['nama_lapangan']) ?></span>
                </div>
              </td>
              <td><?= htmlspecialchars($l['jenis_lapangan']) ?></td>
              <td style="color:var(--muted)"><?= htmlspecialchars($l['lokasi']) ?></td>
              <td style="color:var(--green)"><?= formatRupiah($l['harga_per_jam']) ?></td>
              <td><?= $l['status_lapangan']==='Tersedia' ? '<span class="badge badge-success">Tersedia</span>' : '<span class="badge badge-danger">Tidak Tersedia</span>' ?></td>
              <td style="text-align:center"><?= $l['total_booking'] ?></td>
              <td style="white-space:nowrap">
                <button class="btn btn-secondary btn-sm" onclick="openEdit(<?= htmlspecialchars(json_encode($l)) ?>)">✏️ Edit</button>
                <form method="POST" style="display:inline" onsubmit="return confirm('Hapus lapangan ini?')">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= $l['lapangan_id'] ?>">
                  <button class="btn btn-danger btn-sm">🗑️ Hapus</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Modal Tambah -->
<div class="modal-overlay" id="addModal">
  <div class="modal">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px">
      <div style="font-family:'Syne',sans-serif;font-weight:700;font-size:1.1rem">Tambah Lapangan</div>
      <button onclick="closeModal('addModal')" style="background:none;border:none;color:var(--muted);cursor:pointer;font-size:1.2rem">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="add">
      <div class="form-group"><label>Nama Lapangan</label><input type="text" name="nama_lapangan" required placeholder="cth: Lapangan Futsal A"></div>
      <div class="form-row">
        <div class="form-group">
          <label>Jenis</label>
          <select name="jenis_lapangan" required>
            <?php foreach ($jenisList as $j): ?><option value="<?= $j ?>"><?= $j ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label>Harga/Jam (Rp)</label><input type="number" name="harga_per_jam" required placeholder="75000" min="0"></div>
      </div>
      <div class="form-group"><label>Lokasi</label><input type="text" name="lokasi" placeholder="Gedung A Lt.1"></div>
      <div class="form-group">
        <label>Status</label>
        <select name="status_lapangan"><option value="Tersedia">Tersedia</option><option value="Tidak Tersedia">Tidak Tersedia</option></select>
      </div>
      <div class="form-group"><label>Keterangan</label><textarea name="keterangan" rows="2" placeholder="Deskripsi lapangan..."></textarea></div>
      <button type="submit" class="btn btn-primary btn-block">Simpan</button>
    </form>
  </div>
</div>

<!-- Modal Edit -->
<div class="modal-overlay" id="editModal">
  <div class="modal">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px">
      <div style="font-family:'Syne',sans-serif;font-weight:700;font-size:1.1rem">Edit Lapangan</div>
      <button onclick="closeModal('editModal')" style="background:none;border:none;color:var(--muted);cursor:pointer;font-size:1.2rem">✕</button>
    </div>
    <form method="POST" id="editForm">
      <input type="hidden" name="action" value="edit">
      <input type="hidden" name="id" id="editId">
      <div class="form-group"><label>Nama Lapangan</label><input type="text" name="nama_lapangan" id="editNama" required></div>
      <div class="form-row">
        <div class="form-group">
          <label>Jenis</label>
          <select name="jenis_lapangan" id="editJenis">
            <?php foreach ($jenisList as $j): ?><option value="<?= $j ?>"><?= $j ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label>Harga/Jam (Rp)</label><input type="number" name="harga_per_jam" id="editHarga" required min="0"></div>
      </div>
      <div class="form-group"><label>Lokasi</label><input type="text" name="lokasi" id="editLokasi"></div>
      <div class="form-group">
        <label>Status</label>
        <select name="status_lapangan" id="editStatus">
          <option value="Tersedia">Tersedia</option>
          <option value="Tidak Tersedia">Tidak Tersedia</option>
        </select>
      </div>
      <div class="form-group"><label>Keterangan</label><textarea name="keterangan" id="editKet" rows="2"></textarea></div>
      <button type="submit" class="btn btn-primary btn-block">Update</button>
    </form>
  </div>
</div>

<script>
function openModal(id) { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }
function openEdit(data) {
    document.getElementById('editId').value    = data.lapangan_id;
    document.getElementById('editNama').value  = data.nama_lapangan;
    document.getElementById('editJenis').value = data.jenis_lapangan;
    document.getElementById('editHarga').value = data.harga_per_jam;
    document.getElementById('editLokasi').value= data.lokasi || '';
    document.getElementById('editStatus').value= data.status_lapangan;
    document.getElementById('editKet').value   = data.keterangan || '';
    openModal('editModal');
}
// Tutup modal klik luar
document.querySelectorAll('.modal-overlay').forEach(el => {
    el.addEventListener('click', e => { if(e.target===el) el.classList.remove('open'); });
});
<?php if ($action==='add'): ?>openModal('addModal');<?php endif; ?>
</script>
</body>
</html>
