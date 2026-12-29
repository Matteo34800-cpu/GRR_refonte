<?php

declare(strict_types=1);

namespace App\Installation\Api;

use App\Administration\GrrWebsite;
use App\Installation\Installation;
use App\Installation\InstallationRequired;
use App\Localization\VisitorLocale;
use App\Shared\Api\ApiProblem;
use App\Upgrade\DatabaseUpgrade;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

/** Mise à jour d'une base d'une ancienne version. Sans connexion : les comptes ne se lisent qu'une fois la base à jour. */
#[Route(InstallationRequired::PATH.'/update')]
final readonly class UpgradeController
{
    private const TEXTS = ['maj_bdd', 'maj_bdd_not_update', 'maj_version_bdd', 'maj_do_update', 'maj_submit_update', 'maj_no_update_to_do', 'welcome'];

    public function __construct(
        private Installation $installation,
        private DatabaseUpgrade $upgrade,
        private TranslatorInterface $translator,
        private VisitorLocale $visitorLocale,
    ) {
    }

    #[Route('', methods: ['GET'])]
    public function show(Request $request): JsonResponse
    {
        $this->requireConfiguration();
        $locale = $this->visitorLocale->of($request);
        $texts = ['version_trop_ancienne' => $this->translator->trans('version_trop_ancienne', domain: 'installation', locale: $locale)];
        foreach (self::TEXTS as $key) {
            $texts[$key] = $this->translator->trans($key, domain: 'messages', locale: $locale);
        }

        return new JsonResponse([
            'isNeeded' => $this->upgrade->isNeeded(),
            'version' => $this->upgrade->version(),
            'newVersion' => GrrWebsite::DATABASE_VERSION,
            'locale' => $locale,
            'texts' => $texts,
        ]);
    }

    #[Route('', methods: ['POST'])]
    public function run(): JsonResponse
    {
        $this->requireConfiguration();
        $this->upgrade->run();

        return new JsonResponse(null, 204);
    }

    private function requireConfiguration(): void
    {
        if (!$this->installation->isConfigured()) {
            throw new ApiProblem(503, 'not_installed');
        }
    }
}
