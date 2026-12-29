<?php

declare(strict_types=1);

namespace App\Upgrade;

/** Numéro de version de la base, écrit « 3.4.2 » jusqu'à GRR 3, puis « 400008 » ou « 0500000 ». */
final class DatabaseVersion
{
    /** Plus ancienne version que l'on sait mettre à jour : GRR 3.2. */
    public const OLDEST = 302000;

    public static function normalize(string $version): int
    {
        if (1 === preg_match('/^(\d+)\.(\d+)(?:\.(\d+))?/', $version, $parts)) {
            return (int) $parts[1] * 100000 + (int) $parts[2] * 1000 + (int) ($parts[3] ?? 0) * 10;
        }

        return (int) $version;
    }
}
