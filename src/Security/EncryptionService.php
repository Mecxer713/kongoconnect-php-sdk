<?php

namespace KongoConnect\Sdk\Security;

use Exception;

class EncryptionService
{
    private const CIPHER_ALGO = 'aes-256-gcm';

    public function encrypt(string $plainText, string $key, ?string &$nonce, ?string &$tag): string
    {
        $nonce = openssl_random_pseudo_bytes(openssl_cipher_iv_length(self::CIPHER_ALGO));
        $cipherText = openssl_encrypt(
            $plainText,
            self::CIPHER_ALGO,
            $key,
            OPENSSL_RAW_DATA,
            $nonce,
            $tag
        );

        if ($cipherText === false) {
            throw new Exception(""Encryption failed"");
        }

        return $cipherText;
    }

    public function decrypt(string $cipherText, string $key, string $nonce, string $tag): string
    {
        $plainText = openssl_decrypt(
            $cipherText,
            self::CIPHER_ALGO,
            $key,
            OPENSSL_RAW_DATA,
            $nonce,
            $tag
        );

        if ($plainText === false) {
            throw new Exception(""Decryption failed"");
        }

        return $plainText;
    }

    public function generateRequestId(): string
    {
        if (function_exists('random_bytes')) {
            $data = random_bytes(16);
            $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
            $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
            return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
        }
        return uniqid('req_', true);
    }
}
