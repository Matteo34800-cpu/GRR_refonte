<?php

declare(strict_types=1);

namespace App\Account\Api;

use App\Access\UserAccessLoader;
use App\Account\AccountEditor;
use App\Account\AccountRights;
use App\Authentication\PasswordPolicy;
use App\Authentication\SessionLog;
use App\Booking\Booking;
use App\Booking\BookingRepository;
use App\Booking\BookingTime;
use App\Booking\BookingTypeRepository;
use App\Booking\ModerationState;
use App\Resource\Area;
use App\Resource\AreaRepository;
use App\Resource\Room;
use App\Resource\RoomRepository;
use App\Resource\Site;
use App\Settings\Settings;
use App\Settings\Theme;
use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;
use App\User\Preferences;
use App\User\User;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/** Le compte de la personne connectée. */
#[Route('/api/account')]
final readonly class AccountController
{
    public function __construct(private AccountRights $rights, private AccountEditor $editor, private Settings $settings)
    {
    }

    #[Route(methods: ['GET'])]
    public function show(#[CurrentUser] ?User $user, PasswordPolicy $policy, UserAccessLoader $accessLoader, AreaRepository $areas, RoomRepository $rooms, EntityManagerInterface $entityManager): JsonResponse
    {
        $user = self::signedIn($user);
        $access = $accessLoader->load($user);
        $preferences = $user->preferences();
        $isMultisite = $this->settings->bool('module_multisite');
        $room = static fn (Room $room): array => ['id' => $room->id(), 'name' => $room->name()];

        return new JsonResponse([
            'login' => $user->getUserIdentifier(),
            'lastName' => $user->lastName(),
            'firstName' => $user->firstName(),
            'email' => $user->email(),
            'mobilePhone' => $user->mobilePhone(),
            'landlinePhone' => $user->landlinePhone(),
            'status' => $user->status()->value,
            'preferences' => [
                'listType' => $preferences->listType ?: $this->settings->string('area_list_format'),
                'site' => $preferences->site ?: $this->settings->int('default_site'),
                'area' => $preferences->area ?: $this->settings->int('default_area'),
                'room' => $preferences->room ?: $this->settings->int('default_room'),
                'theme' => $preferences->theme,
                'locale' => $preferences->locale,
            ],
            'can' => [
                'name' => $this->rights->canChangeName($user),
                'email' => $this->rights->canChangeEmail($user),
                'phones' => $this->rights->canChangePhones($user),
                'password' => $this->rights->canChangePassword($user),
                'listType' => $this->rights->canChooseListType($user),
                'places' => $this->rights->canChoosePlaces($user),
                'theme' => $this->rights->canChooseTheme($user),
                'locale' => $this->rights->canChooseLocale($user),
            ],
            'emailIsRequired' => $this->settings->bool('mail_user_obligatoire'),
            'passwordRules' => $policy->rules(),
            'themes' => Theme::choices(),
            // Null sans le module multisite
            'sites' => !$isMultisite ? null : array_values(array_map(
                static fn (Site $site): array => ['id' => $site->id(), 'name' => $site->name()],
                array_filter($entityManager->getRepository(Site::class)->findBy([], ['id' => 'ASC']), $access->canSeeSite(...)),
            )),
            'areas' => array_values(array_map(static fn (Area $area): array => [
                'id' => $area->id(),
                'name' => $area->name(),
                'isRestricted' => $area->isRestricted(),
                'site' => $area->site()?->id(),
                'rooms' => array_values(array_map($room, array_filter($rooms->ofArea($area), $access->canSeeRoom(...)))),
            ], array_filter($areas->inDisplayOrder(), $access->canSeeArea(...)))),
        ]);
    }

    #[Route(methods: ['PUT'])]
    public function update(Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        $user = self::signedIn($user);
        $payload = Payload::of($request);
        $preferences = $payload->child('preferences');
        $this->editor->rename($user, $payload->string('lastName'), $payload->string('firstName'));
        $this->editor->changeEmail($user, $payload->string('email'));
        $this->editor->changePhones($user, $payload->string('mobilePhone'), $payload->string('landlinePhone'));
        if (null !== $preferences) {
            $this->editor->prefer($user, new Preferences(
                $preferences->string('listType'),
                $preferences->int('site'),
                $preferences->int('area'),
                $preferences->int('room'),
                $preferences->string('theme'),
                $preferences->string('locale'),
            ));
        }
        $password = $payload->child('password');
        if (null !== $password) {
            $this->editor->changePassword($user, $password->string('current'), $password->string('new'));
        }
        $this->editor->save();

        return new JsonResponse(null, 204);
    }

    #[Route('/password', methods: ['PUT'])]
    public function changePassword(Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        $payload = Payload::of($request);
        $this->editor->changePassword(self::signedIn($user), $payload->string('current'), $payload->string('new'));
        $this->editor->save();

        return new JsonResponse(null, 204);
    }

    /** Revient aux choix de l'administrateur. */
    #[Route('/preferences', methods: ['DELETE'])]
    public function resetPreferences(#[CurrentUser] ?User $user): JsonResponse
    {
        $this->editor->prefer(self::signedIn($user), new Preferences());
        $this->editor->save();

        return new JsonResponse(null, 204);
    }

    /** Réservations dont la personne est bénéficiaire, y compris supprimées ; seulement en cours et à venir, sauf si « all » est présent. */
    #[Route('/bookings', methods: ['GET'])]
    public function bookings(Request $request, #[CurrentUser] ?User $user, BookingRepository $bookings, BookingTypeRepository $types, BookingTime $time, ClockInterface $clock): JsonResponse
    {
        $user = self::signedIn($user);
        $this->denyUnlessOpen('allow_my_reservations');
        $now = $clock->now()->getTimestamp();

        return new JsonResponse(array_map(static function (Booking $booking) use ($types, $time, $now): array {
            $room = $booking->room();
            $area = $room->area();

            return [
                'id' => $booking->id(),
                'start' => $time->start($booking->start(), $area),
                'duration' => $time->duration($booking->start(), $booking->end(), $area),
                'area' => $area->name(),
                'room' => $room->name(),
                'roomDescription' => $room->description(),
                'title' => $booking->title(),
                'description' => $booking->description(),
                'type' => ($types->byLetter()[$booking->typeLetter()] ?? null)?->name() ?? '',
                'updated' => $time->clock($booking->updatedAt()->getTimestamp(), $area),
                'state' => match (true) {
                    ModerationState::Pending === $booking->moderation() => 'pending',
                    ModerationState::Refused === $booking->moderation() => 'refused',
                    $booking->end() > $now => 'upcoming',
                    default => 'past',
                },
                'isDeleted' => $booking->isDeleted(),
            ];
        }, $bookings->ofBeneficiary($user, $request->query->has('all') ? 0 : $now)));
    }

    #[Route('/connections', methods: ['GET'])]
    public function connections(#[CurrentUser] ?User $user, SessionLog $log): JsonResponse
    {
        $user = self::signedIn($user);
        $this->denyUnlessOpen('allow_my_connections');

        return new JsonResponse($log->sessionsOf($user));
    }

    private static function signedIn(?User $user): User
    {
        return $user ?? throw new ApiProblem(401, 'norights');
    }

    private function denyUnlessOpen(string $setting): void
    {
        if (!$this->settings->bool($setting)) {
            throw new ApiProblem(403, 'norights');
        }
    }
}
