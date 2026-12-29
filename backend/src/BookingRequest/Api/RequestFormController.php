<?php

declare(strict_types=1);

namespace App\BookingRequest\Api;

use App\Access\UserAccess;
use App\Access\UserAccessLoader;
use App\Booking\Editing\TimeRange;
use App\BookingRequest\BookingRequest;
use App\BookingRequest\BookingRequests;
use App\BookingRequest\Requester;
use App\BookingRequest\RequestForm;
use App\Content\ContentPages;
use App\Localization\Locales;
use App\Resource\Area;
use App\Resource\AreaRepository;
use App\Resource\Room;
use App\Resource\RoomRepository;
use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;
use App\Shared\Captcha\Captcha;
use App\User\User;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/** Formulaire public : aucune connexion n'est demandée, sauf si l'administrateur le réserve aux visiteurs connectés. */
#[Route('/api/booking-request-form')]
final readonly class RequestFormController
{
    private const MAX_EMAIL_LENGTH = 255;

    public function __construct(
        private RequestForm $form,
        private UserAccessLoader $accessLoader,
        private RoomRepository $rooms,
        private Settings $settings,
    ) {
    }

    #[Route(methods: ['GET'])]
    public function show(#[CurrentUser] ?User $user, AreaRepository $areas, ContentPages $pages, ClockInterface $clock): JsonResponse
    {
        $this->denyUnlessOpen($user);
        $access = $this->accessLoader->load($user);
        $day = fn (int $time): string => $clock->now()->setTimezone($this->settings->timezone())->setTimestamp($time)->format('Y-m-d');
        $visible = array_filter($areas->findBy([], ['name' => 'ASC']), $access->canSeeArea(...));

        return new JsonResponse([
            'introductionHtml' => $pages->find('contactresa')['html'] ?? '',
            'needsCaptcha' => $this->form->needsCaptcha(),
            'today' => $day($clock->now()->getTimestamp()),
            'firstDay' => $day($this->settings->int('begin_bookings')),
            'lastDay' => $day($this->settings->int('end_bookings')),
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
    public function submit(Request $request, #[CurrentUser] ?User $user, BookingRequests $requests, Captcha $captcha, ClockInterface $clock, Locales $locales): JsonResponse
    {
        $this->denyUnlessOpen($user);
        $payload = Payload::of($request);
        if ($this->form->needsCaptcha() && !$captcha->isSolvedBy($payload->string('captcha'))) {
            throw new ApiProblem(422, 'captcha_incorrect');
        }
        $locale = $payload->string('locale');
        $requests->submit(new BookingRequest(
            $user,
            $this->requester($payload),
            self::required($payload, 'subject'),
            $this->room($payload->int('roomId'), $user),
            $this->range($payload),
            $clock->now(),
        ), Locales::exists($locale) ? $locale : $locales->default());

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

    private function requester(Payload $payload): Requester
    {
        $email = $payload->string('email');
        if (false === filter_var($email, \FILTER_VALIDATE_EMAIL) || \strlen($email) > self::MAX_EMAIL_LENGTH) {
            throw new ApiProblem(422, 'admin_import_err_email');
        }

        return new Requester(self::required($payload, 'lastName'), self::required($payload, 'firstName'), $email, $payload->string('phone'));
    }

    private static function required(Payload $payload, string $key): string
    {
        return trim($payload->string($key)) ?: throw new ApiProblem(422, 'champ_obligatoire');
    }

    private function room(int $id, ?User $user): Room
    {
        $room = $this->rooms->find($id);
        $access = $this->accessLoader->load($user);
        if (null === $room || !$access->canSeeArea($room->area()) || !$access->canSeeRoom($room)) {
            throw new ApiProblem(422, 'demande_resa_ressource_invalide');
        }

        return $room;
    }

    private function range(Payload $payload): TimeRange
    {
        $day = $payload->date('date', $this->settings->timezone());
        [$hour, $minute, $duration] = [$payload->int('hour'), $payload->int('minute'), $payload->int('durationMinutes')];
        if (null === $day || $hour < 0 || $hour > 23 || $minute < 0 || $minute > 59 || $duration <= 0) {
            throw new ApiProblem(422, 'demande_resa_creneau_invalide');
        }
        if ($day->getTimestamp() < $this->settings->int('begin_bookings') || $day->getTimestamp() > $this->settings->int('end_bookings')) {
            throw new ApiProblem(422, 'nobookings');
        }
        $start = $day->setTime($hour, $minute);

        return new TimeRange($start, $start->setTimestamp($start->getTimestamp() + $duration * 60));
    }
}
