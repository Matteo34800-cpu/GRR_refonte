<?php

declare(strict_types=1);

namespace App\Tests\Booking;

use App\Tests\Planning\PlanningTestCase;

/** Alice gère la ressource, où deux réservations de la série de Bob attendent sa décision. */
final class ModerationTest extends PlanningTestCase
{
    private int $series;
    private int $first;
    private int $second;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connection->update('grr_room', ['moderate' => 1], ['id' => $this->room]);
        $this->series = $this->insert('repeat', ['start_time' => $this->time('2027-03-11 10:00'), 'end_time' => $this->time('2027-03-11 11:00'), 'rep_type' => 1, 'end_date' => $this->time('2027-03-12 11:00')]);
        $this->first = $this->insertPending('2027-03-11');
        $this->second = $this->insertPending('2027-03-12');
        $this->insert('j_user_room', ['login' => 'ALICE', 'id_room' => $this->room]);
    }

    public function testListsWhatThePersonModerates(): void
    {
        $elsewhere = $this->createRoom($this->createArea());
        $this->insertBooking($this->time('2027-03-11 10:00'), $this->time('2027-03-11 11:00'), ['room_id' => $elsewhere, 'moderate' => 1]);

        self::assertSame([$this->first, $this->second], array_column($this->getJson('/api/moderation')['bookings'], 'id'));
        self::assertSame(2, $this->getJson('/api/me')['pendingModerations']);
        self::assertTrue($this->getJson("/api/bookings/{$this->first}")['can']['moderate']);

        $this->login('BOB');
        $this->client->request('GET', '/api/moderation');
        self::assertResponseStatusCodeSame(403);
        self::assertSame(0, $this->getJson('/api/me')['pendingModerations']);
        self::assertSame(403, $this->decide(['bookingIds' => [$this->first], 'isAccepted' => true]));
        self::assertSame(1, $this->state($this->first));
    }

    public function testAcceptsWithAReason(): void
    {
        self::assertSame(200, $this->decide(['bookingIds' => [$this->first], 'isAccepted' => true, 'reason' => 'Oui, <mais> tôt']));

        self::assertSame(['moderated' => 1], $this->responseJson());
        $sheet = $this->getJson("/api/bookings/{$this->first}");
        self::assertSame(['accepted', 'Oui, <mais> tôt'], [$sheet['moderation']['state'], $sheet['moderation']['reason']]);
        self::assertFalse($sheet['can']['moderate']);
        self::assertSame(1, $this->state($this->second));
        self::assertSame('Réservation validée', $this->connection->fetchOne('SELECT infoscomp FROM grr_log_resa WHERE idresa = ? AND action = 3', [$this->first]));

        $this->decide(['bookingIds' => [$this->first], 'isAccepted' => false]);
        self::assertSame(['moderated' => 0], $this->responseJson());
        self::assertSame(2, $this->state($this->first));
    }

    public function testRefusesTheRestOfTheSeries(): void
    {
        $accepted = $this->insertPending('2027-03-10', 2);

        $this->decide(['bookingIds' => [$this->second], 'isAccepted' => false, 'wholeSeries' => true, 'reason' => 'Travaux']);

        self::assertSame(['moderated' => 2], $this->responseJson());
        self::assertSame([$accepted], $this->connection->fetchFirstColumn('SELECT id FROM grr_entry WHERE supprimer = 0'));
        self::assertSame([['ALICE', 'Travaux', 3, 'BOB'], ['ALICE', 'Travaux', 3, 'BOB']], $this->connection->fetchAllNumeric('SELECT login_moderateur, motivation_moderation, moderate, create_by FROM grr_entry_moderate'));
    }

    public function testASeriesChangedByItsManagerStaysAccepted(): void
    {
        $this->setting('allow_gestionnaire_modify_del', '1');
        $this->setting('periodicite', '1');
        $this->decide(['bookingIds' => [$this->first], 'isAccepted' => true, 'wholeSeries' => true]);
        $form = $this->getJson("/api/booking-form?booking={$this->first}&series=1");

        $this->client->jsonRequest('PUT', "/api/bookings/{$this->first}", [...$form['values'], 'customFields' => [], 'end' => null, 'changesSeries' => true]);

        self::assertResponseIsSuccessful();
        foreach ($this->responseJson()['ids'] as $id) {
            self::assertSame('accepted', $this->getJson("/api/bookings/$id")['moderation']['state']);
            self::assertNotNull($this->getJson("/api/bookings/$id")['moderation']['moderator']);
        }
    }

    private function insertPending(string $day, int $state = 1): int
    {
        return $this->insertBooking($this->time("$day 10:00"), $this->time("$day 11:00"), ['moderate' => $state, 'repeat_id' => $this->series, 'entry_type' => 1]);
    }

    /** @param array<string, mixed> $decision */
    private function decide(array $decision): int
    {
        $this->client->jsonRequest('POST', '/api/moderation', $decision);

        return $this->client->getResponse()->getStatusCode();
    }

    private function state(int $id): int
    {
        return (int) $this->connection->fetchOne('SELECT moderate FROM grr_entry WHERE id = ?', [$id]);
    }
}
