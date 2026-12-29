<?php

declare(strict_types=1);

namespace App\Administration\Api;

use App\Access\AccessLevel;
use App\Access\UserAccess;
use App\Administration\AdminGuard;
use App\Administration\AdminPage;
use App\Administration\Dashboard\Layouts;
use App\Administration\Dashboard\Widget;
use App\Administration\Dashboard\WidgetData;
use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;
use App\User\User;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/admin/dashboard')]
final readonly class DashboardController
{
    public function __construct(private AdminGuard $guard, private Layouts $layouts)
    {
    }

    /** Seulement la disposition : chaque bloc charge ensuite son contenu. */
    #[Route(methods: ['GET'])]
    public function show(#[CurrentUser] User $user): JsonResponse
    {
        $access = $this->guard->open(AdminPage::Dashboard, $user);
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
    public function widget(Widget $widget, #[CurrentUser] User $user, WidgetData $data): JsonResponse
    {
        $access = $this->guard->open(AdminPage::Dashboard, $user);
        if (!$widget->isOpenTo($access)) {
            throw new ApiProblem(403, 'norights');
        }

        return new JsonResponse($data->of($widget, $access));
    }

    #[Route(methods: ['PUT'])]
    public function save(Request $request, #[CurrentUser] User $user): JsonResponse
    {
        $this->guard->open(AdminPage::Dashboard, $user);
        $this->layouts->save($user, self::layout($request));

        return new JsonResponse(null, 204);
    }

    #[Route(methods: ['DELETE'])]
    public function reset(#[CurrentUser] User $user): JsonResponse
    {
        $this->guard->open(AdminPage::Dashboard, $user);
        $this->layouts->save($user, null);

        return new JsonResponse(null, 204);
    }

    /** Pour toutes les personnes qui n'ont pas choisi leur disposition. */
    #[Route('/default', methods: ['PUT'])]
    public function saveDefault(Request $request, #[CurrentUser] User $user): JsonResponse
    {
        $access = $this->guard->open(AdminPage::Dashboard, $user);
        $this->denyUnlessAdministrator($access);
        $this->layouts->saveDefault(self::layout($request));

        return new JsonResponse(null, 204);
    }

    private function denyUnlessAdministrator(UserAccess $access): void
    {
        if (AccessLevel::Administrator !== $access->highestLevel()) {
            throw new ApiProblem(403, 'norights');
        }
    }

    /** @return array<string, int> */
    private static function layout(Request $request): array
    {
        $layout = [];
        foreach (Payload::of($request)->children('widgets') as $item) {
            $widget = Widget::tryFrom($item->string('id')) ?? throw new ApiProblem(400, 'invalid_parameters');
            $layout[$widget->value] = Widget::closestWidth($item->int('width'));
        }

        return $layout;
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
