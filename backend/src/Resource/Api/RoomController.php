<?php

declare(strict_types=1);

namespace App\Resource\Api;

use App\Access\PlaceVoter;
use App\Access\UserAccess;
use App\Resource\AccessLists;
use App\Resource\Room;
use App\Resource\RoomPictures;
use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerInterface;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/rooms/{id:room}', requirements: ['id' => Requirement::DIGITS], methods: ['GET'])]
#[IsGranted(PlaceVoter::SEE, 'room')]
final readonly class RoomController
{
    public function __construct(
        private RoomPictures $pictures,
        private AccessLists $accessLists,
        private Settings $settings,
        private HtmlSanitizerInterface $htmlSanitizer,
    ) {
    }

    /** Les limites de réservation valent null quand il n'y en a pas. */
    #[Route('/sheet')]
    public function sheet(Room $room, UserAccess $access): JsonResponse
    {
        $level = $access->levelOn($room);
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
            'pictures' => array_map(static fn (string $name): string => \sprintf('/api/rooms/%d/pictures/%s', $room->id(), rawurlencode($name)), $this->pictures->names($room)),
        ]);
    }

    #[Route('/pictures/{name}')]
    public function picture(Room $room, string $name): BinaryFileResponse
    {
        $path = $this->pictures->path($room, $name) ?? throw new ApiProblem(404, "Le fichier n'existe pas.");

        return new BinaryFileResponse($path, 200, ['X-Content-Type-Options' => 'nosniff'], false);
    }

    /** Personnes qui ont des droits particuliers sur la ressource. */
    #[Route('/access')]
    #[IsGranted(PlaceVoter::ADMINISTER, 'room')]
    public function access(Room $room): JsonResponse
    {
        return new JsonResponse([
            ...$this->presentPlace($room),
            'areaAdministrators' => $this->accessLists->areaAdministrators($room->area()),
            'managers' => $this->accessLists->managers($room),
            'followers' => $this->accessLists->followers($room),
            'areaMembers' => $this->accessLists->areaMembers($room->area()),
            'bookers' => $room->hasBookingList() ? $this->accessLists->bookers($room) : null,
        ]);
    }

    /** @return array<string, mixed> */
    private function presentPlace(Room $room): array
    {
        return ['name' => $room->name(), 'area' => ['name' => $room->area()->name(), 'isRestricted' => $room->area()->isRestricted()]];
    }
}
