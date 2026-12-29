<?php

declare(strict_types=1);

namespace App\Booking\Bulk;

use App\Shared\Validation\ListOf;
use Symfony\Component\Validator\Constraints as Assert;

/** Réservations à poser, ou à effacer, chaque jour coché dans plusieurs ressources. */
final readonly class BulkRequest
{
    private const MAX_TITLE_LENGTH = 80;

    public function __construct(
        /** @var list<int> */
        #[ListOf('int')]
        public array $rooms = [],
        /** @var list<string> « AAAA-MM-JJ » */
        #[ListOf('string')]
        public array $days = [],
        public bool $isDeletion = false,
        public string $title = '',
        public string $description = '',
        /** Lettre du type. */
        public string $type = '',
        public string $beneficiary = '',
        /** « HH:MM », ou numéros de créneaux intitulés, selon les domaines. */
        public string $startTime = '',
        public string $endTime = '',
        public int $firstPeriod = 0,
        public int $lastPeriod = 0,
    ) {
    }

    #[Assert\IsTrue(message: "Vous n'avez pas saisi la description brève.")]
    public function hasNeededTitle(): bool
    {
        return $this->isDeletion || '' !== $this->title;
    }

    #[Assert\IsTrue(message: 'admin_reservation_bloc_nom_trop_long')]
    public function hasShortTitle(): bool
    {
        return $this->isDeletion || mb_strlen($this->title) <= self::MAX_TITLE_LENGTH;
    }
}
