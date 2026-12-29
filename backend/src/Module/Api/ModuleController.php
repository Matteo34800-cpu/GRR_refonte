<?php

declare(strict_types=1);

namespace App\Module\Api;

use App\Administration\AdminGuard;
use App\Administration\AdminPage;
use App\Module\HasSettings;
use App\Module\Module;
use App\Module\Modules;
use App\Module\ModuleSettings;
use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;
use App\User\User;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/admin/modules')]
final readonly class ModuleController
{
    public function __construct(private AdminGuard $guard, private Modules $modules, private ModuleSettings $settings)
    {
    }

    #[Route(methods: ['GET'])]
    public function list(#[CurrentUser] ?User $user): JsonResponse
    {
        $this->guard->open(AdminPage::Modules, $user);

        return new JsonResponse(array_map(fn (Module $module): array => [
            'id' => $module->id(),
            ...get_object_vars($module->description()),
            'isInstalled' => $this->modules->isInstalled($module),
            'isActive' => $this->modules->isActive($module),
            'hasSettings' => $module instanceof HasSettings,
        ], array_values($this->modules->all())));
    }

    /** Active ou désactive un module, en l'installant au besoin. */
    #[Route('/{id}', methods: ['PUT'])]
    public function change(string $id, Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        $this->guard->open(AdminPage::Modules, $user);
        $this->modules->activate($this->find($id), Payload::of($request)->bool('isActive'));

        return new JsonResponse(null, 204);
    }

    #[Route('/{id}/settings', methods: ['GET'])]
    public function settings(string $id, #[CurrentUser] ?User $user): JsonResponse
    {
        $this->guard->open(AdminPage::Modules, $user);
        $module = $this->configurable($id);

        return new JsonResponse(['name' => $module->description()->name, 'fields' => $this->settings->describe($module)]);
    }

    #[Route('/{id}/settings', methods: ['PUT'])]
    public function saveSettings(string $id, Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        $this->guard->open(AdminPage::Modules, $user);
        $this->settings->save($this->configurable($id), Payload::of($request));

        return new JsonResponse(null, 204);
    }

    private function find(string $id): Module
    {
        return $this->modules->all()[$id] ?? throw new ApiProblem(404, 'adm_cfg5_msg0');
    }

    private function configurable(string $id): HasSettings
    {
        $module = $this->find($id);

        return $module instanceof HasSettings && $this->modules->isActive($module) ? $module : throw new ApiProblem(404, 'invalid_parameters');
    }
}
