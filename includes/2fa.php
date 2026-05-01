<?php
// includes/2fa.php - Helper functions untuk 2FA

require_once __DIR__ . '/../config/db.php';

// Gunakan library PHPGangsta/GoogleAuthenticator
// Install via composer: composer require phpgangsta/googleauthenticator
// Atau download manual dari: https://github.com/PHPGangsta/GoogleAuthenticator

// Jika tidak pakai composer, buat class sederhana
class TwoFactorAuth {
    
    /**
     * Generate secret key untuk 2FA
     */
    public static function generateSecret() {
        // Generate 16 karakter base32
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $secret = '';
        for ($i = 0; $i < 16; $i++) {
            $secret .= $alphabet[random_int(0, 31)];
        }
        return $secret;
    }
    
    /**
     * Generate QR Code URL untuk Google Authenticator
     */
    public static function getQRCodeUrl($username, $secret, $issuer = 'SportBook') {
        // URL untuk generate QR code via Google Charts
        $encodedIssuer = urlencode($issuer);
        $encodedName = urlencode($username);
        $url = "otpauth://totp/{$encodedIssuer}:{$encodedName}?secret={$secret}&issuer={$encodedIssuer}";
        return "https://quickchart.io/chart?chs=200x200&chld=M|0&cht=qr&chl=" . urlencode($url);
    }
    
    /**
     * Verifikasi kode OTP
     */
    public static function verifyCode($secret, $code) {
        // Window 1 (2 menit tolerance)
        $tolerance = 1;
        
        for ($i = -$tolerance; $i <= $tolerance; $i++) {
            $timestamp = floor(time() / 30) + $i;
            if (self::generateOTP($secret, $timestamp) === $code) {
                return true;
            }
        }
        return false;
    }
    
    /**
     * Generate OTP berdasarkan secret dan timestamp
     */
    private static function generateOTP($secret, $timestamp) {
        // Base32 decode
        $secret = self::base32Decode($secret);
        
        // Pack timestamp ke binary string
        $time = pack("N", $timestamp);
        $time = str_pad($time, 8, "\x00", STR_PAD_LEFT);
        
        // HMAC-SHA1
        $hash = hash_hmac('sha1', $time, $secret, true);
        
        // Dynamic truncation
        $offset = ord($hash[19]) & 0x0F;
        $truncated = (
            ((ord($hash[$offset]) & 0x7F) << 24) |
            ((ord($hash[$offset + 1]) & 0xFF) << 16) |
            ((ord($hash[$offset + 2]) & 0xFF) << 8) |
            (ord($hash[$offset + 3]) & 0xFF)
        );
        
        // Ambil 6 digit
        $otp = $truncated % 1000000;
        return str_pad($otp, 6, '0', STR_PAD_LEFT);
    }
    
    /**
     * Base32 decode helper
     */
    private static function base32Decode($secret) {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $secret = strtoupper($secret);
        $secret = str_replace('=', '', $secret);
        
        $output = '';
        $buffer = 0;
        $bits = 0;
        
        for ($i = 0; $i < strlen($secret); $i++) {
            $char = $secret[$i];
            $val = strpos($alphabet, $char);
            if ($val === false) continue;
            
            $buffer = ($buffer << 5) | $val;
            $bits += 5;
            
            if ($bits >= 8) {
                $bits -= 8;
                $output .= chr(($buffer >> $bits) & 0xFF);
            }
        }
        
        return $output;
    }
    
    /**
     * Enable 2FA untuk user
     */
    public static function enableTwoFA($userId, $secret) {
        $db = db();
        $stmt = $db->prepare("UPDATE users SET twofa_enabled = 1, twofa_secret = ? WHERE user_id = ?");
        return $stmt->execute([$secret, $userId]);
    }
    
    /**
     * Disable 2FA untuk user
     */
    public static function disableTwoFA($userId) {
        $db = db();
        $stmt = $db->prepare("UPDATE users SET twofa_enabled = 0, twofa_secret = NULL WHERE user_id = ?");
        return $stmt->execute([$userId]);
    }
    
    /**
     * Cek apakah user memiliki 2FA enabled
     */
    public static function isTwoFAEnabled($userId) {
        $db = db();
        $stmt = $db->prepare("SELECT twofa_enabled FROM users WHERE user_id = ?");
        $stmt->execute([$userId]);
        $result = $stmt->fetch();
        return $result && $result['twofa_enabled'] == 1;
    }
    
    /**
     * Get user's 2FA secret
     */
    public static function getSecret($userId) {
        $db = db();
        $stmt = $db->prepare("SELECT twofa_secret FROM users WHERE user_id = ?");
        $stmt->execute([$userId]);
        $result = $stmt->fetch();
        return $result ? $result['twofa_secret'] : null;
    }
}
?>