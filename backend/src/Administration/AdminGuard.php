<?php

declare(strict_types=1);

namespace App\Administration;

use App\Access\UserAccess;
use App\Access\UserAccessLoader;
use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use App\User\User;

/** Première ligne de chaque contrôleur de l'administration. */
final readonly class AdminGuard
{
    public function __construct(private UserAccessLoader $accessLoader, private Settings $settings)
    {
    }

    /** @throws ApiProblem si cette personne ne peut pas ouvrir la page */
    public function open(AdminPage $page, ?User $user): UserAccess
    {
        $access = $this->accessLoader->load($user);
        if (!$page->isOpenTo($access, $this->settings)) {
            throw new ApiProblem(403, 'norights');
        }

        return $access;
    }
}
