<?php

declare(strict_types=1);

namespace App\Account\Api;

use App\Access\UserAccess;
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
use App\User\Preferences;
use App\User\User;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Le compte de la personne connectée. */
#[Route('/api/account')]
#[IsGranted('IS_AUTHENTICATED')]
final readonly class AccountController
{
    public function __construct(private AccountRights $rights, private AccountEditor $editor, private Settings $settings)
    {
    }

    #[Route(methods: ['GET'])]
    public function show(#[CurrentUser] User $user, PasswordPolicy $policy, UserAccess $access, AreaRepository $areas, RoomRepository $rooms, EntityManagerInterface $entityManager): JsonResponse
    {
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
    public function update(#[MapRequestPayload] Profile $profile, #[CurrentUser] User $user): JsonResponse
    {
        $this->editor->rename($user, $profile->lastName, $profile->firstName);
        $this->editor->changeEmail($user, $profile->email);
        $this->editor->changePhones($user, $profile->mobilePhone, $profile->landlinePhone);
        if (null !== $profile->preferences) {
            $this->editor->prefer($user, $profile->preferences);
        }
        if (null !== $profile->password) {
            $this->editor->changePassword($user, $profile->password->current, $profile->password->new);
        }
        $this->editor->save();

        return new JsonResponse(null, 204);
    }

    #[Route('/password', methods: ['PUT'])]
    public function changePassword(#[MapRequestPayload] PasswordChange $password, #[CurrentUser] User $user): JsonResponse
    {
        $this->editor->changePassword($user, $password->current, $password->new);
        $this->editor->save();

        return new JsonResponse(null, 204);
    }

    /** Revient aux choix de l'administrateur. */
    #[Route('/preferences', methods: ['DELETE'])]
    public function resetPreferences(#[CurrentUser] User $user): JsonResponse
    {
        $this->editor->prefer($user, new Preferences());
        $this->editor->save();

        return new JsonResponse(null, 204);
    }

    /** Réservations dont la personne est bénéficiaire, y compris supprimées ; seulement en cours et à venir, sauf si « all » est présent. */
    #[Route('/bookings', methods: ['GET'])]
    public function bookings(Request $request, #[CurrentUser] User $user, BookingRepository $bookings, BookingTypeRepository $types, BookingTime $time, ClockInterface $clock): JsonResponse
    {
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
    public function connections(#[CurrentUser] User $user, SessionLog $log): JsonResponse
    {
        $this->denyUnlessOpen('allow_my_connections');

        return new JsonResponse($log->sessionsOf($user));
    }

    private function denyUnlessOpen(string $setting): void
    {
        if (!$this->settings->bool($setting)) {
            throw new ApiProblem(403, 'norights');
        }
    }
}
