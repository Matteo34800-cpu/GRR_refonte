<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Demo\InstallationScript;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Tests sur une vraie base, créée avec le script d'installation de GRR : le schéma testé est celui des installations existantes.
 * Chaque test s'exécute dans une transaction annulée à la fin.
 */
abstract class DatabaseTestCase extends WebTestCase
{
    private static bool $schemaLoaded = false;

    protected KernelBrowser $client;
    protected Connection $connection;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        // Une seule connexion pour tout le test, sinon la transaction serait perdue entre deux requêtes
        $this->client->disableReboot();
        $this->connection = static::getContainer()->get(Connection::class);
        if (!self::$schemaLoaded) {
            InstallationScript::run($this->connection, 'grr', ['VariableInstal08' => 'fr-fr']);
            self::$schemaLoaded = true;
        }
        $this->connection->beginTransaction();
        $this->setting('fuseau_horaire', 'Europe/Paris');
        $this->setting('authentification_obli', '1');
        $this->setting('default_language', 'fr-fr');
        $this->setting('sessionMaxLength', '60');
    }

    protected function tearDown(): void
    {
        while ($this->connection->isTransactionActive()) {
            $this->connection->rollBack();
        }
        $this->connection->close();
        parent::tearDown();
    }

    protected function setting(string $name, string $value): void
    {
        $this->connection->executeStatement('REPLACE INTO grr_setting (NAME, VALUE) VALUES (?, ?)', [$name, $value]);
    }

    /** @return array<string, mixed> */
    protected function getJson(string $url, int $expectedStatus = 200): array
    {
        $this->client->jsonRequest('GET', $url);
        self::assertResponseStatusCodeSame($expectedStatus);

        return $this->responseJson();
    }

    /** @return array<string, mixed> */
    protected function responseJson(): array
    {
        return json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }
}
