<?php

declare(strict_types=1);

namespace App\Resource\Api;

use App\Access\AccessLevel;
use App\Access\UserAccessLoader;
use App\Resource\AccessLists;
use App\Resource\Room;
use App\Resource\RoomPictures;
use App\Resource\RoomRepository;
use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use App\User\User;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerInterface;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/rooms/{id}', requirements: ['id' => '\d+'], methods: ['GET'])]
final readonly class RoomController
{
    public function __construct(
        private RoomRepository $rooms,
        private RoomPictures $pictures,
        private AccessLists $accessLists,
        private UserAccessLoader $accessLoader,
        private Settings $settings,
        private HtmlSanitizerInterface $htmlSanitizer,
    ) {
    }

    /** Les limites de réservation valent null quand il n'y en a pas. */
    #[Route('/sheet')]
    public function sheet(int $id, #[CurrentUser] ?User $user): JsonResponse
    {
        [$room, $level] = $this->open($id, $user);
        $area = $room->area();
        $limit = static fn (int $value): ?int => $value < 0 ? null : $value;

        return new JsonResponse([
            ...$this->presentPlace($room),
            'isAvailable' => $room->isAvailable(),
            'description' => $level->atLeast($this->settings->int('visu_fiche_description')) ? $room->description() : '',
            'commentHtml' => $level->atLeast($this->settings->int('acces_fiche_reservation')) ? $this->htmlSanitizer->sanitize($room->commentHtml()) : '',
            'capacity' => $room->capacity(),
            'maxBookings' => $limit($room->maxBookingsPerUser()),
            'maxAreaBookings' => $limit($area->maxBookingsPerUser()),
            'maxDaysAhead' => $limit($room->maxDaysAhead()),
            'minMinutesAhead' => $room->minMinutesAhead(),
            'pictures' => array_map(static fn (string $name): string => \sprintf('/api/rooms/%d/pictures/%s', $id, rawurlencode($name)), $this->pictures->names($room)),
        ]);
    }

    #[Route('/pictures/{name}')]
    public function picture(int $id, string $name, #[CurrentUser] ?User $user): BinaryFileResponse
    {
        [$room] = $this->open($id, $user);
        $path = $this->pictures->path($room, $name) ?? throw new ApiProblem(404, "Le fichier n'existe pas.");

        return new BinaryFileResponse($path, 200, ['X-Content-Type-Options' => 'nosniff'], false);
    }

    /** Personnes qui ont des droits particuliers sur la ressource. */
    #[Route('/access')]
    public function access(int $id, #[CurrentUser] ?User $user): JsonResponse
    {
        [$room, $level] = $this->open($id, $user);
        if (!$level->atLeast(AccessLevel::AreaAdministrator)) {
            throw new ApiProblem(403, 'norights');
        }

        return new JsonResponse([
            ...$this->presentPlace($room),
            'areaAdministrators' => $this->accessLists->areaAdministrators($room->area()),
            'managers' => $this->accessLists->managers($room),
            'followers' => $this->accessLists->followers($room),
            'areaMembers' => $this->accessLists->areaMembers($room->area()),
            'bookers' => $room->hasBookingList() ? $this->accessLists->bookers($room) : null,
        ]);
    }

    /** @return array{Room, AccessLevel} */
    private function open(int $id, ?User $user): array
    {
        $room = $this->rooms->find($id) ?? throw new ApiProblem(404, 'ressource_ou_domaine_non_defini');
        $access = $this->accessLoader->load($user);
        $level = $access->levelOn($room);
        $isAreaOpen = $access->canSeeArea($room->area()) || $level->atLeast(AccessLevel::AreaAdministrator);
        if (!$isAreaOpen || !$access->canSeeRoom($room)) {
            throw new ApiProblem(403, 'norights');
        }

        return [$room, $level];
    }

    /** @return array<string, mixed> */
    private function presentPlace(Room $room): array
    {
        return ['name' => $room->name(), 'area' => ['name' => $room->area()->name(), 'isRestricted' => $room->area()->isRestricted()]];
    }
}
