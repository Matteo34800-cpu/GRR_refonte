<?php

declare(strict_types=1);

namespace App\Resource\Api\Administration;

use App\Access\AccessLevel;
use App\Access\PlaceVoter;
use App\Access\UserAccess;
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
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/api/admin/areas')]
#[IsGranted(AdminPage::Rooms->value)]
final readonly class AreaController
{
    public function __construct(
        private AreaRepository $areas,
        private PeriodNames $periodNames,
        private Multisite $multisite,
        private EntityManagerInterface $entityManager,
        private TranslatorInterface $translator,
    ) {
    }

    /** Valeurs proposées pour un nouveau domaine. */
    #[Route('/new', methods: ['GET'])]
    public function blank(Request $request, UserAccess $access): JsonResponse
    {
        return $this->present($access, new AreaDetails(), $request->query->getInt('site') ?: null);
    }

    #[Route('/{id:area}', requirements: ['id' => Requirement::DIGITS], methods: ['GET'])]
    #[IsGranted(PlaceVoter::ADMINISTER, 'area')]
    public function show(Area $area, UserAccess $access): JsonResponse
    {
        return $this->present($access, $area->details($this->periodNames->of($area)), $area->site()?->id(), $area);
    }

    #[Route(methods: ['POST'])]
    public function create(#[MapRequestPayload] AreaDetails $details, #[MapRequestPayload] SiteChoice $chosen, UserAccess $access): JsonResponse
    {
        $area = new Area($details->coherent());
        $site = $this->chosenSite($chosen, $access);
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

    #[Route('/{id:area}', requirements: ['id' => Requirement::DIGITS], methods: ['PUT'])]
    #[IsGranted(PlaceVoter::ADMINISTER, 'area')]
    public function update(Area $area, #[MapRequestPayload] AreaDetails $details, #[MapRequestPayload] SiteChoice $chosen, UserAccess $access, RoomRepository $rooms, BookingPurge $bookingPurge): JsonResponse
    {
        $site = $this->multisite->isEnabled() && $chosen->siteId === $area->site()?->id() ? $area->site() : $this->chosenSite($chosen, $access);
        $changesSlots = $area->usesPeriods() !== $details->usesPeriods;

        $this->entityManager->wrapInTransaction(function () use ($area, $details, $site, $changesSlots, $rooms, $bookingPurge): void {
            if ($changesSlots) {
                // Une heure n'a pas de sens parmi des créneaux intitulés, et inversement
                $bookingPurge->ofRooms(array_map(static fn (Room $room): int => $room->id(), $rooms->ofArea($area)));
            }
            $area->configure($details->coherent());
            if (null !== $site) {
                $area->moveTo($site);
            }
            $this->save($area, $details);
        });

        return new JsonResponse(null, 204);
    }

    #[Route('/{id:area}', requirements: ['id' => Requirement::DIGITS], methods: ['DELETE'])]
    #[IsGranted(PlaceVoter::DELETE_AREA, 'area')]
    public function delete(Area $area, ResourceDeletion $deletion): JsonResponse
    {
        $deletion->deleteArea($area);

        return new JsonResponse(null, 204);
    }

    /** @return ?Site null sans le module multisite */
    private function chosenSite(SiteChoice $chosen, UserAccess $access): ?Site
    {
        if (!$this->multisite->isEnabled()) {
            return null;
        }
        $site = $this->entityManager->find(Site::class, $chosen->siteId ?? 0) ?? throw new ApiProblem(422, 'choose_a_site');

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
