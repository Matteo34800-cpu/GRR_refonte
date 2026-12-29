<?php

declare(strict_types=1);

namespace App\Booking\Api\Administration;

use App\Shared\Validation\ListOf;
use Symfony\Component\Validator\Constraints as Assert;

/** Réservations à effacer. Les deux jours sont compris dans la période ; il suffit de l'un des deux. */
final readonly class DeletionPeriod
{
    public function __construct(
        public ?\DateTimeImmutable $firstDay = null,
        public ?\DateTimeImmutable $lastDay = null,
        /** @var list<int> */
        #[ListOf('int')]
        public array $areas = [],
    ) {
    }

    #[Assert\IsTrue(message: 'admin_delete_entry_date_invalide')]
    public function hasLimit(): bool
    {
        return null !== $this->firstDay || null !== $this->lastDay;
    }

    #[Assert\IsTrue(message: 'admin_delete_entry_plage_invalide')]
    public function isOrdered(): bool
    {
        return null === $this->firstDay || null === $this->lastDay || $this->firstDay <= $this->lastDay;
    }
}
