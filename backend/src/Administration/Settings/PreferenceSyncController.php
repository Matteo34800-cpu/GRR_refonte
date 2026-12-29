<?php

declare(strict_types=1);

namespace App\Administration\Settings;

use App\Administration\AdminPageVoter;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final readonly class PreferenceSyncController
{
    #[Route('/api/admin/preferences/{preference}/sync', methods: ['POST'])]
    #[IsGranted(AdminPageVoter::OPEN, 'preference')]
    public function __invoke(SyncedPreference $preference, SitePreferences $preferences): JsonResponse
    {
        $preferences->impose($preference);

        return new JsonResponse(null, 204);
    }
}
