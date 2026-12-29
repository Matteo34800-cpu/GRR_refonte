<?php

declare(strict_types=1);

namespace App\Tests\Report;

use App\Tests\Planning\PlanningTestCase;

final class ReportTest extends PlanningTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->setting('allow_search_level', '1');
        $this->setting('default_report_days', '30');
    }

    public function testFindsBookingsByCondition(): void
    {
        $meeting = $this->book('10:00', '11:00', ['name' => 'Réunion d&#039;équipe']);
        $other = $this->book('08:00', '09:00', ['name' => '100% libre', 'beneficiaire' => '', 'beneficiaire_ext' => 'Zoé Martin|zoe@example.test']);
        $this->book('09:00', '10:00', ['supprimer' => 1]);
        $title = static fn (string $text, bool $contains = true): array => ['field' => 'title', 'contains' => $contains, 'text' => $text];
        $zoe = ['field' => 'beneficiary', 'contains' => true, 'text' => 'zoé'];

        self::assertSame([$other, $meeting], $this->found());
        self::assertSame([$meeting], $this->found([$title("d'équipe")]));
        self::assertSame([$other], $this->found([$title("d'équipe", false)]));
        self::assertSame([$other], $this->found([$title('0%')]));
        self::assertSame([$meeting], $this->found([['field' => 'beneficiary', 'contains' => false, 'text' => 'zoé']]));
        self::assertSame([], $this->found([$zoe, $title('équipe')]));
        self::assertSame([$other, $meeting], $this->found([$zoe, $title('équipe')], matchesAll: false));
        self::assertSame([], $this->found([['field' => 'type', 'contains' => true, 'text' => 'examen']]));
        self::assertSame([$other, $meeting], $this->found([['field' => 'type', 'contains' => true, 'text' => 'cours']]));
    }

    public function testSearchesCustomFields(): void
    {
        $field = $this->insert('overload', ['id_area' => $this->area, 'fieldname' => 'Classe', 'fieldtype' => 'text', 'fieldlist' => '', 'mail_spec' => '', 'affichage' => 'y']);
        $this->insert('overload', ['id_area' => $this->area, 'fieldname' => 'Budget', 'fieldtype' => 'text', 'fieldlist' => '', 'mail_spec' => '', 'affichage' => 'n']);
        $id = $this->book('10:00', '11:00', ['overload_desc' => "@$field@".urlencode('Terminale S')."@/$field@"]);
        $this->book('08:00', '09:00');

        self::assertSame([['id' => $field, 'name' => 'Classe (Domaine)']], $this->getJson('/api/report/form')['customFields']);
        self::assertSame([$id], $this->found([['field' => "custom$field", 'contains' => true, 'text' => 'nale S']]));
    }

    public function testCountsHoursWithinThePeriod(): void
    {
        $this->book('10:00', '11:30', ['beneficiaire' => 'ALICE']);
        $this->insertBooking($this->time('2027-03-09 22:00'), $this->time('2027-03-10 02:00'), ['beneficiaire' => 'ALICE']);
        $this->insertBooking($this->time('2027-03-10 10:00'), $this->time('2027-03-10 11:00'), ['room_id' => $this->createRoom($this->area, ['room_name' => 'Annexe', 'order_display' => 5])]);

        $report = $this->search(['groupBy' => 'beneficiary', 'listsEntries' => false]);

        self::assertSame([3, []], [$report['count'], $report['entries']]);
        self::assertSame(['ALICE', 'BOB'], array_column($report['summaries'][0]['lines'], 'label'));
        self::assertEquals([['count' => 2, 'amount' => 3.5], null], $report['summaries'][0]['lines'][0]['cells']);
        self::assertEquals(['count' => 3, 'amount' => 4.5], $report['summaries'][0]['grandTotal']);
    }

    public function testRespectsRights(): void
    {
        $this->insertBooking($this->time('2027-03-10 10:00'), $this->time('2027-03-10 11:00'), ['room_id' => $this->createRoom($this->createArea(['access' => 'r']))]);
        $this->connection->executeStatement('UPDATE grr_room SET confidentiel_resa = 1 WHERE id = ?', [$this->room]);
        $this->book('08:00', '09:00');
        $this->clearEntities();

        self::assertSame([null], array_column($this->search()['entries'], 'details'));

        $this->setting('allow_search_level', '5');
        $this->getJson('/api/report/form', 403);
    }

    /**
     * @param list<array<string, mixed>> $conditions
     *
     * @return list<int>
     */
    private function found(array $conditions = [], bool $matchesAll = true): array
    {
        return array_column($this->search(['conditions' => $conditions, 'matchesAll' => $matchesAll])['entries'], 'id');
    }

    /**
     * @param array<string, mixed> $criteria
     *
     * @return array<string, mixed>
     */
    private function search(array $criteria = []): array
    {
        $this->client->jsonRequest('POST', '/api/report', ['start' => self::TODAY, 'end' => self::TODAY, ...$criteria]);
        self::assertResponseIsSuccessful();

        return $this->responseJson();
    }
}
