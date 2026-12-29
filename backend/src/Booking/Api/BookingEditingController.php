<?php

declare(strict_types=1);

namespace App\Booking\Api;

use App\Access\UserAccess;
use App\Booking\Booking;
use App\Booking\BookingDeletion;
use App\Booking\BookingRepository;
use App\Booking\BookingRules;
use App\Booking\BookingVoter;
use App\Booking\DeletionScope;
use App\Booking\Editing\BookingEditor;
use App\Booking\Editing\BookingForm;
use App\Booking\Editing\EditingForm;
use App\Booking\Editing\FormMode;
use App\Booking\Editing\FormValues;
use App\Resource\RoomRepository;
use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use App\User\User;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final readonly class BookingEditingController
{
    public function __construct(
        private BookingRepository $bookings,
        private RoomRepository $rooms,
        private BookingRules $rules,
        private BookingEditor $editor,
        private BookingDeletion $deletion,
        private EditingForm $form,
        private FormValues $values,
        private AuthorizationCheckerInterface $authorization,
        private Settings $settings,
        private ClockInterface $clock,
    ) {
    }

    #[Route('/api/booking-form', methods: ['GET'])]
    public function form(#[CurrentUser] User $user, UserAccess $access, #[MapQueryString(validationFailedStatusCode: 400)] AskedForm $asked = new AskedForm()): JsonResponse
    {
        return new JsonResponse(null === $asked->booking
            ? $this->blankForm($asked, $user, $access)
            : $this->filledForm($asked, $this->booking($asked->booking), $user, $access));
    }

    /** Dit si la réservation serait acceptée, sans l'enregistrer. « id » pour une modification. */
    #[Route('/api/bookings/check', methods: ['POST'])]
    public function check(#[MapRequestPayload] BookingForm $form, #[MapRequestPayload] CheckedBooking $checked, #[CurrentUser] User $user, UserAccess $access): Response
    {
        $this->editor->check(
            $form->toInput(),
            null !== $checked->id ? $this->booking($checked->id) : null,
            $user,
            $access,
        );

        return new Response(status: 204);
    }

    #[Route('/api/bookings', methods: ['POST'])]
    public function create(#[MapRequestPayload] BookingForm $form, #[CurrentUser] User $user, UserAccess $access): JsonResponse
    {
        return $this->save($form, null, $user, $access);
    }

    #[Route('/api/bookings/{id:booking}', requirements: ['id' => Requirement::DIGITS], methods: ['PUT'])]
    public function change(Booking $booking, #[MapRequestPayload] BookingForm $form, #[CurrentUser] User $user, UserAccess $access): JsonResponse
    {
        return $this->save($form, $booking, $user, $access);
    }

    private function save(BookingForm $form, ?Booking $existing, User $user, UserAccess $access): JsonResponse
    {
        $saved = $this->editor->save($form->toInput(), $existing, $user, $access);

        return new JsonResponse(['ids' => array_map(static fn (Booking $booking): int => $booking->id(), $saved)], null === $existing ? 201 : 200);
    }

    /** @return array<string, mixed> */
    private function blankForm(AskedForm $asked, User $user, UserAccess $access): array
    {
        $room = $this->rooms->find($asked->room ?? 0) ?? throw new ApiProblem(404, 'choose_a_room');
        if (!$this->rules->isOpenTo($access, $room)) {
            throw new AccessDeniedException();
        }
        if (!$this->rules->isUnderQuota($user, $access, $room)) {
            throw new ApiProblem(403, 'accessdeniedtoomanybooking');
        }
        $today = $this->clock->now()->setTimezone($this->settings->timezone())->setTime(0, 0);
        $values = $this->values->forNew($room, $user, $asked->start($today, $room->area()->openingHour()), $asked->period);

        return $this->form->build(FormMode::Create, $room, $values, null, $user, $access);
    }

    /** @return array<string, mixed> */
    private function filledForm(AskedForm $asked, Booking $booking, User $user, UserAccess $access): array
    {
        $mode = $asked->mode(null !== $booking->seriesId());
        if (!$this->authorization->isGranted(FormMode::Copy === $mode ? BookingVoter::COPY : BookingVoter::CHANGE, $booking)) {
            throw new AccessDeniedException();
        }
        // Une série se modifie à partir de sa première réservation que cette personne peut encore supprimer
        $first = FormMode::ChangeSeries === $mode ? $this->deletion->deletable($booking, DeletionScope::Series, $user, $access)[0] ?? $booking : $booking;
        $values = FormMode::Change === $mode ? $this->values->from($booking) : $this->values->fromSeries($booking, $first);

        return $this->form->build($mode, $booking->room(), $values, $booking, $user, $access);
    }

    private function booking(int $id): Booking
    {
        $booking = $this->bookings->find($id);

        return null === $booking || $booking->isDeleted() ? throw new ApiProblem(404, 'invalid_entry_id') : $booking;
    }
}
