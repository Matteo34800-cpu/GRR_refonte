<?php

declare(strict_types=1);

namespace App\Tests\Booking;

use App\Tests\Planning\PlanningTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/** Alice agit. Il est 9 h 30. */
final class BookingDeletionTest extends PlanningTestCase
{
    /**
     * @param array<string, scalar> $booking
     * @param array<string, scalar> $room
     * @param array<string, string> $settings
     */
    #[DataProvider('cases')]
    public function testWhoCanDelete(bool $isAllowed, array $booking = [], array $room = [], array $settings = [], string $start = '10:00', bool $isManager = false): void
    {
        foreach ($settings as $name => $value) {
            $this->setting($name, $value);
        }
        $this->connection->update('grr_room', ['description' => 'x', ...$room], ['id' => $this->room]);
        if ($isManager) {
            $this->insert('j_user_room', ['login' => 'ALICE', 'id_room' => $this->room]);
        }
        $id = $this->book($start, '11:00', $booking);

        self::assertSame($isAllowed, $this->getJson("/api/bookings/$id")['can']['delete']);
        $this->client->jsonRequest('DELETE', "/api/bookings/$id");

        self::assertResponseStatusCodeSame($isAllowed ? 200 : 403);
        self::assertSame((int) $isAllowed, (int) $this->connection->fetchOne('SELECT supprimer FROM grr_entry WHERE id = ?', [$id]));
    }

    /** @return iterable<string, array<int|string, mixed>> */
    public static function cases(): iterable
    {
        $mine = ['beneficiaire' => 'ALICE'];
        $created = ['create_by' => 'ALICE'];
        yield 'la réservation d’un autre' => [false];
        yield 'la sienne' => [true, $mine];
        yield 'la sienne, ressource verrouillée' => [false, $mine, ['dont_allow_modify' => 'y']];
        yield 'la sienne, ressource à réservation restreinte' => [false, $mine, ['who_can_book' => 0]];
        yield 'créée pour un autre sans en avoir encore le droit' => [false, $created, ['qui_peut_reserver_pour' => '3']];
        yield 'créée pour un autre' => [true, $created, ['qui_peut_reserver_pour' => '2']];
        yield 'commencée' => [false, $mine, [], [], '09:00'];
        yield 'commencée, passé permis' => [true, $mine, ['allow_action_in_past' => 'y'], [], '09:00'];
        yield 'commencée, réglage 1' => [true, $mine, [], ['allow_user_delete_after_begin' => '1'], '09:00'];
        yield 'commencée, seulement modifiable' => [false, $mine, [], ['allow_user_delete_after_begin' => '2'], '09:00'];
        yield 'délai minimal dépassé' => [false, $mine, ['delais_min_resa_room' => 60]];
        yield 'gestionnaire sans droit sur les réservations des autres' => [false, 'isManager' => true];
        yield 'gestionnaire' => [true, 'settings' => ['allow_gestionnaire_modify_del' => '1'], 'isManager' => true];
    }

    /** @param list<string> $kept */
    #[DataProvider('scopes')]
    public function testDeletesASeries(string $scope, array $kept): void
    {
        $ids = [];
        foreach (['2027-03-09', '2027-03-10', '2027-03-11', '2027-03-12'] as $day) {
            $ids[$day] = $this->insertBooking($this->time("$day 10:00"), $this->time("$day 11:00"), ['repeat_id' => 7, 'beneficiaire' => 'ALICE']);
        }
        $this->insert('participants', ['idresa' => $ids['2027-03-12'], 'beneficiaire' => 'BOB', 'cree_par' => 'BOB', 'beneficiaire_ext' => '']);

        $this->client->jsonRequest('DELETE', "/api/bookings/{$ids['2027-03-10']}?scope=$scope");

        self::assertSame(['deleted' => 4 - \count($kept)], $this->responseJson());
        $remaining = $this->connection->fetchFirstColumn('SELECT id FROM grr_entry WHERE repeat_id = 7 AND supprimer = 0 ORDER BY id');
        self::assertSame(array_map(static fn (string $day): int => $ids[$day], $kept), array_map('intval', $remaining));
        self::assertSame(4 - \count($kept), (int) $this->connection->fetchOne("SELECT COUNT(*) FROM grr_log_resa WHERE action = 5 AND identifiant = 'ALICE'"));
        self::assertSame('single' === $scope ? 1 : 0, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM grr_participants'));
    }

    /** @return iterable<string, array{string, list<string>}> */
    public static function scopes(): iterable
    {
        yield 'une seule' => ['single', ['2027-03-09', '2027-03-11', '2027-03-12']];
        yield 'les suivantes' => ['following', ['2027-03-09', '2027-03-10']];
        yield 'toute la série, sauf le passé' => ['series', ['2027-03-09']];
    }
}
