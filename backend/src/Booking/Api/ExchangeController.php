<?php

declare(strict_types=1);

namespace App\Booking\Api;

use App\Access\UserAccess;
use App\Booking\Booking;
use App\Booking\BookingTime;
use App\Booking\BookingTypeRepository;
use App\Booking\BookingVoter;
use App\Booking\Editing\TimeRange;
use App\Booking\Exchange\BookingExchange;
use App\Booking\Exchange\Exchange;
use App\Planning\PlanningColors;
use App\Resource\Room;
use App\User\User;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/bookings/{id:booking}/exchanges', requirements: ['id' => Requirement::DIGITS, 'otherId' => Requirement::DIGITS])]
#[IsGranted(BookingVoter::OPEN, 'booking')]
final readonly class ExchangeController
{
    public function __construct(
        private BookingExchange $exchange,
        private BookingTime $time,
        private BookingTypeRepository $types,
        private PlanningColors $colors,
    ) {
    }

    /** Réservations avec lesquelles celle-ci peut être échangée. */
    #[Route(methods: ['GET'])]
    public function choices(Booking $booking, #[CurrentUser] User $user, UserAccess $access): JsonResponse
    {
        return new JsonResponse([
            'booking' => $this->summary($booking),
            'others' => array_map(
                fn (Exchange $exchange): array => $this->summary($exchange->second),
                $this->exchange->possibleWith($booking, $user, $access),
            ),
            'colors' => (object) $this->colors->all(),
        ]);
    }

    /** Places avant et après l'échange, à confirmer. */
    #[Route('/{otherId}', methods: ['GET'])]
    public function preview(Booking $booking, int $otherId, #[CurrentUser] User $user, UserAccess $access): JsonResponse
    {
        $exchange = $this->exchange->prepare($booking, $otherId, $user, $access);

        return new JsonResponse([
            'booking' => [...$this->summary($exchange->first), 'after' => $this->place($exchange->second->room(), $exchange->firstRange)],
            'other' => [...$this->summary($exchange->second), 'after' => $this->place($exchange->first->room(), $exchange->secondRange)],
            'colors' => (object) $this->colors->all(),
        ]);
    }

    #[Route('/{otherId}', methods: ['POST'])]
    public function perform(Booking $booking, int $otherId, #[CurrentUser] User $user, UserAccess $access): JsonResponse
    {
        $this->exchange->perform($booking, $otherId, $user, $access);

        return new JsonResponse(null, 204);
    }

    /** @return array<string, mixed> */
    private function summary(Booking $booking): array
    {
        $range = new TimeRange($this->time->local($booking->start()), $this->time->local($booking->end()));

        return [
            'id' => $booking->id(),
            'title' => $booking->title(),
            'description' => $booking->description(),
            'beneficiary' => $booking->beneficiaryLogin() ?: $booking->externalBeneficiaryName(),
            'type' => ($this->types->byLetter()[$booking->typeLetter()] ?? null)?->name() ?? '',
            'color' => $booking->typeLetter(),
            'usesPeriods' => $booking->room()->area()->usesPeriods(),
            ...$this->place($booking->room(), $range),
        ];
    }

    /** @return array<string, mixed> */
    private function place(Room $room, TimeRange $range): array
    {
        return [
            'room' => $room->name().('' !== $room->description() ? " ({$room->description()})" : ''),
            'start' => $this->time->start($range->start->getTimestamp(), $room->area()),
            'end' => $this->time->end($range->end->getTimestamp(), $room->area()),
        ];
    }
}
