<?php

declare(strict_types=1);

namespace App\Tests\Booking;

use App\Tests\Planning\PlanningTestCase;

/** Alice gère la ressource, que Bob a réservée deux fois. */
final class LendingTest extends PlanningTestCase
{
    private int $first;
    private int $second;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connection->update('grr_room', ['active_ressource_empruntee' => 'y', 'active_cle' => 'y'], ['id' => $this->room]);
        $this->setting('show_courrier', '0');
        $this->first = $this->book('10:00', '11:00', ['courrier' => 1]);
        $this->second = $this->book('11:00', '12:00');
        $this->insert('j_user_room', ['login' => 'ALICE', 'id_room' => $this->room]);
    }

    public function testLendsForOneBookingAtATime(): void
    {
        self::assertSame(['returned', null], [$this->lending($this->first)['state'], $this->lending($this->first)['current']]);

        self::assertSame(200, $this->track($this->first, ['state' => 'borrowed', 'isKeyGiven' => true, 'isMailReceived' => false]));
        $lending = $this->lending($this->second);
        self::assertSame([null, $this->first, 'Bob Martin'], [$lending['state'], $lending['current']['bookingId'], $lending['current']['borrower']['name']]);
        self::assertSame([1, 1], array_values((array) $this->connection->fetchAssociative('SELECT clef, courrier FROM grr_entry WHERE id = ?', [$this->first])), 'le courrier n’est pas suivi');

        self::assertSame(200, $this->track($this->second, ['isKeyGiven' => true]));
        self::assertSame('borrowed', $this->lending($this->first)['state']);
        self::assertSame(200, $this->track($this->second, ['state' => 'borrowed']));
        self::assertNull($this->lending($this->first)['state']);
        self::assertSame('borrowed', $this->lending($this->second)['state']);
    }

    public function testRemindsOnlyReachablePeople(): void
    {
        self::assertSame(422, $this->track($this->first, ['state' => 'borrowedWithReminder']));

        $this->setting('automatic_mail', '1');
        $this->connection->update('grr_utilisateurs', ['email' => 'bob@example.org'], ['login' => 'BOB']);
        self::assertTrue($this->lending($this->first)['canRemind']);
        self::assertSame(200, $this->track($this->first, ['state' => 'borrowedWithReminder']));
        self::assertTrue($this->getJson("/api/bookings/{$this->first}")['isBorrowed']);
    }

    public function testIsReservedToManagers(): void
    {
        $pending = $this->book('08:00', '09:00', ['moderate' => 1]);
        self::assertNull($this->getJson("/api/bookings/$pending")['lending']);
        self::assertSame(422, $this->track($this->first, ['state' => 'autre']));

        $this->login('BOB');
        self::assertNull($this->getJson("/api/bookings/{$this->first}")['lending']);
        self::assertSame(403, $this->track($this->first, ['state' => 'borrowed']));
    }

    /** @return array<string, mixed> */
    private function lending(int $id): array
    {
        return $this->getJson("/api/bookings/$id")['lending'];
    }

    /** @param array<string, mixed> $payload */
    private function track(int $id, array $payload): int
    {
        $this->client->jsonRequest('PUT', "/api/bookings/$id/lending", $payload);

        return $this->client->getResponse()->getStatusCode();
    }
}
