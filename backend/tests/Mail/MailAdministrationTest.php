<?php

declare(strict_types=1);

namespace App\Tests\Mail;

use App\Shared\Security\SecretCipher;
use App\Tests\Support\DatabaseTestCase;
use App\Tests\Support\SentMails;
use Symfony\Component\Mailer\Transport\TransportInterface;

final class MailAdministrationTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->createUser('CHEF', ['statut' => 'administrateur', 'email' => 'chef@example.org']);
        $this->createUser('ALICE', ['nom' => 'Martin', 'prenom' => 'Alice', 'email' => 'alice@example.org']);
        $this->createUser('BOB', ['email' => '']);
        $this->login('CHEF');
    }

    public function testThePasswordIsKeptUntilItIsReplacedOrErased(): void
    {
        self::assertSame(200, $this->saveServer(['grr_mail_Username' => 'grr', 'grr_mail_Password' => 'p&ss <1>']));
        $page = $this->getJson('/api/admin/settings/admin_mail_serveur');
        self::assertNull($page['values']['grr_mail_Password']);
        self::assertTrue($page['context']['hasPassword']);

        self::assertSame(200, $this->saveServer(['grr_mail_Username' => 'grr2', 'grr_mail_Password' => null]));
        self::assertSame('p&ss <1>', static::getContainer()->get(SecretCipher::class)->decrypt($this->stored('grr_mail_Password')));

        self::assertSame(200, $this->saveServer(['grr_mail_Username' => '']));
        self::assertFalse($this->getJson('/api/admin/settings/admin_mail_serveur')['context']['hasPassword']);
        self::assertSame(422, $this->saveServer(['log_mail_jours' => 366]));
    }

    public function testATestMailShowsTheErrorOfTheServer(): void
    {
        self::assertSame(422, $this->send('POST', '/api/admin/test-mail', ['address' => 'dsi@example.org']));
        $this->saveServer(['grr_mail_method' => 'smtp', 'grr_mail_from' => 'grr@example.org']);
        /** @var SentMails $mails */
        $mails = static::getContainer()->get(TransportInterface::class);

        self::assertSame(200, $this->send('POST', '/api/admin/test-mail', ['address' => 'dsi@example.org']));
        self::assertSame(['errors' => []], $this->responseJson());
        self::assertSame(['dsi@example.org'], $mails->recipients());

        self::assertSame(422, $this->send('POST', '/api/admin/test-mail', ['address' => 'dsi']));
        $log = array_values($this->getJson('/api/admin/mail-log'));
        self::assertSame(['grr@example.org', 'dsi@example.org', '', null], [$log[0]['from'], $log[0]['to'], $log[0]['error'], $log[0]['bookingId']]);
        self::assertStringNotContainsString('<', $log[0]['excerpt']);
        self::assertSame('mails_test_fr-fr', $this->getJson("/api/admin/mail-log/{$log[0]['id']}")['template']);
    }

    public function testTheLogIsPurgedWhenAnAdministratorLogsIn(): void
    {
        foreach ([400, 20, 5] as $days) {
            $this->insert('log_mail', ['date' => time() - 86400 * $days, 'de' => 'a', 'a' => "$days jours", 'sujet' => '=?UTF-8?B?w4l0w6k=?=', 'message' => '<script>x</script><p>Été</p>', 'template' => '', 'erreur' => '']);
        }
        $this->setting('log_mail_jours', '10');
        $this->login('ALICE');
        $this->getJson('/api/admin/mail-log', 403);
        self::assertSame(3, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM grr_log_mail'));

        $this->login('CHEF');
        $log = array_values($this->getJson('/api/admin/mail-log'));
        self::assertSame([['5 jours', 'Été']], array_map(static fn (array $mail): array => [$mail['to'], $mail['subject']], $log));
        self::assertSame('<p>Été</p>', $this->getJson("/api/admin/mail-log/{$log[0]['id']}")['html']);
    }

    public function testATemplateIsChangedThenReset(): void
    {
        $initial = $this->getJson('/api/admin/mail-templates/fr-fr');
        self::assertSame([true, false], [$initial['test']['hasDefault'], $initial['test']['isInherited']]);
        self::assertSame(['', false, true], array_values(array_diff_key($this->getJson('/api/admin/mail-templates/fr-ca')['test'], ['body' => 0])));

        $changes = [['locale' => 'fr-fr', 'name' => 'test', 'subject' => 'Essai "1"', 'body' => '<p>Ça marche</p>'], ['locale' => 'fr-ca', 'name' => 'pied', 'subject' => '', 'body' => '']];
        self::assertSame(204, $this->send('PUT', '/api/admin/mail-templates', ['templates' => $changes]));
        self::assertSame(['Essai "1"', '<p>Ça marche</p>'], \array_slice(array_values($this->getJson('/api/admin/mail-templates/fr-fr')['test']), 0, 2));
        self::assertFalse($this->getJson('/api/admin/mail-templates/fr-ca')['pied']['isInherited']);

        self::assertSame(404, $this->send('PUT', '/api/admin/mail-templates', ['templates' => [['locale' => 'fr-fr', 'name' => 'autre', 'subject' => '', 'body' => '']]]));
        self::assertSame(204, $this->send('DELETE', '/api/admin/mail-templates/fr-fr/test'));
        self::assertSame($initial, $this->getJson('/api/admin/mail-templates/fr-fr'));
        self::assertSame(204, $this->send('DELETE', '/api/admin/mail-templates'));
        // Sans texte par défaut dans cette langue, le choix de l'administrateur est gardé
        self::assertFalse($this->getJson('/api/admin/mail-templates/fr-ca')['pied']['isInherited']);
    }

    public function testPeopleFollowARoom(): void
    {
        $room = $this->createRoom($this->createArea());
        $url = "/api/admin/mail-recipients/rooms/$room";
        $before = $this->getJson($url);
        self::assertSame([], $before['followers']);
        self::assertNotContains('BOB', array_column($before['candidates'], 'login'));

        self::assertSame(422, $this->send('POST', $url, ['login' => 'BOB']));
        self::assertSame(204, $this->send('POST', $url, ['login' => 'ALICE']));
        self::assertSame(422, $this->send('POST', $url, ['login' => 'ALICE']));
        self::assertSame('warning_exist', $this->responseJson()['error']);
        self::assertSame(204, $this->send('PUT', "$url/ALICE", ['onEachBooking' => false, 'weekly' => true]));
        self::assertSame([['login' => 'ALICE', 'lastName' => 'Martin', 'firstName' => 'Alice', 'onEachBooking' => false, 'weekly' => true]], $this->getJson($url)['followers']);
        self::assertSame(204, $this->send('DELETE', "$url/ALICE"));
        self::assertSame($before, $this->getJson($url));

        self::assertSame(204, $this->send('PUT', '/api/admin/mail-recipients', ['alwaysConfirms' => true]));
        self::assertTrue($this->getJson('/api/admin/mail-recipients')['alwaysConfirms']);
        $this->login('ALICE');
        $this->getJson($url, 403);
    }

    /** @param array<string, mixed> $values */
    private function saveServer(array $values): int
    {
        return $this->send('PUT', '/api/admin/settings/admin_mail_serveur', $values);
    }

    /** @param array<string, mixed> $body */
    private function send(string $method, string $url, array $body = []): int
    {
        $this->client->jsonRequest($method, $url, $body);

        return $this->client->getResponse()->getStatusCode();
    }

    private function stored(string $setting): string
    {
        return (string) $this->connection->fetchOne('SELECT VALUE FROM grr_setting WHERE NAME = ?', [$setting]);
    }
}
