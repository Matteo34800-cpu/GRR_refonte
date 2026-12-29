<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Installation\NewSite;
use App\Installation\Schema;
use App\Settings\Settings;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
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
            (new Schema())->createTables($this->connection, 'grr', new NewSite('fr-fr', ''));
            self::$schemaLoaded = true;
        }
        $this->connection->beginTransaction();
        $this->setting('fuseau_horaire', 'Europe/Paris');
        $this->setting('authentification_obli', '1');
        $this->setting('default_language', 'fr-fr');
        $this->setting('sessionMaxLength', '60');
        // Sinon la première connexion lancerait les tâches de la journée
        $this->setting('verif_reservation_auto', '1');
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
        static::getContainer()->get(Settings::class)->reset();
    }

    /** @param array<string, scalar> $values */
    protected function createUser(string $login, array $values = []): void
    {
        $this->connection->insert('grr_utilisateurs', [
            'login' => $login, 'prenom' => 'Alice', 'nom' => 'O&#039;Neil', 'statut' => 'utilisateur', 'etat' => 'actif',
            'password' => password_hash('secret', \PASSWORD_BCRYPT, ['cost' => 4]), ...$values,
        ]);
    }

    /**
     * @param array<string, scalar> $values
     *
     * @return int identifiant créé, 0 pour une table de liaison
     */
    protected function insert(string $table, array $values): int
    {
        $this->connection->insert('grr_'.$table, $values);

        return (int) $this->connection->fetchOne('SELECT LAST_INSERT_ID()');
    }

    /** @param array<string, scalar> $values */
    protected function createArea(array $values = []): int
    {
        return $this->insert('area', [
            'area_name' => 'Domaine', 'access' => 'a', 'morningstarts_area' => 8, 'eveningends_area' => 12, 'resolution_area' => 3600,
            'weekstarts_area' => 1, 'twentyfourhour_format_area' => 1, 'calendar_default_values' => 'n', ...$values,
        ]);
    }

    /** @param array<string, scalar> $values */
    protected function createRoom(int $area, array $values = []): int
    {
        return $this->insert('room', ['area_id' => $area, 'room_name' => 'Salle', 'comment_room' => '', ...$values]);
    }

    /** @return array<string, mixed> */
    protected function login(string $login, string $password = 'secret'): array
    {
        $this->client->jsonRequest('POST', '/api/login', ['login' => $login, 'password' => $password]);

        return $this->responseJson();
    }

    /** À appeler après avoir modifié directement en base une donnée déjà lue par l'application. */
    protected function clearEntities(): void
    {
        static::getContainer()->get(EntityManagerInterface::class)->clear();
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
