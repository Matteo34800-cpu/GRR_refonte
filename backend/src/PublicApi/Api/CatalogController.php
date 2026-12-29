<?php

declare(strict_types=1);

namespace App\PublicApi\Api;

use App\Access\UserAccess;
use App\ApiDocumentation\Answer;
use App\Booking\CustomField;
use App\PublicApi\Catalog;
use App\PublicApi\Input;
use App\PublicApi\View\CatalogView;
use App\Resource\Area;
use App\Resource\Multisite;
use App\Resource\Room;
use App\Resource\Site;
use Doctrine\ORM\EntityManagerInterface;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;

/** Sites, domaines et ressources, avec ce qu'il faut savoir pour y réserver. */
#[OA\Tag('Sites, domaines et ressources')]
#[OA\Response(response: 'default', ref: '#/components/responses/Refusal')]
#[Route('/api/v1', requirements: ['id' => Requirement::DIGITS], methods: ['GET'], stateless: true)]
final readonly class CatalogController
{
    public function __construct(
        private Catalog $catalog,
        private CatalogView $view,
        private EntityManagerInterface $entityManager,
    ) {
    }

    /** Sites visibles ; aucun si GRR ne gère pas plusieurs sites. */
    #[Answer('Site', 'Sites', isList: true)]
    #[Route('/sites')]
    public function sites(UserAccess $access, Multisite $multisite): JsonResponse
    {
        $sites = $multisite->isEnabled() ? $this->entityManager->getRepository(Site::class)->findBy([], ['name' => 'ASC']) : [];

        return self::data(array_map($this->view->site(...), array_values(array_filter($sites, $access->canSeeSite(...)))));
    }

    /** Domaines visibles, ou ceux d'un seul site. */
    #[OA\QueryParameter(name: 'site_id', description: 'Seulement les domaines de ce site', schema: new OA\Schema(type: 'integer'))]
    #[Answer('Area', 'Domaines', isList: true)]
    #[Route('/areas')]
    public function areas(Request $request, UserAccess $access): JsonResponse
    {
        return self::data(array_map(fn (Area $area): array => $this->view->area($area, $access), $this->catalog->areas($access, Input::optionalId($request, 'site_id'))));
    }

    /** Un domaine. */
    #[Answer('Area', 'Domaine')]
    #[Route('/areas/{id}')]
    public function area(int $id, UserAccess $access): JsonResponse
    {
        return self::data($this->view->area($this->catalog->area($id, $access), $access));
    }

    /** Ressources visibles d'un domaine. */
    #[Answer('Room', 'Ressources', isList: true)]
    #[Route('/areas/{id}/rooms')]
    public function rooms(int $id, UserAccess $access): JsonResponse
    {
        return self::data(array_map(fn (Room $room): array => $this->view->room($room, $access), $this->catalog->rooms($this->catalog->area($id, $access), $access)));
    }

    /** Types que la personne peut donner à une réservation du domaine. */
    #[Answer('BookingType', 'Types de réservation', isList: true)]
    #[Route('/areas/{id}/types')]
    public function types(int $id, UserAccess $access): JsonResponse
    {
        return self::data($this->view->types($this->catalog->area($id, $access), $access));
    }

    /** Champs additionnels des réservations d'un domaine. */
    #[Answer('ExtraField', 'Champs additionnels', isList: true)]
    #[Route('/areas/{id}/extra-fields')]
    public function extraFields(int $id, UserAccess $access): JsonResponse
    {
        $area = $this->catalog->area($id, $access);

        return self::data(array_map($this->view->field(...), $this->entityManager->getRepository(CustomField::class)->findBy(['areaId' => $area->id()])));
    }

    /** Une ressource. */
    #[Answer('Room', 'Ressource')]
    #[Route('/rooms/{id}')]
    public function room(int $id, UserAccess $access): JsonResponse
    {
        return self::data($this->view->room($this->catalog->room($id, $access), $access));
    }

    /** @param array<array-key, mixed> $data */
    private static function data(array $data): JsonResponse
    {
        return new JsonResponse(['data' => $data]);
    }
}
