<?php

declare(strict_types=1);

namespace App\Resource\Api\Administration;

use App\Access\AccessLevel;
use App\Access\PlaceVoter;
use App\Access\UserAccess;
use App\Administration\AdminPage;
use App\Booking\Booking;
use App\Booking\BookingRepository;
use App\Booking\BookingTime;
use App\Booking\Lending;
use App\Resource\Area;
use App\Resource\AreaRepository;
use App\Resource\ResourceDeletion;
use App\Resource\Room;
use App\Resource\RoomDetails;
use App\Resource\RoomPictures;
use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/api/admin')]
final readonly class RoomController
{
    public function __construct(
        private Settings $settings,
        private AreaRepository $areas,
        private RoomPictures $pictures,
        private EntityManagerInterface $entityManager,
        private TranslatorInterface $translator,
        private HtmlSanitizerInterface $htmlSanitizer,
    ) {
    }

    /** Valeurs proposées pour une nouvelle ressource du domaine. */
    #[Route('/areas/{id:area}/rooms/new', requirements: ['id' => Requirement::DIGITS], methods: ['GET'])]
    #[IsGranted(AdminPage::Room->value)]
    #[IsGranted(PlaceVoter::CONFIGURE_ROOMS, 'area')]
    public function blank(Area $area, UserAccess $access): JsonResponse
    {
        return $this->present(new RoomDetails(), $area, $access, $access->levelOnArea($area), []);
    }

    #[Route('/rooms/{id:room}', requirements: ['id' => Requirement::DIGITS], methods: ['GET'])]
    #[IsGranted(AdminPage::Room->value)]
    #[IsGranted(PlaceVoter::CONFIGURE_ROOMS, 'room')]
    public function show(Room $room, UserAccess $access): JsonResponse
    {
        return $this->present($room->details(), $room->area(), $access, $access->levelOn($room), $this->pictures->names($room));
    }

    #[Route('/areas/{id:area}/rooms', requirements: ['id' => Requirement::DIGITS], methods: ['POST'])]
    #[IsGranted(AdminPage::Room->value)]
    #[IsGranted(PlaceVoter::CONFIGURE_ROOMS, 'area')]
    public function create(Area $area, Request $request, UserAccess $access): JsonResponse
    {
        $payload = Payload::of($request);
        $isAdministrator = $access->levelOnArea($area)->atLeast(AccessLevel::AreaAdministrator);
        $room = new Room($this->chosenArea($payload, $area, $access), RoomDetails::fromPayload($payload, $isAdministrator ? null : new RoomDetails()));
        $this->entityManager->persist($room);
        $this->save($room);

        return new JsonResponse(['id' => $room->id()], 201);
    }

    #[Route('/rooms/{id:room}', requirements: ['id' => Requirement::DIGITS], methods: ['PUT'])]
    #[IsGranted(AdminPage::Room->value)]
    #[IsGranted(PlaceVoter::CONFIGURE_ROOMS, 'room')]
    public function update(Room $room, Request $request, UserAccess $access, Lending $lending): JsonResponse
    {
        $payload = Payload::of($request);
        $isAdministrator = $access->levelOn($room)->atLeast(AccessLevel::AreaAdministrator);
        $room->configure(RoomDetails::fromPayload($payload, $isAdministrator ? null : $room->details()));
        $room->moveTo($this->chosenArea($payload, $room->area(), $access));
        $this->save($room);
        $lending->returnEverythingUntracked($room);

        return new JsonResponse(null, 204);
    }

    #[Route('/rooms/{id:room}', requirements: ['id' => Requirement::DIGITS], methods: ['DELETE'])]
    #[IsGranted(AdminPage::Rooms->value)]
    #[IsGranted(PlaceVoter::ADMINISTER, 'room')]
    public function delete(Room $room, ResourceDeletion $deletion): JsonResponse
    {
        $deletion->deleteRoom($room);

        return new JsonResponse(null, 204);
    }

    /** Ce qui disparaîtrait avec la ressource. */
    #[Route('/rooms/{id:room}/deletion', requirements: ['id' => Requirement::DIGITS], methods: ['GET'])]
    #[IsGranted(AdminPage::Rooms->value)]
    #[IsGranted(PlaceVoter::ADMINISTER, 'room')]
    public function previewDeletion(Room $room, BookingRepository $bookings, BookingTime $time): JsonResponse
    {
        return new JsonResponse([
            'name' => $room->name(),
            'bookings' => array_map(
                static fn (Booking $booking): array => ['title' => $booking->title(), 'start' => $time->start($booking->start(), $room->area()), 'end' => $time->end($booking->end(), $room->area())],
                $bookings->findBy(['room' => $room, 'deleted' => false], ['start' => 'ASC']),
            ),
        ]);
    }

    /** Ajoute une photo. La première devient la principale. */
    #[Route('/rooms/{id:room}/pictures', requirements: ['id' => Requirement::DIGITS], methods: ['POST'])]
    #[IsGranted(AdminPage::Room->value)]
    #[IsGranted(PlaceVoter::CONFIGURE_ROOMS, 'room')]
    public function addPicture(Room $room, Request $request): JsonResponse
    {
        $file = $request->files->get('file');
        $name = $this->pictures->add($room, $file instanceof UploadedFile ? $file : throw new ApiProblem(400, 'invalid_parameters'));
        if ('' === $room->mainPicture()) {
            $room->chooseMainPicture($name);
            $this->entityManager->flush();
        }

        return new JsonResponse(['name' => $name], 201);
    }

    /** Supprime des photos et choisit la principale. */
    #[Route('/rooms/{id:room}/pictures', requirements: ['id' => Requirement::DIGITS], methods: ['PUT'])]
    #[IsGranted(AdminPage::Room->value)]
    #[IsGranted(PlaceVoter::CONFIGURE_ROOMS, 'room')]
    public function arrangePictures(Room $room, Request $request): JsonResponse
    {
        $payload = Payload::of($request);
        foreach ($payload->strings('removed') as $name) {
            $this->pictures->remove($room, $name);
        }
        $left = $this->pictures->names($room);
        $main = $payload->string('main');
        $room->chooseMainPicture(\in_array($main, $left, true) ? $main : $left[0] ?? '');
        $this->entityManager->flush();

        return new JsonResponse(null, 204);
    }

    /**
     * Domaines où la ressource peut aller. Ses réservations n'auraient pas de sens entre des heures et des créneaux intitulés.
     *
     * @return list<Area>
     */
    private function possibleAreas(Area $current, UserAccess $access): array
    {
        if ($current->usesPeriods() || !$access->levelOnArea($current)->atLeast(AccessLevel::AreaAdministrator)) {
            return [$current];
        }

        return array_values(array_filter(
            $this->areas->findBy([], ['name' => 'ASC']),
            static fn (Area $area): bool => !$area->usesPeriods() && $access->levelOnArea($area)->atLeast(AccessLevel::AreaAdministrator),
        ));
    }

    private function chosenArea(Payload $payload, Area $current, UserAccess $access): Area
    {
        foreach ($this->possibleAreas($current, $access) as $area) {
            if ($area->id() === $payload->int('areaId')) {
                return $area;
            }
        }

        return $current;
    }

    private function save(Room $room): void
    {
        $this->entityManager->flush();
        if ('' === $room->name()) {
            $room->rename($this->translator->trans('room').' '.$room->id());
            $this->entityManager->flush();
        }
    }

    /** @param list<string> $pictures la principale en premier */
    private function present(RoomDetails $details, Area $area, UserAccess $access, AccessLevel $level, array $pictures): JsonResponse
    {
        return new JsonResponse([
            // Une personne moins fiable a pu saisir ce texte, que l'éditeur affiche tel quel
            'details' => [...get_object_vars($details), 'commentHtml' => $this->htmlSanitizer->sanitize($details->commentHtml)],
            'area' => ['id' => $area->id(), 'name' => $area->name()],
            // Domaines où elle peut être déplacée
            'areas' => array_map(static fn (Area $area): array => ['id' => $area->id(), 'name' => $area->name()], $this->possibleAreas($area, $access)),
            'canEditAll' => $level->atLeast(AccessLevel::AreaAdministrator),
            'hasSites' => $this->settings->bool('module_multisite'),
            'pictures' => $pictures,
        ]);
    }
}
