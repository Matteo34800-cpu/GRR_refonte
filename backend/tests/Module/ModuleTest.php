<?php

declare(strict_types=1);

namespace App\Tests\Module;

use App\Module\Modules;
use App\Task\DailyTasks;
use App\Tests\Support\DatabaseTestCase;
use App\Tests\Support\GreetingModule;

final class ModuleTest extends DatabaseTestCase
{
    private const URL = '/api/admin/modules';

    private GreetingModule $module;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createUser('CHEF', ['statut' => 'administrateur', 'prenom' => 'Zoé']);
        $this->login('CHEF');
        $module = static::getContainer()->get(Modules::class)->all()['bonjour'];
        self::assertInstanceOf(GreetingModule::class, $module);
        $this->module = $module;
    }

    public function testAModuleDoesNothingUntilItIsActive(): void
    {
        self::assertSame([], $this->getJson('/api/module-content'));
        self::assertSame(
            [['id' => 'bonjour', 'name' => 'Bonjour', 'summary' => 'Salue les visiteurs', 'version' => '1.0', 'author' => '', 'licence' => '', 'isInstalled' => false, 'isActive' => false, 'hasSettings' => true]],
            $this->rows(),
        );
        $this->getJson(self::URL.'/bonjour/settings', 404);
        $this->runTasks();
        self::assertSame(0, $this->module->runs);

        $this->activate(true);
        self::assertSame(['login-page' => [], 'login-link' => [], 'header' => ['Bonjour Zoé'], 'room-form' => ['Ressource 4']], $this->getJson('/api/module-content?room=4'));
        $this->runTasks();
        self::assertSame(1, $this->module->runs);

        $this->activate(false);
        self::assertSame([true], array_column($this->rows(), 'isInstalled'));
        self::assertSame([], $this->getJson('/api/module-content'));
    }

    public function testSecretsOfAModuleAreNeverShown(): void
    {
        $this->activate(true);
        $this->client->jsonRequest('PUT', self::URL.'/bonjour/settings', ['text' => '<Salut>', 'key' => 'abc', 'loud' => '1']);
        self::assertResponseStatusCodeSame(204);
        self::assertSame(['&lt;Salut&gt; Zoéabc'], $this->getJson('/api/module-content')['header']);
        $fields = array_column($this->getJson(self::URL.'/bonjour/settings')['fields'], null, 'name');
        self::assertSame([null, true, '1'], [$fields['key']['value'], $fields['key']['hasStored'], $fields['loud']['value']]);
        $this->client->jsonRequest('PUT', self::URL.'/bonjour/settings', ['loud' => 'oui']);
        self::assertResponseStatusCodeSame(400);

        $this->createUser('ALICE');
        $this->login('ALICE');
        $this->getJson(self::URL, 403);
    }

    public function testAModuleInTroubleDoesNotBlockBookings(): void
    {
        $this->activate(true);
        $room = $this->createRoom($this->createArea());
        $start = strtotime('2035-01-02 10:00 Europe/Paris');
        $id = $this->insert('entry', ['room_id' => $room, 'start_time' => $start, 'end_time' => $start + 3600, 'name' => '', 'create_by' => 'CHEF', 'beneficiaire' => 'CHEF', 'type' => 'A']);
        $this->client->jsonRequest('DELETE', "/api/bookings/$id");
        self::assertResponseIsSuccessful();
        self::assertSame([['Deleted', $id]], $this->module->changes);
    }

    /** @return list<mixed> ce que l'administrateur voit du module, parmi ceux de ce serveur */
    private function rows(): array
    {
        return array_values(array_filter($this->getJson(self::URL), static fn (mixed $row): bool => \is_array($row) && 'bonjour' === $row['id']));
    }

    private function activate(bool $isActive): void
    {
        $this->client->jsonRequest('PUT', self::URL.'/bonjour', ['isActive' => $isActive]);
        self::assertResponseStatusCodeSame(204);
    }

    private function runTasks(): void
    {
        $tasks = static::getContainer()->get(DailyTasks::class);
        self::assertInstanceOf(DailyTasks::class, $tasks);
        $tasks->run();
    }
}
