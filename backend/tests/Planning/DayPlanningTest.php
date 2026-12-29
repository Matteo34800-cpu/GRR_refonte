<?php

declare(strict_types=1);

namespace App\Tests\Planning;

use App\Tests\Support\DatabaseTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;

/** Domaine ouvert de 8 h à 12 h, par tranches d'une heure. Nous sommes le mercredi 10 mars 2027 à 9 h 30. */
final class DayPlanningTest extends DatabaseTestCase
{
    use ClockSensitiveTrait;

    private const TODAY = '2027-03-10';

    private int $area;
    private int $room;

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

    public function testSlotsAndDefaultDate(): void
    {
        $planning = $this->getJson("/api/planning/day?area=$this->area");

        self::assertSame(self::TODAY, $planning['date']);
        self::assertSame(['08:00 - 09:00', '09:00 - 10:00', '10:00 - 11:00', '11:00 - 12:00'], array_column($planning['slots'], 'label'));
    }

    public function testABookingFillsEverySlotItTouches(): void
    {
        $this->book('08:15', '10:20', ['name' => 'Cours d&#039;anglais', 'beneficiaire' => 'BOB']);

        $booking = $this->roomOfDay()['bookings'][0];

        self::assertSame([0, 3], [$booking['firstSlot'], $booking['slotCount']]);
        self::assertSame(['start' => '08:15', 'end' => '10:20'], $booking['cell']['hours']);
        self::assertSame(["Cours d'anglais", 'Bob Martin', 'Cours'], [$booking['cell']['title'], $booking['cell']['beneficiary'], $booking['cell']['type']]);
        self::assertSame('A', $booking['color']);
        self::assertSame([3], $this->roomOfDay()['bookableSlots']);
    }

    public function testWhenTwoBookingsShareASlotItGoesToTheSecond(): void
    {
        $this->book('08:00', '09:30');
        $this->book('09:30', '11:00');

        self::assertSame([[0, 1], [1, 2]], array_map(static fn (array $b): array => [$b['firstSlot'], $b['slotCount']], $this->roomOfDay()['bookings']));
    }

    public function testBookingFromAnotherDayIsCutToThisDay(): void
    {
        $this->insertBooking($this->time('2027-03-09 10:00'), $this->time('2027-03-11 10:00'));

        $booking = $this->roomOfDay()['bookings'][0];
        self::assertSame([0, 4], [$booking['firstSlot'], $booking['slotCount']]);
        self::assertSame(['start' => '08:00', 'end' => '12:00'], $booking['cell']['hours']);
    }

    public function testDeletedBookingsAreIgnored(): void
    {
        $this->book('08:00', '09:00', ['supprimer' => 1]);
        self::assertSame([], $this->roomOfDay()['bookings']);
    }

    /**
     * @param array<string, scalar> $room
     * @param array<string, string> $settings
     * @param list<int>             $expected
     */
    #[DataProvider('bookingRules')]
    public function testBookableSlots(array $expected, array $room = [], array $settings = [], string $date = self::TODAY): void
    {
        foreach ($settings as $name => $value) {
            $this->setting($name, $value);
        }
        if ([] !== $room) {
            $this->connection->update('grr_room', $room, ['id' => $this->room]);
        }

        self::assertSame($expected, $this->roomOfDay($date)['bookableSlots']);
    }

    /** @return iterable<string, array{0: list<int>, 1?: array<string, scalar>, 2?: array<string, string>, 3?: string}> */
    public static function bookingRules(): iterable
    {
        yield 'seulement les heures à venir' => [[2, 3]];
        yield 'créneau en cours permis' => [[1, 2, 3], [], ['allow_user_delete_after_begin' => '1']];
        yield 'passé permis' => [[0, 1, 2, 3], ['allow_action_in_past' => 'y']];
        yield 'ressource indisponible' => [[], ['statut_room' => '0']];
        yield 'réservation sur liste' => [[], ['who_can_book' => 0]];
        yield 'délai minimal de deux heures' => [[], ['delais_min_resa_room' => 180]];
        yield 'délai minimal d’une heure et demie' => [[3], ['delais_min_resa_room' => 90]];
        yield 'délai maximal : le deuxième jour demande trois jours, comme dans l’ancienne version' => [[0, 1, 2, 3], ['delais_max_resa_room' => 3], [], '2027-03-12'];
        yield 'délai maximal dépassé' => [[], ['delais_max_resa_room' => 2], [], '2027-03-12'];
        yield 'aucune réservation permise sur la ressource' => [[], ['max_booking' => 0]];
        yield 'aucune réservation permise du tout' => [[], [], ['UserAllRoomsMaxBooking' => '0']];
    }

    public function testQuotaCountsUpcomingBookings(): void
    {
        $this->connection->update('grr_area', ['max_booking' => 1], ['id' => $this->area]);
        $this->book('08:00', '09:00', ['beneficiaire' => 'ALICE']);
        self::assertSame([2, 3], $this->roomOfDay()['bookableSlots'], 'Une réservation terminée ne compte plus.');

        $this->book('11:00', '12:00', ['beneficiaire' => 'ALICE']);
        self::assertSame([], $this->roomOfDay()['bookableSlots']);
    }

    public function testManagerIsExemptFromQuotaAndDelays(): void
    {
        $this->connection->update('grr_room', ['max_booking' => 0, 'delais_min_resa_room' => 600, 'statut_room' => '0'], ['id' => $this->room]);
        $this->insert('j_user_room', ['login' => 'ALICE', 'id_room' => $this->room]);

        self::assertSame([2, 3], $this->roomOfDay()['bookableSlots']);
    }

    public function testVisitorCannotBook(): void
    {
        $this->connection->update('grr_utilisateurs', ['statut' => 'visiteur'], ['login' => 'ALICE']);
        $this->clearEntities();
        $this->login('ALICE');
        self::assertSame([], $this->roomOfDay()['bookableSlots']);
    }

    public function testClosedDayAndDisplayedDays(): void
    {
        $this->insert('calendar', ['DAY' => $this->time('2027-03-10 00:00')]);
        $this->connection->update('grr_area', ['display_days' => 'nyyyyyn'], ['id' => $this->area]);
        $this->book('08:00', '09:00');

        $planning = $this->getJson("/api/planning/day?area=$this->area");
        self::assertTrue($planning['isClosed']);
        self::assertSame([[], []], [$planning['rooms'][0]['bookings'], $planning['rooms'][0]['bookableSlots']]);

        $friday = $this->getJson("/api/planning/day?area=$this->area&date=2027-03-12");
        self::assertSame(['2027-03-11', '2027-03-15'], [$friday['previousDay'], $friday['nextDay']]);
    }

    public function testPeriods(): void
    {
        $this->connection->update('grr_area', ['enable_periods' => 'y'], ['id' => $this->area]);
        foreach (['M1', 'M2', 'S1'] as $number => $name) {
            $this->insert('area_periodes', ['id_area' => $this->area, 'num_periode' => $number, 'nom_periode' => $name]);
        }
        $this->book('12:01', '12:02');

        $planning = $this->getJson("/api/planning/day?area=$this->area");
        self::assertSame(['M1', 'M2', 'S1'], array_column($planning['slots'], 'label'));
        self::assertSame([1, 1], [$planning['rooms'][0]['bookings'][0]['firstSlot'], $planning['rooms'][0]['bookings'][0]['slotCount']]);
        self::assertNull($planning['rooms'][0]['bookings'][0]['cell']['hours']);
        self::assertSame([0, 2], $planning['rooms'][0]['bookableSlots'], 'Réservable toute la journée en cours.');
    }

    public function testConfidentialBookingOnlyShowsItsNumber(): void
    {
        $this->connection->update('grr_room', ['confidentiel_resa' => 1], ['id' => $this->room]);
        $this->setting('display_beneficiaire_us', '2');
        $this->book('10:00', '11:00', ['name' => 'Secret', 'description' => 'Secret', 'beneficiaire' => 'BOB']);
        $this->book('11:00', '12:00', ['name' => 'Le mien', 'beneficiaire' => 'ALICE']);

        [$other, $mine] = $this->roomOfDay()['bookings'];

        self::assertStringNotContainsString('Secret', (string) json_encode($other));
        self::assertStringNotContainsString('Martin', (string) json_encode($other));
        self::assertFalse($other['canOpen']);
        self::assertSame('Le mien', $mine['cell']['title']);
        self::assertTrue($mine['canOpen']);
    }

    public function testCustomFields(): void
    {
        $public = $this->insert('overload', ['id_area' => $this->area, 'fieldname' => 'Matériel', 'affichage' => 'y', 'fieldlist' => '', 'mail_spec' => '']);
        $secret = $this->insert('overload', ['id_area' => $this->area, 'fieldname' => 'Code', 'affichage' => 'y', 'confidentiel' => 'y', 'fieldlist' => '', 'mail_spec' => '']);
        $this->book('10:00', '11:00', ['overload_desc' => "@$public@Micro%7C%C3%A9cran@/$public@@$secret@1234@/$secret@"]);

        $booking = $this->roomOfDay()['bookings'][0];
        self::assertSame([['name' => 'Matériel', 'value' => 'Micro,écran']], $booking['cell']['customFields']);
        self::assertStringNotContainsString('1234', (string) json_encode($booking));

        $this->insert('j_useradmin_area', ['login' => 'ALICE', 'id_area' => $this->area]);
        self::assertCount(2, $this->roomOfDay()['bookings'][0]['cell']['customFields']);
    }

    public function testParticipants(): void
    {
        $booking = $this->book('10:00', '11:00', ['nbparticipantmax' => 1]);
        $this->insert('participants', ['idresa' => $booking, 'beneficiaire' => 'ALICE']);

        $shown = $this->roomOfDay()['bookings'][0];
        self::assertSame([['count' => 1, 'max' => 1], true, true], [$shown['cell']['participants'], $shown['isFull'], $shown['isParticipant']]);
    }

    /** @param array<string, string> $params */
    #[DataProvider('refusals')]
    public function testRefusals(string $query, int $status, string $error, array $params = []): void
    {
        $restricted = $this->createArea(['access' => 'r']);
        $empty = $this->createArea();
        $hidden = $this->createArea();
        $this->createRoom($hidden, ['who_can_see' => 4]);
        $query = strtr($query, ['{restricted}' => $restricted, '{empty}' => $empty, '{hidden}' => $hidden, '{area}' => $this->area]);

        $response = $this->getJson("/api/planning/day?$query", $status);
        self::assertSame([$error, $params], [$response['error'], $response['params']]);
    }

    /** @return iterable<string, array{0: string, 1: int, 2: string, 3?: array<string, string>}> */
    public static function refusals(): iterable
    {
        yield 'domaine inconnu' => ['area=999999', 404, 'ressource_ou_domaine_non_defini'];
        yield 'domaine restreint' => ['area={restricted}', 403, 'norights'];
        yield 'domaine vide' => ['area={empty}', 404, 'no_rooms_for_area'];
        yield 'ressources invisibles' => ['area={hidden}', 403, 'droits_insuffisants_pour_voir_ressources'];
        yield 'hors des dates ouvertes' => ['area={area}&date=2028-01-01', 422, 'nobookings', ['from' => '01/01/2027', 'to' => '31/12/2027']];
    }

    public function testAnonymousAccessDependsOnTheSetting(): void
    {
        $this->client->jsonRequest('POST', '/api/logout');
        $this->getJson('/api/planning/day', 401);

        $this->setting('authentification_obli', '0');
        self::assertSame([], $this->roomOfDay()['bookableSlots']);
    }

    public function testNavigation(): void
    {
        $this->setting('legend', '0');
        $this->createRoom($this->area, ['room_name' => 'Cachée', 'who_can_see' => 4]);
        $this->createArea(['area_name' => 'Restreint', 'access' => 'r']);

        $navigation = $this->getJson("/api/planning/navigation?room=$this->room");
        self::assertSame($this->area, $navigation['area']);
        self::assertNotContains('Restreint', array_column($navigation['areas'], 'name'));
        self::assertSame(['Salle'], array_column($navigation['rooms'], 'name'));
        self::assertSame([['name' => 'Cours', 'color' => 'A']], $navigation['typeLegend']);
        self::assertSame('#ff0000', $navigation['colors']['A']['background']);
    }

    /** @param array<string, int> $user */
    #[DataProvider('homePages')]
    public function testHomePage(string $view, bool $hasRoom, array $user): void
    {
        $this->setting('default_room', '-1');
        $this->connection->update('grr_utilisateurs', ['default_area' => $this->area, ...$user], ['login' => 'ALICE']);
        $this->clearEntities();

        $home = $this->getJson('/api/planning/home');
        self::assertSame([$view, $this->area, $hasRoom], [$home['view'], $home['area'], null !== $home['room']]);
    }

    /** @return iterable<array{string, bool, array<string, int>}> */
    public static function homePages(): iterable
    {
        yield ['jour', false, []];
        yield ['semaine_all', false, ['default_room' => -2]];
        yield ['mois2_all', false, ['default_room' => -4]];
        yield ['semaine', true, ['default_room' => 12]];
    }

    /** @return array<string, mixed> */
    private function roomOfDay(string $date = self::TODAY): array
    {
        $this->clearEntities();

        return $this->getJson("/api/planning/day?room=$this->room&date=$date")['rooms'][0];
    }

    /** @param array<string, scalar> $values */
    private function book(string $start, string $end, array $values = []): int
    {
        return $this->insertBooking($this->time(self::TODAY.' '.$start), $this->time(self::TODAY.' '.$end), $values);
    }

    /** @param array<string, scalar> $values */
    private function insertBooking(int $start, int $end, array $values = []): int
    {
        return $this->insert('entry', ['room_id' => $this->room, 'start_time' => $start, 'end_time' => $end, 'name' => 'Titre', 'type' => 'A', 'create_by' => 'BOB', 'beneficiaire' => 'BOB', ...$values]);
    }

    private function time(string $time): int
    {
        return (new \DateTimeImmutable($time, new \DateTimeZone('Europe/Paris')))->getTimestamp();
    }
}
