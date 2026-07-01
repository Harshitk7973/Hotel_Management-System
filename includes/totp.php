<?php
/**
 * THE GRAND ANTIGRAVITY RESORT - Native TOTP (RFC 6238) Implementation
 */
class TOTP {
    private static $base32Chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    /**
     * Generate random Base32 secret key (16 characters)
     */
    public static function generateSecret($length = 16) {
        $secret = '';
        for ($i = 0; $i < $length; $i++) {
            $secret .= self::$base32Chars[rand(0, 31)];
        }
        return $secret;
    }

    /**
     * Base32 decode function
     */
    private static function base32Decode($base32) {
        $base32 = strtoupper($base32);
        if (!preg_match('/^[A-Z2-7]+$/', $base32)) {
            return false;
        }

        $binary = '';
        $chars = str_split($base32);
        foreach ($chars as $char) {
            $val = strpos(self::$base32Chars, $char);
            $binary .= str_pad(decbin($val), 5, '0', STR_PAD_LEFT);
        }

        $bytes = '';
        $bits = str_split($binary, 8);
        foreach ($bits as $bit) {
            if (strlen($bit) < 8) break; // discard padding
            $bytes .= chr(bindec($bit));
        }

        return $bytes;
    }

    /**
     * Compute Time-based OTP (6-digits code)
     */
    public static function getOTP($secret, $time = null) {
        if ($time === null) {
            $time = time();
        }
        
        $key = self::base32Decode($secret);
        if ($key === false) {
            return false;
        }

        // 30 seconds time steps
        $timeStep = floor($time / 30);
        
        // Pack time step to 64-bit binary string
        $timePacked = pack('N*', 0, $timeStep);
        
        // Compute HMAC-SHA1
        $hash = hash_hmac('sha1', $timePacked, $key, true);
        
        // Extract dynamically truncated dynamic binary code
        $offset = ord($hash[19]) & 0xf;
        $otpPart = (ord($hash[$offset]) & 0x7f) << 24
            | (ord($hash[$offset + 1]) & 0xff) << 16
            | (ord($hash[$offset + 2]) & 0xff) << 8
            | (ord($hash[$offset + 3]) & 0xff);
            
        // Take modulo 1,000,000 to get a 6-digit number
        $otp = $otpPart % 1000000;
        
        // Pad with leading zeros if necessary
        return str_pad($otp, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Verify OTP with tolerance drift window (1 step / 30s tolerance)
     */
    public static function verifyOTP($secret, $otp, $tolerance = 1) {
        $currentTime = time();
        for ($i = -$tolerance; $i <= $tolerance; $i++) {
            $calculatedOtp = self::getOTP($secret, $currentTime + ($i * 30));
            if ($calculatedOtp === $otp) {
                return true;
            }
        }
        return false;
    }

    /**
     * Get OTP auth URL for scanning QR codes
     */
    public static function getQRUrl($label, $secret, $issuer = 'GrandAntigravity') {
        // We can generate a standard Google Authenticator QR chart URL using QR servers (e.g. cloudflare or quickchart.io)
        // Format: otpauth://totp/Label?secret=SECRET&issuer=Issuer
        $url = 'otpauth://totp/' . rawurlencode($label) . '?secret=' . rawurlencode($secret) . '&issuer=' . rawurlencode($issuer);
        
        // QR Code API generator fallback
        return 'https://quickchart.io/chart?cht=qr&chs=200x200&chl=' . urlencode($url);
    }
}
?>
