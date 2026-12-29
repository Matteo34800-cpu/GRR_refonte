<?php

declare(strict_types=1);

namespace App\Tests\Booking;

use App\Tests\Planning\PlanningTestCase;

/** Alice a une réservation d'une heure à 10 h, prise dans une série. Il est 9 h 30. */
final class BookingMovingTest extends PlanningTestCase
{
    private int $mine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setting('fct_drag_drop', '1');
        $this->mine = $this->book('10:00', '11:00', ['beneficiaire' => 'ALICE', 'repeat_id' => 3, 'entry_type' => 1]);
    }

    public function testMovesToAnotherRoomAndTime(): void
    {
        $room = $this->createRoom($this->area);

        self::assertSame(204, $this->put('place', ['room' => $room, 'date' => '2027-03-11', 'time' => '08:00']));

        self::assertSame([$room, $this->time('2027-03-11 08:00'), $this->time('2027-03-11 09:00'), 2], $this->row());
        self::assertStringContainsString('Heure début: 10-03-2027 10:00:00 =&gt; 11-03-2027 08:00:00', (string) $this->connection->fetchOne('SELECT infoscomp FROM grr_log_resa'));
    }

    public function testKeepsTimeWhenOnlyTheDayIsKnown(): void
    {
        $this->put('place', ['date' => '2027-03-12']);

        self::assertSame([$this->room, $this->time('2027-03-12 10:00'), $this->time('2027-03-12 11:00'), 2], $this->row());
    }

    public function testStretchesEitherEdge(): void
    {
        self::assertSame(204, $this->put('edge', ['edge' => 'end', 'date' => self::TODAY, 'time' => '11:00']));
        self::assertSame($this->time(self::TODAY.' 12:00'), $this->row()[2], 'le créneau de fin est occupé jusqu’au bout');

        self::assertSame(204, $this->put('edge', ['edge' => 'start', 'date' => self::TODAY, 'time' => '11:00']));
        self::assertSame($this->time(self::TODAY.' 11:00'), $this->row()[1]);
        self::assertSame(422, $this->put('edge', ['edge' => 'start', 'date' => '2027-03-11', 'time' => '08:00']));
    }

    public function testRefusesWhatTheFormWouldRefuse(): void
    {
        $other = $this->book('11:00', '12:00');
        self::assertSame(409, $this->put('place', ['date' => self::TODAY, 'time' => '11:00']));
        self::assertSame(422, $this->put('place', ['date' => self::TODAY, 'time' => '08:00']), 'heure passée');
        self::assertSame(422, $this->put('place', ['date' => '2027-03-11', 'time' => '13:00']), 'domaine fermé');
        $elsewhere = $this->createRoom($this->createArea());
        self::assertSame(400, $this->put('place', ['room' => $elsewhere, 'date' => '2027-03-11']));
        self::assertSame(403, $this->put('place', ['date' => '2027-03-11'], $other));

        $this->setting('fct_drag_drop', '0');
        self::assertSame(403, $this->put('place', ['date' => '2027-03-11']));
    }

    public function testMovesBetweenPeriods(): void
    {
        $area = $this->createArea(['enable_periods' => 'y']);
        $room = $this->createRoom($area);
        foreach (['Matin', 'Midi', 'Soir'] as $number => $name) {
            $this->insert('area_periodes', ['id_area' => $area, 'num_periode' => $number, 'nom_periode' => $name]);
        }
        $id = $this->insertBooking($this->time('2027-03-11 12:00'), $this->time('2027-03-11 12:01'), ['room_id' => $room, 'beneficiaire' => 'ALICE']);

        $this->put('place', ['date' => '2027-03-11', 'period' => 1], $id);
        self::assertSame(204, $this->put('edge', ['edge' => 'end', 'date' => '2027-03-11', 'period' => 2], $id));

        self::assertSame([$room, $this->time('2027-03-11 12:01'), $this->time('2027-03-11 12:03'), 0], $this->row($id));
    }

    /** @param array<string, mixed> $payload */
    private function put(string $action, array $payload, ?int $id = null): int
    {
        $id ??= $this->mine;
        $this->client->jsonRequest('PUT', "/api/bookings/$id/$action", $payload);

        return $this->client->getResponse()->getStatusCode();
    }

    /** @return list<int> */
    private function row(?int $id = null): array
    {
        return array_map(intval(...), array_values((array) $this->connection->fetchAssociative('SELECT room_id, start_time, end_time, entry_type FROM grr_entry WHERE id = ?', [$id ?? $this->mine])));
    }
}
