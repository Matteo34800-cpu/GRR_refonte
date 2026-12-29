<?php

declare(strict_types=1);

namespace App\Administration\Settings;

use App\Administration\AdminGuard;
use App\Administration\AdminPage;
use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use App\Shared\Database\Tables;
use App\User\User;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/** Remplace la préférence de tous les comptes par celle du site. */
final readonly class PreferenceSyncController
{
    public function __construct(private AdminGuard $guard, private Settings $settings, private Connection $connection, private Tables $tables)
    {
    }

    #[Route('/api/admin/preferences/{preference}/sync', methods: ['POST'])]
    public function __invoke(string $preference, #[CurrentUser] ?User $user): JsonResponse
    {
        [$page, $values] = match ($preference) {
            // Vide : le choix de l'administrateur
            'theme' => [AdminPage::GeneralSettings, ['default_style' => '']],
            'locale' => [AdminPage::GeneralSettings, ['default_language' => $this->settings->string('default_language')]],
            'list-type' => [AdminPage::BookingSettings, ['default_list_type' => $this->settings->string('area_list_format')]],
            'places' => [AdminPage::BookingSettings, [
                'default_site' => $this->settings->int('default_site', -1),
                'default_area' => $this->settings->int('default_area', -1),
                'default_room' => $this->settings->int('default_room', -1),
            ]],
            default => throw new ApiProblem(404, 'invalid_parameters'),
        };
        $this->guard->open($page, $user);
        $assignments = implode(', ', array_map(static fn (string $column): string => "$column = ?", array_keys($values)));
        $this->connection->executeStatement("UPDATE {$this->tables->name('utilisateurs')} SET $assignments", array_values($values));

        return new JsonResponse(null, 204);
    }
}
