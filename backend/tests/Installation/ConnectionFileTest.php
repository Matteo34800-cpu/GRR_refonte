<?php

declare(strict_types=1);

namespace App\Tests\Installation;

use App\Installation\ConnectionFile;
use App\Installation\ConnectionSettings;
use Doctrine\DBAL\Tools\DsnParser;
use PHPUnit\Framework\TestCase;

final class ConnectionFileTest extends TestCase
{
    private const PATH = __DIR__.'/../../var/connexion-essai.inc.php';

    protected function tearDown(): void
    {
        @unlink(self::PATH);
    }

    public function testKeepsAnyPassword(): void
    {
        $password = "a%40b/c?d#e:f@'\\\"%env(X)% é";
        $file = new ConnectionFile(self::PATH);
        $file->write(new ConnectionSettings('bdd.exemple', 'grr', $password, 3307, 'ecole', 'grr2'));
        $read = $file->read() ?? self::fail('Fichier illisible');

        self::assertSame($password, $read['connection']->password);
        self::assertSame(64, \strlen($read['encryptionKey']));
        $parameters = (new DsnParser(['mysql' => 'pdo_mysql']))->parse($read['connection']->url());
        self::assertSame(['bdd.exemple', 3307, 'grr', $password, 'ecole'], [$parameters['host'] ?? null, $parameters['port'] ?? null, $parameters['user'] ?? null, $parameters['password'] ?? null, $parameters['dbname'] ?? null]);
    }

    public function testReadsAnOldFileAndSendsNothing(): void
    {
        file_put_contents(self::PATH, "<?php\n\$dbHost=\"localhost\";\n\$dbDb=\"grr\";\n\$dbUser=\"u\";\n\$dbPass=\"p\";\n\$gx_cleSecrete=\"cle\";\n?>\n\ntexte");
        $this->expectOutputString('');
        $read = (new ConnectionFile(self::PATH))->read() ?? self::fail('Fichier illisible');
        self::assertSame(['grr', 3306, 'cle'], [$read['connection']->tablePrefix, $read['connection']->port, $read['encryptionKey']]);
    }
}
