<?php

declare(strict_types=1);

namespace App\Tests\Authentication;

use App\Tests\Support\DatabaseTestCase;
use App\Tests\Support\SentMails;
use Symfony\Component\Mailer\Transport\TransportInterface;

final class TwoFactorTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        foreach (['double_auth' => '1', 'double_auth_confiance' => '30', 'grr_mail_method' => 'smtp', 'grr_mail_from' => '', 'webmaster_email' => 'site@example.test'] as $name => $value) {
            $this->setting($name, $value);
        }
        $this->createUser('ALICE', ['email' => 'alice@example.test', 'double_auth' => 'mail']);
    }

    public function testTheCodeOpensTheSessionOnce(): void
    {
        self::assertSame(['needsCode' => true], $this->login('ALICE'));
        self::assertNull($this->getJson('/api/me')['user']);
        self::assertSame('al***@example.test', $this->getJson('/api/login/code')['email']);
        $code = $this->sentCode();
        self::assertStringNotContainsString($code, (string) $this->connection->fetchOne('SELECT message FROM grr_log_mail'));

        self::assertSame(200, $this->post('/login/code', ['code' => substr($code, 0, 3).' '.substr($code, 3)]));

        self::assertSame('ALICE', $this->getJson('/api/me')['user']['login']);
        self::assertSame(410, $this->post('/login/code', ['code' => $code]));
    }

    public function testATrustedDeviceSkipsTheCodeUntilThePasswordChanges(): void
    {
        $this->login('ALICE');
        self::assertSame(200, $this->post('/login/code', ['code' => $this->sentCode(), 'trustDevice' => true]));
        self::assertCount(1, $this->getJson('/api/account/two-factor')['devices']);

        self::assertSame('ALICE', $this->login('ALICE')['user']['login']);

        $this->connection->executeStatement("UPDATE grr_utilisateurs SET password = ? WHERE login = 'ALICE'", [password_hash('autre', \PASSWORD_BCRYPT, ['cost' => 4])]);
        $this->clearEntities();
        self::assertSame(['needsCode' => true], $this->login('ALICE', 'autre'));
    }

    public function testWrongCodesEndTheRequest(): void
    {
        $this->setting('connexion_echecs_max', '0');
        $this->login('ALICE');
        $wrong = '000000' === $this->sentCode() ? '111111' : '000000';
        for ($attempt = 1; $attempt <= 4; ++$attempt) {
            self::assertSame(422, $this->post('/login/code', ['code' => $wrong]));
        }

        self::assertSame(410, $this->post('/login/code', ['code' => $wrong]));
        self::assertSame(410, $this->post('/login/code', ['code' => $this->sentCode()]));
    }

    public function testWrongCodesAlsoBlockTheAccount(): void
    {
        $this->setting('connexion_echecs_max', '2');
        $this->login('ALICE');
        $this->post('/login/code', ['code' => 'faux']);
        $this->post('/login/code', ['code' => 'faux']);

        self::assertSame(422, $this->post('/login/code', ['code' => $this->sentCode()]));
        self::assertSame('compte_bloque_echecs', $this->responseJson()['error']);
    }

    public function testANewCodeMustWait(): void
    {
        $this->login('ALICE');
        $first = $this->sentCode();
        self::assertSame(422, $this->post('/login/code/resend'));
        $this->connection->executeStatement('UPDATE grr_double_auth_code SET date_envoi = date_envoi - 61');

        self::assertSame(204, $this->post('/login/code/resend'));

        self::assertCount(2, $this->mails()->mails);
        self::assertSame($first === $this->sentCode() ? 200 : 422, $this->post('/login/code', ['code' => $first]));
    }

    public function testAStrongPasswordIsNotFlaggedByTheCodeStep(): void
    {
        $this->setting('pass_change_conditions', '1');
        $this->setting('pass_leng', '4');
        $this->login('ALICE');
        $this->post('/login/code', ['code' => $this->sentCode()]);

        self::assertFalse($this->getJson('/api/me')['user']['mustChangePassword']);
    }

    public function testNoCodeMeansNoSession(): void
    {
        $this->mails()->fails = true;
        self::assertSame('double_auth_envoi_erreur', $this->login('ALICE')['error']);
        $this->setting('grr_mail_method', 'bloque');
        self::assertSame('double_auth_impossible', $this->login('ALICE')['error']);
        self::assertNull($this->getJson('/api/me')['user']);
    }

    public function testActivationNeedsACode(): void
    {
        $this->createUser('BOB', ['email' => 'bob@example.test']);
        $this->login('BOB');
        self::assertFalse($this->getJson('/api/account/two-factor')['isActive']);
        self::assertSame(410, $this->post('/account/two-factor', ['code' => '123456']));

        self::assertSame(204, $this->post('/account/two-factor/code'));
        self::assertSame(204, $this->post('/account/two-factor', ['code' => $this->sentCode()]));

        self::assertTrue($this->getJson('/api/account/two-factor')['isActive']);
        $this->client->jsonRequest('DELETE', '/api/account/two-factor');
        self::assertFalse($this->getJson('/api/account/two-factor')['isActive']);
    }

    public function testAMandatoryProtectionCannotBeRemoved(): void
    {
        $this->setting('double_auth', '2');
        $this->createUser('CHEF', ['email' => 'chef@example.test', 'statut' => 'administrateur']);
        self::assertSame(['needsCode' => true], $this->login('CHEF'));
        $this->post('/login/code', ['code' => $this->sentCode()]);

        $this->client->jsonRequest('DELETE', '/api/account/two-factor');

        self::assertResponseStatusCodeSame(403);
    }

    private function sentCode(): string
    {
        $mails = $this->mails()->mails;
        self::assertNotEmpty($mails);
        preg_match('/\b\d{6}\b/', (string) $mails[\count($mails) - 1]->getTextBody(), $matches);

        return $matches[0] ?? self::fail('Aucun code dans le mail');
    }

    private function mails(): SentMails
    {
        $transport = self::getContainer()->get(TransportInterface::class);
        self::assertInstanceOf(SentMails::class, $transport);

        return $transport;
    }

    /** @param array<string, mixed> $body */
    private function post(string $path, array $body = []): int
    {
        $this->client->jsonRequest('POST', "/api$path", $body);

        return $this->client->getResponse()->getStatusCode();
    }
}
