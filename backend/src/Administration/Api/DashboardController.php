<?php

declare(strict_types=1);

namespace App\Administration\Api;

use App\Access\AccessLevel;
use App\Access\LevelVoter;
use App\Access\UserAccess;
use App\Administration\AdminPage;
use App\Administration\Dashboard\Layout;
use App\Administration\Dashboard\Layouts;
use App\Administration\Dashboard\Widget;
use App\Administration\Dashboard\WidgetData;
use App\Shared\Api\ApiProblem;
use App\User\User;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/admin/dashboard')]
#[IsGranted(AdminPage::Dashboard->value)]
final readonly class DashboardController
{
    public function __construct(private Layouts $layouts)
    {
    }

    /** Seulement la disposition : chaque bloc charge ensuite son contenu. */
    #[Route(methods: ['GET'])]
    public function show(#[CurrentUser] User $user, UserAccess $access): JsonResponse
    {
        $layout = $this->layouts->of($user);
        $open = array_filter(Widget::cases(), static fn (Widget $widget): bool => $widget->isOpenTo($access));
        $openIds = array_column($open, 'value');

        return new JsonResponse([
            'widgets' => self::view(array_intersect_key($layout, array_flip($openIds))),
            'hidden' => self::view(array_diff_key(
                array_combine($openIds, array_map(static fn (Widget $widget): int => $widget->defaultWidth(), $open)),
                $layout,
            )),
            'canSetDefault' => AccessLevel::Administrator === $access->highestLevel(),
        ]);
    }

    #[Route('/widgets/{widget}', methods: ['GET'])]
    public function widget(Widget $widget, #[CurrentUser] User $user, WidgetData $data, UserAccess $access): JsonResponse
    {
        if (!$widget->isOpenTo($access)) {
            throw new ApiProblem(403, 'norights');
        }

        return new JsonResponse($data->of($widget, $access));
    }

    #[Route(methods: ['PUT'])]
    public function save(#[MapRequestPayload] Layout $layout, #[CurrentUser] User $user): JsonResponse
    {
        $this->layouts->save($user, $layout->widths());

        return new JsonResponse(null, 204);
    }

    #[Route(methods: ['DELETE'])]
    public function reset(#[CurrentUser] User $user): JsonResponse
    {
        $this->layouts->save($user, null);

        return new JsonResponse(null, 204);
    }

    /** Pour toutes les personnes qui n'ont pas choisi leur disposition. */
    #[Route('/default', methods: ['PUT'])]
    #[IsGranted(LevelVoter::ADMINISTRATOR)]
    public function saveDefault(#[MapRequestPayload] Layout $layout): JsonResponse
    {
        $this->layouts->saveDefault($layout->widths());

        return new JsonResponse(null, 204);
    }

    /**
     * @param array<string, int> $layout
     *
     * @return list<array{id: string, width: int}>
     */
    private static function view(array $layout): array
    {
        return array_map(static fn (string $id, int $width): array => ['id' => $id, 'width' => $width], array_keys($layout), $layout);
    }
}
