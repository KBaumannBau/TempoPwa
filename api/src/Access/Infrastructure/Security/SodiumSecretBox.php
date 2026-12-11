<?php

declare(strict_types=1);

namespace App\Access\Infrastructure\Security;

use App\Access\Domain\SecretBox;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * XSalsa20-Poly1305 (sodium secretbox) for the TOTP keys in tempo.second_factor. The key comes only from the
 * environment variable TOTP_ENCRYPTION_KEY (64 hex characters = 32 bytes), never from the database and independent of
 * APP_SECRET. Whoever has only the database cannot generate codes. Changing the key makes the stored TOTP keys
 * unreadable (docs/howto/first-login.md, "Schlüssel für den 2. Faktor").
 */
final readonly class SodiumSecretBox implements SecretBox
{
    private const VERSION = "\x01";

    private string $key;

    public function __construct(#[Autowire('%env(TOTP_ENCRYPTION_KEY)%')] #[\SensitiveParameter] string $encryptionKey)
    {
        $key = preg_match('/^[0-9a-f]{64}$/i', trim($encryptionKey)) === 1 ? hex2bin(trim($encryptionKey)) : false;
        if ($key === false || \strlen($key) !== \SODIUM_CRYPTO_SECRETBOX_KEYBYTES) {
            throw new \InvalidArgumentException('TOTP_ENCRYPTION_KEY must be 64 hex characters (32 bytes), e.g. openssl rand -hex 32.');
        }
        $this->key = $key;
    }

    public function seal(#[\SensitiveParameter] string $plain): string
    {
        $nonce = random_bytes(\SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);

        return self::VERSION.$nonce.sodium_crypto_secretbox($plain, $nonce, $this->key);
    }

    public function open(string $sealed): ?string
    {
        if (\strlen($sealed) <= 1 + \SODIUM_CRYPTO_SECRETBOX_NONCEBYTES || $sealed[0] !== self::VERSION) {
            return null;
        }
        $nonce = substr($sealed, 1, \SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $plain = sodium_crypto_secretbox_open(substr($sealed, 1 + \SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), $nonce, $this->key);

        return $plain === false ? null : $plain;
    }
}
