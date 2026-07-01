<?php
/**
 * THE GRAND ANTIGRAVITY RESORT - Native JWT Authentication Encoder & Decoder Utility
 * Written in vanilla PHP without external dependencies.
 */

class JWT {
    /**
     * Base64URL encode utility
     */
    private static function base64UrlEncode($data) {
        return str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($data));
    }

    /**
     * Base64URL decode utility
     */
    private static function base64UrlDecode($data) {
        $remainder = strlen($data) % 4;
        if ($remainder) {
            $data .= str_repeat('=', 4 - $remainder);
        }
        return base64_decode(str_replace(['-', '_'], ['+', '/'], $data));
    }

    /**
     * Generate secure JWT signature
     */
    private static function signature($headerAndPayload, $secret) {
        return hash_hmac('sha256', $headerAndPayload, $secret, true);
    }

    /**
     * Encode payload to JWT token
     */
    public static function encode($payload, $secret, $expirySeconds = 86400) {
        $header = json_encode([
            'typ' => 'JWT',
            'alg' => 'HS256'
        ]);

        $payload['exp'] = time() + $expirySeconds;
        $payload['iat'] = time();

        $encodedHeader = self::base64UrlEncode($header);
        $encodedPayload = self::base64UrlEncode(json_encode($payload));

        $signatureInput = $encodedHeader . '.' . $encodedPayload;
        $rawSignature = self::signature($signatureInput, $secret);
        $encodedSignature = self::base64UrlEncode($rawSignature);

        return $signatureInput . '.' . $encodedSignature;
    }

    /**
     * Decode and validate JWT token
     */
    public static function decode($token, $secret) {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null; // Invalid token format
        }

        list($encodedHeader, $encodedPayload, $encodedSignature) = $parts;

        $signatureInput = $encodedHeader . '.' . $encodedPayload;
        $rawSignature = self::signature($signatureInput, $secret);
        $expectedSignature = self::base64UrlEncode($rawSignature);

        if (!hash_equals($expectedSignature, $encodedSignature)) {
            return null; // Signature verification failed
        }

        $payload = json_decode(self::base64UrlDecode($encodedPayload), true);
        
        // Check Expiration
        if (isset($payload['exp']) && $payload['exp'] < time()) {
            return null; // Token has expired
        }

        return $payload;
    }
}
