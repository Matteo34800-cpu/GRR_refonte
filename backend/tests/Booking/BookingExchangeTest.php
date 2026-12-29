<?php

declare(strict_types=1);

namespace App\Tests\Booking;

use App\Tests\Planning\PlanningTestCase;

/** Alice a une réservation d'une heure à 10 h. Il est 9 h 30. */
final class BookingExchangeTest extends PlanningTestCase
{
    private int $mine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setting('fct_echange_resa', '1');
        $this->mine = $this->book('10:00', '11:00', ['beneficiaire' => 'ALICE']);
    }

    public function testExchangesPlacesAndKeepsDurations(): void
    {
        $room = $this->createRoom($this->area);
        $other = $this->insertBooking($this->time('2027-03-11 08:00'), $this->time('2027-03-11 10:00'), ['room_id' => $room, 'beneficiaire' => 'ALICE', 'repeat_id' => 3, 'entry_type' => 1]);

        self::assertSame([$other], $this->others());
        $preview = $this->getJson("/api/bookings/{$this->mine}/exchanges/$other");
        self::assertSame(['2027-03-11', '08:00', '09:00'], [$preview['booking']['after']['start']['date'], $preview['booking']['after']['start']['time'], $preview['booking']['after']['end']['time']]);
        self::assertSame(['10:00', '12:00'], [$preview['other']['after']['start']['time'], $preview['other']['after']['end']['time']]);

        self::assertSame(204, $this->exchange($other));
        self::assertSame([$room, $this->time('2027-03-11 08:00'), $this->time('2027-03-11 09:00'), 0], $this->place($this->mine));
        self::assertSame([$this->room, $this->time('2027-03-10 10:00'), $this->time('2027-03-10 12:00'), 2], $this->place($other));
        self::assertSame([$this->mine, $other], $this->connection->fetchFirstColumn('SELECT idresa FROM grr_log_resa WHERE action = 9'));
    }

    public function testOffersOnlyPossibleExchanges(): void
    {
        $alice = ['beneficiaire' => 'ALICE'];
        $day = fn (string $time): int => $this->time("2027-03-11 $time");
        $this->insertBooking($day('08:00'), $day('09:00'));
        $this->book('09:00', '10:00', $alice);
        $tooLong = $this->insertBooking($this->time('2027-03-12 08:00'), $this->time('2027-03-12 11:30'), $alice);
        $this->insertBooking($day('08:00'), $day('09:00'), [...$alice, 'supprimer' => 1]);
        $fits = $this->insertBooking($day('11:00'), $day('12:00'), $alice);
        self::assertSame([$fits], $this->others(), 'celle de Bob, celle qui a commencé et celle qui finirait après la fermeture sont écartées');

        $this->book('10:00', '11:00', ['room_id' => $this->createRoom($this->area)]);
        $this->book('11:00', '12:00');
        self::assertSame([$fits], $this->others());
        self::assertSame(422, $this->exchange($tooLong));

        $periods = $this->createRoom($this->createArea(['enable_periods' => 'y']));
        $this->insertBooking($day('12:00'), $day('12:01'), [...$alice, 'room_id' => $periods]);
        self::assertSame([$fits], $this->others());
    }

    public function testAModeratedRoomAsksForApproval(): void
    {
        $moderated = $this->createRoom($this->area, ['moderate' => 1]);
        $other = $this->insertBooking($this->time('2027-03-11 08:00'), $this->time('2027-03-11 09:00'), ['room_id' => $moderated, 'beneficiaire' => 'ALICE', 'moderate' => 2]);

        $this->exchange($other);

        self::assertSame([1, 0], array_map(fn (int $id): int => (int) $this->connection->fetchOne('SELECT moderate FROM grr_entry WHERE id = ?', [$id]), [$this->mine, $other]));
    }

    public function testExplainsRefusals(): void
    {
        $started = $this->book('09:00', '10:00', ['beneficiaire' => 'ALICE']);
        $this->createUser('CHEF', ['statut' => 'administrateur']);
        $this->login('CHEF');
        self::assertSame('swap_entry_passe', $this->refusal($started));

        $this->login('ALICE');
        self::assertSame('swap_entry_refus_modification', $this->refusal($this->book('11:00', '12:00')));
        $this->setting('fct_echange_resa', '0');
        self::assertSame('norights', $this->refusal($this->mine));
    }

    /** @return list<int> */
    private function others(): array
    {
        return array_column($this->getJson("/api/bookings/{$this->mine}/exchanges")['others'], 'id');
    }

    private function exchange(int $other): int
    {
        $this->client->jsonRequest('POST', "/api/bookings/{$this->mine}/exchanges/$other");

        return $this->client->getResponse()->getStatusCode();
    }

    private function refusal(int $id): string
    {
        $this->client->request('GET', "/api/bookings/$id/exchanges");

        return $this->responseJson()['error'];
    }

    /** @return list<int> */
    private function place(int $id): array
    {
        return array_map(intval(...), array_values((array) $this->connection->fetchAssociative('SELECT room_id, start_time, end_time, entry_type FROM grr_entry WHERE id = ?', [$id])));
    }
}
