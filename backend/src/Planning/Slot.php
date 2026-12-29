<?php

declare(strict_types=1);

namespace App\Planning;

/** Une ligne du planning du jour : une tranche horaire, ou un créneau intitulé. */
final readonly class Slot
{
    /** @param int|null $period numéro du créneau intitulé, null pour une tranche horaire */
    public function __construct(
        public int $start,
        public int $hour,
        public int $minute,
        public string $label,
        public ?int $period = null,
    ) {
    }
}
