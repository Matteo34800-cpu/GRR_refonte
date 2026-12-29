<?php

declare(strict_types=1);

namespace App\Planning;

use App\Booking\Booking;
use App\Booking\BookingType;
use App\Booking\CustomField;

/** Données liées à toutes les réservations d'un planning, chargées en une fois par BookingsContextLoader. */
final readonly class BookingsContext
{
    /**
     * @param array<string, string>      $userNames              par identifiant en majuscules
     * @param array<string, BookingType> $types                  par lettre
     * @param list<CustomField>          $customFields
     * @param array<int, int>            $participantCounts      par réservation
     * @param list<int>                  $joinedBookings
     * @param list<int>                  $bookingsWithAttachment
     */
    public function __construct(
        private array $userNames,
        private array $types,
        public array $customFields,
        private array $participantCounts,
        private array $joinedBookings,
        private array $bookingsWithAttachment,
    ) {
    }

    /** L'identifiant lui-même quand le compte n'existe plus. */
    public function userName(string $login): string
    {
        return $this->userNames[strtoupper($login)] ?? $login;
    }

    public function beneficiaryName(Booking $booking): string
    {
        return '' !== $booking->beneficiaryLogin() ? $this->userName($booking->beneficiaryLogin()) : $booking->externalBeneficiaryName();
    }

    public function type(Booking $booking): ?BookingType
    {
        return $this->types[$booking->typeLetter()] ?? null;
    }

    public function participantCount(Booking $booking): int
    {
        return $this->participantCounts[$booking->id()] ?? 0;
    }

    public function isParticipant(Booking $booking): bool
    {
        return $booking->maxParticipants() > 0 && \in_array($booking->id(), $this->joinedBookings, true);
    }

    public function hasAttachment(Booking $booking): bool
    {
        return \in_array($booking->id(), $this->bookingsWithAttachment, true);
    }
}
