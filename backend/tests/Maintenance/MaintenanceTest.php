<?php

declare(strict_types=1);

namespace App\Tests\Maintenance;

use App\Maintenance\Backup;
use App\Tests\Support\DatabaseTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class MaintenanceTest extends DatabaseTestCase
{
    private int $room;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createUser('CHEF', ['statut' => 'administrateur', 'nom' => "L'Hôte\n; \\'"]);
        $this->createUser('ALICE');
        $this->createUser('VISITE', ['statut' => 'visiteur']);
        $this->room = $this->createRoom($this->createArea());
        $this->login('CHEF');
    }

    public function testOldDataIsErased(): void
    {
        $series = $this->insert('repeat', ['start_time' => strtotime('2020-01-01'), 'end_time' => strtotime('2020-01-01 01:00'), 'end_date' => strtotime('2030-01-01'), 'room_id' => $this->room]);
        $old = $this->booking('2020-01-01', ['repeat_id' => $series]);
        $deleted = $this->booking('2029-01-01', ['supprimer' => 1, 'repeat_id' => $series]);
        $kept = $this->booking('2029-01-02', ['repeat_id' => $series, 'moderate' => 1]);
        $this->insert('participants', ['idresa' => $old, 'beneficiaire' => 'ALICE', 'cree_par' => 'ALICE']);
        foreach ([$old => '2020-01-01', $deleted => '2028-01-01', $kept => '2028-01-01'] as $id => $day) {
            $this->insert('log_resa', ['date' => strtotime($day), 'idresa' => $id, 'identifiant' => 'ALICE', 'action' => 1, 'infoscomp' => '']);
        }

        self::assertSame(422, $this->clean(['before' => '2025-02-30', 'data' => ['bookings']]));
        self::assertSame(422, $this->clean(['before' => '2025-01-01', 'data' => ['closed-days']]));
        self::assertSame(204, $this->clean(['before' => '2025-01-01', 'data' => ['bookings', 'mail-log']]));
        self::assertSame([$deleted, $kept], $this->ids('SELECT id FROM grr_entry ORDER BY id'));
        self::assertSame([$deleted, $kept], $this->ids('SELECT idresa FROM grr_log_resa ORDER BY idresa'));
        self::assertSame([], $this->ids('SELECT idresa FROM grr_participants'));

        self::assertSame(204, $this->clean(['data' => ['deleted-bookings']]));
        self::assertSame([[$kept], [$kept], [$series]], [$this->ids('SELECT id FROM grr_entry'), $this->ids('SELECT idresa FROM grr_log_resa'), $this->ids('SELECT id FROM grr_repeat')]);

        $this->client->jsonRequest('POST', '/api/admin/maintenance/accept-bookings');
        self::assertSame([2], $this->ids('SELECT moderate FROM grr_entry'));

        self::assertSame(204, $this->clean(['data' => ['bookings', 'connection-log']]));
        self::assertSame([], [...$this->ids('SELECT id FROM grr_entry'), ...$this->ids('SELECT id FROM grr_repeat')]);
    }

    public function testAccountsAreRemovedExceptAdministrators(): void
    {
        $group = $this->insert('groupes', ['nom' => 'Tous', 'description' => '']);
        foreach (['CHEF', 'ALICE'] as $login) {
            $this->insert('utilisateurs_groupes', ['login' => $login, 'idgroupes' => $group]);
        }

        $this->client->jsonRequest('POST', '/api/admin/maintenance/account-removal', ['statuses' => ['visiteur', 'administrateur']]);
        self::assertResponseStatusCodeSame(422);

        $this->client->jsonRequest('POST', '/api/admin/maintenance/account-removal', ['statuses' => ['visiteur']]);
        self::assertResponseStatusCodeSame(204);
        self::assertSame(['ALICE', 'CHEF'], $this->connection->fetchFirstColumn("SELECT login FROM grr_utilisateurs WHERE login <> 'ADMINISTRATEUR' ORDER BY login"));
        $this->client->jsonRequest('POST', '/api/admin/maintenance/account-removal', ['statuses' => [], 'group' => $group]);
        self::assertSame(['CHEF'], $this->connection->fetchFirstColumn("SELECT login FROM grr_utilisateurs WHERE login <> 'ADMINISTRATEUR'"));
    }

    public function testABackupIsRestored(): void
    {
        $this->insert('log_mail', ['date' => 1, 'de' => '', 'a' => 'secret@example.org', 'sujet' => '', 'message' => '', 'template' => '', 'erreur' => '']);
        $sql = implode('', iterator_to_array(static::getContainer()->get(Backup::class)->sql(), false));
        self::assertStringContainsString('CREATE TABLE `grr_log_mail`', $sql);
        self::assertStringNotContainsString('secret@example.org', $sql);
        self::assertGreaterThan(0, (int) $this->connection->fetchOne("SELECT VALUE FROM grr_setting WHERE NAME = 'backup_date'"));

        // Dans la base de test, recréer les tables validerait la transaction : seul le compte est remis
        $lines = explode("\n", $sql);
        $chef = array_values(array_filter($lines, static fn (string $line): bool => str_starts_with($line, "INSERT INTO `grr_utilisateurs` values ('CHEF'")));
        self::assertCount(1, $chef);
        $name = $this->connection->fetchOne("SELECT nom FROM grr_utilisateurs WHERE login = 'CHEF'");
        $file = implode("\n", [...\array_slice($lines, 0, 8), str_replace("'CHEF'", "'COPIE'", $chef[0]), 'DELETE FROM mysql.user;', '#fin']);

        self::assertSame(200, $this->upload('/api/admin/restoration/check', $file));
        self::assertStringContainsString('Version GRR', implode(' ', (array) $this->responseJson()['information']));
        self::assertSame(200, $this->upload('/api/admin/restoration', $file));
        self::assertSame(['count' => 2, 'errors' => ["DELETE FROM mysql.user;\n"]], $this->responseJson());
        self::assertSame($name, $this->connection->fetchOne("SELECT nom FROM grr_utilisateurs WHERE login = 'COPIE'"));

        self::assertSame(422, $this->upload('/api/admin/restoration/check', 'SELECT 1;'));
        self::assertSame('admin_open_mysql_pas_grr', $this->responseJson()['error']);
        self::assertSame(422, $this->upload('/api/admin/restoration', $file, 'base.txt'));
    }

    public function testOnlyAdministratorsAreShownTheServer(): void
    {
        $tables = array_column($this->getJson('/api/admin/maintenance')['tables'], 'count', 'name');
        self::assertSame(4, $tables['grr_utilisateurs']);
        $information = $this->getJson('/api/admin/information');
        self::assertTrue($information['server']['php']['isSupported']);
        self::assertStringNotContainsString('DATABASE_URL', (string) json_encode($information));
        $this->client->request('GET', '/api/admin/backup');
        self::assertResponseHeaderSame('Content-Type', 'application/sql');

        $this->setting('ActiveModeDemo', '1');
        $this->getJson('/api/admin/backup', 403);
        $this->login('ALICE');
        foreach (['maintenance', 'information', 'backup'] as $page) {
            $this->getJson("/api/admin/$page", 403);
        }
    }

    /** @param array<string, mixed> $values */
    private function booking(string $day, array $values): int
    {
        return $this->insert('entry', $values + ['room_id' => $this->room, 'start_time' => strtotime("$day 08:00"), 'end_time' => strtotime("$day 09:00"), 'name' => '', 'create_by' => 'ALICE', 'type' => 'A']);
    }

    /** @param array<string, mixed> $body */
    private function clean(array $body): int
    {
        $this->client->jsonRequest('POST', '/api/admin/maintenance/cleaning', $body);

        return $this->client->getResponse()->getStatusCode();
    }

    private function upload(string $url, string $content, string $name = 'base.sql'): int
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'grr');
        file_put_contents($path, $content);
        $this->client->request('POST', $url, files: ['file' => new UploadedFile($path, $name, test: true)]);

        return $this->client->getResponse()->getStatusCode();
    }

    /** @return list<int> */
    private function ids(string $sql): array
    {
        return array_map(intval(...), $this->connection->fetchFirstColumn($sql));
    }
}
