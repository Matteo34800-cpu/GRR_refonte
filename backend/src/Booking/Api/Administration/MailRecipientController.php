<?php

declare(strict_types=1);

namespace App\Booking\Api\Administration;

use App\Access\AccessLevel;
use App\Access\PlaceVoter;
use App\Access\UserAccess;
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
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Qui reçoit les mails automatiques des réservations. */
#[Route('/api/admin/mail-recipients', requirements: ['id' => Requirement::DIGITS])]
#[IsGranted(AdminPage::MailRecipients->value)]
final readonly class MailRecipientController
{
    public function __construct(private Settings $settings, private AreaRepository $areas, private RoomRepository $rooms, private RoomFollowers $followers)
    {
    }

    #[Route(methods: ['GET'])]
    public function show(UserAccess $access): JsonResponse
    {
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
                        array_filter($this->rooms->ofArea($area), static fn (Room $room): bool => $access->levelOn($room)->atLeast(AccessLevel::AreaAdministrator) && $access->canSeeRoom($room)),
                    )),
                ],
                array_filter($this->areas->findBy([], ['name' => 'ASC']), static fn (Area $area): bool => $access->levelOnArea($area)->atLeast(AccessLevel::AreaAdministrator)),
            )),
        ]);
    }

    #[Route(methods: ['PUT'])]
    public function changeSettings(Request $request, UserAccess $access): JsonResponse
    {
        if (!$access->highestLevel()->atLeast(AccessLevel::Administrator)) {
            throw new ApiProblem(403, 'norights');
        }
        $this->settings->write('send_always_mail_to_creator', (string) (int) Payload::of($request)->bool('alwaysConfirms'));

        return new JsonResponse(null, 204);
    }

    #[Route('/rooms/{id:room}', methods: ['GET'])]
    #[IsGranted(PlaceVoter::ADMINISTER, 'room')]
    public function followers(Room $room): JsonResponse
    {
        return new JsonResponse([
            'followers' => $this->followers->of($room),
            'candidates' => array_map(
                static fn (User $candidate): array => ['login' => $candidate->getUserIdentifier(), 'name' => $candidate->lastName().' '.$candidate->firstName()],
                $this->followers->candidates($room),
            ),
        ]);
    }

    #[Route('/rooms/{id:room}', methods: ['POST'])]
    #[IsGranted(PlaceVoter::ADMINISTER, 'room')]
    public function add(Room $room, Request $request): JsonResponse
    {
        $login = Payload::of($request)->string('login');
        foreach ($this->followers->candidates($room) as $candidate) {
            if ($candidate->getUserIdentifier() === $login) {
                $this->followers->add($room, $candidate);

                return new JsonResponse(null, 204);
            }
        }
        throw new ApiProblem(422, \in_array($login, array_column($this->followers->of($room), 'login'), true) ? 'warning_exist' : 'admin_email_manager_utilisateur_invalide');
    }

    #[Route('/rooms/{id:room}/{login}', methods: ['PUT'])]
    #[IsGranted(PlaceVoter::ADMINISTER, 'room')]
    public function change(Room $room, string $login, Request $request): JsonResponse
    {
        $payload = Payload::of($request);
        $this->followers->change($room, $login, $payload->bool('onEachBooking'), $payload->bool('weekly'));

        return new JsonResponse(null, 204);
    }

    #[Route('/rooms/{id:room}/{login}', methods: ['DELETE'])]
    #[IsGranted(PlaceVoter::ADMINISTER, 'room')]
    public function remove(Room $room, string $login): JsonResponse
    {
        $this->followers->remove($room, $login);

        return new JsonResponse(null, 204);
    }
}
