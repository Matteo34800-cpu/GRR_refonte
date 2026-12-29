<?php

declare(strict_types=1);

namespace App\Tests\Account;

use App\Tests\Support\DatabaseTestCase;
use App\Tests\Support\SentMails;
use Symfony\Component\Mailer\Transport\TransportInterface;

final class AccountRequestTest extends DatabaseTestCase
{
    private const REQUEST = ['lastName' => "O'Neil", 'firstName' => 'Zoé', 'email' => 'zoe@example.test', 'phone' => '01 02 03 04 05', 'password' => 'Secret-2027', 'comment' => 'Bonjour', 'locale' => 'fr-fr'];

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['fct_crea_cpt' => '1', 'fct_crea_cpt_captcha' => '0', 'pass_leng' => '8', 'grr_mail_method' => 'smtp', 'webmaster_email' => 'site@example.test', 'grr_mail_from' => ''] as $name => $value) {
            $this->setting($name, $value);
        }
        $this->connection->executeStatement("UPDATE grr_utilisateurs SET email = ''");
        $this->createUser('CHEF', ['statut' => 'gestionnaire_utilisateur', 'email' => 'chef@example.test']);
        $this->createUser('ALICE');
    }

    public function testTheRequestWaitsForAManager(): void
    {
        self::assertSame(204, $this->submit());

        $request = $this->connection->fetchAssociative('SELECT * FROM grr_utilisateurs_demandes');
        self::assertIsArray($request);
        self::assertSame(['O&#039;Neil', 0], [$request['nom'], $request['etat']]);
        self::assertTrue(password_verify('Secret-2027', $request['mdp']));
        $sent = static::getContainer()->get(TransportInterface::class);
        self::assertInstanceOf(SentMails::class, $sent);
        self::assertSame(['zoe@example.test', 'chef@example.test'], $sent->recipients());

        $this->login('ALICE');
        self::assertSame(0, $this->getJson('/api/me')['pendingAccountRequests']);
        $this->login('CHEF');
        self::assertSame(1, $this->getJson('/api/me')['pendingAccountRequests']);
    }

    public function testRefusesAnIncompleteRequest(): void
    {
        foreach ([['lastName' => ' '], ['email' => 'zoe'], ['phone' => 'abc'], ['password' => 'zoe']] as $changes) {
            self::assertSame(422, $this->submit($changes));
        }
        $this->setting('fct_crea_cpt_captcha', '1');
        self::assertSame(422, $this->submit());
        $this->setting('fct_crea_cpt', '0');
        self::assertSame(403, $this->submit());
    }

    /** @param array<string, string> $changes */
    private function submit(array $changes = []): int
    {
        $this->client->jsonRequest('POST', '/api/account-request-form', [...self::REQUEST, ...$changes]);

        return $this->client->getResponse()->getStatusCode();
    }
}
