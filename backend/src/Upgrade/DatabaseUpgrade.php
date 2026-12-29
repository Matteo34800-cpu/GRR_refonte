<?php

declare(strict_types=1);

namespace App\Upgrade;

use App\Administration\GrrWebsite;
use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use App\Shared\Database\Tables;
use Doctrine\DBAL\Connection;
use Doctrine\Migrations\DependencyFactory;
use Doctrine\Migrations\MigratorConfiguration;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/** Met la base au format de cette version de GRR, comme « php bin/console doctrine:migrations:migrate ». */
final readonly class DatabaseUpgrade
{
    private const LONGEST_UPGRADE = 600;

    public function __construct(
        private Settings $settings,
        private Connection $connection,
        private Tables $tables,
        #[Autowire(service: 'doctrine.migrations.dependency_factory', lazy: true)] private DependencyFactory $migrations,
    ) {
    }

    /** Numéro enregistré dans la base, vide si les réglages manquent. */
    public function version(): string
    {
        return $this->settings->string('version');
    }

    public function isNeeded(): bool
    {
        $version = $this->version();

        return '' !== $version && DatabaseVersion::normalize($version) < DatabaseVersion::normalize(GrrWebsite::DATABASE_VERSION);
    }

    public function run(): void
    {
        set_time_limit(self::LONGEST_UPGRADE);
        $lock = $this->tables->name('upgrade');
        // Deux clics à la suite : le second attend, puis ne trouve plus rien à faire
        $this->connection->executeStatement('DO GET_LOCK(?, ?)', [$lock, self::LONGEST_UPGRADE]);
        try {
            $this->settings->reset();
            if (!$this->isNeeded()) {
                return;
            }
            if (DatabaseVersion::normalize($this->version()) < DatabaseVersion::OLDEST) {
                throw new ApiProblem(409, 'version_trop_ancienne');
            }
            $this->migrations->getMetadataStorage()->ensureInitialized();
            $latest = $this->migrations->getVersionAliasResolver()->resolveVersionAlias('latest');
            $this->migrations->getMigrator()->migrate($this->migrations->getMigrationPlanCalculator()->getPlanUntilVersion($latest), new MigratorConfiguration());
            $this->settings->reset();
        } finally {
            $this->connection->executeStatement('DO RELEASE_LOCK(?)', [$lock]);
        }
    }
}
