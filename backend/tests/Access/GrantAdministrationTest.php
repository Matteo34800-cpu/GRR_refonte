<?php

declare(strict_types=1);

namespace App\Tests\Access;

use App\Tests\Support\DatabaseTestCase;

final class GrantAdministrationTest extends DatabaseTestCase
{
    private int $area;
    /** @var array{int, int} */
    private array $rooms;

    protected function setUp(): void
    {
        parent::setUp();
        $this->area = $this->createArea();
        $this->rooms = [$this->createRoom($this->area), $this->createRoom($this->area, ['who_can_book' => 0])];
        $this->createUser('CHEF', ['statut' => 'administrateur']);
        $this->createUser('GESTION', ['statut' => 'gestionnaire_utilisateur']);
        $this->createUser('ALICE');
        $this->createUser('BOB');
        $this->createUser('VISITE', ['statut' => 'visiteur']);
        $this->insert('j_useradmin_area', ['login' => 'ALICE', 'id_area' => $this->area]);
    }

    public function testRoomManagersOfAWholeArea(): void
    {
        [$first, $second] = $this->rooms;
        $this->insert('j_user_room', ['login' => 'GESTION', 'id_room' => $first]);
        $this->login('ALICE');
        self::assertSame([$first, $second], array_column($this->getJson('/api/admin/grants/room-management'), 'id'));

        $holders = $this->getJson("/api/admin/grants/room-management/holders?places=$first,$second");
        self::assertSame([], $holders['people'], 'GESTION ne gère qu’une des deux ressources.');
        self::assertNotContains('VISITE', array_column($holders['availablePeople'], 'login'));

        self::assertSame(204, $this->send('PUT', '/api/admin/grants/room-management/people', ['places' => $this->rooms, 'logins' => ['BOB', 'VISITE']]));
        self::assertSame(['BOB'], array_column($this->getJson("/api/admin/grants/room-management/holders?places=$first,$second")['people'], 'login'));
        self::assertSame(204, $this->send('PUT', '/api/admin/grants/room-management/people', ['places' => $this->rooms, 'logins' => []]));
        self::assertSame(['GESTION'], $this->connection->fetchFirstColumn('SELECT login FROM grr_j_user_room'), 'Son droit limité à une ressource est gardé.');
    }

    public function testOnlyPlacesOneAdministers(): void
    {
        $elsewhere = $this->createArea(['access' => 'r']);
        $this->login('ALICE');
        self::assertSame([], $this->getJson('/api/admin/grants/area-access'), 'Son domaine n’est pas restreint.');
        self::assertSame(403, $this->send('PUT', '/api/admin/grants/area-access/people', ['places' => [$elsewhere], 'logins' => ['BOB']]));
        self::assertSame(403, $this->send('PUT', '/api/admin/grants/area-access/people', ['places' => [], 'logins' => ['BOB']]));
        $this->getJson('/api/admin/grants/area-administration', 403);
        self::assertSame([$this->rooms[1]], array_column($this->getJson('/api/admin/grants/room-booking'), 'id'));
    }

    public function testAGroupGivesItsRightsToItsMembers(): void
    {
        $this->login('CHEF');
        self::assertSame(201, $this->send('POST', '/api/admin/groups', ['name' => 'Équipe', 'description' => 'Test']));
        $group = $this->responseJson()['id'];
        self::assertSame(409, $this->send('POST', '/api/admin/groups', ['name' => 'Équipe']));
        self::assertSame(422, $this->send('PUT', "/api/admin/groups/$group", ['name' => ' ']));
        self::assertSame(204, $this->send('PUT', "/api/admin/groups/$group/members", ['members' => ['BOB', 'VISITE', 'INCONNU']]));
        self::assertSame(204, $this->send('PUT', '/api/admin/grants/area-administration/groups', ['places' => [$this->area], 'groups' => [$group, 999]]));

        $holders = $this->getJson("/api/admin/grants/area-administration/holders?places=$this->area");
        self::assertEqualsCanonicalizing([['ALICE', null], ['BOB', 'Équipe']], array_map(static fn (array $person): array => [$person['login'], $person['group']], $holders['people']), 'Un visiteur ne peut rien administrer.');
        self::assertSame([$group], $holders['groups']);

        // Un droit donné à la personne et un droit reçu du groupe ne se gênent pas
        self::assertSame(204, $this->send('PUT', '/api/admin/grants/area-administration/people', ['places' => [$this->area], 'logins' => []]));
        self::assertSame(['BOB'], $this->connection->fetchFirstColumn('SELECT login FROM grr_j_useradmin_area'));

        $this->login('GESTION');
        self::assertFalse($this->getJson("/api/admin/groups/$group")['canChangeMembers']);
        self::assertSame(403, $this->send('PUT', "/api/admin/groups/$group/members", ['members' => ['GESTION']]));

        self::assertSame(204, $this->send('DELETE', "/api/admin/groups/$group"));
        self::assertSame([], $this->getJson('/api/admin/groups'));
        foreach (['j_useradmin_area', 'j_groupadmin_area', 'utilisateurs_groupes'] as $table) {
            self::assertSame(0, (int) $this->connection->fetchOne("SELECT COUNT(*) FROM grr_$table"), $table);
        }
    }

    /** @param array<string, mixed> $body */
    private function send(string $method, string $url, array $body = []): int
    {
        $this->client->jsonRequest($method, $url, $body);

        return $this->client->getResponse()->getStatusCode();
    }
}
