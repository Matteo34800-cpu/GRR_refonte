<?php

declare(strict_types=1);

namespace App\Booking;

/** Ce que décrit une réservation, en dehors de sa place dans le planning. */
final readonly class BookingContent
{
    /**
     * @param string             $beneficiary  identifiant ; vide pour une personne extérieure
     * @param array<int, string> $customFields valeur de chaque champ additionnel, par identifiant
     */
    public function __construct(
        public string $title,
        public string $description,
        public string $typeLetter,
        public string $beneficiary,
        public string $externalName = '',
        public string $externalEmail = '',
        public array $customFields = [],
        public int $maxParticipants = 0,
        public bool $isKeyGiven = false,
        public bool $isMailReceived = false,
        public bool $isBorrowed = false,
        public ?\DateTimeImmutable $confirmBefore = null,
    ) {
    }
}
