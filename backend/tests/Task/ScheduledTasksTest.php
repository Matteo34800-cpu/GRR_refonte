<?php

declare(strict_types=1);

namespace App\Tests\Task;

use App\Tests\Support\DatabaseTestCase;

final class ScheduledTasksTest extends DatabaseTestCase
{
    private const SETTINGS = '/api/admin/settings/admin_application_interne';

    protected function setUp(): void
    {
        parent::setUp();
        $this->createUser('CHEF', ['statut' => 'administrateur']);
        $this->setting('date_verify_reservation', '0');
    }

    public function testTheFirstLoginOfTheDayRunsTheTasks(): void
    {
        $this->login('CHEF');
        self::assertSame('0', $this->stored('date_verify_reservation'));

        $this->setting('verif_reservation_auto', '0');
        $this->login('CHEF');
        self::assertGreaterThan(0, (int) $this->stored('date_verify_reservation'));
    }

    public function testASchedulerNeedsThePassword(): void
    {
        $this->login('CHEF');
        self::assertSame(422, $this->save(['verif_reservation_auto' => true]));
        self::assertSame('verif_reservation_auto_mdp_requis', $this->responseJson()['error']);
        self::assertSame(200, $this->save(['verif_reservation_auto' => true, 'motdepasse_verif_auto_grr' => 'tâches', 'motdepasse_backup' => 'copie']));
        self::assertStringNotContainsString('copie', $this->stored('motdepasse_backup'));
        self::assertTrue($this->getJson(self::SETTINGS)['context']['hasBackupPassword']);
        $this->client->request('POST', '/api/logout');

        self::assertSame(403, $this->visit('/verif_auto_grr.php'));
        self::assertSame(403, $this->visit('/verif_auto_grr.php?mdp=copie'));
        self::assertSame('0', $this->stored('date_verify_reservation'));
        self::assertSame(200, $this->visit('/verif_auto_grr.php?mdp=t%C3%A2ches'));
        self::assertGreaterThan(0, (int) $this->stored('date_verify_reservation'));

        self::assertSame(403, $this->visit('/admin/admin_save_mysql.php?p_mdp='));
        self::assertSame(200, $this->visit('/admin/admin_save_mysql.php?p_mdp=copie'));
        self::assertResponseHeaderSame('Content-Type', 'application/sql');

        // Enregistré en clair par une ancienne version
        $this->setting('motdepasse_backup', 'l&#039;ancien');
        self::assertSame(200, $this->visit("/admin/admin_save_mysql.php?p_mdp=l'ancien"));
        self::assertStringStartsWith('$2y$', $this->stored('motdepasse_backup'));
        $this->setting('motdepasse_backup', '');
        self::assertSame(403, $this->visit('/admin/admin_save_mysql.php?p_mdp=copie'));
    }

    public function testApplicationsAreDisconnected(): void
    {
        $this->insert('api_token', ['login' => 'CHEF', 'token_hash' => 'a', 'date_expiration' => 2_000_000_000]);
        $this->insert('api_token', ['login' => 'CHEF', 'token_hash' => 'b', 'date_expiration' => 1]);
        $this->login('CHEF');
        self::assertSame(1, $this->getJson(self::SETTINGS)['context']['activeTokens']);
        self::assertSame(422, $this->save(['api_token_duree' => 400]));
        $this->client->jsonRequest('DELETE', '/api/admin/api-tokens');
        self::assertResponseStatusCodeSame(204);
        self::assertSame(0, $this->connection->fetchOne('SELECT COUNT(*) FROM grr_api_token'));
    }

    /** @param array<string, mixed> $values */
    private function save(array $values): int
    {
        $this->client->jsonRequest('PUT', self::SETTINGS, $values);

        return $this->client->getResponse()->getStatusCode();
    }

    private function visit(string $url): int
    {
        $this->client->request('GET', $url);

        return $this->client->getResponse()->getStatusCode();
    }

    private function stored(string $name): string
    {
        $value = $this->connection->fetchOne('SELECT VALUE FROM grr_setting WHERE NAME = ?', [$name]);

        return \is_string($value) ? $value : '';
    }
}
