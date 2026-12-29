<?php

declare(strict_types=1);

namespace App\Tests\Booking;

use App\Tests\Planning\PlanningTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/** Alice agit. Il est 9 h 30, le domaine est ouvert de 8 h à 12 h par tranches d'une heure. */
final class BookingEditingTest extends PlanningTestCase
{
    private const VALID = [
        'title' => 'Réunion <1>',
        'type' => 'A',
        'start' => ['date' => self::TODAY, 'time' => '10:00'],
        'duration' => ['count' => 1, 'unit' => 'hours'],
    ];

    public function testCreatesABooking(): void
    {
        $field = $this->insert('overload', ['id_area' => $this->area, 'fieldname' => 'Matériel', 'fieldtype' => 'checkbox', 'fieldlist' => 'Micro|Écran', 'mail_spec' => '']);

        $ids = $this->create(['description' => 'Texte', 'customFields' => [$field => 'Micro|Écran']])['ids'];

        $booking = $this->row($ids[0]);
        self::assertSame('Réunion &lt;1&gt;', $booking['name']);
        self::assertSame([$this->time(self::TODAY.' 10:00'), $this->time(self::TODAY.' 11:00')], [(int) $booking['start_time'], (int) $booking['end_time']]);
        self::assertSame(['ALICE', 'ALICE', ''], [$booking['create_by'], $booking['beneficiaire'], $booking['beneficiaire_ext']]);
        self::assertSame("@$field@Micro%7C%C3%89cran@/$field@", $booking['overload_desc']);
        self::assertSame([-1, 0], [(int) $booking['option_reservation'], (int) $booking['moderate']]);
        self::assertSame('Micro - Écran', $this->getJson("/api/bookings/{$ids[0]}")['customFields'][0]['value']);
        self::assertSame(1, (int) $this->connection->fetchOne('SELECT action FROM grr_log_resa WHERE idresa = ?', [$ids[0]]));
    }

    /** @param array<string, mixed> $input */
    #[DataProvider('times')]
    public function testComputesTheEnd(string $expected, array $input): void
    {
        $this->giveRole('ALICE');
        $this->connection->update('grr_room', ['allow_action_in_past' => 'y'], ['id' => $this->room]);
        $id = $this->create($input)['ids'][0];

        self::assertSame($expected, $this->hours($id));
    }

    /** @return iterable<string, array{string, array<string, mixed>}> */
    public static function times(): iterable
    {
        yield 'durée' => ['03-10 10:00 > 03-10 12:00', ['duration' => ['count' => 2, 'unit' => 'hours']]];
        yield 'durée arrondie au créneau suivant' => ['03-10 10:00 > 03-10 12:00', ['duration' => ['count' => 1.25, 'unit' => 'hours']]];
        yield 'durée nulle' => ['03-10 10:00 > 03-10 11:00', ['duration' => ['count' => 0, 'unit' => 'minutes']]];
        yield 'en jours, au-delà du changement d’heure' => ['03-10 10:00 > 03-31 10:00', ['duration' => ['count' => 3, 'unit' => 'weeks']]];
        yield 'toute la journée' => ['03-10 08:00 > 03-10 12:00', ['isAllDay' => true]];
        yield 'date de fin' => ['03-10 10:00 > 03-11 09:00', ['duration' => null, 'end' => ['date' => '2027-03-11', 'time' => '9:00']]];
    }

    /** @param array<string, mixed> $input */
    #[DataProvider('periods')]
    public function testComputesTheEndWithPeriods(string $expected, array $input): void
    {
        $this->usePeriods();
        $id = $this->create(['start' => ['date' => self::TODAY, 'period' => 1], ...$input])['ids'][0];

        self::assertSame($expected, $this->hours($id));
    }

    /** @return iterable<string, array{string, array<string, mixed>}> */
    public static function periods(): iterable
    {
        yield 'un créneau' => ['03-10 12:01 > 03-10 12:02', ['duration' => ['count' => 1, 'unit' => 'periods']]];
        yield 'jusqu’au lendemain' => ['03-10 12:01 > 03-11 12:01', ['duration' => ['count' => 3, 'unit' => 'periods']]];
        yield 'toute la journée' => ['03-10 12:00 > 03-10 12:03', ['isAllDay' => true]];
        yield 'créneau de fin' => ['03-10 12:01 > 03-10 12:03', ['duration' => null, 'end' => ['date' => self::TODAY, 'period' => 2]]];
    }

    /**
     * @param array<string, mixed>  $input
     * @param array<string, scalar> $room
     * @param array<string, scalar> $area
     */
    #[DataProvider('refusals')]
    public function testRefuses(string $error, array $input = [], array $room = [], array $area = [], int $status = 422, string $sql = ''): void
    {
        $this->connection->update('grr_room', ['description' => 'x', ...$room], ['id' => $this->room]);
        $this->connection->update('grr_area', ['ip_adr' => '', ...$area], ['id' => $this->area]);
        if ('' !== $sql) {
            $this->connection->executeStatement($sql);
        }

        $problem = $this->create($input, $status);

        self::assertSame($error, $problem['error']);
        self::assertSame(0, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM grr_entry'));
    }

    /** @return iterable<string, array<int|string, mixed>> */
    public static function refusals(): iterable
    {
        $at = static fn (string $date, string $time = '10:00'): array => ['start' => ['date' => $date, 'time' => $time]];
        yield 'date vide' => ['incomplete_date', $at('')];
        yield 'date de fin vide' => ['incomplete_end_date', ['duration' => null, 'end' => ['date' => '', 'time' => '12:00']]];
        yield 'sans titre' => ['required', ['title' => ' ']];
        yield 'sans description obligatoire' => ['required', 'area' => ['description_complete' => 1]];
        yield 'type absent' => ['choose_a_type', ['type' => 'Z']];
        yield 'sans ressource' => ['choose_a_room', ['roomIds' => []]];
        yield 'heure impossible' => ['heure_invalide', $at(self::TODAY, '25:00')];
        yield 'date impossible' => ['invalid_parameters', $at('2027-02-30'), 'status' => 400];
        yield 'fin avant le début' => ['error_end_date', ['duration' => null, 'end' => ['date' => self::TODAY, 'time' => '09:00']]];
        yield 'dans le passé' => ['booking_in_past', $at(self::TODAY, '09:00')];
        yield 'année fermée' => ['nobookings', $at('2028-01-05')];
        yield 'avant l’ouverture' => ['error_heure_debut_fin', $at('2027-03-11', '07:00')];
        yield 'après la fermeture' => ['error_heure_debut_fin', ['duration' => ['count' => 5, 'unit' => 'hours']]];
        yield 'jour masqué' => ['error_begin_end_date', 'area' => ['display_days' => 'yyynyyy']];
        yield 'trop longue' => ['duree_max_resa_aera', ['duration' => ['count' => 2, 'unit' => 'hours']], 'area' => ['duree_max_resa_area' => 60]];
        yield 'trop tôt' => ['error_delais_max_resa_room', $at('2027-03-20'), ['delais_max_resa_room' => 5]];
        yield 'trop tard' => ['error_delais_min_resa_room', [], ['delais_min_resa_room' => 60]];
        yield 'à confirmer après le début' => ['error_date_confirm_reservation', ['confirmBefore' => self::TODAY], ['delais_option_reservation' => 5]];
        yield 'ressource fermée' => ['booking_room_out', [], ['statut_room' => '0'], 'status' => 403];
        yield 'ressource à réservation restreinte' => ['booking_room_out', [], ['who_can_book' => 0], 'status' => 403];
        yield 'domaine restreint' => ['booking_room_out', 'area' => ['access' => 'r'], 'status' => 403];
        yield 'pour un autre' => ['error_qui_peut_reserver_pour', ['beneficiary' => 'BOB'], 'status' => 403];
        yield 'pour une personne extérieure' => ['error_qui_peut_reserver_pour', ['externalBeneficiary' => ['name' => 'Zoé', 'email' => '']], 'status' => 403];
        yield 'quota atteint' => ['accessdeniedtoomanybooking', [], ['max_booking' => 0], 'status' => 403];
        yield 'champ numérique' => ['is_not_numeric', ['customFields' => [7 => 'abc']], 'sql' => "INSERT INTO grr_overload (id, id_area, fieldname, fieldtype, fieldlist, mail_spec) SELECT 7, MAX(id), 'Nombre', 'numeric', '', '' FROM grr_area"];
    }

    public function testBooksForAnExternalPerson(): void
    {
        $this->connection->update('grr_room', ['qui_peut_reserver_pour' => '2'], ['id' => $this->room]);

        $id = $this->create(['externalBeneficiary' => ['name' => 'Zoé | Roy', 'email' => 'zoe@example.org']])['ids'][0];

        self::assertSame(['', 'Zoé  Roy|zoe@example.org'], [$this->row($id)['beneficiaire'], $this->row($id)['beneficiaire_ext']]);
    }

    public function testBooksSeveralRooms(): void
    {
        $other = $this->createRoom($this->area, ['moderate' => 1]);

        $ids = $this->create(['roomIds' => [$this->room, $other]])['ids'];

        self::assertSame([$this->room, $other], array_map(fn (int $id): int => (int) $this->row($id)['room_id'], $ids));
        self::assertSame([0, 1], array_map(fn (int $id): int => (int) $this->row($id)['moderate'], $ids));
    }

    public function testCountsEveryRoomInTheQuota(): void
    {
        $this->setting('UserAllRoomsMaxBooking', '1');
        $other = $this->createRoom($this->area);

        self::assertSame('accessdeniedtoomanybooking', $this->create(['roomIds' => [$this->room, $other]], 403)['error']);
        $this->create();
    }

    public function testRefusesAConflict(): void
    {
        $id = $this->book('10:00', '11:00', ['name' => 'Déjà là']);
        $this->book('11:00', '12:00');

        $problem = $this->create([], 409);

        self::assertSame('sched_conflict', $problem['error']);
        self::assertFalse($problem['details']['canOverride']);
        self::assertSame([[
            'id' => $id, 'title' => 'Déjà là', 'start' => ['date' => self::TODAY, 'time' => '10:00'], 'roomId' => $this->room, 'areaId' => $this->area,
        ]], $problem['details']['conflicts']);
        // Demander la suppression sans en avoir le droit ne supprime rien
        $this->create(['conflicts' => 'delete'], 409);
    }

    public function testAnAreaAdministratorReplacesConflictingBookings(): void
    {
        $this->insert('j_useradmin_area', ['login' => 'ALICE', 'id_area' => $this->area]);
        $id = $this->book('10:00', '11:00');

        self::assertTrue($this->create([], 409)['details']['canOverride']);
        $this->create(['conflicts' => 'delete']);

        self::assertSame(1, (int) $this->row($id)['supprimer']);
    }

    public function testHidesTheTitleOfAConfidentialConflict(): void
    {
        $this->connection->update('grr_room', ['confidentiel_resa' => 1], ['id' => $this->room]);
        $this->book('10:00', '11:00');

        $conflict = $this->create([], 409)['details']['conflicts'][0];

        self::assertSame([null, null], [$conflict['id'], $conflict['title']]);
    }

    public function testChecksWithoutSaving(): void
    {
        $this->client->jsonRequest('POST', '/api/bookings/check', [...self::VALID, 'title' => '', 'roomIds' => [$this->room]]);

        self::assertResponseStatusCodeSame(204);
        self::assertSame(0, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM grr_entry'));
    }

    public function testChangesABooking(): void
    {
        $id = $this->book('10:00', '11:00', ['beneficiaire' => 'ALICE', 'clef' => 1, 'statut_entry' => 'y', 'repeat_id' => 3, 'entry_type' => 1]);

        $this->change($id, ['title' => 'Autre', 'start' => ['date' => self::TODAY, 'time' => '11:00']]);

        $booking = $this->row($id);
        self::assertSame(['Autre', 'BOB', 'ALICE'], [$booking['name'], $booking['create_by'], $booking['beneficiaire']]);
        self::assertSame('03-10 11:00 > 03-10 12:00', $this->hours($id));
        self::assertSame([1, 'y', 2], [(int) $booking['clef'], $booking['statut_entry'], (int) $booking['entry_type']]);
        self::assertSame(
            'Heure début: 10-03-2027 10:00:00 =&gt; 10-03-2027 11:00:00<br>Heure fin: 10-03-2027 11:00:00 =&gt; 10-03-2027 12:00:00<br>Nom: Titre =&gt; Autre<br>',
            $this->connection->fetchOne('SELECT infoscomp FROM grr_log_resa WHERE idresa = ? AND action = 2', [$id]),
        );
    }

    /** Un simple utilisateur qui modifie la réservation faite pour un autre ne la prend pas à son compte. */
    public function testKeepsTheBeneficiary(): void
    {
        $this->connection->update('grr_room', ['qui_peut_reserver_pour' => '2'], ['id' => $this->room]);
        $id = $this->book('10:00', '11:00', ['create_by' => 'ALICE']);

        self::assertFalse($this->getJson("/api/booking-form?booking=$id")['areas'][0]['rooms'][0]['canChooseBeneficiary']);
        $this->change($id, []);

        self::assertSame('BOB', $this->row($id)['beneficiaire']);
    }

    public function testSendsAModeratedBookingBackToModeration(): void
    {
        $this->connection->update('grr_room', ['moderate' => 1], ['id' => $this->room]);
        $id = $this->book('10:00', '11:00', ['beneficiaire' => 'ALICE', 'moderate' => 2]);

        $this->change($id, []);

        self::assertSame(1, (int) $this->row($id)['moderate']);
    }

    public function testCannotChangeTheBookingOfSomeoneElse(): void
    {
        self::assertSame('norights', $this->change($this->book('10:00', '11:00'), [], 403)['error']);
        $this->getJson('/api/booking-form?booking=999', 404);
    }

    public function testFormForANewBooking(): void
    {
        $this->connection->update('grr_area', ['duree_par_defaut_reservation_area' => 7200, 'description_breve' => 2, 'duree_max_resa_area' => 120], ['id' => $this->area]);
        $this->connection->update('grr_room', ['qui_peut_reserver_pour' => '2', 'active_participant' => 2, 'nb_participant_defaut' => 8], ['id' => $this->room]);
        $this->createRoom($this->area, ['room_name' => 'Réservée', 'who_can_book' => 0]);
        $this->insert('overload', ['id_area' => $this->area, 'fieldname' => 'Niveau', 'fieldtype' => 'list', 'fieldlist' => 'Un|&Deux&', 'mail_spec' => '', 'obligatoire' => 'y']);
        $periods = $this->createArea(['enable_periods' => 'y']);
        $this->createRoom($periods);

        $form = $this->getJson("/api/booking-form?room={$this->room}&date=2027-03-12&time=9:00");

        self::assertSame('create', $form['mode']);
        self::assertNotContains($periods, array_column($form['areas'], 'id'));
        $area = array_column($form['areas'], null, 'id')[$this->area];
        self::assertSame(['Salle'], array_column($area['rooms'], 'name'));
        self::assertSame(['minutes', 'hours'], $area['durationUnits']);
        self::assertSame(['beneficiaryName', 'optional'], [$area['title'], $area['description']]);
        self::assertSame([['letter' => 'A', 'name' => 'Cours']], $area['types']);
        self::assertSame(['Niveau', 'choice', true, ['Un', 'Deux'], 'Deux'], [
            $area['customFields'][0]['name'], $area['customFields'][0]['type'], $area['customFields'][0]['isRequired'], $area['customFields'][0]['choices'], $area['customFields'][0]['default'],
        ]);
        self::assertSame(8, $area['rooms'][0]['defaultMaxParticipants']);
        self::assertContains(['login' => 'BOB', 'name' => 'Martin Bob'], $form['people']);
        self::assertSame(['date' => '2027-03-12', 'time' => '09:00'], $form['values']['start']);
        self::assertSame(['date' => '2027-03-12', 'time' => '11:00'], $form['values']['end']);
        self::assertSame(['count' => 2, 'unit' => 'hours'], $form['values']['duration']);
    }

    public function testFormWithPeriods(): void
    {
        $this->usePeriods();

        $form = $this->getJson("/api/booking-form?room={$this->room}&date=2027-03-12&period=2");

        self::assertSame(['M1', 'M2', 'M3'], $form['areas'][0]['periods']);
        self::assertSame([2, 2, ['unit' => 'periods', 'count' => 1]], [$form['values']['start']['period'], $form['values']['end']['period'], $form['values']['duration']]);
    }

    /** Les valeurs du formulaire peuvent être renvoyées telles quelles. */
    public function testFormValuesCanBeSentBack(): void
    {
        $id = $this->book('10:00', '11:00', ['beneficiaire' => 'ALICE', 'create_by' => 'ALICE', 'description' => 'L&#039;essai']);
        $form = $this->getJson("/api/booking-form?booking=$id");
        self::assertSame(['change', $id, "L'essai"], [$form['mode'], $form['id'], $form['values']['description']]);

        $this->client->jsonRequest('PUT', "/api/bookings/$id", [...$form['values'], 'customFields' => [], 'end' => null]);

        self::assertResponseIsSuccessful();
        self::assertSame('', $this->connection->fetchOne('SELECT infoscomp FROM grr_log_resa WHERE idresa = ?', [$id]));
    }

    public function testCopiesABooking(): void
    {
        $form = $this->getJson('/api/booking-form?copy=1&booking='.$this->book('10:00', '11:00'));

        self::assertSame(['copy', null, null, 'Titre'], [$form['mode'], $form['id'], $form['creator'], $form['values']['title']]);
    }

    /**
     * @param array<string, mixed> $input
     *
     * @return array<string, mixed>
     */
    private function create(array $input = [], int $status = 201): array
    {
        $this->client->jsonRequest('POST', '/api/bookings', ['roomIds' => [$this->room], ...self::VALID, ...$input]);
        self::assertResponseStatusCodeSame($status);

        return $this->responseJson();
    }

    /**
     * @param array<string, mixed> $input
     *
     * @return array<string, mixed>
     */
    private function change(int $id, array $input, int $status = 200): array
    {
        $this->client->jsonRequest('PUT', "/api/bookings/$id", ['roomIds' => [$this->room], ...self::VALID, ...$input]);
        self::assertResponseStatusCodeSame($status);

        return $this->responseJson();
    }

    /** @return array<string, mixed> */
    private function row(int $id): array
    {
        return $this->connection->fetchAssociative('SELECT * FROM grr_entry WHERE id = ?', [$id]) ?: self::fail();
    }

    private function hours(int $id): string
    {
        $format = static fn (mixed $time): string => (new \DateTimeImmutable('@'.$time))->setTimezone(new \DateTimeZone('Europe/Paris'))->format('m-d H:i');

        return $format($this->row($id)['start_time']).' > '.$format($this->row($id)['end_time']);
    }

    private function giveRole(string $login): void
    {
        $this->insert('j_user_room', ['login' => $login, 'id_room' => $this->room]);
    }

    private function usePeriods(): void
    {
        $this->connection->update('grr_area', ['enable_periods' => 'y'], ['id' => $this->area]);
        foreach (['M1', 'M2', 'M3'] as $number => $name) {
            $this->insert('area_periodes', ['id_area' => $this->area, 'num_periode' => $number, 'nom_periode' => $name]);
        }
    }
}
