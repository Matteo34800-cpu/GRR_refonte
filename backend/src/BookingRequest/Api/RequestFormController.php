<?php

declare(strict_types=1);

namespace App\BookingRequest\Api;

use App\Access\UserAccess;
use App\Booking\Editing\TimeRange;
use App\BookingRequest\BookingRequest;
use App\BookingRequest\BookingRequests;
use App\BookingRequest\RequestForm;
use App\Calendar\BookingPeriod;
use App\Content\ContentPages;
use App\Localization\Locales;
use App\Resource\Area;
use App\Resource\AreaRepository;
use App\Resource\Room;
use App\Resource\RoomRepository;
use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use App\Shared\Captcha\Captcha;
use App\User\User;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/** Formulaire public : aucune connexion n'est demandée, sauf si l'administrateur le réserve aux visiteurs connectés. */
#[Route('/api/booking-request-form')]
final readonly class RequestFormController
{
    public function __construct(
        private RequestForm $form,
        private RoomRepository $rooms,
        private Settings $settings,
    ) {
    }

    #[Route(methods: ['GET'])]
    public function show(#[CurrentUser] ?User $user, UserAccess $access, AreaRepository $areas, ContentPages $pages, ClockInterface $clock, BookingPeriod $period): JsonResponse
    {
        $this->denyUnlessOpen($user);
        $visible = array_filter($areas->findBy([], ['name' => 'ASC']), $access->canSeeArea(...));

        return new JsonResponse([
            'introductionHtml' => $pages->find('contactresa')['html'] ?? '',
            'needsCaptcha' => $this->form->needsCaptcha(),
            'today' => $clock->now()->setTimezone($this->settings->timezone())->format('Y-m-d'),
            ...$period->toArray(),
            'requester' => null === $user ? null : ['lastName' => $user->lastName(), 'firstName' => $user->firstName(), 'email' => $user->email()],
            'areas' => array_values(array_map(fn (Area $area): array => [
                'id' => $area->id(),
                'name' => $area->name(),
                'slotMinutes' => intdiv($area->slotSeconds(), 60),
                'rooms' => array_map(static fn (Room $room): array => ['id' => $room->id(), 'name' => $room->name()], $this->roomsOf($area, $access)),
            ], $visible)),
        ]);
    }

    #[Route(methods: ['POST'])]
    public function submit(#[MapRequestPayload] BookingRequestForm $form, #[CurrentUser] ?User $user, UserAccess $access, BookingRequests $requests, Captcha $captcha, ClockInterface $clock, Locales $locales): JsonResponse
    {
        $this->denyUnlessOpen($user);
        if ($this->form->needsCaptcha() && !$captcha->isSolvedBy($form->captcha)) {
            throw new ApiProblem(422, 'captcha_incorrect');
        }
        $requests->submit(new BookingRequest(
            $user,
            $form->requester(),
            $form->subject,
            $this->room($form->roomId, $access),
            $this->openRange($form),
            $clock->now(),
        ), $locales->orDefault($form->locale));

        return new JsonResponse(null, 204);
    }

    private function denyUnlessOpen(?User $user): void
    {
        if (!$this->form->isOpenTo($user)) {
            throw new ApiProblem(403, 'norights');
        }
    }

    /** @return list<Room> */
    private function roomsOf(Area $area, UserAccess $access): array
    {
        return array_values(array_filter($this->rooms->findBy(['area' => $area], ['name' => 'ASC']), $access->canSeeRoom(...)));
    }

    private function room(int $id, UserAccess $access): Room
    {
        $room = $this->rooms->find($id);
        if (null === $room || !$access->canSeeArea($room->area()) || !$access->canSeeRoom($room)) {
            throw new ApiProblem(422, 'demande_resa_ressource_invalide');
        }

        return $room;
    }

    private function openRange(BookingRequestForm $form): TimeRange
    {
        $day = $form->date?->getTimestamp();
        if ($day < $this->settings->int('begin_bookings') || $day > $this->settings->int('end_bookings')) {
            throw new ApiProblem(422, 'nobookings');
        }

        return $form->range();
    }
}
