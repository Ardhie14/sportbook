<?php
// includes/auth.php — Session & Auth Helper dengan 2FA
if (session_status() === PHP_SESSION_NONE) session_start();

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: /sportbook/auth/login.php');
        exit;
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: /sportbook/pages/user/dashboard.php');
        exit;
    }
}

function requireGuest() {
    if (isLoggedIn()) {
        $redirect = isAdmin() ? '/sportbook/pages/admin/dashboard.php' : '/sportbook/pages/user/dashboard.php';
        header('Location: ' . $redirect);
        exit;
    }
}

// ========== FUNGSI INI DIHAPUS KARENA KOLOM is_profile_complete TIDAK ADA ==========
// function requireCompleteProfile() {
//     // HAPUS ATAU KOMENTAR FUNGSI INI
// }
// ===================================================================================

function loginUser($user) {
    $_SESSION['user_id']  = $user['user_id'];
    $_SESSION['nama']     = $user['nama'];
    $_SESSION['email']    = $user['email'];
    $_SESSION['role']     = $user['role'];
    $_SESSION['avatar']   = $user['google_avatar'] ?? null;
    $_SESSION['no_hp']    = $user['no_hp'] ?? null;
    $_SESSION['alamat']   = $user['alamat'] ?? null;
}

/**
 * Set flag bahwa user sudah melewati 2FA
 */
function setTwoFAPassed() {
    $_SESSION['twofa_passed'] = true;
}

/**
 * Cek apakah user sudah melewati 2FA
 */
function isTwoFAPassed() {
    return isset($_SESSION['twofa_passed']) && $_SESSION['twofa_passed'] === true;
}

/**
 * Clear 2FA session
 */
function clearTwoFAPassed() {
    unset($_SESSION['twofa_passed']);
}

/**
 * Login dengan 2FA (tidak langsung login penuh, butuh verifikasi dulu)
 */
function loginUserWithTwoFA($user) {
    $_SESSION['user_id_temp'] = $user['user_id'];
    $_SESSION['nama_temp'] = $user['nama'];
    $_SESSION['email_temp'] = $user['email'];
    $_SESSION['role_temp'] = $user['role'];
    $_SESSION['avatar_temp'] = $user['google_avatar'] ?? null;
}

/**
 * Complete login setelah 2FA berhasil
 */
function completeLogin() {
    $_SESSION['user_id'] = $_SESSION['user_id_temp'];
    $_SESSION['nama'] = $_SESSION['nama_temp'];
    $_SESSION['email'] = $_SESSION['email_temp'];
    $_SESSION['role'] = $_SESSION['role_temp'];
    $_SESSION['avatar'] = $_SESSION['avatar_temp'] ?? null;
    
    // Clear temp session
    unset($_SESSION['user_id_temp']);
    unset($_SESSION['nama_temp']);
    unset($_SESSION['email_temp']);
    unset($_SESSION['role_temp']);
    unset($_SESSION['avatar_temp']);
    
    setTwoFAPassed();
}

/**
 * Cek apakah user sedang dalam proses verifikasi 2FA
 */
function isAwaitingTwoFA() {
    return isset($_SESSION['user_id_temp']);
}

function flash($type, $msg) {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

function formatRupiah($n) {
    return 'Rp ' . number_format($n, 0, ',', '.');
}

function statusBadge($status) {
    $map = [
        'Menunggu'    => 'badge-warning',
        'Dikonfirmasi'=> 'badge-success',
        'Dibatalkan'  => 'badge-danger',
        'Pending'     => 'badge-warning',
        'Lunas'       => 'badge-success',
        'Ditolak'     => 'badge-danger',
    ];
    $cls = $map[$status] ?? 'badge-muted';
    return "<span class='badge $cls'>$status</span>";
}
?>