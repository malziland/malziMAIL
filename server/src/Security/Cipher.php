<?php

declare(strict_types=1);

namespace Malzimail\Security;

/**
 * AES-256-GCM for data at rest. HKDF derives an independent key per context, so
 * a value encrypted for "mail" can never be opened as "google" and vice versa.
 */
final readonly class Cipher
{
    public const string UNREADABLE = '[Entschlüsselung fehlgeschlagen]';

    private const string PREFIX = 'ENC2:';
    private const string SALT = 'malzimail.hkdf.salt.v2';
    private const string ALGORITHM = 'aes-256-gcm';
    private const int IV_BYTES = 12;
    private const int TAG_BYTES = 16;

    private string $key;

    public function __construct(#[\SensitiveParameter] string $masterKey, string $context)
    {
        if (strlen($masterKey) < 32) {
            throw new \InvalidArgumentException('The encryption key must have at least 32 characters.');
        }
        $this->key = hash_hkdf('sha256', $masterKey, 32, 'malzimail:' . $context, self::SALT);
    }

    /** @return ($plaintext is null ? null : string) */
    public function encrypt(#[\SensitiveParameter] ?string $plaintext): ?string
    {
        if ($plaintext === null || $plaintext === '') {
            return $plaintext;
        }
        $iv = random_bytes(self::IV_BYTES);
        $tag = '';
        $data = openssl_encrypt($plaintext, self::ALGORITHM, $this->key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($data === false) {
            throw new \RuntimeException('Encryption failed.');
        }

        return self::PREFIX . base64_encode($iv . $data . $tag);
    }

    /** For credentials: a value that cannot be read must never be used in place of the real one. */
    public function reveal(string $stored): string
    {
        return $this->open($stored)
            ?? throw new Unreadable('A stored credential cannot be decrypted with the key in storage/config.php.');
    }

    public function canRead(string $stored): bool
    {
        return $this->open($stored) !== null;
    }

    /** @return ($stored is null ? null : string) a hint in place of a value that cannot be read */
    public function decrypt(?string $stored): ?string
    {
        return $stored === null ? null : $this->open($stored) ?? self::UNREADABLE;
    }

    /** @return string|null null when the value cannot be read; any text could also be a real value */
    private function open(string $stored): ?string
    {
        if ($stored === '') {
            return '';
        }
        if (!str_starts_with($stored, self::PREFIX)) {
            return null;
        }
        $raw = base64_decode(substr($stored, strlen(self::PREFIX)), true);
        if ($raw === false || strlen($raw) <= self::IV_BYTES + self::TAG_BYTES) {
            return null;
        }
        $iv = substr($raw, 0, self::IV_BYTES);
        $tag = substr($raw, -self::TAG_BYTES);
        $data = substr($raw, self::IV_BYTES, -self::TAG_BYTES);
        $plain = openssl_decrypt($data, self::ALGORITHM, $this->key, OPENSSL_RAW_DATA, $iv, $tag);

        return $plain === false ? null : $plain;
    }
}
