<?php

declare(strict_types=1);

namespace App\Tests\Booking;

use App\Tests\Support\DatabaseTestCase;

final class TypeAndFieldAdministrationTest extends DatabaseTestCase
{
    private const TYPE = ['name' => 'Conseil', 'letter' => 'ZY', 'position' => 4, 'minimumLevel' => 3, 'backgroundColor' => '#112233', 'textColor' => 'x', 'iconColor' => '#000000'];
    private const FIELD = ['name' => 'Matériel', 'type' => 'list', 'choices' => 'Micro|&Écran', 'isConfidential' => true, 'isShownInPlanning' => true];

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
    }

    public function testTypes(): void
    {
        $this->login('ALICE');
        $this->getJson('/api/admin/booking-types', 403);

        $this->login('CHEF');
        self::assertSame(201, $this->send('POST', '/api/admin/booking-types', self::TYPE));
        $id = $this->responseJson()['id'];
        self::assertSame(409, $this->send('POST', '/api/admin/booking-types', self::TYPE));
        self::assertSame(422, $this->send('POST', '/api/admin/booking-types', [...self::TYPE, 'letter' => 'a']));

        $booking = $this->book('ZY');
        self::assertSame(409, $this->send('DELETE', "/api/admin/booking-types/$id"));
        self::assertSame(204, $this->send('PUT', "/api/admin/booking-types/$id", [...self::TYPE, 'letter' => 'ZX']));
        self::assertSame('ZX', $this->typeOf($booking));

        $other = $this->connection->fetchAssociative("SELECT id, type_letter FROM grr_type_area WHERE id <> $id");
        self::assertIsArray($other);
        self::assertSame(422, $this->send('POST', "/api/admin/booking-types/$id/merge", ['into' => $id]));
        self::assertSame(204, $this->send('POST', "/api/admin/booking-types/$id/merge", ['into' => (int) $other['id']]));
        self::assertSame($other['type_letter'], $this->typeOf($booking));

        $this->book('QQ');
        $list = $this->getJson('/api/admin/booking-types');
        self::assertSame(['QQ'], $list['missingLetters']);
        self::assertNotContains($id, array_column($list['types'], 'id'));
    }

    public function testNeededTypesAreKept(): void
    {
        $this->connection->executeStatement('DELETE FROM grr_type_area');
        $first = $this->insert('type_area', ['type_name' => 'A', 'type_letter' => 'A', 'couleurhexa' => '']);
        $this->login('CHEF');
        self::assertSame('admin_msg_type_suppr_dernier', $this->getJson('/api/admin/booking-types')['types'][0]['whyKept']);
        $this->insert('type_area', ['type_name' => 'B', 'type_letter' => 'B', 'couleurhexa' => '']);
        $this->setting('demande_resa_type', (string) $first);
        self::assertSame(409, $this->send('DELETE', "/api/admin/booking-types/$first"));
    }

    public function testTypesOfAnArea(): void
    {
        $this->login('ALICE');
        $url = "/api/admin/areas/$this->area/booking-types";
        $page = $this->getJson($url);
        [$kept, $dropped] = $page['used'];
        self::assertNull($page['default']);
        self::assertSame(422, $this->send('PUT', $url, ['used' => []]));
        self::assertSame(422, $this->send('PUT', $url, ['used' => [$kept], 'default' => $dropped]));
        self::assertSame(204, $this->send('PUT', $url, ['used' => [$kept], 'default' => $kept]));
        self::assertSame([[$kept], $kept], [$this->getJson($url)['used'], $this->getJson($url)['default']]);
    }

    public function testCustomFields(): void
    {
        $elsewhere = $this->createArea();
        $this->login('ALICE');
        self::assertSame(403, $this->send('POST', '/api/admin/custom-fields', [...self::FIELD, 'areaId' => $elsewhere]));
        self::assertSame(201, $this->send('POST', '/api/admin/custom-fields', [...self::FIELD, 'areaId' => $this->area]));
        $areas = array_values($this->getJson('/api/admin/custom-fields'));
        self::assertCount(1, $areas);
        $field = $areas[0]['fields'][0];
        self::assertSame(['Matériel', 'Micro|&Écran', false], [$field['name'], $field['choices'], $field['isShownInPlanning']]);

        self::assertSame(204, $this->send('PUT', "/api/admin/custom-fields/{$field['id']}", [...$field, 'type' => 'text']));
        $booking = $this->book('A', "@{$field['id']}@Micro%7C2@/{$field['id']}@@999@x@/999@");
        self::assertSame(204, $this->send('DELETE', "/api/admin/custom-fields/{$field['id']}"));
        self::assertSame('@999@x@/999@', $this->connection->fetchOne("SELECT overload_desc FROM grr_entry WHERE id = $booking"));
    }

    public function testTwoFieldsOfAnAreaCannotShareAName(): void
    {
        $this->insert('overload', ['id_area' => $this->area, 'fieldname' => 'Matériel', 'fieldtype' => 'text', 'fieldlist' => '', 'mail_spec' => '']);
        $this->login('ALICE');
        self::assertSame(409, $this->send('POST', '/api/admin/custom-fields', [...self::FIELD, 'areaId' => $this->area]));
    }

    /** @param array<string, mixed> $body */
    private function send(string $method, string $url, array $body = []): int
    {
        $this->client->jsonRequest($method, $url, $body);

        return $this->client->getResponse()->getStatusCode();
    }

    private function book(string $type, string $customFields = ''): int
    {
        return $this->insert('entry', ['room_id' => $this->room, 'start_time' => 1, 'end_time' => 2, 'name' => 'Réunion', 'type' => $type, 'beneficiaire_ext' => '', 'overload_desc' => $customFields]);
    }

    private function typeOf(int $booking): string
    {
        return (string) $this->connection->fetchOne("SELECT type FROM grr_entry WHERE id = $booking");
    }
}
