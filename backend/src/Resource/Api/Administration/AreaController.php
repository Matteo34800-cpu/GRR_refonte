<?php

declare(strict_types=1);

namespace App\Resource\Api\Administration;

use App\Access\AccessLevel;
use App\Access\UserAccess;
use App\Administration\AdminGuard;
use App\Administration\AdminPage;
use App\Booking\BookingPurge;
use App\Resource\Area;
use App\Resource\AreaDetails;
use App\Resource\AreaRepository;
use App\Resource\Multisite;
use App\Resource\PeriodNames;
use App\Resource\ResourceDeletion;
use App\Resource\Room;
use App\Resource\RoomRepository;
use App\Resource\Site;
use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;
use App\User\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/api/admin/areas')]
final readonly class AreaController
{
    public function __construct(
        private AdminGuard $guard,
        private AreaRepository $areas,
        private PeriodNames $periodNames,
        private Multisite $multisite,
        private EntityManagerInterface $entityManager,
        private TranslatorInterface $translator,
    ) {
    }

    /** Valeurs proposées pour un nouveau domaine. */
    #[Route('/new', methods: ['GET'])]
    public function blank(Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        return $this->present($this->guard->open(AdminPage::Rooms, $user), new AreaDetails(), $request->query->getInt('site') ?: null);
    }

    #[Route('/{id}', requirements: ['id' => Requirement::DIGITS], methods: ['GET'])]
    public function show(int $id, #[CurrentUser] ?User $user): JsonResponse
    {
        [$area, $access] = $this->open($id, $user);

        return $this->present($access, $area->details($this->periodNames->of($area)), $area->site()?->id(), $area);
    }

    #[Route(methods: ['POST'])]
    public function create(Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        $access = $this->guard->open(AdminPage::Rooms, $user);
        $payload = Payload::of($request);
        $details = AreaDetails::fromPayload($payload);
        $area = new Area($details);
        $site = $this->chosenSite($payload, $access);
        if (null === $site && AccessLevel::Administrator !== $access->highestLevel()) {
            throw new ApiProblem(403, 'norights');
        }
        if (null !== $site) {
            $area->moveTo($site);
        }
        $this->entityManager->persist($area);
        $this->save($area, $details);

        return new JsonResponse(['id' => $area->id()], 201);
    }

    #[Route('/{id}', requirements: ['id' => Requirement::DIGITS], methods: ['PUT'])]
    public function update(int $id, Request $request, #[CurrentUser] ?User $user, RoomRepository $rooms, BookingPurge $bookingPurge): JsonResponse
    {
        [$area, $access] = $this->open($id, $user);
        $payload = Payload::of($request);
        $details = AreaDetails::fromPayload($payload);
        $site = $this->multisite->isEnabled() && $payload->int('siteId') === $area->site()?->id() ? $area->site() : $this->chosenSite($payload, $access);
        $changesSlots = $area->usesPeriods() !== $details->usesPeriods;

        $this->entityManager->wrapInTransaction(function () use ($area, $details, $site, $changesSlots, $rooms, $bookingPurge): void {
            if ($changesSlots) {
                // Une heure n'a pas de sens parmi des créneaux intitulés, et inversement
                $bookingPurge->ofRooms(array_map(static fn (Room $room): int => $room->id(), $rooms->ofArea($area)));
            }
            $area->configure($details);
            if (null !== $site) {
                $area->moveTo($site);
            }
            $this->save($area, $details);
        });

        return new JsonResponse(null, 204);
    }

    #[Route('/{id}', requirements: ['id' => Requirement::DIGITS], methods: ['DELETE'])]
    public function delete(int $id, #[CurrentUser] ?User $user, ResourceDeletion $deletion): JsonResponse
    {
        [$area] = $this->open($id, $user, AccessLevel::SiteAdministrator);
        $deletion->deleteArea($area);

        return new JsonResponse(null, 204);
    }

    /** @return array{Area, UserAccess} */
    private function open(int $id, ?User $user, AccessLevel $level = AccessLevel::AreaAdministrator): array
    {
        $access = $this->guard->open(AdminPage::Rooms, $user);
        $area = $this->areas->find($id) ?? throw new ApiProblem(404, 'ressource_ou_domaine_non_defini');

        return $access->levelOnArea($area)->atLeast($level) ? [$area, $access] : throw new ApiProblem(403, 'norights');
    }

    /** @return ?Site null sans le module multisite */
    private function chosenSite(Payload $payload, UserAccess $access): ?Site
    {
        if (!$this->multisite->isEnabled()) {
            return null;
        }
        $site = $this->entityManager->find(Site::class, $payload->int('siteId')) ?? throw new ApiProblem(422, 'choose_a_site');

        return $access->administersSite($site) ? $site : throw new ApiProblem(403, 'norights');
    }

    private function save(Area $area, AreaDetails $details): void
    {
        $this->entityManager->flush();
        if ('' === $area->name()) {
            $area->rename($this->translator->trans('match_area').' '.$area->id());
        }
        if (!$area->isRestricted()) {
            $this->areas->forgetMembers($area);
        }
        if ($details->usesPeriods) {
            $this->periodNames->save($area, $details->periods);
        }
        $this->entityManager->flush();
    }

    private function present(UserAccess $access, AreaDetails $details, ?int $siteId, ?Area $area = null): JsonResponse
    {
        $sites = $this->multisite->isEnabled() ? $this->entityManager->getRepository(Site::class)->findBy([], ['name' => 'ASC']) : [];
        $offered = array_values(array_filter($sites, static fn (Site $site): bool => $access->administersSite($site) || $site === $area?->site()));

        return new JsonResponse([
            'details' => $details,
            'siteId' => $siteId,
            // Null sans le module multisite
            'sites' => $this->multisite->isEnabled() ? array_map(static fn (Site $site): array => ['id' => $site->id(), 'name' => $site->name()], $offered) : null,
        ]);
    }
}
