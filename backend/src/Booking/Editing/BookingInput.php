<?php

declare(strict_types=1);

namespace App\Booking\Editing;

use App\Booking\Repetition;

/** Ce que la personne a saisi dans le formulaire, avant toute vérification des droits. */
final readonly class BookingInput
{
    /**
     * @param list<int>          $roomIds
     * @param string|null        $beneficiary   identifiant ; null si la personne n'a pas eu le choix
     * @param array<int, string> $customFields  choix multiples séparés par « | »
     * @param bool|null          $isKeyGiven    null si la case n'a pas été proposée, comme les deux suivantes
     * @param bool               $changesSeries la modification remplace toute la série, pas une seule réservation
     */
    public function __construct(
        public array $roomIds,
        public string $title,
        public string $description,
        public string $type,
        public ?string $beneficiary,
        public ?ExternalBeneficiary $externalBeneficiary,
        public MomentInput $start,
        public ?MomentInput $end,
        public ?DurationInput $duration,
        public bool $isAllDay,
        public array $customFields,
        public ?\DateTimeImmutable $confirmBefore,
        public bool $isConfirmed,
        public int $maxParticipants,
        public ?bool $isKeyGiven,
        public ?bool $isMailReceived,
        public ?bool $isBorrowed,
        public bool $notifiesBeneficiary,
        public ConflictPolicy $conflictPolicy,
        public ?Repetition $repetition,
        public bool $changesSeries,
    ) {
    }
}
