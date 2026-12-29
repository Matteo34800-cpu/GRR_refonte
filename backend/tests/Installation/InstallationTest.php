<?php

declare(strict_types=1);

namespace App\Tests\Installation;

use App\Tests\Support\DatabaseTestCase;

final class InstallationTest extends DatabaseTestCase
{
    private const FILE = __DIR__.'/../../var/test/connect.inc.php';
    private const PREFIX = 'essai';
    private const SITE = ['locale' => 'es-es', 'password' => 'Secret-1234', 'company' => "Lycée A & B; l'O\\", 'timezone' => 'Europe/Madrid', 'email' => 'admin@example.test'];

    /** @var array<string, string> */
    private array $variables;

    protected function setUp(): void
    {
        parent::setUp();
        $this->variables = array_intersect_key($_ENV, ['DATABASE_URL' => '', 'TABLE_PREFIX' => '']);
        $this->clean();
    }

    protected function tearDown(): void
    {
        $this->clean();
        $this->configure($this->variables);
        parent::tearDown();
    }

    public function testInstallsThenClosesTheAssistant(): void
    {
        $this->startWithoutDatabase();
        self::assertSame('not_installed', $this->getJson('/api/config', 503)['error']);

        $state = $this->getJson('/api/installation?langue=es');
        self::assertSame(['missing', 'es-es', 'Instalación de GRR'], [$state['state'], $state['locale'], $state['texts']['titre']]);
        self::assertTrue($state['server']['connectionFile']['isWritable']);

        self::assertContains('grr_test', $this->post('databases', $this->connection())['databases']);
        $this->post('database', ['connection' => $this->connection('grr_test')], 204);
        $this->post('', ['connection' => $this->connection('grr_test'), 'site' => self::SITE], 204);

        $file = (string) file_get_contents(self::FILE);
        self::assertStringContainsString("'grr_test'", $file);
        // L'environnement de test ajoute lui-même « _test » au nom de la base
        file_put_contents(self::FILE, str_replace("'grr_test'", "'grr'", $file));
        $this->restart();
        $config = $this->getJson('/api/config');
        self::assertSame([self::SITE['company'], 'es-es'], [$config['company'], $config['defaultLocale']]);
        $this->client->jsonRequest('POST', '/api/login', ['login' => 'ADMINISTRATEUR', 'password' => 'Secret-1234']);
        self::assertResponseIsSuccessful();

        $state = $this->getJson('/api/installation');
        self::assertSame(['installed', null], [$state['state'], $state['server']]);
        self::assertSame('deja_installe', $this->post('databases', $this->connection(), 403)['error']);
        self::assertSame('deja_installe', $this->post('', ['connection' => $this->connection('grr_test'), 'site' => self::SITE], 403)['error']);
    }

    public function testExplainsWhatIsWrong(): void
    {
        $this->startWithoutDatabase();
        $valid = $this->connection('grr_test');
        self::assertSame('connexion_echec', $this->post('databases', ['password' => 'faux'] + $valid, 422)['error']);
        self::assertSame('invalid_parameters', $this->post('databases', ['port' => 'x'] + $valid, 400)['error']);
        self::assertSame('selection_impossible', $this->post('database', ['connection' => ['database' => 'base_absente'] + $valid], 422)['error']);
        self::assertSame('nom_invalide', $this->post('database', ['connection' => ['tablePrefix' => 'a;b'] + $valid], 422)['error']);
        self::assertSame('nom_invalide', $this->post('database', ['connection' => ['database' => 'a`b'] + $valid, 'isNew' => true], 422)['error']);
        foreach (['court', 'admin@example.test'] as $password) {
            self::assertSame('mdp_erreur', $this->post('', ['connection' => $valid, 'site' => ['password' => $password] + self::SITE], 422)['error']);
        }
        self::assertFileDoesNotExist(self::FILE);
    }

    public function testStaysClosedWhenTheDatabaseIsDown(): void
    {
        $this->configure(['DATABASE_URL' => 'mysql://grr:faux@127.0.0.1:3306/grr?charset=utf8mb4', 'TABLE_PREFIX' => 'grr']);
        $this->restart();
        self::assertSame('unreachable', $this->getJson('/api/installation')['state']);
        self::assertSame('deja_installe', $this->post('databases', $this->connection(), 403)['error']);
        self::assertSame('database_unreachable', $this->getJson('/api/config', 503)['error']);
    }

    public function testSaysWhichTablesAreMissing(): void
    {
        $this->configure(['TABLE_PREFIX' => 'autre']);
        $this->restart();
        $state = $this->getJson('/api/installation');
        self::assertSame('tables_missing', $state['state']);
        self::assertContains('autre_entry', $state['missingTables']);
    }

    private function startWithoutDatabase(): void
    {
        $this->configure(['DATABASE_URL' => '', 'TABLE_PREFIX' => '']);
        $this->restart();
    }

    /** @param array<string, string> $variables */
    private function configure(array $variables): void
    {
        foreach ($variables as $name => $value) {
            $_ENV[$name] = $_SERVER[$name] = $value;
        }
    }

    private function restart(): void
    {
        self::ensureKernelShutdown();
        $this->client = self::createClient();
    }

    private function clean(): void
    {
        @unlink(self::FILE);
        foreach ($this->connection->fetchFirstColumn('SHOW TABLES LIKE ?', [self::PREFIX.'\_%']) as $table) {
            $this->connection->executeStatement("DROP TABLE `$table`");
        }
    }

    /** @return array<string, string|int> */
    private function connection(string $database = ''): array
    {
        return ['host' => '127.0.0.1', 'port' => 3306, 'user' => 'grr', 'password' => 'grr', 'database' => $database, 'tablePrefix' => self::PREFIX];
    }

    /**
     * @param array<string, mixed> $body
     *
     * @return array<string, mixed>
     */
    private function post(string $step, array $body, int $status = 200): array
    {
        $this->client->jsonRequest('POST', rtrim("/api/installation/$step", '/'), $body);
        self::assertResponseStatusCodeSame($status);

        return 204 === $status ? [] : $this->responseJson();
    }
}
