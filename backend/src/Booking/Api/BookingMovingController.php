<?php

declare(strict_types=1);

namespace App\Booking\Api;

use App\Access\UserAccess;
use App\Booking\Booking;
use App\Booking\BookingTime;
use App\Booking\BookingVoter;
use App\Booking\Editing\BookingMover;
use App\Booking\Editing\MomentForm;
use App\Booking\Editing\TimeRange;
use App\Resource\RoomRepository;
use App\Shared\Api\ApiProblem;
use App\User\User;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Changements faits à la souris dans un planning. Un créneau est donné par « date » et « time » ou « period ». */
#[Route('/api/bookings/{id:booking}', requirements: ['id' => Requirement::DIGITS], methods: ['PUT'])]
#[IsGranted(BookingVoter::OPEN, 'booking')]
#[IsGranted(BookingVoter::DRAG, 'booking')]
final readonly class BookingMovingController
{
    public function __construct(private BookingMover $mover, private BookingTime $time)
    {
    }

    /** Nouveau créneau de début, et « room » pour changer de ressource. Sans heure, celle de la réservation est gardée. */
    #[Route('/place')]
    public function move(Booking $booking, #[MapRequestPayload] MomentForm $slot, #[MapRequestPayload] MoveTarget $target, #[CurrentUser] User $user, UserAccess $access, RoomRepository $rooms): JsonResponse
    {
        $room = null === $target->room ? $booking->room() : $rooms->find($target->room) ?? throw new ApiProblem(422, 'choose_a_room');
        $moment = $slot->toInput();
        $before = $this->time->local($booking->start());
        $start = null === $slot->time && null === $slot->period
            ? $moment->day()->setTime((int) $before->format('G'), (int) $before->format('i'), (int) $before->format('s'))
            : $moment->start($room->area());
        $this->mover->move($booking, $room, new TimeRange($start, $start->modify(\sprintf('+%d seconds', $booking->end() - $booking->start()))), $user, $access);

        return new JsonResponse(null, 204);
    }

    /** Créneau où se place désormais le début ou la fin, selon « edge » (start ou end). Celui de la fin est occupé jusqu'au bout. */
    #[Route('/edge')]
    public function stretch(Booking $booking, #[MapRequestPayload] MomentForm $slot, #[MapRequestPayload] StretchedEdge $stretched, #[CurrentUser] User $user, UserAccess $access): JsonResponse
    {
        $area = $booking->room()->area();
        $moment = $slot->toInput()->start($area);
        $range = match ($stretched->edge) {
            Edge::Start => new TimeRange($moment, $this->time->local($booking->end())),
            Edge::End => new TimeRange($this->time->local($booking->start()), $moment->modify(\sprintf('+%d seconds', $area->bookingUnit()))),
        };
        $this->mover->move($booking, $booking->room(), $range, $user, $access);

        return new JsonResponse(null, 204);
    }
}
