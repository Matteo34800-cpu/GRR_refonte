<?php

declare(strict_types=1);

namespace App\Tests\Administration;

use App\Calendar\Calendars;
use App\Calendar\FrenchHolidays;
use App\Tests\Support\DatabaseTestCase;
use App\Tests\Support\SentMails;
use Symfony\Component\Mailer\Transport\TransportInterface;

final class CalendarTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->createUser('CHEF', ['statut' => 'administrateur', 'email' => 'chef@example.org']);
        $this->setting('begin_bookings', (string) self::time('2026-03-10'));
        $this->setting('end_bookings', (string) (self::time('2028-06-30') + 86399));
        $this->login('CHEF');
    }

    public function testKnowsTheFrenchHolidays(): void
    {
        self::assertSame(
            ['2027-01-01', '2027-03-29', '2027-05-01', '2027-05-06', '2027-05-08', '2027-05-17', '2027-07-14', '2027-08-15', '2027-11-01', '2027-11-11', '2027-12-25'],
            FrenchHolidays::of(2027),
        );
        // L'Ascension tombe le 1er mai
        self::assertCount(10, FrenchHolidays::of(2008));
    }

    public function testChecksDaysYearByYear(): void
    {
        $url = '/api/admin/calendars/school-holidays';
        self::assertSame(204, $this->put($url, ['year' => 2027, 'days' => ['2027-04-05', '2027-04-06', '2026-04-06', 'n’importe quoi']]));
        self::assertSame(204, $this->put($url, ['year' => 2026, 'days' => ['2026-01-01', '2026-07-08']]));
        self::assertSame(422, $this->put($url, ['year' => 2031, 'days' => []]));

        $calendar = $this->getJson("$url?year=2027");
        self::assertSame([['2027-04-05', '2027-04-06'], '2027-01-01', '2027-12-31', [2026, 2027, 2028]], [$calendar['days'], $calendar['firstDay'], $calendar['lastDay'], $calendar['years']]);
        $calendar = $this->getJson("$url?year=2020");
        self::assertSame([2026, ['2026-07-08'], '2026-03-10'], [$calendar['year'], $calendar['days'], $calendar['firstDay']]);
        self::assertNull($calendar['schoolHolidays']);

        $this->put($url, ['year' => 2027, 'days' => ['2027-04-06']]);
        self::assertSame(['2027-04-06'], $this->getJson("$url?year=2027")['days']);
        $this->setting('show_holidays', '1');
        self::assertSame(['2027-04-06'], $this->getJson('/api/admin/calendars/closed?year=2027')['schoolHolidays']);
    }

    public function testClosingADayDeletesItsBookings(): void
    {
        $this->setting('grr_mail_method', 'smtp');
        $this->setting('webmaster_email', 'grr@example.org');
        $this->setting('automatic_mail', '1');
        $room = $this->createRoom($this->createArea());
        $evening = $this->booking($room, '2027-02-01 20:00', '2027-02-01 22:00');
        $overnight = $this->booking($room, '2027-02-01 23:00', '2027-02-03 08:00');
        $next = $this->booking($room, '2027-02-04 00:00', '2027-02-04 08:00');

        self::assertSame(204, $this->put('/api/admin/calendars/closed', ['year' => 2027, 'days' => ['2027-02-01', '2027-02-03']]));

        $deleted = $this->connection->fetchFirstColumn('SELECT id FROM grr_entry WHERE supprimer = 1 ORDER BY id');
        self::assertEquals([$evening, $overnight], $deleted);
        /** @var SentMails $mails */
        $mails = self::getContainer()->get(TransportInterface::class);
        self::assertSame([], $mails->recipients());

        // Une journée déjà fermée n'est pas traitée de nouveau
        $kept = $this->booking($room, '2027-02-01 08:00', '2027-02-01 09:00');
        $this->put('/api/admin/calendars/closed', ['year' => 2027, 'days' => ['2027-02-01']]);
        self::assertEquals([$next, $kept], $this->connection->fetchFirstColumn('SELECT id FROM grr_entry WHERE supprimer = 0 ORDER BY id'));
    }

    public function testNumbersTheDaysOfTheCycle(): void
    {
        $this->getJson('/api/admin/cycle-days', 403);
        $this->setting('jours_cycles_actif', '1');
        $settings = '/api/admin/settings/admin_calend_jour_cycle1';
        self::assertSame(422, $this->put($settings, ['nombre_jours_Jours_Cycles' => 2, 'jour_debut_Jours_Cycles' => 3]));
        self::assertSame(200, $this->put($settings, ['nombre_jours_Jours_Cycles' => 3, 'jour_debut_Jours_Cycles' => 2]));

        self::assertSame(204, $this->put('/api/admin/cycle-days', ['days' => ['2027-01-07', '2027-01-04', '2027-01-05', '2031-01-01']]));
        self::assertEquals(['2027-01-04' => '2', '2027-01-05' => '3', '2027-01-07' => '1'], $this->getJson('/api/admin/cycle-days')['days']);

        foreach (['4' => 422, '0' => 422, '1er jour' => 422, 'Examen blanc' => 204] as $name => $status) {
            self::assertSame($status, $this->put('/api/admin/cycle-days/2027-01-06', ['name' => (string) $name]), (string) $name);
        }
        self::assertSame(204, $this->put('/api/admin/cycle-days/2027-01-05', ['name' => null]));
        self::assertSame(422, $this->put('/api/admin/cycle-days/2031-01-05', ['name' => null]));
        self::assertEquals(['2027-01-04' => '2', '2027-01-06' => 'Examen blanc', '2027-01-07' => '1'], $this->getJson('/api/admin/cycle-days')['days']);
        self::assertSame('Examen blanc', self::getContainer()->get(Calendars::class)->cycleDay(new \DateTimeImmutable('2027-01-06', new \DateTimeZone('Europe/Paris'))));
    }

    /** @param array<string, mixed> $body */
    private function put(string $url, array $body): int
    {
        $this->client->jsonRequest('PUT', $url, $body);

        return $this->client->getResponse()->getStatusCode();
    }

    private function booking(int $room, string $start, string $end): int
    {
        return $this->insert('entry', ['room_id' => $room, 'start_time' => self::time($start), 'end_time' => self::time($end), 'name' => 'Cours', 'beneficiaire' => 'CHEF', 'create_by' => 'CHEF', 'type' => 'A']);
    }

    private static function time(string $time): int
    {
        return (new \DateTimeImmutable($time, new \DateTimeZone('Europe/Paris')))->getTimestamp();
    }
}
