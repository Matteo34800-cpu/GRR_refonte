<?php

declare(strict_types=1);

namespace App\Tests\ExternalLogin;

use App\Tests\Support\DatabaseTestCase;

final class ExternalAccountAdministrationTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->setting('sso_ac_corr_profil_statut', '1');
        $this->createUser('CHEF', ['statut' => 'administrateur', 'source' => 'local']);
        $this->login('CHEF');
    }

    public function testStatusMappings(): void
    {
        $url = '/api/admin/status-mappings';
        $this->client->jsonRequest('POST', $url, ['code' => 'prof', 'label' => 'professeur', 'status' => 'administrateur']);
        self::assertResponseStatusCodeSame(204);
        $this->client->jsonRequest('POST', $url, ['code' => 'PROF', 'label' => 'x', 'status' => 'visiteur']);
        self::assertResponseStatusCodeSame(409);
        $page = $this->getJson($url);
        self::assertSame(['visiteur', 'utilisateur', 'gestionnaire_utilisateur', 'administrateur'], $page['statuses']);
        $id = $page['mappings'][0]['id'];
        self::assertSame([['id' => $id, 'code' => 'PROF', 'label' => 'Professeur', 'status' => 'administrateur']], $page['mappings']);

        // Un administrateur de site n'y donne pas plus de droits qu'ailleurs
        $this->createUser('ALICE', ['statut' => 'utilisateur']);
        $this->setting('module_multisite', '1');
        $site = $this->insert('site', ['sitecode' => 'S', 'sitename' => 'Site']);
        $this->connection->insert('grr_j_useradmin_site', ['login' => 'ALICE', 'id_site' => $site]);
        $this->login('ALICE');
        self::assertSame(['visiteur', 'utilisateur'], $this->getJson($url)['statuses']);
        $this->client->jsonRequest('DELETE', "$url/$id");
        self::assertResponseStatusCodeSame(403);
    }

    public function testPurgeKeepsLocalAccountsAndAdministrators(): void
    {
        $this->client->jsonRequest('POST', '/api/admin/account-purge', ['action' => 'accounts']);
        self::assertResponseStatusCodeSame(403);
        $this->setting('ldap_statut', 'visiteur');
        foreach (['LOCAL' => 'local', 'SIMPLE' => 'ext', 'DROITS' => 'ext'] as $login => $source) {
            $this->createUser($login, ['source' => $source]);
        }
        $this->createUser('DIRECTION', ['source' => 'ext', 'statut' => 'administrateur']);
        $area = $this->createArea();
        $room = $this->createRoom($area);
        $this->connection->insert('grr_j_user_room', ['login' => 'DROITS', 'id_room' => $room]);
        $this->connection->insert('grr_j_user_room', ['login' => 'PARTI', 'id_room' => $room]);
        $start = strtotime('2035-01-02 10:00');
        foreach (['LOCAL', 'DROITS'] as $login) {
            $this->insert('entry', ['room_id' => $room, 'start_time' => $start, 'end_time' => $start + 3600, 'name' => '', 'create_by' => $login, 'beneficiaire' => $login, 'type' => 'A']);
        }
        self::assertSame(['bookings' => null, 'links' => 1, 'accounts' => null], $this->purge('links'));
        self::assertSame(['bookings' => null, 'links' => 0, 'accounts' => 1], $this->purge('unprivileged'));
        self::assertSame(['bookings' => 1, 'links' => 1, 'accounts' => 1], $this->purge('bookings'));
        self::assertSame(['ADMINISTRATEUR', 'CHEF', 'DIRECTION', 'LOCAL'], $this->connection->fetchFirstColumn('SELECT login FROM grr_utilisateurs ORDER BY login'));
        self::assertSame(['LOCAL'], $this->connection->fetchFirstColumn('SELECT create_by FROM grr_entry'));
    }

    /** @return array<string, mixed> */
    private function purge(string $action): array
    {
        $this->client->jsonRequest('POST', '/api/admin/account-purge', ['action' => $action]);
        self::assertResponseIsSuccessful();

        return $this->responseJson();
    }
}
