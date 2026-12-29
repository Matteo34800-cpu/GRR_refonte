<?php

declare(strict_types=1);

namespace App\Tests\Administration;

use App\Tests\Support\DatabaseTestCase;

final class DashboardTest extends DatabaseTestCase
{
    private int $area;
    private int $room;

    protected function setUp(): void
    {
        parent::setUp();
        $this->area = $this->createArea();
        $this->room = $this->createRoom($this->area, ['room_name' => 'Salle Mars']);
        $this->createUser('CHEF', ['statut' => 'administrateur']);
        $this->createUser('ALICE');
        $this->createUser('PAUL', ['statut' => 'gestionnaire_utilisateur']);
        $this->insert('j_useradmin_area', ['login' => 'ALICE', 'id_area' => $this->area]);
    }

    public function testTheMenuOnlyShowsWhatOnePersonMayOpen(): void
    {
        $this->setting('fct_crea_cpt', '1');
        $this->getJson('/api/admin/menu', 401);

        $this->login('ALICE');
        $pages = $this->getJson('/api/admin/menu')['pages'];
        self::assertContains('admin_room', $pages);
        self::assertNotContains('admin_user', $pages);
        self::assertNotContains('admin_page_generale', $pages);

        $this->login('PAUL');
        self::assertSame(['admin_accueil', 'admin_user', 'admin_user_demandes', 'admin_groupe', 'admin_view_connexions'], $this->getJson('/api/admin/menu')['pages']);

        $this->createUser('BOB');
        $this->login('BOB');
        $this->getJson('/api/admin/menu', 403);
    }

    public function testWidgetsCountOnlyManagedRooms(): void
    {
        $elsewhere = $this->createRoom($this->createArea());
        foreach ([$this->room, $this->room, $elsewhere] as $index => $room) {
            $this->insert('entry', ['room_id' => $room, 'start_time' => time() - 60, 'end_time' => time() + 3600, 'name' => "Réunion $index", 'beneficiaire' => 'BOB', 'create_by' => 'BOB', 'type' => 'A', 'beneficiaire_ext' => '', 'overload_desc' => '', 'moderate' => 1 === $index ? 1 : 0]);
        }
        $this->login('ALICE');

        $figures = $this->widget('chiffres');
        self::assertSame([2, 1], [$figures['bookingsToday'], $figures['toDo']]);
        self::assertSame(['moderations' => 1, 'bookingRequests' => 0, 'accountRequests' => null], $this->widget('atraiter'));
        self::assertCount(30, $this->widget('activite'));
        self::assertSame(2, array_sum(array_column($this->widget('activite'), 'count')));
        self::assertSame([['name' => 'Salle Mars', 'count' => 2]], $this->widget('topressources')['rooms']);
        self::assertSame(['Réunion 0', 'Réunion 1'], array_column($this->widget('prochaines'), 'title'));
        self::assertSame(['Réunion 1'], array_column($this->widget('moderation'), 'title'));
        $this->getJson('/api/admin/dashboard/widgets/mails', 403);

        // Deux connexions dans la même seconde n'ont pas d'ordre
        $this->connection->executeStatement('UPDATE grr_log SET START = START - INTERVAL 1 MINUTE');
        $this->login('CHEF');
        self::assertSame(3, $this->widget('chiffres')['bookingsToday']);
        self::assertSame([], $this->widget('mails'));
        self::assertSame('CHEF', $this->widget('connexions')[0]['login']);
        self::assertSame(['html' => ''], $this->widget('actualites'));
    }

    public function testTheLayoutIsPersonalThenShared(): void
    {
        $this->login('CHEF');
        self::assertCount(12, $this->getJson('/api/admin/dashboard')['widgets']);
        $this->client->jsonRequest('PUT', '/api/admin/dashboard/default', ['widgets' => [['id' => 'chiffres', 'width' => 12]]]);
        self::assertResponseStatusCodeSame(204);
        $this->client->jsonRequest('PUT', '/api/admin/dashboard', ['widgets' => [['id' => 'mails', 'width' => 4], ['id' => 'chiffres', 'width' => 6]]]);

        $dashboard = $this->getJson('/api/admin/dashboard');
        self::assertSame([['id' => 'mails', 'width' => 3], ['id' => 'chiffres', 'width' => 6]], $dashboard['widgets']);
        self::assertCount(10, $dashboard['hidden']);

        $this->client->jsonRequest('DELETE', '/api/admin/dashboard');
        self::assertSame(['chiffres'], array_column($this->getJson('/api/admin/dashboard')['widgets'], 'id'));

        $this->login('ALICE');
        self::assertFalse($this->getJson('/api/admin/dashboard')['canSetDefault']);
        $this->client->jsonRequest('PUT', '/api/admin/dashboard/default', ['widgets' => []]);
        self::assertResponseStatusCodeSame(403);
    }

    public function testADemoSiteCannotBeChanged(): void
    {
        $this->setting('ActiveModeDemo', '1');
        $this->login('CHEF');
        $this->getJson('/api/admin/dashboard');
        $this->client->jsonRequest('DELETE', '/api/admin/dashboard');
        self::assertResponseStatusCodeSame(403);
        self::assertContains('admin_alerte_demo', array_column($this->widget('anomalies'), 'message'));
    }

    /** @return array<array-key, mixed> */
    private function widget(string $id): array
    {
        return $this->getJson("/api/admin/dashboard/widgets/$id");
    }
}
