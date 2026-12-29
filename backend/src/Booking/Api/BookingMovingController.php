<?php

declare(strict_types=1);

namespace App\Booking\Api;

use App\Access\UserAccess;
use App\Booking\Booking;
use App\Booking\BookingOpener;
use App\Booking\BookingTime;
use App\Booking\Editing\BookingMover;
use App\Booking\Editing\MomentForm;
use App\Booking\Editing\TimeRange;
use App\Resource\RoomRepository;
use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use App\User\User;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/** Changements faits à la souris dans un planning. Un créneau est donné par « date » et « time » ou « period ». */
#[Route('/api/bookings/{id}', requirements: ['id' => '\d+'], methods: ['PUT'])]
final readonly class BookingMovingController
{
    public function __construct(private BookingOpener $opener, private BookingMover $mover, private BookingTime $time, private Settings $settings)
    {
    }

    /** Nouveau créneau de début, et « room » pour changer de ressource. Sans heure, celle de la réservation est gardée. */
    #[Route('/place')]
    public function move(int $id, #[MapRequestPayload] MomentForm $slot, #[MapRequestPayload] MoveTarget $target, #[CurrentUser] ?User $user, RoomRepository $rooms): JsonResponse
    {
        [$booking, $user, $access] = $this->open($id, $user);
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
    public function stretch(int $id, #[MapRequestPayload] MomentForm $slot, #[MapRequestPayload] StretchedEdge $stretched, #[CurrentUser] ?User $user): JsonResponse
    {
        [$booking, $user, $access] = $this->open($id, $user);
        $area = $booking->room()->area();
        $moment = $slot->toInput()->start($area);
        $range = match ($stretched->edge) {
            Edge::Start => new TimeRange($moment, $this->time->local($booking->end())),
            Edge::End => new TimeRange($this->time->local($booking->start()), $moment->modify(\sprintf('+%d seconds', $area->bookingUnit()))),
        };
        $this->mover->move($booking, $booking->room(), $range, $user, $access);

        return new JsonResponse(null, 204);
    }

    /** @return array{Booking, User, UserAccess} */
    private function open(int $id, ?User $user): array
    {
        [$booking, $access] = $this->opener->open($id, $user);
        if (null === $user || !$this->settings->bool('fct_drag_drop')) {
            throw new ApiProblem(403, 'norights');
        }

        return [$booking, $user, $access];
    }
}
