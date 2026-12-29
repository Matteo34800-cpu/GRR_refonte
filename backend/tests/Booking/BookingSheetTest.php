<?php

declare(strict_types=1);

namespace App\Tests\Booking;

use App\Tests\Planning\PlanningTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class BookingSheetTest extends PlanningTestCase
{
    public function testShowsTheWholeBooking(): void
    {
        $this->setting('display_short_description_us', '1');
        $this->setting('display_level_email', '2');
        $field = $this->insert('overload', ['id_area' => $this->area, 'fieldname' => 'Matériel', 'fieldtype' => 'text', 'fieldlist' => '', 'mail_spec' => '']);
        $secret = $this->insert('overload', ['id_area' => $this->area, 'fieldname' => 'Code', 'fieldtype' => 'text', 'fieldlist' => '', 'mail_spec' => '', 'confidentiel' => 'y', 'affichage' => 'y']);
        $this->connection->update('grr_utilisateurs', ['email' => 'bob@example.org'], ['login' => 'BOB']);
        $id = $this->book('10:00', '11:30', [
            'name' => 'Cours d&#039;anglais', 'description' => '[b]Salle[/b]', 'beneficiaire' => '', 'beneficiaire_ext' => 'Zoé|zoe@example.org',
            'overload_desc' => "@{$field}@Micro|Pied@/{$field}@@{$secret}@1234@/{$secret}@",
        ]);

        $sheet = $this->getJson("/api/bookings/$id");

        self::assertSame("Cours d'anglais", $sheet['title']);
        self::assertSame('[b]Salle[/b]', $sheet['description']);
        self::assertSame(['date' => '2027-03-10', 'time' => '10:00'], $sheet['start']);
        self::assertSame([['unit' => 'hours', 'count' => 1], ['unit' => 'minutes', 'count' => 30]], $sheet['duration']);
        self::assertSame('Cours', $sheet['type']);
        self::assertSame(['name' => 'Zoé', 'isUnknown' => false, 'contactUrl' => 'mailto:zoe@example.org'], $sheet['beneficiary']);
        self::assertSame(['name' => 'Bob Martin', 'isUnknown' => false, 'contactUrl' => 'mailto:bob@example.org'], $sheet['creator']);
        self::assertSame([['name' => 'Matériel', 'value' => 'Micro - Pied']], $sheet['customFields']);
        self::assertSame(['change' => false, 'copy' => true, 'swap' => false, 'delete' => false, 'participate' => false, 'registerOthers' => false, 'attach' => false, 'deleteAttachments' => false, 'moderate' => false, 'writeConfirmation' => false, 'seeHistory' => false], $sheet['can']);
    }

    public function testDescribesTheSeries(): void
    {
        $series = $this->insert('repeat', [
            'rep_type' => 2, 'rep_opt' => '0101000', 'rep_num_weeks' => 2, 'start_time' => $this->time('2027-03-08 08:00'), 'end_time' => $this->time('2027-03-08 09:00'),
            'end_date' => $this->time('2027-04-30 00:00'), 'vacances' => 2, 'create_by' => 'BOB',
        ]);
        $id = $this->book('10:00', '11:00', ['repeat_id' => $series]);

        $sheet = $this->getJson("/api/bookings/$id")['series'];

        self::assertSame([2, 2, [1, 3]], [$sheet['rule'], $sheet['weeksInterval'], $sheet['weekdays']]);
        self::assertSame('2027-04-30', $sheet['lastDay']);
        self::assertTrue($sheet['skipsSchoolHolidays']);
        self::assertFalse($sheet['skipsPublicHolidays']);
    }

    public function testNamesThePeriods(): void
    {
        $area = $this->createArea(['enable_periods' => 'y']);
        foreach (['M1', 'M2', 'S1'] as $number => $name) {
            $this->insert('area_periodes', ['id_area' => $area, 'num_periode' => $number, 'nom_periode' => $name]);
        }
        $id = $this->book('12:01', '12:03', ['room_id' => $this->createRoom($area)]);

        $sheet = $this->getJson("/api/bookings/$id");

        self::assertSame(['M2', 'S1'], [$sheet['start']['time'], $sheet['end']['time']]);
        self::assertSame([['unit' => 'periods', 'count' => 2]], $sheet['duration']);
    }

    /** @param array<string, scalar> $room */
    #[DataProvider('restrictions')]
    public function testIsHiddenWhenAccessIsRestricted(array $room, string $minimumLevel, int $status): void
    {
        $this->setting('acces_fiche_reservation', $minimumLevel);
        $id = $this->book('10:00', '11:00', ['room_id' => $this->createRoom($this->area, $room)]);

        $this->getJson("/api/bookings/$id", $status);
    }

    /** @return iterable<string, array{array<string, scalar>, string, int}> */
    public static function restrictions(): iterable
    {
        yield 'fiche ouverte aux utilisateurs' => [[], '2', 200];
        yield 'fiche réservée aux gestionnaires' => [[], '3', 403];
        yield 'ressource confidentielle' => [['confidentiel_resa' => 1], '2', 403];
    }

    public function testCreatorAlwaysOpensTheSheet(): void
    {
        $this->setting('acces_fiche_reservation', '5');

        $this->getJson('/api/bookings/'.$this->book('10:00', '11:00', ['create_by' => 'ALICE']));
    }

    public function testDeletedAndUnknownBookings(): void
    {
        $this->getJson('/api/bookings/'.$this->book('10:00', '11:00', ['supprimer' => 1]), 410);
        $this->getJson('/api/bookings/999999', 404);
    }

    public function testNothingCanBeDoneWithoutSigningIn(): void
    {
        $id = $this->book('10:00', '11:00');
        $this->client->getCookieJar()->clear();

        foreach (['DELETE' => '', 'PUT' => '/participation'] as $method => $action) {
            $this->client->jsonRequest($method, "/api/bookings/$id$action");
            self::assertResponseStatusCodeSame(401);
        }
    }

    public function testHistoryIsForManagers(): void
    {
        $id = $this->book('10:00', '11:00');
        $this->insert('log_resa', ['date' => 200, 'idresa' => $id, 'identifiant' => 'BOB', 'action' => 2, 'infoscomp' => 'Titre<br><script>x</script>']);
        $this->insert('log_mail', ['date' => 100, 'idresa' => $id, 'de' => '', 'a' => '', 'sujet' => 'Bonjour', 'message' => '', 'type' => 2, 'erreur' => 'Refusé']);
        $this->getJson("/api/bookings/$id/history", 403);
        $this->insert('j_user_room', ['login' => 'ALICE', 'id_room' => $this->room]);

        $history = $this->getJson("/api/bookings/$id/history")['entries'];

        self::assertSame(['mailSent', 'changed'], array_column($history, 'action'));
        self::assertSame([true, 'beneficiary', 'Bonjour'], [$history[0]['failed'], $history[0]['recipient'], $history[0]['detailsHtml']]);
        self::assertStringNotContainsString('script', $history[1]['detailsHtml']);
    }
}
