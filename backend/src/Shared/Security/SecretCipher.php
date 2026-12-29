<?php

declare(strict_types=1);

namespace App\Shared\Security;

use App\Shared\Text\StoredText;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/** Chiffre les mots de passe gardés dans les réglages, au même format que l'ancienne version. Sans clé, ils restent en clair. */
final readonly class SecretCipher
{
    private const PREFIX = 'enc:v1:';
    private const CIPHER = 'aes-256-gcm';
    private const IV_LENGTH = 12;
    private const TAG_LENGTH = 16;
    private const MIN_KEY_LENGTH = 32;

    /** @param string $key valeur de $gx_cleSecrete dans l'ancienne version */
    public function __construct(#[Autowire('%env(SECRET_KEY)%')] private string $key)
    {
    }

    /** Sans clé assez longue, les secrets sont enregistrés en clair. */
    public function isReady(): bool
    {
        return \strlen($this->key) >= self::MIN_KEY_LENGTH;
    }

    public function encrypt(string $secret): string
    {
        if ('' === $secret || !$this->isReady()) {
            return $secret;
        }
        $iv = random_bytes(self::IV_LENGTH);
        $encrypted = openssl_encrypt($secret, self::CIPHER, $this->binaryKey(), \OPENSSL_RAW_DATA, $iv, $tag, '', self::TAG_LENGTH);

        return self::PREFIX.base64_encode($iv.$tag.$encrypted);
    }

    /** Vide si la clé n'est plus la même. */
    public function decrypt(string $stored): string
    {
        if (!str_starts_with($stored, self::PREFIX)) {
            return StoredText::decode($stored);
        }
        $data = (string) base64_decode(substr($stored, \strlen(self::PREFIX)), true);
        if (\strlen($data) <= self::IV_LENGTH + self::TAG_LENGTH) {
            return '';
        }

        return (string) openssl_decrypt(
            substr($data, self::IV_LENGTH + self::TAG_LENGTH),
            self::CIPHER,
            $this->binaryKey(),
            \OPENSSL_RAW_DATA,
            substr($data, 0, self::IV_LENGTH),
            substr($data, self::IV_LENGTH, self::TAG_LENGTH),
        );
    }

    private function binaryKey(): string
    {
        return hash_hmac('sha256', 'GRR-SecuCrypto-v1', $this->key, true);
    }
}
