<?php

declare(strict_types=1);

namespace App\Tests\Booking;

use App\Tests\Planning\PlanningTestCase;
use App\Tests\Support\SentMails;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\ApplicationTester;
use Symfony\Component\Mailer\Transport\TransportInterface;

/** Alice est connectée, Bob gère la salle et Chef est l'administrateur. */
final class BookingNotificationTest extends PlanningTestCase
{
    private SentMails $sent;

    protected function setUp(): void
    {
        parent::setUp();
        $transport = static::getContainer()->get(TransportInterface::class);
        self::assertInstanceOf(SentMails::class, $transport);
        $this->sent = $transport;
        $this->setting('automatic_mail', '1');
        $this->setting('grr_mail_method', 'smtp');
        $this->setting('grr_url', 'https://grr.example');
        $this->setting('webmaster_email', 'site@example.test');
        $this->setting('grr_mail_from', '');
        $this->setting('fct_drag_drop', '1');
        $this->connection->executeStatement("UPDATE grr_utilisateurs SET email = CONCAT(LOWER(login), '@example.test')");
        $this->clearEntities();
    }

    public function testTellsTheBeneficiaryWhenSomeoneElseActs(): void
    {
        $this->makeBobManager();
        $id = $this->book('10:00', '11:00', ['beneficiaire' => 'ALICE', 'name' => '[b]Cours &amp; TP[/b]']);
        $this->login('BOB');

        $this->move($id, '11:00');

        self::assertSame(['alice@example.test'], $this->sent->recipients());
        $mail = $this->sent->mails[0];
        self::assertSame(['bob@example.test'], [$mail->getReplyTo()[0]->getAddress()]);
        self::assertStringContainsString('mercredi 10 mars 2027 - 11:00', (string) $mail->getHtmlBody());
        self::assertStringContainsString('Cours &amp; TP', (string) $mail->getHtmlBody());
        self::assertStringContainsString('https://grr.example/desinscription?token=', (string) $mail->getHtmlBody());
        self::assertDoesNotMatchRegularExpression('/%[a-z]+%/', $mail->getSubject().$mail->getHtmlBody());
        self::assertSame(['mails_resa_2_2_fr-fr', $id, 2, ''], array_values((array) $this->connection->fetchAssociative('SELECT template, idresa, type, erreur FROM grr_log_mail')));
    }

    public function testDoesNotTellPeopleWhatTheyJustDid(): void
    {
        $this->move($this->book('10:00', '11:00', ['beneficiaire' => 'ALICE']), '11:00');
        self::assertSame([], $this->sent->mails);

        $this->setting('send_always_mail_to_creator', '1');
        $this->move($this->book('10:00', '11:00', ['beneficiaire' => 'ALICE']), '08:00');
        self::assertSame([], $this->sent->mails, 'un déplacement refusé ne prévient personne');
    }

    public function testAsksManagersToModerate(): void
    {
        $this->makeBobManager();
        $this->connection->executeStatement('UPDATE grr_room SET moderate = 1');
        $this->clearEntities();

        $this->move($this->book('10:00', '11:00', ['beneficiaire' => 'ALICE']), '11:00');

        self::assertSame(['alice@example.test', 'bob@example.test'], $this->sent->recipients());
        self::assertSame('site@example.test', $this->sent->mails[0]->getReplyTo()[0]->getAddress());
    }

    public function testTellsFollowersButNotThoseWhoUnsubscribed(): void
    {
        foreach (['BOB', 'ALICE'] as $login) {
            $this->insert('j_mailuser_room', ['login' => $login, 'id_room' => $this->room, 'mail_resa' => 1]);
        }
        $this->connection->executeStatement("UPDATE grr_utilisateurs SET desactive_mail = 1 WHERE login = 'ALICE'");
        $id = $this->book('10:00', '11:00', ['beneficiaire' => 'ALICE']);

        $this->client->request('DELETE', "/api/bookings/$id?scope=single");

        self::assertSame(['bob@example.test'], $this->sent->recipients());
    }

    public function testKeepsFailuresInTheLog(): void
    {
        $this->sent->fails = true;
        $this->setting('send_always_mail_to_creator', '1');

        self::assertSame(204, $this->move($this->book('10:00', '11:00', ['beneficiaire' => 'ALICE']), '11:00'));

        self::assertSame('Serveur injoignable', $this->connection->fetchOne('SELECT erreur FROM grr_log_mail'));
    }

    public function testUnsubscribesWithTheLink(): void
    {
        $this->setting('send_always_mail_to_creator', '1');
        $this->move($this->book('10:00', '11:00', ['beneficiaire' => 'ALICE']), '11:00');
        $token = explode('"', explode('token=', (string) $this->sent->mails[0]->getHtmlBody())[1])[0];
        $this->client->request('POST', '/api/logout');

        self::assertSame(['email' => 'alice@example.test'], $this->getJson("/api/mail-unsubscription?token=$token"));
        $this->client->jsonRequest('POST', '/api/mail-unsubscription', ['token' => $token]);
        self::assertSame(1, (int) $this->connection->fetchOne("SELECT desactive_mail FROM grr_utilisateurs WHERE login = 'ALICE'"));
        $this->getJson('/api/mail-unsubscription?token='.$token.'0', 422);
    }

    public function testDailyTasksRunOnce(): void
    {
        $this->connection->executeStatement('UPDATE grr_room SET delais_option_reservation = 5');
        $yesterday = $this->time('2027-03-09 00:00');
        $expired = $this->insertBooking($this->time('2027-03-12 10:00'), $this->time('2027-03-12 11:00'), ['option_reservation' => $yesterday]);
        $this->insertBooking($yesterday, $yesterday + 3600, ['statut_entry' => 'e', 'beneficiaire' => 'ALICE']);
        $this->insertBooking($this->time('2027-03-13 10:00'), $this->time('2027-03-13 11:00'), ['description' => 'Bientôt']);
        $this->insert('j_mailuser_room', ['login' => 'BOB', 'id_room' => $this->room, 'mail_resa' => 0, 'mail_hebdo' => 1]);

        $this->runDailyTasks();
        self::assertSame(1, (int) $this->connection->fetchOne('SELECT supprimer FROM grr_entry WHERE id = ?', [$expired]));
        self::assertSame(['mails_resa_4_2_fr-fr', 'mails_resa_7_2_fr-fr', 'mails_resa_7_3_fr-fr', 'mails_hebdo_fr-fr'], $this->connection->fetchFirstColumn('SELECT template FROM grr_log_mail'));
        self::assertStringContainsString('Bientôt', (string) $this->sent->mails[3]->getHtmlBody());

        $this->sent->mails = [];
        $this->runDailyTasks();
        self::assertSame([], $this->sent->mails);
    }

    private function runDailyTasks(): void
    {
        $application = new Application(static::getContainer()->get('kernel'));
        $application->setAutoExit(false);
        self::assertSame(0, (new ApplicationTester($application))->run(['app:daily-tasks']));
    }

    private function makeBobManager(): void
    {
        $this->insert('j_user_room', ['login' => 'BOB', 'id_room' => $this->room]);
        $this->setting('allow_gestionnaire_modify_del', '1');
    }

    private function move(int $id, string $time): int
    {
        $this->client->jsonRequest('PUT', "/api/bookings/$id/place", ['date' => self::TODAY, 'time' => $time]);

        return $this->client->getResponse()->getStatusCode();
    }
}
