<?php

declare(strict_types=1);

namespace App\Maintenance;

use App\Administration\GrrWebsite;
use App\Settings\Settings;
use Doctrine\DBAL\Connection;
use Psr\Clock\ClockInterface;

/** État du serveur, pour demander de l'aide ou comprendre une panne. */
final readonly class ServerInformation
{
    private const MINIMUM_PHP = '8.3.0';
    private const MINIMUM_MYSQL = '5.7.9';
    private const MINIMUM_MARIADB = '10.4.3';
    private const EXTENSIONS = ['fileinfo', 'gd', 'mbstring', 'pdo_mysql', 'openssl', 'xml', 'dom', 'intl'];

    /**
     * @param list<string>         $folders       où GRR écrit
     * @param array<string,string> $configuration
     */
    public function __construct(
        private Connection $connection,
        private DatabaseTables $tables,
        private Settings $settings,
        private GrrWebsite $website,
        private ClockInterface $clock,
        private string $tablePrefix,
        private bool $isShown,
        private array $folders,
        private array $configuration,
    ) {
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        $now = $this->clock->now()->setTimezone($this->settings->timezone());
        $databaseVersion = $this->settings->string('version');

        return [
            'version' => GrrWebsite::INSTALLED_VERSION,
            'databaseVersion' => $databaseVersion,
            'isDatabaseUpToDate' => $databaseVersion >= GrrWebsite::DATABASE_VERSION,
            'tablePrefix' => $this->tablePrefix,
            'latestVersion' => $this->website->latestVersion(),
            'searchesUpdates' => $this->website->isEnabled(),
            'server' => $this->isShown ? $this->server() : null,
            'time' => [
                'timestamp' => $now->getTimestamp(),
                'php' => $now->format('d-m-Y H:i'),
                'timezone' => $now->getTimezone()->getName(),
                'database' => $this->connection->fetchOne('SELECT NOW()'),
            ],
            'configuration' => $this->configuration,
        ];
    }

    /** @return array<string, mixed> */
    private function server(): array
    {
        $version = $this->tables->serverVersion();
        $isMariaDb = false !== stripos($version, 'mariadb');

        return [
            'system' => php_uname(),
            'php' => ['version' => \PHP_VERSION, 'isSupported' => version_compare(\PHP_VERSION, self::MINIMUM_PHP, '>=')],
            'extensions' => array_map(static fn (string $name): array => ['name' => $name, 'isLoaded' => \extension_loaded($name)], self::EXTENSIONS),
            'database' => [
                'name' => $isMariaDb ? 'MariaDB' : 'MySQL',
                'version' => $version,
                'isSupported' => version_compare($version, $isMariaDb ? self::MINIMUM_MARIADB : self::MINIMUM_MYSQL, '>='),
            ],
            'folders' => array_map(static fn (string $path): array => ['path' => self::normalize($path), 'isWritable' => is_writable($path)], $this->folders),
            'phpInfoHtml' => $this->phpInfo(),
        ];
    }

    /** Sans les variables d'environnement, qui contiennent les mots de passe et les clés. */
    private function phpInfo(): string
    {
        ob_start();
        phpinfo(\INFO_GENERAL | \INFO_CONFIGURATION | \INFO_MODULES);
        $page = (string) ob_get_clean();

        return 1 === preg_match('%<body>(.*)</body>%s', $page, $body) ? $body[1] : '<pre>'.htmlspecialchars($page).'</pre>';
    }

    private static function normalize(string $path): string
    {
        return realpath($path) ?: $path;
    }
}
