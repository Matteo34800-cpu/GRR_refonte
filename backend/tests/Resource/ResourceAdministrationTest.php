<?php

declare(strict_types=1);

namespace App\Tests\Resource;

use App\Tests\Support\DatabaseTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class ResourceAdministrationTest extends DatabaseTestCase
{
    private int $area;
    private int $room;

    protected function setUp(): void
    {
        parent::setUp();
        $this->area = $this->createArea();
        $this->room = $this->createRoom($this->area);
        $this->createUser('CHEF', ['statut' => 'administrateur']);
        $this->createUser('ALICE');
        $this->insert('j_useradmin_area', ['login' => 'ALICE', 'id_area' => $this->area]);
        $this->createUser('PAUL');
        $this->insert('j_user_room', ['login' => 'PAUL', 'id_room' => $this->room]);
    }

    public function testAnAreaAdministratorOnlySeesTheirAreas(): void
    {
        $this->createArea(['area_name' => 'Ailleurs']);
        $this->login('ALICE');
        $tree = $this->getJson('/api/admin/resources');
        self::assertSame(['Domaine'], array_column($tree['areas'], 'name'));
        self::assertSame([$this->room], array_column($tree['areas'][0]['rooms'], 'id'));
        self::assertFalse($tree['canAddArea'] || $tree['canToggleMultisite'] || $tree['areas'][0]['canDelete']);
        self::assertSame(403, $this->send('POST', '/api/admin/areas', $this->getJson('/api/admin/areas/new')['details']));
        self::assertSame(403, $this->send('PUT', '/api/admin/sites/module', ['isEnabled' => true]));
        self::assertSame(403, $this->send('DELETE', "/api/admin/areas/$this->area"));

        $this->login('PAUL');
        $this->getJson('/api/admin/resources', 403);
        self::assertSame(['admin_edit_ressource'], $this->getJson('/api/admin/menu')['pages']);
    }

    public function testCreatingAnAreaCorrectsInconsistentValues(): void
    {
        $this->login('CHEF');
        $details = $this->getJson('/api/admin/areas/new')['details'];
        self::assertSame(201, $this->send('POST', '/api/admin/areas', [
            ...$details, 'displayedDays' => [3, 4], 'weekStart' => 5, 'openingHour' => 10, 'closingHour' => 7, 'slotSeconds' => 900, 'defaultDuration' => 2000, 'maxDuration' => 5,
        ]));
        $id = $this->responseJson()['id'];
        $saved = $this->getJson("/api/admin/areas/$id")['details'];
        self::assertSame(["Domaine $id", 3, 10, 1800, 30], [$saved['name'], $saved['weekStart'], $saved['closingHour'], $saved['defaultDuration'], $saved['maxDuration']]);
        self::assertSame([3, 4], $saved['displayedDays']);
    }

    public function testChangingTheKindOfSlotsRemovesBookings(): void
    {
        $this->insert('entry', ['room_id' => $this->room, 'start_time' => 1, 'end_time' => 2, 'name' => 'Réunion', 'type' => 'A', 'beneficiaire_ext' => '', 'overload_desc' => '']);
        $this->insert('j_user_area', ['login' => 'PAUL', 'id_area' => $this->area]);
        $this->login('ALICE');
        $details = $this->getJson("/api/admin/areas/$this->area")['details'];
        self::assertSame(204, $this->send('PUT', "/api/admin/areas/$this->area", [...$details, 'name' => 'L’étage']));
        self::assertSame(1, $this->countRows('entry'));
        self::assertSame(0, $this->countRows('j_user_area'));

        self::assertSame(422, $this->send('PUT', "/api/admin/areas/$this->area", [...$details, 'usesPeriods' => true]));
        self::assertSame(204, $this->send('PUT', "/api/admin/areas/$this->area", [...$details, 'usesPeriods' => true, 'periods' => ['Matin', 'Soir'], 'maxDuration' => 2]));
        self::assertSame(0, $this->countRows('entry'));
        $saved = $this->getJson("/api/admin/areas/$this->area")['details'];
        self::assertSame([['Matin', 'Soir'], 2], [$saved['periods'], $saved['maxDuration']]);
    }

    public function testARoomManagerCannotRenameTheRoom(): void
    {
        $this->login('PAUL');
        $page = $this->getJson("/api/admin/rooms/$this->room");
        self::assertFalse($page['canEditAll']);
        self::assertSame(204, $this->send('PUT', "/api/admin/rooms/$this->room", [
            ...$page['details'], 'areaId' => $this->area, 'name' => 'Autre', 'maxBookingsPerUser' => 3, 'capacity' => 12, 'participantLevel' => 1, 'textColor' => 'red',
        ]));
        $saved = $this->getJson("/api/admin/rooms/$this->room")['details'];
        self::assertSame(['Salle', -1, 12, 0, '#000000'], [$saved['name'], $saved['maxBookingsPerUser'], $saved['capacity'], $saved['participantLevel'], $saved['textColor']]);

        $this->setting('acces_config', '4');
        $this->getJson("/api/admin/rooms/$this->room", 403);
    }

    public function testARoomMovesOnlyToAManagedArea(): void
    {
        $elsewhere = $this->createArea();
        $this->login('ALICE');
        $page = $this->getJson("/api/admin/rooms/$this->room");
        self::assertSame([$this->area], array_column($page['areas'], 'id'));
        $this->send('PUT', "/api/admin/rooms/$this->room", [...$page['details'], 'areaId' => $elsewhere]);
        self::assertSame($this->area, $this->getJson("/api/admin/rooms/$this->room")['area']['id']);

        self::assertSame(201, $this->send('POST', "/api/admin/areas/$this->area/rooms", [...$page['details'], 'name' => '', 'tracksKeys' => true, 'areaId' => $this->area]));
        $id = $this->responseJson()['id'];
        self::assertSame("Ressource $id", $this->getJson("/api/admin/rooms/$id")['details']['name']);
    }

    public function testDeletingARoomThenItsArea(): void
    {
        $booking = $this->insert('entry', ['room_id' => $this->room, 'start_time' => 1_800_000_000, 'end_time' => 1_800_003_600, 'name' => 'Réunion', 'type' => 'A', 'beneficiaire_ext' => '', 'overload_desc' => '']);
        $this->insert('participants', ['idresa' => $booking, 'beneficiaire' => 'PAUL', 'beneficiaire_ext' => '', 'cree_par' => 'PAUL']);
        $this->setting('default_room', (string) $this->room);
        $this->login('CHEF');
        self::assertSame(409, $this->send('DELETE', "/api/admin/areas/$this->area"));
        self::assertSame(['Réunion'], array_column($this->getJson("/api/admin/rooms/$this->room/deletion")['bookings'], 'title'));

        self::assertSame(204, $this->send('DELETE', "/api/admin/rooms/$this->room"));
        self::assertSame([0, 0, 0], [$this->countRows('entry'), $this->countRows('participants'), $this->countRows('j_user_room')]);
        self::assertFalse($this->connection->fetchOne("SELECT VALUE FROM grr_setting WHERE NAME = 'default_room'"));
        self::assertSame(204, $this->send('DELETE', "/api/admin/areas/$this->area"));
        $this->getJson("/api/admin/areas/$this->area", 404);
    }

    public function testPictures(): void
    {
        $this->login('PAUL');
        $first = $this->sendPicture();
        $second = $this->sendPicture();
        self::assertSame([$first, $second], $this->getJson("/api/admin/rooms/$this->room")['pictures']);

        $this->send('PUT', "/api/admin/rooms/$this->room/pictures", ['main' => $second, 'removed' => [$first, '../../.env']]);
        self::assertSame([$second], $this->getJson("/api/admin/rooms/$this->room")['pictures']);
        $this->send('PUT', "/api/admin/rooms/$this->room/pictures", ['main' => '', 'removed' => [$second]]);

        $this->client->request('POST', "/api/admin/rooms/$this->room/pictures", files: ['file' => new UploadedFile(__FILE__, 'photo.png', test: true)]);
        self::assertResponseStatusCodeSame(422);
    }

    public function testSites(): void
    {
        $this->login('CHEF');
        $this->getJson('/api/admin/sites', 403);
        self::assertSame(204, $this->send('PUT', '/api/admin/sites/module', ['isEnabled' => true]));
        $default = array_values($this->getJson('/api/admin/sites'))[0];
        $tree = $this->getJson('/api/admin/resources');
        self::assertSame($default['id'], $tree['siteId']);
        self::assertContains('Domaine', array_column($tree['areas'], 'name'));

        $site = [...$default, 'code' => 'nîm', 'name' => 'Nîmes', 'city' => 'Nîmes', 'postalCode' => '30000'];
        self::assertSame(201, $this->send('POST', '/api/admin/sites', $site));
        $id = $this->responseJson()['id'];
        self::assertSame(['NÎM', 'NÎMES'], [$this->getJson("/api/admin/sites/$id")['code'], $this->getJson("/api/admin/sites/$id")['city']]);
        self::assertSame(422, $this->send('POST', '/api/admin/sites', [...$site, 'name' => '']));

        self::assertNull($this->getJson('/api/admin/resources')['siteId']);
        $this->clearEntities();
        self::assertSame($default['id'], $this->getJson("/api/admin/resources?area=$this->area")['siteId']);
        self::assertSame(422, $this->send('POST', '/api/admin/areas', $this->getJson('/api/admin/areas/new')['details']));
        self::assertSame(201, $this->send('POST', '/api/admin/areas', [...$this->getJson('/api/admin/areas/new')['details'], 'siteId' => $id]));
        self::assertSame(204, $this->send('DELETE', "/api/admin/sites/$id"));
        self::assertCount(1, $this->getJson('/api/admin/sites'));
    }

    /** @param array<string, mixed> $body */
    private function send(string $method, string $url, array $body = []): int
    {
        $this->client->jsonRequest($method, $url, $body);

        return $this->client->getResponse()->getStatusCode();
    }

    private function sendPicture(): string
    {
        $path = sys_get_temp_dir().'/photo.png';
        imagepng(imagecreatetruecolor(2, 2), $path);
        $this->client->request('POST', "/api/admin/rooms/$this->room/pictures", files: ['file' => new UploadedFile($path, 'photo.png', test: true)]);
        self::assertResponseStatusCodeSame(201);
        usleep(2000);

        return $this->responseJson()['name'];
    }

    private function countRows(string $table): int
    {
        return (int) $this->connection->fetchOne("SELECT COUNT(*) FROM grr_$table");
    }
}
