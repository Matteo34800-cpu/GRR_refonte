<?php

declare(strict_types=1);

namespace App\Booking\Api\Administration;

use App\Administration\AdminGuard;
use App\Administration\AdminPage;
use App\Booking\Api\HistoryView;
use App\Booking\BookingHistory;
use App\Booking\BookingRepository;
use App\Booking\BookingTime;
use App\Shared\Api\ApiProblem;
use App\User\User;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/** Toutes les réservations, même supprimées, et ce qui leur est arrivé. */
#[Route('/api/admin/booking-log')]
final readonly class BookingLogController
{
    private const FORMAT = 'Y-m-d H:i:s';

    public function __construct(private AdminGuard $guard, private BookingHistory $history, private BookingTime $time)
    {
    }

    #[Route(methods: ['GET'])]
    public function all(#[CurrentUser] ?User $user): JsonResponse
    {
        $this->guard->open(AdminPage::BookingLog, $user);

        return new JsonResponse(array_map(fn (array $booking): array => [
            ...$booking,
            'start' => $this->time->local($booking['start'])->format(self::FORMAT),
            'end' => $this->time->local($booking['end'])->format(self::FORMAT),
        ], $this->history->bookings()));
    }

    #[Route('/{id}', requirements: ['id' => Requirement::DIGITS], methods: ['GET'])]
    public function show(int $id, #[CurrentUser] ?User $user, BookingRepository $bookings, HistoryView $history): JsonResponse
    {
        $this->guard->open(AdminPage::BookingLog, $user);
        $booking = $bookings->find($id) ?? throw new ApiProblem(404, 'invalid_entry_id');
        $room = $booking->room();

        return new JsonResponse([
            'id' => $booking->id(),
            'title' => $booking->title(),
            'description' => $booking->description(),
            'creator' => $booking->creatorLogin(),
            'beneficiary' => $booking->beneficiaryLogin() ?: $booking->externalBeneficiaryName(),
            'areaName' => $room->area()->name(),
            'roomName' => $room->name(),
            'start' => $this->time->local($booking->start())->format(self::FORMAT),
            'end' => $this->time->local($booking->end())->format(self::FORMAT),
            'isKeyGiven' => $room->tracksKeys() ? $booking->isKeyGiven() : null,
            'isMailReceived' => $booking->isMailReceived(),
            'borrowing' => $room->tracksBorrowing() ? $booking->borrowing()->key() : null,
            'maxParticipants' => $booking->maxParticipants(),
            'entries' => $history->of($booking),
        ]);
    }
}
