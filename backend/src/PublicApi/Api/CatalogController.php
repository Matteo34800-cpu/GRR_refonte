<?php

declare(strict_types=1);

namespace App\PublicApi\Api;

use App\Access\UserAccessLoader;
use App\Booking\CustomField;
use App\PublicApi\Catalog;
use App\PublicApi\Input;
use App\PublicApi\View\CatalogView;
use App\Resource\Area;
use App\Resource\Multisite;
use App\Resource\Room;
use App\Resource\Site;
use App\User\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/** Sites, domaines et ressources, avec ce qu'il faut savoir pour y réserver. */
#[Route('/api/v1', requirements: ['id' => '\d+'], methods: ['GET'], stateless: true)]
final readonly class CatalogController
{
    public function __construct(
        private Catalog $catalog,
        private CatalogView $view,
        private UserAccessLoader $accessLoader,
        private EntityManagerInterface $entityManager,
    ) {
    }

    #[Route('/sites')]
    public function sites(#[CurrentUser] User $user, Multisite $multisite): JsonResponse
    {
        $sites = $multisite->isEnabled() ? $this->entityManager->getRepository(Site::class)->findBy([], ['name' => 'ASC']) : [];

        return self::data(array_map($this->view->site(...), array_values(array_filter($sites, $this->accessLoader->load($user)->canSeeSite(...)))));
    }

    /** « site_id » pour les domaines d'un seul site. */
    #[Route('/areas')]
    public function areas(Request $request, #[CurrentUser] User $user): JsonResponse
    {
        $access = $this->accessLoader->load($user);

        return self::data(array_map(fn (Area $area): array => $this->view->area($area, $access), $this->catalog->areas($access, Input::optionalId($request, 'site_id'))));
    }

    #[Route('/areas/{id}')]
    public function area(int $id, #[CurrentUser] User $user): JsonResponse
    {
        $access = $this->accessLoader->load($user);

        return self::data($this->view->area($this->catalog->area($id, $access), $access));
    }

    #[Route('/areas/{id}/rooms')]
    public function rooms(int $id, #[CurrentUser] User $user): JsonResponse
    {
        $access = $this->accessLoader->load($user);

        return self::data(array_map(fn (Room $room): array => $this->view->room($room, $access), $this->catalog->rooms($this->catalog->area($id, $access), $access)));
    }

    #[Route('/areas/{id}/types')]
    public function types(int $id, #[CurrentUser] User $user): JsonResponse
    {
        $access = $this->accessLoader->load($user);

        return self::data($this->view->types($this->catalog->area($id, $access), $access));
    }

    #[Route('/areas/{id}/extra-fields')]
    public function extraFields(int $id, #[CurrentUser] User $user): JsonResponse
    {
        $area = $this->catalog->area($id, $this->accessLoader->load($user));

        return self::data(array_map($this->view->field(...), $this->entityManager->getRepository(CustomField::class)->findBy(['areaId' => $area->id()])));
    }

    #[Route('/rooms/{id}')]
    public function room(int $id, #[CurrentUser] User $user): JsonResponse
    {
        $access = $this->accessLoader->load($user);

        return self::data($this->view->room($this->catalog->room($id, $access), $access));
    }

    /** @param array<array-key, mixed> $data */
    private static function data(array $data): JsonResponse
    {
        return new JsonResponse(['data' => $data]);
    }
}
