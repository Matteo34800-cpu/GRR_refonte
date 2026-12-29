<?php

declare(strict_types=1);

namespace App\Authentication;

use App\Settings\Settings;
use Symfony\Component\PasswordHasher\PasswordHasherInterface;

/**
 * Accepte les mots de passe enregistrés par toutes les versions de GRR : MD5, puis RIPEMD-320 avec un sel commun
 * (version 4.0), puis password_hash(). Les anciens formats sont réenregistrés au format actuel à la connexion suivante.
 */
final readonly class PasswordHasher implements PasswordHasherInterface
{
    public function __construct(private Settings $settings)
    {
    }

    /** Même format que l'ancienne version, qui doit pouvoir relire ces mots de passe sur la même base. */
    public function hash(#[\SensitiveParameter] string $plainPassword): string
    {
        return password_hash($plainPassword, \PASSWORD_DEFAULT);
    }

    public function verify(string $hashedPassword, #[\SensitiveParameter] string $plainPassword): bool
    {
        if ('' === $hashedPassword) {
            return false;
        }

        return password_verify($plainPassword, $hashedPassword)
            || hash_equals($hashedPassword, md5($plainPassword))
            || hash_equals($hashedPassword, hash('ripemd320', $this->settings->string('hashpwd2').$plainPassword));
    }

    public function needsRehash(string $hashedPassword): bool
    {
        return password_needs_rehash($hashedPassword, \PASSWORD_DEFAULT);
    }
}
