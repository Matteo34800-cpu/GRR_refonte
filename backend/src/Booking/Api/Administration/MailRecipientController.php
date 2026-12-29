<?php

declare(strict_types=1);

namespace App\Booking\Api\Administration;

use App\Access\AccessLevel;
use App\Access\UserAccess;
use App\Administration\AdminGuard;
use App\Administration\AdminPage;
use App\Booking\Notification\RoomFollowers;
use App\Resource\Area;
use App\Resource\AreaRepository;
use App\Resource\Room;
use App\Resource\RoomRepository;
use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;
use App\User\User;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/** Qui reçoit les mails automatiques des réservations. */
#[Route('/api/admin/mail-recipients', requirements: ['id' => Requirement::DIGITS])]
final readonly class MailRecipientController
{
    public function __construct(private AdminGuard $guard, private Settings $settings, private AreaRepository $areas, private RoomRepository $rooms, private RoomFollowers $followers)
    {
    }

    #[Route(methods: ['GET'])]
    public function show(#[CurrentUser] ?User $user): JsonResponse
    {
        $access = $this->guard->open(AdminPage::MailRecipients, $user);

        return new JsonResponse([
            'isServerEnabled' => $this->settings->mailEnabled(),
            'isAutomatic' => $this->settings->bool('automatic_mail'),
            'alwaysConfirms' => $this->settings->bool('send_always_mail_to_creator'),
            'canChangeSettings' => $access->highestLevel()->atLeast(AccessLevel::Administrator),
            'areas' => array_values(array_map(
                fn (Area $area): array => [
                    'id' => $area->id(),
                    'name' => $area->name(),
                    'rooms' => array_values(array_map(
                        static fn (Room $room): array => ['id' => $room->id(), 'name' => $room->name(), 'description' => $room->description()],
                        array_filter($this->rooms->ofArea($area), static fn (Room $room): bool => self::manages($access, $room)),
                    )),
                ],
                array_filter($this->areas->findBy([], ['name' => 'ASC']), static fn (Area $area): bool => $access->levelOnArea($area)->atLeast(AccessLevel::AreaAdministrator)),
            )),
        ]);
    }

    #[Route(methods: ['PUT'])]
    public function changeSettings(Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        if (!$this->guard->open(AdminPage::MailRecipients, $user)->highestLevel()->atLeast(AccessLevel::Administrator)) {
            throw new ApiProblem(403, 'norights');
        }
        $this->settings->write('send_always_mail_to_creator', (string) (int) Payload::of($request)->bool('alwaysConfirms'));

        return new JsonResponse(null, 204);
    }

    #[Route('/rooms/{id}', methods: ['GET'])]
    public function followers(int $id, #[CurrentUser] ?User $user): JsonResponse
    {
        $room = $this->open($id, $user);

        return new JsonResponse([
            'followers' => $this->followers->of($room),
            'candidates' => array_map(
                static fn (User $candidate): array => ['login' => $candidate->getUserIdentifier(), 'name' => $candidate->lastName().' '.$candidate->firstName()],
                $this->followers->candidates($room),
            ),
        ]);
    }

    #[Route('/rooms/{id}', methods: ['POST'])]
    public function add(int $id, Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        $room = $this->open($id, $user);
        $login = Payload::of($request)->string('login');
        foreach ($this->followers->candidates($room) as $candidate) {
            if ($candidate->getUserIdentifier() === $login) {
                $this->followers->add($room, $candidate);

                return new JsonResponse(null, 204);
            }
        }
        throw new ApiProblem(422, \in_array($login, array_column($this->followers->of($room), 'login'), true) ? 'warning_exist' : 'admin_email_manager_utilisateur_invalide');
    }

    #[Route('/rooms/{id}/{login}', methods: ['PUT'])]
    public function change(int $id, string $login, Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        $payload = Payload::of($request);
        $this->followers->change($this->open($id, $user), $login, $payload->bool('onEachBooking'), $payload->bool('weekly'));

        return new JsonResponse(null, 204);
    }

    #[Route('/rooms/{id}/{login}', methods: ['DELETE'])]
    public function remove(int $id, string $login, #[CurrentUser] ?User $user): JsonResponse
    {
        $this->followers->remove($this->open($id, $user), $login);

        return new JsonResponse(null, 204);
    }

    private function open(int $id, ?User $user): Room
    {
        $access = $this->guard->open(AdminPage::MailRecipients, $user);
        $room = $this->rooms->find($id) ?? throw new ApiProblem(404, 'ressource_ou_domaine_non_defini');

        return self::manages($access, $room) ? $room : throw new ApiProblem(403, 'norights');
    }

    private static function manages(UserAccess $access, Room $room): bool
    {
        return $access->canSeeRoom($room) && $access->levelOn($room)->atLeast(AccessLevel::AreaAdministrator);
    }
}
