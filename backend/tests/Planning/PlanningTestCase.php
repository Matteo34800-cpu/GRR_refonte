<?php

declare(strict_types=1);

namespace App\Tests\Planning;

use App\Tests\Support\DatabaseTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;

/** Domaine ouvert de 8 h à 12 h, par tranches d'une heure. Nous sommes le mercredi 10 mars 2027 à 9 h 30. */
abstract class PlanningTestCase extends DatabaseTestCase
{
    use ClockSensitiveTrait;

    protected const TODAY = '2027-03-10';

    protected int $area;
    protected int $room;

    protected function setUp(): void
    {
        self::mockTime(new \DateTimeImmutable('2027-03-10 09:30', new \DateTimeZone('Europe/Paris')));
        parent::setUp();
        $this->connection->executeStatement('DELETE FROM grr_type_area');
        $this->insert('type_area', ['type_name' => 'Cours', 'type_letter' => 'A', 'couleurhexa' => '#ff0000']);
        $this->setting('begin_bookings', (string) $this->time('2027-01-01 00:00'));
        $this->setting('end_bookings', (string) $this->time('2027-12-31 23:59'));
        foreach (['horaires', 'beneficiaire', 'type', 'short_description', 'full_description', 'participants'] as $field) {
            $this->setting("display_{$field}_us", '1');
        }
        $this->area = $this->createArea();
        $this->room = $this->createRoom($this->area);
        $this->createUser('ALICE');
        $this->createUser('BOB', ['prenom' => 'Bob', 'nom' => 'Martin']);
        $this->login('ALICE');
    }

    /** @param array<string, scalar> $values */
    protected function book(string $start, string $end, array $values = []): int
    {
        return $this->insertBooking($this->time(self::TODAY.' '.$start), $this->time(self::TODAY.' '.$end), $values);
    }

    /** @param array<string, scalar> $values */
    protected function insertBooking(int $start, int $end, array $values = []): int
    {
        return $this->insert('entry', ['room_id' => $this->room, 'start_time' => $start, 'end_time' => $end, 'name' => 'Titre', 'type' => 'A', 'create_by' => 'BOB', 'beneficiaire' => 'BOB', ...$values]);
    }

    protected function time(string $time): int
    {
        return (new \DateTimeImmutable($time, new \DateTimeZone('Europe/Paris')))->getTimestamp();
    }
}
