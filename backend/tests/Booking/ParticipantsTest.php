<?php

declare(strict_types=1);

namespace App\Tests\Booking;

use App\Tests\Planning\PlanningTestCase;

/** Bob a ouvert sa réservation à deux participants. Alice est une simple utilisatrice. */
final class ParticipantsTest extends PlanningTestCase
{
    private int $booking;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connection->update('grr_room', ['active_participant' => 2, 'inscription_participant' => 2], ['id' => $this->room]);
        $this->booking = $this->book('10:00', '11:00', ['nbparticipantmax' => 2]);
    }

    public function testJoinsThenLeaves(): void
    {
        self::assertSame(['max' => 2, 'people' => [], 'includesViewer' => false], $this->sheet()['participants']);
        $this->send('PUT', 'participation');
        self::assertSame(204, $this->send('PUT', 'participation'), 'une seconde demande ne change rien');

        $participants = $this->sheet()['participants'];
        self::assertCount(1, $participants['people']);
        self::assertTrue($participants['includesViewer']);

        self::assertSame(204, $this->send('DELETE', 'participation'));
        self::assertSame([], $this->sheet()['participants']['people']);
        self::assertSame(['Participe', 'Ne participe plus'], $this->connection->fetchFirstColumn('SELECT infoscomp FROM grr_log_resa WHERE action = 4 ORDER BY idlogresa'));
    }

    public function testCannotJoinAFullBooking(): void
    {
        foreach (['BOB', 'ZOE'] as $login) {
            $this->insert('participants', ['idresa' => $this->booking, 'beneficiaire' => $login]);
        }

        self::assertSame(409, $this->send('PUT', 'participation'));
        self::assertCount(2, $this->sheet()['participants']['people']);
    }

    public function testParticipationIsLimited(): void
    {
        $started = $this->book('09:00', '10:00', ['nbparticipantmax' => 2]);
        self::assertSame(403, $this->send('PUT', 'participation', id: $started));
        $this->setting('allow_user_delete_after_begin', '1');
        self::assertSame(204, $this->send('PUT', 'participation', id: $started));

        $this->connection->update('grr_room', ['inscription_participant' => 0], ['id' => $this->room]);
        self::assertFalse($this->sheet()['can']['participate']);
        self::assertSame(403, $this->send('PUT', 'participation'));
        self::assertSame(403, $this->send('PUT', 'participation', id: $this->book('11:00', '12:00')));
    }

    public function testRegistersOthers(): void
    {
        self::assertSame(403, $this->send('PUT', 'participants', ['logins' => ['BOB']]));

        $this->connection->update('grr_room', ['qui_peut_reserver_pour' => '2'], ['id' => $this->room]);
        $this->insert('participants', ['idresa' => $this->booking, 'beneficiaire' => 'PARTI']);
        self::assertSame(['PARTI'], $this->getJson("/api/bookings/{$this->booking}/participants")['registered']);
        self::assertSame(204, $this->send('PUT', 'participants', ['logins' => ['BOB', 'ALICE']]));
        self::assertSame(['BOB', 'ALICE'], $this->getJson("/api/bookings/{$this->booking}/participants")['registered']);

        self::assertSame(422, $this->send('PUT', 'participants', ['logins' => ['BOB', 'ALICE', 'ADMINISTRATEUR']]));
        self::assertSame(400, $this->send('PUT', 'participants', ['logins' => ['INCONNU']]));
    }

    /** @return array<string, mixed> */
    private function sheet(): array
    {
        return $this->getJson("/api/bookings/{$this->booking}");
    }

    /** @param array<string, mixed> $payload */
    private function send(string $method, string $path, array $payload = [], ?int $id = null): int
    {
        $this->client->jsonRequest($method, \sprintf('/api/bookings/%d/%s', $id ?? $this->booking, $path), $payload);

        return $this->client->getResponse()->getStatusCode();
    }
}
