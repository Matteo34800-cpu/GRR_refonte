<?php

declare(strict_types=1);

namespace App\Tests\Administration;

use App\Tests\Support\DatabaseTestCase;

final class LogsTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->createUser('CHEF', ['statut' => 'administrateur', 'nom' => 'Durand', 'prenom' => 'Zoé', 'email' => 'zoe@example.org']);
        $this->createUser('ALICE');
    }

    public function testDeletedBookingsStayInTheLog(): void
    {
        $room = $this->createRoom($this->createArea(['area_name' => 'Salles']), ['room_name' => 'Mercure', 'active_cle' => 'y', 'active_ressource_empruntee' => 'n']);
        $booking = ['room_id' => $room, 'start_time' => strtotime('2027-03-01 08:00 Europe/Paris'), 'end_time' => strtotime('2027-03-01 09:00 Europe/Paris'), 'create_by' => 'ALICE', 'beneficiaire' => 'ALICE', 'type' => 'A', 'statut_entry' => '-', 'courrier' => 1];
        $id = $this->insert('entry', ['name' => 'Réunion', 'supprimer' => 1] + $booking);
        $this->insert('entry', ['name' => 'Cours', 'start_time' => strtotime('2027-04-01 08:00 Europe/Paris'), 'end_time' => strtotime('2027-04-01 09:00 Europe/Paris')] + $booking);
        $mail = $this->insert('log_mail', ['date' => time(), 'de' => '', 'a' => '', 'sujet' => 'Confirmation', 'message' => '', 'template' => '', 'idresa' => $id, 'type' => 2, 'erreur' => '']);
        $this->login('CHEF');

        $log = array_values($this->getJson('/api/admin/booking-log'));
        self::assertSame(['Cours', 'Réunion'], array_column($log, 'title'));
        self::assertSame([$id, '2027-03-01 09:00:00', true], [$log[1]['id'], $log[1]['end'], $log[1]['isDeleted']]);
        $details = $this->getJson("/api/admin/booking-log/$id");
        self::assertSame(['Salles', 'Mercure', false, true, null], [$details['areaName'], $details['roomName'], $details['isKeyGiven'], $details['isMailReceived'], $details['borrowing']]);
        self::assertSame([['mailSent', $mail]], array_map(static fn (array $entry): array => [$entry['action'], $entry['mailId']], $details['entries']));
        $this->getJson('/api/admin/booking-log/999', 404);

        $this->login('ALICE');
        $this->getJson('/api/admin/booking-log', 403);
    }

    public function testSomeoneIsDisconnected(): void
    {
        $this->login('ALICE');
        $cookies = $this->client->getCookieJar()->all();
        $this->client->getCookieJar()->clear();
        $this->login('CHEF');

        $page = $this->getJson('/api/admin/connections');
        self::assertSame([['login' => 'ALICE', 'isLocal' => true], ['login' => 'CHEF', 'isLocal' => true]], array_map(static fn (array $person): array => ['login' => $person['login'], 'isLocal' => $person['isLocal']], $page['connected']));
        self::assertSame(['open', 'open'], array_column($page['sessions'], 'state'));
        self::assertNotNull($page['sessions'][0]['ip']);
        $this->client->jsonRequest('DELETE', '/api/admin/connections/ALICE');
        self::assertResponseStatusCodeSame(204);
        self::assertSame(['CHEF'], array_column($this->getJson('/api/admin/connections')['connected'], 'login'));
        $this->setting('ActiveModeDemo', '1');
        self::assertNull($this->getJson('/api/admin/connections')['sessions'][0]['ip']);

        $this->client->getCookieJar()->clear();
        array_map($this->client->getCookieJar()->set(...), $cookies);
        self::assertNull($this->getJson('/api/me')['user']);
    }
}
