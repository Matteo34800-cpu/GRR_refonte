<?php

declare(strict_types=1);

namespace App\Installation\Api;

use App\Administration\GrrWebsite;
use App\Installation\ConnectionFile;
use App\Installation\ConnectionSettings;
use App\Installation\Installation;
use App\Installation\InstallationRequired;
use App\Installation\InstallationState;
use App\Installation\Installer;
use App\Installation\Requirements;
use App\Localization\Locales;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Translation\TranslatorBagInterface;

/** Assistant d'installation. Chaque étape reçoit les réponses des précédentes : rien n'est gardé sur le serveur avant la fin. */
#[Route(InstallationRequired::PATH)]
final readonly class InstallationController
{
    private const TEXTS = 'installation';

    public function __construct(
        private Installation $installation,
        private ConnectionFile $file,
        private Installer $installer,
        private Requirements $requirements,
        private TranslatorBagInterface $translator,
    ) {
    }

    #[Route('', methods: ['GET'])]
    public function show(Request $request): JsonResponse
    {
        $locale = Locales::match($request->query->getString('langue')) ?? $this->preferredLocale($request);
        $state = $this->installation->state();

        return new JsonResponse([
            'state' => $state->value,
            'missingTables' => InstallationState::TablesMissing === $state ? $this->installation->missingTables() : [],
            'version' => GrrWebsite::INSTALLED_VERSION,
            'locale' => $locale,
            'locales' => Locales::all(),
            'texts' => [
                ...$this->translator->getCatalogue(Locales::DEFAULT)->all(self::TEXTS),
                ...$this->translator->getCatalogue($locale)->all(self::TEXTS),
            ],
            // Rien sur le serveur à dire aux visiteurs d'un site déjà installé
            'server' => InstallationState::Missing === $state ? $this->describeServer() : null,
        ]);
    }

    #[Route('/databases', methods: ['POST'])]
    public function databases(#[MapRequestPayload] ConnectionSettings $connection): JsonResponse
    {
        [$connection, $databases] = $this->installer->databases($connection);

        return new JsonResponse(['host' => $connection->host, 'databases' => $databases]);
    }

    #[Route('/database', methods: ['POST'])]
    public function database(#[MapRequestPayload] DatabaseChoice $choice): JsonResponse
    {
        if ($choice->isNew) {
            $this->installer->createDatabase($choice->connection);
        }
        $this->installer->select($choice->connection);

        return new JsonResponse(null, 204);
    }

    #[Route('', methods: ['POST'])]
    public function install(#[MapRequestPayload] InstallationRequest $request): JsonResponse
    {
        $this->installer->install($request->connection, $request->site);

        return new JsonResponse(null, 204);
    }

    /** @return array<string, mixed> */
    private function describeServer(): array
    {
        return [
            'connectionFile' => ['name' => $this->file->name(), 'isWritable' => $this->file->isWritable()],
            'php' => ['version' => \PHP_VERSION, 'minimum' => Requirements::PHP],
            'minimumMysql' => Requirements::MYSQL,
            'minimumMariaDb' => Requirements::MARIADB,
            'extensions' => $this->requirements->extensions(),
            'folders' => $this->requirements->folders(),
            'timezone' => date_default_timezone_get(),
            'timezones' => \DateTimeZone::listIdentifiers(),
        ];
    }

    private function preferredLocale(Request $request): string
    {
        foreach ($request->getLanguages() as $language) {
            if (null !== $locale = Locales::match($language)) {
                return $locale;
            }
        }

        return Locales::DEFAULT;
    }
}
