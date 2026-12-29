<?php

declare(strict_types=1);

namespace App\Shared\Text;

/** L'ancienne version enregistre les textes échappés en HTML, parfois plusieurs fois : on les ramène en texte brut. */
final class StoredText
{
    private const MAX_PASSES = 5;

    public static function decode(?string $stored): string
    {
        $text = $stored ?? '';
        for ($pass = 0; $pass < self::MAX_PASSES; ++$pass) {
            $decoded = htmlspecialchars_decode($text, \ENT_QUOTES | \ENT_HTML401);
            if ($decoded === $text) {
                break;
            }
            $text = $decoded;
        }

        return $text;
    }

    /** À utiliser à chaque écriture tant que l'ancienne version, qui affiche ces textes tels quels, sert sur la même base. */
    public static function encode(string $text): string
    {
        return htmlspecialchars($text, \ENT_QUOTES | \ENT_HTML401);
    }
}
