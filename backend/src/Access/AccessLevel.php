<?php

declare(strict_types=1);

namespace App\Access;

/**
 * Niveau de droits d'une personne, en général ou sur une ressource précise.
 * Les réglages « visible à partir de… », « modifiable à partir de… » enregistrent ces mêmes nombres.
 */
enum AccessLevel: int
{
    case Anonymous = 0;
    case Visitor = 1;
    case User = 2;
    case RoomManager = 3;
    case AreaAdministrator = 4;
    case SiteAdministrator = 5;
    case Administrator = 6;

    public function atLeast(self|int $level): bool
    {
        return $this->value >= ($level instanceof self ? $level->value : $level);
    }
}
