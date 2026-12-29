<?php

declare(strict_types=1);

namespace App\Tests\Planning;

use PHPUnit\Framework\Attributes\DataProvider;

final class PeriodPlanningTest extends PlanningTestCase
{
    public function testRoomWeekHasOneColumnPerDisplayedDay(): void
    {
        $this->connection->update('grr_area', ['display_days' => 'nyyyyyn'], ['id' => $this->area]);
        $this->insertBooking($this->time('2027-03-11 09:00'), $this->time('2027-03-12 10:00'));

        $week = $this->getJson("/api/planning/room-week?room=$this->room");

        self::assertSame(['2027-03-08', '2027-03-14', '2027-03-01', '2027-03-15'], [$week['firstDay'], $week['lastDay'], $week['previous'], $week['next']]);
        self::assertSame(['2027-03-08', '2027-03-09', '2027-03-10', '2027-03-11', '2027-03-12'], array_column($week['days'], 'date'));
        self::assertCount(4, $week['slots']);
        [$monday, , $wednesday, $thursday, $friday] = $week['days'];
        self::assertSame([[], [2, 3]], [$monday['bookableSlots'], $wednesday['bookableSlots']]);
        self::assertSame([1, 3], [$thursday['bookings'][0]['firstSlot'], $thursday['bookings'][0]['slotCount']]);
        self::assertSame([0, 2], [$friday['bookings'][0]['firstSlot'], $friday['bookings'][0]['slotCount']]);
    }

    public function testRoomWeekNeedsARoom(): void
    {
        $this->getJson("/api/planning/room-week?area=$this->area", 404);
    }

    public function testWeekStartsOnTheChosenDay(): void
    {
        $this->connection->update('grr_area', ['weekstarts_area' => 0], ['id' => $this->area]);

        self::assertSame('2027-03-07', $this->getJson("/api/planning/week?area=$this->area")['firstDay']);
    }

    /** @param array{?string, ?string, bool, bool} $expected */
    #[DataProvider('hours')]
    public function testHoursOfTheDay(string $start, string $end, array $expected): void
    {
        $this->insertBooking($this->time($start), $this->time($end));

        self::assertSame($expected, array_values($this->bookingsOf('2027-03-10')[0]['cell']['hours']));
    }

    /** @return iterable<string, array{string, string, array{?string, ?string, bool, bool}}> */
    public static function hours(): iterable
    {
        yield 'dans la journée' => ['2027-03-10 08:00', '2027-03-10 10:00', ['08:00', '10:00', false, false]];
        yield 'jusqu’à minuit' => ['2027-03-10 08:00', '2027-03-11 00:00', ['08:00', '24:00', false, false]];
        yield 'depuis minuit' => ['2027-03-10 00:00', '2027-03-10 10:00', ['00:00', '10:00', false, false]];
        yield 'journée entière' => ['2027-03-10 00:00', '2027-03-11 00:00', [null, null, false, false]];
        yield 'commence la veille' => ['2027-03-09 08:00', '2027-03-10 10:00', [null, '10:00', true, false]];
        yield 'continue le lendemain' => ['2027-03-10 08:00', '2027-03-11 10:00', ['08:00', null, false, true]];
        yield 'au milieu' => ['2027-03-09 08:00', '2027-03-11 10:00', [null, null, true, true]];
    }

    public function testBookingEndingAtMidnightIsNotOnTheNextDay(): void
    {
        $this->insertBooking($this->time('2027-03-10 08:00'), $this->time('2027-03-11 00:00'));

        self::assertSame([], $this->bookingsOf('2027-03-11'));
    }

    public function testPeriodNamesReplaceHours(): void
    {
        $this->connection->update('grr_area', ['enable_periods' => 'y'], ['id' => $this->area]);
        foreach (['M1', 'M2', 'S1'] as $number => $name) {
            $this->insert('area_periodes', ['id_area' => $this->area, 'num_periode' => $number, 'nom_periode' => $name]);
        }
        $this->book('12:01', '12:03');

        $hours = $this->bookingsOf(self::TODAY)[0]['cell']['hours'];
        self::assertSame(['M2', 'S1'], [$hours['start'], $hours['end']]);
    }

    public function testADayIsBookableWhileASlotIsFree(): void
    {
        self::assertTrue($this->cell(self::TODAY)['isBookable']);
        self::assertFalse($this->cell('2027-03-09')['isBookable'], 'Passé.');

        $this->book('08:00', '12:00');
        self::assertFalse($this->cell(self::TODAY)['isBookable'], 'Complet.');

        $this->insert('calendar', ['DAY' => $this->time('2027-03-12 00:00')]);
        self::assertFalse($this->cell('2027-03-12')['isBookable'], 'Fermé.');
    }

    public function testMonth(): void
    {
        $this->setting('show_feries', '1');
        $this->setting('jours_cycles_actif', '1');
        $this->insert('calendrier_feries', ['DAY' => $this->time('2027-03-29 00:00')]);
        $this->insert('calendrier_jours_cycle', ['DAY' => $this->time('2027-03-02 00:00'), 'Jours' => '4']);

        $month = $this->getJson("/api/planning/month?area=$this->area&date=2027-03-31");

        self::assertSame(['2027-03-01', '2027-02-01', '2027-04-01'], [$month['firstDay'], $month['previous'], $month['next']]);
        self::assertCount(31, $month['days']);
        self::assertSame('publicHoliday', $month['days'][28]['dayType']);
        self::assertSame('4', $month['days'][1]['cycleDay']);
    }

    public function testAnAreaViewShowsAllItsRoomsEvenWhenTheAddressNamesOne(): void
    {
        $other = $this->createRoom($this->area);
        $rooms = fn (array $planning): array => array_column($planning['rooms'], 'id');

        self::assertSame([$this->room], $rooms($this->getJson("/api/planning/month?room=$this->room")));
        self::assertEqualsCanonicalizing([$this->room, $other], $rooms($this->getJson("/api/planning/month?room=$this->room&scope=area")));
        self::assertEqualsCanonicalizing([$this->room, $other], $rooms($this->getJson("/api/planning/week?room=$this->room")));
        self::assertEqualsCanonicalizing([$this->room, $other], $rooms($this->getJson("/api/planning/months?room=$this->room")['areas'][0]));
    }

    public function testAPeriodPartlyInsideTheOpenDatesIsShown(): void
    {
        $this->setting('begin_bookings', (string) $this->time('2027-03-10 00:00'));

        $this->getJson("/api/planning/month?area=$this->area&date=2027-03-01");
        $this->getJson("/api/planning/week?area=$this->area&date=2027-03-08");
        $this->getJson("/api/planning/week?area=$this->area&date=2027-03-01", 422);
        $this->getJson("/api/planning/month?area=$this->area&date=2027-02-28", 422);
    }

    public function testSeveralMonths(): void
    {
        $months = $this->getJson("/api/planning/months?area=$this->area&from=2027-03&to=2027-05");
        self::assertSame(['2027-03', '2027-05', [2027, 2027]], [$months['from'], $months['to'], $months['years']]);
        self::assertCount(92, $months['areas'][0]['days']);

        $outside = $this->getJson("/api/planning/months?area=$this->area&from=2020-01&to=2040-01");
        self::assertSame(['2027-01', '2027-12'], [$outside['from'], $outside['to']]);
    }

    public function testWholeSiteOnlyShowsAllowedAreas(): void
    {
        $restricted = $this->createArea(['access' => 'r']);
        $this->createRoom($restricted);
        $hidden = $this->createArea();
        $this->createRoom($hidden, ['who_can_see' => 4]);

        $ids = array_map(static fn (array $planning): int => $planning['area']['id'], $this->getJson('/api/planning/months?scope=site')['areas']);

        self::assertContains($this->area, $ids);
        self::assertNotContains($restricted, $ids);
        self::assertNotContains($hidden, $ids);
    }

    /** @return list<array<string, mixed>> */
    private function bookingsOf(string $date): array
    {
        return $this->cell($date)['bookings'];
    }

    /** @return array{bookings: list<array<string, mixed>>, isBookable: bool} */
    private function cell(string $date): array
    {
        $this->clearEntities();
        $week = $this->getJson("/api/planning/week?area=$this->area&date=$date");

        return $week['rooms'][0]['days'][array_search($date, array_column($week['days'], 'date'), true)];
    }
}
