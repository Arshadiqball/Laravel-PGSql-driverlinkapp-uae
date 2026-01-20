<?php
namespace App\Helpers;

class EncryptionHelper
{
    private static $key = 'a9F3kX72wQpRtZ0mLdVn84sJuB6eMYCg'; // 32 bytes
    private static $cipher = 'AES-256-CBC';

    // ⚠️ Fixed IV (must be 16 bytes for AES-256-CBC)
    private static function getFixedIV()
    {
        return substr(hash('sha256', 'fixed_iv_seed', true), 0, 16);
    }

    public static function encrypt($plaintext)
    {
        $iv = self::getFixedIV();

        // Encrypt in raw binary, then base64 encode
        $encrypted = openssl_encrypt($plaintext, self::$cipher, self::$key, OPENSSL_RAW_DATA, $iv);

        // Only encode encrypted text (IV is fixed so we don't need to store it)
        return base64_encode($encrypted);
    }

    public static function decrypt($ciphertext)
    {
        $iv = self::getFixedIV();
        $encrypted = base64_decode($ciphertext);

        return openssl_decrypt($encrypted, self::$cipher, self::$key, OPENSSL_RAW_DATA, $iv);
    }
}
