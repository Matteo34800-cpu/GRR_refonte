<?php

declare(strict_types=1);

namespace App\Tests\Booking;

use App\Tests\Planning\PlanningTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/** Alice agit. Nous sommes le mercredi 10 mars 2027 à 9 h 30. */
final class BookingSeriesTest extends PlanningTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->setting('periodicite', '1');
    }

    /**
     * @param array<string, mixed> $repetition
     * @param list<string>         $expected
     */
    #[DataProvider('repetitions')]
    public function testRepeats(array $repetition, array $expected, string $start = self::TODAY): void
    {
        foreach (['calendrier_feries' => '2027-03-29', 'calendrier_vacances' => '2027-03-12', 'calendar' => '2027-03-11'] as $calendar => $day) {
            $this->insert($calendar, ['DAY' => $this->time("$day 00:00")]);
        }
        foreach (['show_feries', 'periodicite_hors_feries', 'show_holidays', 'periodicite_hors_vacances'] as $setting) {
            $this->setting($setting, '1');
        }
        $this->insert('calendrier_jours_cycle', ['DAY' => $this->time('2027-03-15 00:00'), 'Jours' => '2']);
        $this->insert('calendrier_jours_cycle', ['DAY' => $this->time('2027-03-22 00:00'), 'Jours' => '2']);

        $this->create($repetition, ['start' => ['date' => $start, 'time' => '10:00']]);

        self::assertSame($expected, $this->days());
        self::assertCount(1, $this->connection->fetchFirstColumn('SELECT DISTINCT repeat_id FROM grr_entry WHERE entry_type = 1'));
    }

    /** @return iterable<string, array{0: array<string, mixed>, 1: list<string>, 2?: string}> */
    public static function repetitions(): iterable
    {
        yield 'chaque jour, sauf jour fermé' => [['rule' => 1, 'lastDay' => '2027-03-13'], ['03-10', '03-12', '03-13']];
        yield 'chaque jour, hors vacances' => [['rule' => 1, 'lastDay' => '2027-03-13', 'skipsSchoolHolidays' => true], ['03-10', '03-13']];
        yield 'mercredi et dimanche, une semaine sur deux' => [
            ['rule' => 2, 'lastDay' => '2027-04-08', 'weeksInterval' => 2, 'weekdays' => [3, 0]], ['03-10', '03-14', '03-24', '03-28', '04-07'],
        ];
        yield 'chaque lundi, hors jours fériés' => [
            ['rule' => 2, 'lastDay' => '2027-04-05', 'weekdays' => [1], 'skipsPublicHolidays' => true], ['03-15', '03-22', '04-05'], '2027-03-15',
        ];
        yield 'le 31 de chaque mois' => [['rule' => 3, 'lastDay' => '2027-08-31'], ['03-31', '05-31', '07-31', '08-31'], '2027-03-31'];
        yield 'chaque année' => [['rule' => 4, 'lastDay' => '2029-01-01'], ['03-10']];
        yield 'le deuxième mercredi' => [['rule' => 5, 'lastDay' => '2027-05-31'], ['03-10', '04-14', '05-12']];
        yield 'le cinquième mercredi, ou le dernier' => [['rule' => 5, 'lastDay' => '2027-06-30'], ['03-31', '04-28', '05-26', '06-30'], '2027-03-31'];
        yield 'jour de cycle' => [['rule' => 6, 'cycleDay' => 2, 'lastDay' => '2027-03-31'], ['03-15', '03-22']];
        yield 'premier lundi' => [['rule' => 7, 'rank' => 0, 'weekday' => 1, 'lastDay' => '2027-06-30'], ['03-10', '04-05', '05-03', '06-07']];
        yield 'dernier dimanche' => [['rule' => 7, 'rank' => 5, 'weekday' => 0, 'lastDay' => '2027-05-31'], ['03-10', '04-25', '05-30']];
    }

    /**
     * @param array<string, mixed>  $repetition
     * @param array<string, mixed>  $input
     * @param array<string, scalar> $area
     */
    #[DataProvider('refusals')]
    public function testRefuses(string $error, array $repetition, array $input = [], array $area = [], int $status = 422): void
    {
        $this->connection->update('grr_area', ['ip_adr' => '', ...$area], ['id' => $this->area]);

        self::assertSame($error, $this->create($repetition, $input, $status)['error']);
        self::assertSame([], $this->days());
    }

    /** @return iterable<string, array<int|string, mixed>> */
    public static function refusals(): iterable
    {
        $daily = ['rule' => 1, 'lastDay' => '2027-03-20'];
        yield 'sans jour de semaine' => ['choose_a_day', ['rule' => 2, 'lastDay' => '2027-03-20']];
        yield 'règle inconnue' => ['invalid_parameters', ['rule' => 9, 'lastDay' => '2027-03-20'], 'status' => 400];
        yield 'finit avant de commencer' => ['all_entries_in_conflict', ['rule' => 1, 'lastDay' => '2027-03-01']];
        yield 'se chevauche' => ['error_chevauchement', $daily, ['duration' => ['count' => 25, 'unit' => 'hours']]];
        yield 'trop étendue' => ['error_duree_max_periodicite', $daily, 'area' => ['duree_max_periodicite' => 5]];
        yield 'domaine sans série' => ['error_duree_max_periodicite', $daily, 'area' => ['duree_max_periodicite' => 0]];
        yield 'commence dans le passé' => ['booking_in_past', $daily, ['start' => ['date' => '2027-03-09', 'time' => '10:00']]];
    }

    public function testQuotaCountsEveryOccurrence(): void
    {
        $this->connection->update('grr_room', ['max_booking' => 3], ['id' => $this->room]);

        self::assertSame('accessdeniedtoomanybooking', $this->create(['rule' => 1, 'lastDay' => '2027-03-13'], [], 403)['error']);
        $this->create(['rule' => 1, 'lastDay' => '2027-03-12']);
    }

    public function testSkipsOrReplacesConflicts(): void
    {
        $this->insert('j_useradmin_area', ['login' => 'ALICE', 'id_area' => $this->area]);
        $other = $this->insertBooking($this->time('2027-03-11 10:00'), $this->time('2027-03-11 11:00'));
        $daily = ['rule' => 1, 'lastDay' => '2027-03-12'];

        self::assertSame([$other], array_column($this->create($daily, [], 409)['details']['conflicts'], 'id'));
        $this->create($daily, ['conflicts' => 'skip']);
        self::assertSame(['03-10', '03-11', '03-12'], $this->days());
        self::assertSame(0, (int) $this->connection->fetchOne('SELECT supprimer FROM grr_entry WHERE id = ?', [$other]));

        $this->create($daily, ['conflicts' => 'delete']);
        self::assertSame(1, (int) $this->connection->fetchOne('SELECT supprimer FROM grr_entry WHERE id = ?', [$other]));
        self::assertSame(['03-10', '03-11', '03-12'], $this->days());
    }

    public function testChangesTheUpcomingPartOfASeries(): void
    {
        $series = $this->insert('repeat', ['start_time' => $this->time('2027-03-09 10:00'), 'end_time' => $this->time('2027-03-09 11:00'), 'rep_type' => 1, 'end_date' => $this->time('2027-03-12 11:00')]);
        foreach (['2027-03-09', '2027-03-10', '2027-03-11', '2027-03-12'] as $day) {
            $last = $this->insertBooking($this->time("$day 10:00"), $this->time("$day 11:00"), ['repeat_id' => $series, 'entry_type' => 1, 'beneficiaire' => 'ALICE']);
        }

        $form = $this->getJson("/api/booking-form?booking=$last&series=1");
        self::assertSame(['changeSeries', $last, '2027-03-10'], [$form['mode'], $form['id'], $form['values']['start']['date']]);
        self::assertSame([1, '2027-03-12'], [$form['values']['repetition']['rule'], $form['values']['repetition']['lastDay']]);

        $this->client->jsonRequest('PUT', "/api/bookings/$last", [
            ...$form['values'], 'customFields' => [], 'end' => null, 'changesSeries' => true,
            'repetition' => [...$form['values']['repetition'], 'lastDay' => '2027-03-11'],
        ]);

        self::assertResponseIsSuccessful();
        self::assertSame(['03-09', '03-10', '03-11'], $this->days());
        self::assertSame(['BOB'], $this->connection->fetchFirstColumn('SELECT DISTINCT create_by FROM grr_entry WHERE supprimer = 0'));
        self::assertSame(['Titre', 'BOB'], array_values((array) $this->connection->fetchAssociative('SELECT name, create_by FROM grr_repeat ORDER BY id DESC LIMIT 1')));
    }

    public function testTurnsABookingIntoASeries(): void
    {
        $id = $this->book('10:00', '11:00', ['beneficiaire' => 'ALICE']);

        $this->client->jsonRequest('PUT', "/api/bookings/$id", $this->input(['rule' => 1, 'lastDay' => '2027-03-11']));

        self::assertResponseIsSuccessful();
        self::assertSame(['03-10', '03-11'], $this->days());
    }

    /**
     * @param array<string, mixed> $repetition
     * @param array<string, mixed> $input
     *
     * @return array<string, mixed>
     */
    private function create(array $repetition, array $input = [], int $status = 201): array
    {
        $this->client->jsonRequest('POST', '/api/bookings', [...$this->input($repetition), ...$input]);
        self::assertResponseStatusCodeSame($status);

        return $this->responseJson();
    }

    /**
     * @param array<string, mixed> $repetition
     *
     * @return array<string, mixed>
     */
    private function input(array $repetition): array
    {
        return [
            'roomIds' => [$this->room], 'title' => 'Série', 'type' => 'A', 'start' => ['date' => self::TODAY, 'time' => '10:00'],
            'duration' => ['count' => 1, 'unit' => 'hours'], 'repetition' => $repetition,
        ];
    }

    /** @return list<string> */
    private function days(): array
    {
        return array_map(
            static fn (mixed $start): string => (new \DateTimeImmutable('@'.$start))->setTimezone(new \DateTimeZone('Europe/Paris'))->format('m-d'),
            $this->connection->fetchFirstColumn('SELECT start_time FROM grr_entry WHERE supprimer = 0 ORDER BY start_time'),
        );
    }
}
