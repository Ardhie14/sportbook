<?php
// auth/google_callback.php — Callback dari Google dengan dukungan 2FA dan Complete Profile
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/2fa.php';

if (!isset($_GET['code'])) {
    flash('error', 'Login Google dibatalkan.');
    header('Location: login.php');
    exit;
}

try {
    // 1. Tukar code → access token
    $tokenRes = file_get_contents('https://oauth2.googleapis.com/token', false, stream_context_create([
        'http' => [
            'method'  => 'POST',
            'header'  => 'Content-Type: application/x-www-form-urlencoded',
            'content' => http_build_query([
                'code'          => $_GET['code'],
                'client_id'     => GOOGLE_CLIENT_ID,
                'client_secret' => GOOGLE_CLIENT_SECRET,
                'redirect_uri'  => GOOGLE_REDIRECT_URI,
                'grant_type'    => 'authorization_code',
            ])
        ]
    ]));
    $token = json_decode($tokenRes, true);

    if (!isset($token['access_token'])) throw new Exception('Gagal dapat token');

    // 2. Ambil data user dari Google
    $userRes = file_get_contents('https://www.googleapis.com/oauth2/v2/userinfo', false, stream_context_create([
        'http' => ['header' => 'Authorization: Bearer ' . $token['access_token']]
    ]));
    $gUser = json_decode($userRes, true);

    if (!isset($gUser['email'])) throw new Exception('Gagal dapat data user');

    // 3. Cari / buat user di database
    $stmt = db()->prepare("SELECT * FROM users WHERE google_id = ? OR email = ?");
    $stmt->execute([$gUser['id'], $gUser['email']]);
    $user = $stmt->fetch();

    if ($user) {
        // Update google_id dan google_avatar jika belum ada
        db()->prepare("UPDATE users SET google_id=?, google_avatar=? WHERE user_id=?")
           ->execute([$gUser['id'], $gUser['picture'] ?? null, $user['user_id']]);
        $user['google_avatar'] = $gUser['picture'] ?? null;
        
        // Cek apakah user memiliki 2FA enabled
        if (isset($user['twofa_enabled']) && $user['twofa_enabled'] == 1) {
            loginUserWithTwoFA($user);
            flash('info', 'Verifikasi dua langkah diperlukan untuk melanjutkan.');
            header('Location: 2fa_verify.php');
            exit;
        } else {
            loginUser($user);
            
            // Cek apakah profile sudah lengkap
            if ($user['is_profile_complete'] != 1) {
                header('Location: ../pages/user/complete_profile.php');
                exit;
            }
            
            flash('success', 'Selamat datang, ' . $user['nama'] . '! Login dengan Google berhasil.');
            $redirect = $user['role'] === 'admin' ? '../pages/admin/dashboard.php' : '../pages/user/dashboard.php';
            header("Location: $redirect");
            exit;
        }
    } else {
        // Buat user baru (profile belum lengkap - is_profile_complete = 0)
        $stmt = db()->prepare("INSERT INTO users (nama, email, google_id, google_avatar, password, role, tanggal_daftar, twofa_enabled, is_profile_complete) VALUES (?,?,?,?,NULL,'user',?, 0, 0)");
        $stmt->execute([$gUser['name'], $gUser['email'], $gUser['id'], $gUser['picture'] ?? null, date('Y-m-d')]);
        
        $stmt2 = db()->prepare("SELECT * FROM users WHERE user_id = ?");
        $stmt2->execute([db()->lastInsertId()]);
        $user = $stmt2->fetch();
        
        // User baru langsung login (tanpa 2FA karena belum di-setup)
        loginUser($user);
        
        // Redirect ke halaman lengkapi data (karena is_profile_complete = 0)
        header('Location: ../pages/user/complete_profile.php');
        exit;
    }

} catch (Exception $e) {
    error_log('Google Login Error: ' . $e->getMessage());
    flash('error', 'Login Google gagal. Silakan coba lagi.');
    header('Location: login.php');
    exit;
}
?>