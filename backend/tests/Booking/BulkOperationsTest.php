<?php

declare(strict_types=1);

namespace App\Tests\Booking;

use App\Tests\Support\DatabaseTestCase;

final class BulkOperationsTest extends DatabaseTestCase
{
    private const BOOK = '/api/admin/bulk-booking';
    private const DELETE = '/api/admin/bulk-deletion';

    private int $area;
    private int $room;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createUser('GESTION');
        $this->createUser('ALICE');
        $this->area = $this->createArea(['area_name' => 'Salles']);
        $this->room = $this->createRoom($this->area, ['room_name' => 'Mercure']);
        $this->insert('j_useradmin_area', ['login' => 'GESTION', 'id_area' => $this->area]);
        $this->insert('type_area', ['type_name' => 'Cours', 'type_letter' => 'Z', 'order_display' => 1, 'couleurhexa' => '#ffffff', 'couleurtexte' => '#000000', 'couleuricone' => '#000000']);
        $this->setting('begin_bookings', (string) self::time('2027-01-01'));
        $this->setting('end_bookings', (string) self::time('2027-12-31'));
        $this->login('GESTION');
    }

    public function testOffersOnlyAdministeredAreas(): void
    {
        $this->createArea(['area_name' => 'Ailleurs']);
        $choices = $this->getJson(self::BOOK);
        self::assertSame(['Salles'], array_column($choices['areas'], 'name'));
        self::assertSame(['08:00', [['id' => $this->room, 'name' => 'Mercure']]], [$choices['areas'][0]['openingTime'], $choices['areas'][0]['rooms']]);
        self::assertSame([['id' => $this->area, 'name' => 'Salles']], $this->getJson(self::DELETE));

        $this->login('ALICE');
        $this->getJson(self::BOOK, 403);
        $this->getJson(self::DELETE, 403);
    }

    public function testBooksSeveralDaysAndClearsThePlace(): void
    {
        $conflict = $this->booking('2027-03-01 09:30', '2027-03-01 10:30');
        $kept = $this->booking('2027-03-01 11:00', '2027-03-01 12:00');
        $between = $this->booking('2027-03-02 09:00', '2027-03-02 10:00');

        self::assertSame(200, $this->post(self::BOOK, $this->operation()));

        self::assertSame(['created' => 2, 'deleted' => 1], $this->responseJson());
        self::assertEquals([$kept, $between], $this->connection->fetchFirstColumn("SELECT id FROM grr_entry WHERE supprimer = 0 AND name = '' ORDER BY id"));
        self::assertEquals(1, $this->connection->fetchOne('SELECT supprimer FROM grr_entry WHERE id = ?', [$conflict]));
        self::assertEquals([
            [self::time('2027-03-01 09:00'), self::time('2027-03-01 11:00'), 'ALICE', 'GESTION', 'Z'],
            [self::time('2027-03-03 09:00'), self::time('2027-03-03 11:00'), 'ALICE', 'GESTION', 'Z'],
        ], $this->connection->fetchAllNumeric("SELECT start_time, end_time, beneficiaire, create_by, type FROM grr_entry WHERE name = 'Travaux' ORDER BY start_time"));

        self::assertSame(200, $this->post(self::BOOK, ['isDeletion' => true] + $this->operation()));
        self::assertSame(['created' => 0, 'deleted' => 2], $this->responseJson());
    }

    public function testRefusesAnIncompleteOperation(): void
    {
        $other = $this->createRoom($this->createArea());
        foreach ([['rooms' => [$other]], ['days' => ['2028-01-01']], ['endTime' => '09:00'], ['title' => ''], ['title' => str_repeat('a', 81)], ['type' => '?'], ['beneficiary' => 'PERSONNE']] as $change) {
            self::assertSame(422, $this->post(self::BOOK, $change + $this->operation()), (string) json_encode($change));
        }
    }

    public function testBooksNamedPeriodsAndWholeDays(): void
    {
        $periodArea = $this->createArea(['enable_periods' => 'y']);
        foreach (['M1', 'M2', 'S1'] as $number => $name) {
            $this->insert('area_periodes', ['id_area' => $periodArea, 'num_periode' => $number, 'nom_periode' => $name]);
        }
        $this->insert('j_useradmin_area', ['login' => 'GESTION', 'id_area' => $periodArea]);
        $periodRoom = $this->createRoom($periodArea);
        $bounds = fn (int $room): array => array_map(
            static fn (mixed $time): string => (new \DateTimeImmutable('@'.$time))->setTimezone(new \DateTimeZone('Europe/Paris'))->format('H:i'),
            $this->connection->fetchNumeric('SELECT start_time, end_time FROM grr_entry WHERE room_id = ? AND supprimer = 0', [$room]) ?: [],
        );

        self::assertSame(422, $this->post(self::BOOK, ['rooms' => [$periodRoom], 'firstPeriod' => 1, 'lastPeriod' => 3] + $this->operation()));
        self::assertSame(200, $this->post(self::BOOK, ['rooms' => [$periodRoom], 'firstPeriod' => 1, 'lastPeriod' => 2, 'days' => ['2027-03-01']] + $this->operation()));
        self::assertSame(['12:01', '12:03'], $bounds($periodRoom));

        self::assertSame(200, $this->post(self::BOOK, ['rooms' => [$periodRoom, $this->room], 'days' => ['2027-03-01']] + $this->operation()));
        self::assertSame([['12:00', '12:03'], ['08:00', '12:00']], [$bounds($periodRoom), $bounds($this->room)]);
    }

    public function testDeletesForGoodThePeriod(): void
    {
        $series = $this->insert('repeat', ['room_id' => $this->room, 'type' => 'Z', 'name' => '']);
        $other = $this->insert('repeat', ['room_id' => $this->room, 'type' => 'Z', 'name' => '']);
        $this->booking('2027-03-01 09:00', '2027-03-01 10:00', ['repeat_id' => $series]);
        $this->booking('2027-03-31 22:00', '2027-03-31 23:59', ['repeat_id' => $other, 'supprimer' => 1]);
        $after = $this->booking('2027-04-02 09:00', '2027-04-02 10:00', ['repeat_id' => $other]);
        $period = ['firstDay' => '2027-03-01', 'lastDay' => '2027-03-31', 'areas' => [$this->area]];

        foreach ([['areas' => []], ['firstDay' => '', 'lastDay' => ''], ['firstDay' => '2027-05-01']] as $change) {
            self::assertSame(422, $this->post(self::DELETE, $change + $period));
        }
        self::assertSame(200, $this->post(self::DELETE.'/preview', $period));
        self::assertSame([['areaId' => $this->area, 'count' => 2]], $this->responseJson());
        self::assertSame(200, $this->post(self::DELETE, $period));
        self::assertSame(['deleted' => 2], $this->responseJson());
        self::assertEquals([$after], $this->connection->fetchFirstColumn('SELECT id FROM grr_entry'));
        self::assertEquals([$other], $this->connection->fetchFirstColumn('SELECT id FROM grr_repeat'));

        $this->post(self::DELETE, ['lastDay' => '', 'firstDay' => '2027-04-02'] + $period);
        self::assertSame(['deleted' => 1], $this->responseJson());
    }

    /** @return array<string, mixed> */
    private function operation(): array
    {
        return [
            'rooms' => [$this->room], 'days' => ['2027-03-03', '2027-03-01'], 'startTime' => '09:00', 'endTime' => '11:00',
            'title' => 'Travaux', 'description' => '', 'type' => 'Z', 'beneficiary' => 'ALICE',
        ];
    }

    /** @param array<string, mixed> $body */
    private function post(string $url, array $body): int
    {
        $this->client->jsonRequest('POST', $url, $body);

        return $this->client->getResponse()->getStatusCode();
    }

    /** @param array<string, scalar> $values */
    private function booking(string $start, string $end, array $values = []): int
    {
        return $this->insert('entry', ['room_id' => $this->room, 'start_time' => self::time($start), 'end_time' => self::time($end), 'name' => '', 'beneficiaire' => 'ALICE', 'create_by' => 'ALICE', 'type' => 'Z', ...$values]);
    }

    private static function time(string $time): int
    {
        return (new \DateTimeImmutable($time, new \DateTimeZone('Europe/Paris')))->getTimestamp();
    }
}
