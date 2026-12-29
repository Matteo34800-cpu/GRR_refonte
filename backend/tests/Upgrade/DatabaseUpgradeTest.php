<?php

declare(strict_types=1);

namespace App\Tests\Upgrade;

use App\Administration\GrrWebsite;
use App\Installation\NewSite;
use App\Installation\Schema;
use App\Tests\Support\DatabaseTestCase;

/** Part d'une vraie base de GRR 3.2, créée par le script d'installation de l'époque. */
final class DatabaseUpgradeTest extends DatabaseTestCase
{
    private const OLD = 'ancien';
    private const NEW = 'neuf';
    private const COLUMNS = <<<'SQL'
        SELECT CONCAT(SUBSTRING(TABLE_NAME, ?), '.', LOWER(COLUMN_NAME)), CONCAT_WS(' ', DATA_TYPE, IS_NULLABLE, COLUMN_DEFAULT, COLLATION_NAME, EXTRA, COLUMN_KEY)
        FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME LIKE ? ORDER BY 1
        SQL;

    private string $prefix;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prefix = (string) $_ENV['TABLE_PREFIX'];
        $this->clean();
        $this->createOldDatabase();
        $this->usePrefix(self::OLD);
    }

    protected function tearDown(): void
    {
        $this->clean();
        $this->usePrefix($this->prefix);
        parent::tearDown();
    }

    public function testUpdatesAnOldDatabaseFromTheBrowser(): void
    {
        self::assertSame('update_required', $this->getJson('/api/config', 503)['error']);
        self::assertSame('outdated', $this->getJson('/api/installation')['state']);
        $state = $this->getJson('/api/installation/update?langue=en');
        self::assertSame([true, '3.2.0', GrrWebsite::DATABASE_VERSION, 'en-gb'], [$state['isNeeded'], $state['version'], $state['newVersion'], $state['locale']]);
        self::assertSame('Update', $state['texts']['maj_submit_update']);

        $this->update(204);

        self::assertFalse($this->getJson('/api/installation/update')['isNeeded']);
        self::assertSame('fr-fr', $this->getJson('/api/config')['defaultLocale']);
        $this->update(204);
    }

    public function testKeepsDataAndGivesTheStructureOfANewInstallation(): void
    {
        $this->connection->executeStatement('UPDATE ancien_setting SET VALUE = 0 WHERE NAME = ?', ['display_short_description']);
        $this->connection->executeStatement("REPLACE INTO ancien_setting VALUES ('jour_debut_Jours/Cycles', '4'), ('periodicite', 'oui'), ('sso_statut', 'lasso_visiteur')");
        $this->connection->executeStatement("INSERT INTO ancien_overload (id_area, fieldname, fieldlist) VALUES (1, 'Classe', ''), (1, 'Classe', '')");
        $this->connection->executeStatement("INSERT INTO ancien_entry (name, beneficiaire) VALUES ('Réunion d''été', 'ADMINISTRATEUR')");

        $this->update(204);

        self::assertSame('Réunion d\'été', $this->connection->fetchOne('SELECT name FROM ancien_entry'));
        self::assertSame(2, (int) $this->connection->fetchOne("SELECT COUNT(*) FROM ancien_overload WHERE fieldname = 'Classe'"));
        self::assertSame('#F49AC2', $this->connection->fetchOne('SELECT couleurhexa FROM ancien_type_area WHERE couleur = 1'));
        self::assertSame(['fr-fr', 1], $this->connection->fetchNumeric("SELECT default_language, popup FROM ancien_utilisateurs WHERE login = 'ADMINISTRATEUR'"));
        $settings = $this->connection->fetchAllKeyValue('SELECT NAME, VALUE FROM ancien_setting');
        self::assertSame(
            ['0', '1', '0', '4', '1', '3.2.0', GrrWebsite::DATABASE_VERSION],
            array_map(static fn (string $name) => $settings[$name], ['display_short_description_us', 'display_type_us', 'display_beneficiaire_us', 'jour_debut_Jours_Cycles', 'periodicite', 'previousversion', 'version']),
        );
        self::assertArrayNotHasKey('sso_statut', $settings);
        self::assertArrayNotHasKey('display_short_description', $settings);

        (new Schema())->createTables($this->connection, self::NEW, new NewSite('fr-fr', 'Secret-1234'));
        $columns = $this->columns(self::OLD);
        // Les champs en double empêchent la nouvelle clé de cette table, et elle seule
        foreach ($this->columns(self::NEW) as $column => $definition) {
            if (!str_starts_with($column, 'overload.')) {
                self::assertSame($definition, $columns[$column] ?? null, $column);
            }
        }
    }

    public function testRefusesADatabaseThatIsTooOld(): void
    {
        $this->connection->executeStatement("UPDATE ancien_setting SET VALUE = '2.1.0' WHERE NAME = 'version'");
        $this->update(409);
        self::assertSame('version_trop_ancienne', $this->responseJson()['error']);
        self::assertSame('2.1.0', $this->connection->fetchOne("SELECT VALUE FROM ancien_setting WHERE NAME = 'version'"));
    }

    private function update(int $status): void
    {
        $this->client->jsonRequest('POST', '/api/installation/update');
        self::assertResponseStatusCodeSame($status);
    }

    private function createOldDatabase(): void
    {
        $sql = (string) preg_replace('/^(DROP TABLE IF EXISTS|CREATE TABLE|INSERT INTO) grr_/m', '$1 '.self::OLD.'_', (string) file_get_contents(__DIR__.'/fixtures/grr-3.2.sql'));
        $this->connection->executeStatement("SET SESSION sql_mode = ''");
        foreach (preg_split('/;\s*$/m', $sql) ?: [] as $statement) {
            if ('' !== trim($statement)) {
                $this->connection->executeStatement($statement);
            }
        }
    }

    /** @return array<string, string> */
    private function columns(string $prefix): array
    {
        /** @var array<string, string> $columns */
        $columns = $this->connection->fetchAllKeyValue(self::COLUMNS, [\strlen($prefix) + 2, "$prefix\\_%"]);

        return $columns;
    }

    private function usePrefix(string $prefix): void
    {
        $_ENV['TABLE_PREFIX'] = $_SERVER['TABLE_PREFIX'] = $prefix;
        self::ensureKernelShutdown();
        $this->client = self::createClient();
    }

    private function clean(): void
    {
        foreach ([self::OLD, self::NEW] as $prefix) {
            foreach ($this->connection->fetchFirstColumn('SHOW TABLES LIKE ?', ["$prefix\\_%"]) as $table) {
                $this->connection->executeStatement("DROP TABLE `$table`");
            }
        }
    }
}
