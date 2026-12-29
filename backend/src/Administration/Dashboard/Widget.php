<?php

declare(strict_types=1);

namespace App\Administration\Dashboard;

use App\Access\AccessLevel;
use App\Access\UserAccess;

/** Blocs du tableau de bord, dans l'ordre et avec la largeur d'origine. */
enum Widget: string
{
    /** Sur 12 colonnes. */
    public const WIDTHS = [3, 6, 9, 12];

    case Shortcuts = 'raccourcis';
    case KeyFigures = 'chiffres';
    case ToDo = 'atraiter';
    case Warnings = 'anomalies';
    case Version = 'version';
    case News = 'actualites';
    case Moderation = 'moderation';
    case Activity = 'activite';
    case TopRooms = 'topressources';
    case NextBookings = 'prochaines';
    case Mails = 'mails';
    case Connections = 'connexions';

    public function defaultWidth(): int
    {
        return match ($this) {
            self::Shortcuts, self::KeyFigures => 12,
            self::ToDo, self::Version => 3,
            default => 6,
        };
    }

    public function isOpenTo(UserAccess $access): bool
    {
        $level = $access->highestLevel();

        return match ($this) {
            self::Moderation, self::Activity, self::TopRooms, self::NextBookings => $level->atLeast(AccessLevel::AreaAdministrator),
            self::Mails => AccessLevel::Administrator === $level,
            self::Connections => $access->managesUsers || AccessLevel::Administrator === $level,
            default => $access->canAdministrate(),
        };
    }

    /** L'ancienne version acceptait d'autres largeurs. */
    public static function closestWidth(int $width): int
    {
        return array_reduce(self::WIDTHS, static fn (int $closest, int $allowed): int => abs($allowed - $width) < abs($closest - $width) ? $allowed : $closest, 12);
    }
}
