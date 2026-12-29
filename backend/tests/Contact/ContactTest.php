<?php

declare(strict_types=1);

namespace App\Tests\Contact;

use App\Tests\Support\DatabaseTestCase;
use App\Tests\Support\SentMails;
use Symfony\Component\Mailer\Transport\TransportInterface;

final class ContactTest extends DatabaseTestCase
{
    private const MESSAGE = ['replyTo' => 'zoe@example.test', 'subject' => 'Clé perdue', 'message' => "Bonjour,\n<b>merci</b>"];

    private SentMails $sent;

    protected function setUp(): void
    {
        parent::setUp();
        $transport = static::getContainer()->get(TransportInterface::class);
        self::assertInstanceOf(SentMails::class, $transport);
        $this->sent = $transport;
        $this->setting('grr_mail_method', 'smtp');
        $this->setting('webmaster_email', 'site@example.test');
        $this->setting('technical_support_email', '');
        $this->setting('envoyer_email_avec_formulaire', '1');
        $this->setting('display_level_email', '2');
        $this->createUser('ALICE', ['email' => 'alice@example.test']);
    }

    public function testAnyoneCanWriteToTheAdministrator(): void
    {
        self::assertSame(204, $this->send(['target' => 'contact_administrateur', 'isAccount' => false]));

        self::assertSame(['site@example.test'], $this->sent->recipients());
        self::assertSame('GRR : avis - Clé perdue', $this->sent->mails[0]->getSubject());
        self::assertSame('zoe@example.test', $this->sent->mails[0]->getReplyTo()[0]->getAddress());
        self::assertStringContainsString('&lt;b&gt;merci&lt;/b&gt;', (string) $this->sent->mails[0]->getHtmlBody());
        self::assertSame(422, $this->send(['target' => 'contact_administrateur', 'isAccount' => false, 'subject' => ' ']));
        self::assertSame(422, $this->send(['target' => 'contact_support', 'isAccount' => false]));
    }

    public function testOnlyThoseWhoSeeAddressesCanWriteToAnAccount(): void
    {
        $target = ['target' => 'ALICE', 'isAccount' => true];
        self::assertSame(422, $this->send($target));

        $this->createUser('BOB', ['email' => 'bob@example.test']);
        $this->login('BOB');
        self::assertSame('bob@example.test', $this->getJson('/api/contact')['sender']['email']);
        self::assertSame(204, $this->send($target));
        self::assertSame(['alice@example.test'], $this->sent->recipients());

        $this->sent->fails = true;
        self::assertSame(503, $this->send($target));
    }

    /** @param array<string, scalar> $values */
    private function send(array $values): int
    {
        $this->client->jsonRequest('POST', '/api/contact', [...self::MESSAGE, ...$values]);

        return $this->client->getResponse()->getStatusCode();
    }
}
