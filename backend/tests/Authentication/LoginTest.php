<?php

declare(strict_types=1);

namespace App\Tests\Authentication;

use App\Tests\Support\DatabaseTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Security\Core\Role\RoleHierarchyInterface;

final class LoginTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->createUser('ALICE');
    }

    public function testALocalAccountSignsInWithoutCaseSensitivity(): void
    {
        $user = $this->login('alice')['user'];

        self::assertResponseIsSuccessful();
        self::assertSame(['ALICE', 'Alice', "O'Neil"], [$user['login'], $user['firstName'], $user['lastName']]);
        self::assertSame('ALICE', $this->getJson('/api/me')['user']['login']);
    }

    public function testAnonymousVisitorHasNoUser(): void
    {
        self::assertNull($this->getJson('/api/me')['user']);
    }

    public function testADeactivatedAccountLosesItsRightsAtOnce(): void
    {
        $this->updateUser(['statut' => 'administrateur']);
        $this->login('ALICE');
        $this->getJson('/api/admin/dashboard');

        $this->updateUser(['etat' => 'inactif']);

        self::assertNull($this->getJson('/api/me')['user']);
        $this->getJson('/api/admin/dashboard', 401);
    }

    public function testOneRoleIncludesThoseBelow(): void
    {
        $hierarchy = static::getContainer()->get(RoleHierarchyInterface::class);
        self::assertEqualsCanonicalizing(['ROLE_ADMIN', 'ROLE_USER_MANAGER', 'ROLE_USER', 'ROLE_VISITOR'], $hierarchy->getReachableRoleNames(['ROLE_ADMIN']));
        self::assertNotContains('ROLE_ADMIN', $hierarchy->getReachableRoleNames(['ROLE_USER_MANAGER']));
    }

    /** @param callable(string): string $hash */
    #[DataProvider('legacyHashes')]
    public function testOldPasswordFormatsAreAcceptedAndUpgraded(callable $hash): void
    {
        $this->setting('hashpwd2', 'sel');
        $this->updateUser(['password' => $hash('secret')]);

        $this->login('ALICE');

        self::assertResponseIsSuccessful();
        self::assertTrue(password_verify('secret', $this->userColumn('password')));
        self::assertNotNull($this->getJson('/api/me')['user'], 'La session survit au changement de format.');
    }

    /** @return iterable<string, array{callable(string): string}> */
    public static function legacyHashes(): iterable
    {
        yield 'md5' => [static fn (string $password): string => md5($password)];
        yield 'ripemd320 avec sel' => [static fn (string $password): string => hash('ripemd320', 'sel'.$password)];
    }

    /** @param array<string, string> $settings */
    #[DataProvider('refusals')]
    public function testCorrectPasswordCanStillBeRefused(string $error, array $settings = [], string $state = 'actif'): void
    {
        $this->updateUser(['etat' => $state]);
        foreach ($settings as $name => $value) {
            $this->setting($name, $value);
        }

        self::assertSame($error, $this->login('ALICE')['error']);
        self::assertResponseStatusCodeSame(401);
        self::assertSame(0, $this->rowCount('connexion_echec'));

        if ([] !== $settings) {
            $this->updateUser(['statut' => 'administrateur']);
            $this->login('ALICE');
            self::assertResponseIsSuccessful();
        }
    }

    /** @return iterable<string, array{0: string, 1?: array<string, string>, 2?: string}> */
    public static function refusals(): iterable
    {
        yield 'compte inactif' => ['connexion_a_grr_non_autorisee', [], 'inactif'];
        yield 'connexions fermées' => ['msg_login3', ['disable_login' => '1']];
        yield 'adresse IP hors plage' => ['echec_authentification_ip', ['ip_autorise' => '10.0.0.1;192.168.0.0/16']];
        yield 'hors des heures' => ['echec_authentification_horaire', ['horaireconnexionde' => '23:59', 'horaireconnexiona' => '00:00']];
    }

    public function testAllowedIpRange(): void
    {
        $this->setting('ip_autorise', '10.0.0.1;127.0.0.0/8');
        $this->login('ALICE');
        self::assertResponseIsSuccessful();
    }

    public function testTwoFactorIsNeverBypassed(): void
    {
        $this->setting('double_auth', '1');
        $this->login('ALICE');
        self::assertResponseIsSuccessful();

        $this->updateUser(['double_auth' => 'mail']);
        self::assertSame('double_auth_impossible', $this->login('ALICE')['error']);
    }

    public function testExternalAccountCannotUseALocalPassword(): void
    {
        $this->updateUser(['source' => 'ext']);
        self::assertSame('wrong_pwd', $this->login('ALICE')['error']);
    }

    public function testLoginIsBlockedAfterTooManyFailures(): void
    {
        $this->setting('connexion_echecs_max', '2');
        self::assertSame('wrong_pwd', $this->login('ALICE', 'faux')['error']);
        self::assertSame('wrong_pwd', $this->login('alice', 'faux')['error']);

        $refusal = $this->login('ALICE');
        self::assertSame(['compte_bloque_echecs', ['%duree%' => 15]], [$refusal['error'], $refusal['params']]);

        $this->connection->executeStatement('UPDATE grr_connexion_echec SET date_blocage = ?', [time() - 1]);
        $this->login('ALICE');
        self::assertResponseIsSuccessful();
        self::assertSame(0, $this->rowCount('connexion_echec'));
    }

    public function testUnknownLoginLooksLikeAWrongPassword(): void
    {
        self::assertSame('wrong_pwd', $this->login('INCONNU')['error']);
        self::assertSame(1, $this->rowCount('connexion_echec'));
    }

    public function testWeakPasswordMustBeChangedWhenRulesAreEnforced(): void
    {
        $this->setting('pass_change_conditions', '1');
        $this->setting('pass_leng', '12');

        self::assertTrue($this->login('ALICE')['user']['mustChangePassword']);
        self::assertSame('1', $this->userColumn('changepwd'));
    }

    public function testSessionIsLoggedExtendedAndClosed(): void
    {
        $this->login('ALICE');
        $this->connection->executeStatement('UPDATE grr_log SET END = NOW() + INTERVAL 1 MINUTE');
        $this->getJson('/api/me');
        self::assertGreaterThan(50, $this->remainingMinutes(), 'Chaque requête repousse la fin de la session.');

        $this->setting('url_disconnect', 'https://intranet.example.test');
        $this->client->jsonRequest('POST', '/api/logout');
        self::assertSame('https://intranet.example.test', $this->responseJson()['redirectUrl']);
        self::assertSame(0, $this->remainingMinutes());
        self::assertNull($this->getJson('/api/me')['user']);
    }

    public function testExpiredSessionIsClosed(): void
    {
        $this->login('ALICE');
        $this->connection->executeStatement('UPDATE grr_log SET END = NOW() - INTERVAL 1 MINUTE');
        self::assertNull($this->getJson('/api/me')['user']);
        self::assertNull($this->getJson('/api/me')['user']);
    }

    public function testClosingTheSiteEndsOpenSessions(): void
    {
        $this->login('ALICE');
        $this->setting('disable_login', '1');
        self::assertNull($this->getJson('/api/me')['user']);
    }

    private function remainingMinutes(): int
    {
        return $this->intQuery('SELECT TIMESTAMPDIFF(MINUTE, NOW(), END) FROM grr_log');
    }

    private function rowCount(string $table): int
    {
        return $this->intQuery("SELECT COUNT(*) FROM grr_$table");
    }

    private function intQuery(string $sql): int
    {
        $value = $this->connection->fetchOne($sql);
        self::assertIsNumeric($value);

        return (int) $value;
    }

    /** @param array<string, string> $values */
    private function updateUser(array $values): void
    {
        $this->connection->update('grr_utilisateurs', $values, ['login' => 'ALICE']);
        $this->clearEntities();
    }

    private function userColumn(string $column): string
    {
        $value = $this->connection->fetchOne("SELECT $column FROM grr_utilisateurs WHERE login = 'ALICE'");

        return \is_scalar($value) ? (string) $value : '';
    }
}
