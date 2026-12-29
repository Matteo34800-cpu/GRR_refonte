<?php

declare(strict_types=1);

namespace App\Booking\Api;

use App\Access\UserAccess;
use App\Booking\Booking;
use App\Booking\BookingOpener;
use App\Booking\BookingTime;
use App\Booking\Editing\BookingMover;
use App\Booking\Editing\MomentInput;
use App\Booking\Editing\TimeRange;
use App\Resource\RoomRepository;
use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;
use App\User\User;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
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
    public function move(int $id, Request $request, #[CurrentUser] ?User $user, RoomRepository $rooms): JsonResponse
    {
        [$booking, $user, $access] = $this->open($id, $user);
        $payload = Payload::of($request);
        $roomId = $payload->optionalInt('room');
        $room = null === $roomId ? $booking->room() : $rooms->find($roomId) ?? throw new ApiProblem(422, 'choose_a_room');
        $moment = $this->moment($payload);
        $before = $this->time->local($booking->start());
        $start = null === $payload->optionalString('time') && null === $payload->optionalInt('period')
            ? $moment->day()->setTime((int) $before->format('G'), (int) $before->format('i'), (int) $before->format('s'))
            : $moment->start($room->area());
        $this->mover->move($booking, $room, new TimeRange($start, $start->modify(\sprintf('+%d seconds', $booking->end() - $booking->start()))), $user, $access);

        return new JsonResponse(null, 204);
    }

    /** Créneau où se place désormais le début ou la fin, selon « edge » (start ou end). Celui de la fin est occupé jusqu'au bout. */
    #[Route('/edge')]
    public function stretch(int $id, Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        [$booking, $user, $access] = $this->open($id, $user);
        $payload = Payload::of($request);
        $area = $booking->room()->area();
        $slot = $this->moment($payload)->start($area);
        $range = match ($payload->string('edge')) {
            'start' => new TimeRange($slot, $this->time->local($booking->end())),
            'end' => new TimeRange($this->time->local($booking->start()), $slot->modify(\sprintf('+%d seconds', $area->bookingUnit()))),
            default => throw new ApiProblem(400, 'invalid_parameters'),
        };
        $this->mover->move($booking, $booking->room(), $range, $user, $access);

        return new JsonResponse(null, 204);
    }

    private function moment(Payload $payload): MomentInput
    {
        return MomentInput::fromPayload($payload, $this->settings->timezone(), 'invalid_parameters');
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
