<?php

declare(strict_types=1);

namespace App\Tests\Account;

use App\Tests\Support\DatabaseTestCase;
use App\Tests\Support\SentMails;
use Symfony\Component\Mailer\Transport\TransportInterface;

final class PasswordResetTest extends DatabaseTestCase
{
    private const NEW_PASSWORD = 'Nouveau-2027';

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['fct_reinit_mdp' => '1', 'grr_mail_method' => 'smtp', 'grr_url' => 'https://grr.example.test/', 'webmaster_email' => 'site@example.test', 'grr_mail_from' => '', 'pass_leng' => '8', 'mail_user_unique' => '0'] as $name => $value) {
            $this->setting($name, $value);
        }
        $this->createUser('ALICE', ['email' => 'alice@example.test', 'changepwd' => 1]);
    }

    public function testTheLinkChangesThePasswordOnce(): void
    {
        $token = $this->requestToken('alice');
        self::assertSame(200, $this->post('/account', ['token' => $token]));
        self::assertSame(['login' => 'ALICE'], $this->responseJson());
        self::assertSame(422, $this->post('/password', ['token' => $token, 'password' => 'court']));

        self::assertSame(204, $this->post('/password', ['token' => $token, 'password' => self::NEW_PASSWORD]));

        self::assertFalse($this->login('ALICE', self::NEW_PASSWORD)['user']['mustChangePassword']);
        self::assertSame(404, $this->post('/account', ['token' => $token]));
    }

    public function testAnExpiredOrForgedLinkIsRefused(): void
    {
        [$login, , $signature] = explode('.', $this->requestToken('ALICE'));

        self::assertSame(404, $this->post('/account', ['token' => "$login.".(time() - 1).".$signature"]));
        self::assertSame(404, $this->post('/account', ['token' => "$login.".(time() + 999999).".$signature"]));
        self::assertSame(404, $this->post('/account', ['token' => 'n’importe quoi']));
    }

    public function testNothingRevealsWhetherTheAccountExists(): void
    {
        $this->createUser('LDAP', ['email' => 'ldap@example.test', 'source' => 'ext']);

        foreach (['INCONNU', 'LDAP', 'alice@example.test'] as $name) {
            self::assertSame(204, $this->post('', ['loginOrEmail' => $name]));
        }
        self::assertSame([], $this->sent()->recipients());

        $this->setting('mail_user_unique', '1');
        $this->post('', ['loginOrEmail' => 'alice@example.test']);
        self::assertSame(['alice@example.test'], $this->sent()->recipients());
    }

    public function testClosedUnlessTheAdministratorOpensIt(): void
    {
        $token = $this->requestToken('ALICE');
        $this->setting('fct_reinit_mdp', '0');

        $this->getJson('/api/password-reset', 403);
        self::assertSame(403, $this->post('/password', ['token' => $token, 'password' => self::NEW_PASSWORD]));
    }

    private function requestToken(string $login): string
    {
        $this->post('', ['loginOrEmail' => $login, 'locale' => 'fr-fr']);
        preg_match('/token=([^"]+)"/', (string) $this->sent()->mails[0]->getHtmlBody(), $match);

        return $match[1] ?? self::fail('Pas de lien dans le mail.');
    }

    /** @param array<string, string> $body */
    private function post(string $path, array $body): int
    {
        $this->client->jsonRequest('POST', "/api/password-reset$path", $body);

        return $this->client->getResponse()->getStatusCode();
    }

    private function sent(): SentMails
    {
        $transport = static::getContainer()->get(TransportInterface::class);
        self::assertInstanceOf(SentMails::class, $transport);

        return $transport;
    }
}
