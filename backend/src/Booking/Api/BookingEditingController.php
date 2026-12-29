<?php

declare(strict_types=1);

namespace App\Booking\Api;

use App\Access\UserAccessLoader;
use App\Booking\Booking;
use App\Booking\BookingDeletion;
use App\Booking\BookingRepository;
use App\Booking\BookingRules;
use App\Booking\DeletionScope;
use App\Booking\Editing\BookingEditor;
use App\Booking\Editing\BookingInput;
use App\Booking\Editing\EditingForm;
use App\Booking\Editing\FormMode;
use App\Booking\Editing\FormValues;
use App\Resource\Room;
use App\Resource\RoomRepository;
use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;
use App\User\User;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\InputBag;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final readonly class BookingEditingController
{
    public function __construct(
        private BookingRepository $bookings,
        private RoomRepository $rooms,
        private BookingRules $rules,
        private BookingEditor $editor,
        private BookingDeletion $deletion,
        private UserAccessLoader $accessLoader,
        private Settings $settings,
        private ClockInterface $clock,
    ) {
    }

    /** Nouvelle réservation : « room » ou « area », « date », « time » ou « period ». Sinon « booking », avec « copy=1 » pour la dupliquer ou « series=1 » pour modifier toute sa série. */
    #[Route('/api/booking-form', methods: ['GET'])]
    public function form(Request $request, #[CurrentUser] ?User $user, EditingForm $form, FormValues $values): JsonResponse
    {
        $access = $this->accessLoader->load($user);
        $query = $request->query;
        if ($query->has('booking')) {
            $booking = $this->booking($query->getInt('booking'));
            $mode = match (true) {
                $query->getBoolean('copy') => FormMode::Copy,
                $query->getBoolean('series') && null !== $booking->seriesId() => FormMode::ChangeSeries,
                default => FormMode::Change,
            };
            $isAllowed = FormMode::Copy === $mode
                ? $this->rules->canOpen($user, $access, $booking) && $this->rules->canBook($user, $access, $booking->room())
                : $this->rules->canChange($user, $access, $booking);
            if (null === $user || !$isAllowed) {
                throw new ApiProblem(403, 'norights');
            }

            // Une série se modifie à partir de sa première réservation que cette personne peut encore supprimer
            $first = FormMode::ChangeSeries === $mode ? $this->deletion->deletable($booking, DeletionScope::Series, $user, $access)[0] ?? $booking : $booking;
            $initial = FormMode::Change === $mode ? $values->from($booking) : $values->fromSeries($booking, $first);

            return new JsonResponse($form->build($mode, $booking->room(), $initial, $booking, $user, $access));
        }
        $room = $this->rooms->find($query->getInt('room')) ?? throw new ApiProblem(404, 'choose_a_room');
        if (null === $user || !$this->rules->isOpenTo($access, $room)) {
            throw new ApiProblem(403, 'norights');
        }
        if (!$this->rules->isUnderQuota($user, $access, $room)) {
            throw new ApiProblem(403, 'accessdeniedtoomanybooking');
        }
        $start = $this->requestedStart($query, $room);

        return new JsonResponse($form->build(FormMode::Create, $room, $values->forNew($room, $user, $start, $query->has('period') ? $query->getInt('period') : null), null, $user, $access));
    }

    /** Dit si la réservation serait acceptée, sans l'enregistrer. « id » pour une modification. */
    #[Route('/api/bookings/check', methods: ['POST'])]
    public function check(Request $request, #[CurrentUser] ?User $user): Response
    {
        $payload = Payload::of($request);
        $id = $payload->optionalInt('id');
        $this->editor->check(
            BookingInput::fromPayload($payload, $this->settings->timezone()),
            null !== $id ? $this->booking($id) : null,
            self::known($user),
            $this->accessLoader->load($user),
        );

        return new Response(status: 204);
    }

    #[Route('/api/bookings', methods: ['POST'])]
    public function create(Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        return $this->save($request, null, $user);
    }

    #[Route('/api/bookings/{id}', requirements: ['id' => '\d+'], methods: ['PUT'])]
    public function change(int $id, Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        return $this->save($request, $this->booking($id), $user);
    }

    private function save(Request $request, ?Booking $existing, ?User $user): JsonResponse
    {
        $input = BookingInput::fromPayload(Payload::of($request), $this->settings->timezone());
        $saved = $this->editor->save($input, $existing, self::known($user), $this->accessLoader->load($user));

        return new JsonResponse(['ids' => array_map(static fn (Booking $booking): int => $booking->id(), $saved)], null === $existing ? 201 : 200);
    }

    /** @param InputBag<string> $query */
    private function requestedStart(InputBag $query, Room $room): \DateTimeImmutable
    {
        $timezone = $this->settings->timezone();
        $day = \DateTimeImmutable::createFromFormat('!Y-m-d', $query->getString('date'), $timezone)
            ?: $this->clock->now()->setTimezone($timezone)->setTime(0, 0);

        return preg_match('/^(\d{1,2}):(\d{2})$/', $query->getString('time'), $time)
            ? $day->setTime((int) $time[1], (int) $time[2])
            : $day->setTime($room->area()->openingHour(), 0);
    }

    private function booking(int $id): Booking
    {
        $booking = $this->bookings->find($id);

        return null === $booking || $booking->isDeleted() ? throw new ApiProblem(404, 'invalid_entry_id') : $booking;
    }

    private static function known(?User $user): User
    {
        return $user ?? throw new ApiProblem(403, 'norights');
    }
}
