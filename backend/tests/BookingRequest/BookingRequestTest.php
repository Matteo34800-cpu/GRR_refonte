<?php

declare(strict_types=1);

namespace App\Tests\BookingRequest;

use App\Tests\Planning\PlanningTestCase;
use App\Tests\Support\SentMails;
use Symfony\Component\Mailer\Transport\TransportInterface;

/** Un visiteur demande la salle, que Bob gère. */
final class BookingRequestTest extends PlanningTestCase
{
    private const REQUEST = [
        'lastName' => "O'Neil", 'firstName' => 'Zoé', 'email' => 'zoe@example.test', 'phone' => '0102030405', 'subject' => "Réunion\n<b>annuelle</b>",
        'date' => '2027-03-12', 'hour' => 10, 'minute' => 30, 'durationMinutes' => 90, 'locale' => 'fr-fr',
    ];

    private SentMails $sent;

    protected function setUp(): void
    {
        parent::setUp();
        $transport = static::getContainer()->get(TransportInterface::class);
        self::assertInstanceOf(SentMails::class, $transport);
        $this->sent = $transport;
        $this->setting('mail_etat_destinataire', '1');
        $this->setting('mail_contact_resa_captcha', '0');
        $this->setting('mail_destinataire', 'accueil@example.test');
        $this->setting('mail_user_destinataire', '1');
        $this->setting('webmaster_email', 'site@example.test');
        $this->setting('grr_mail_from', '');
        $this->setting('grr_mail_method', 'smtp');
        $this->insert('j_user_room', ['login' => 'BOB', 'id_room' => $this->room]);
        $this->client->request('POST', '/api/logout');
    }

    public function testAVisitorSendsARequestThatTheManagerAccepts(): void
    {
        $form = $this->getJson('/api/booking-request-form');
        self::assertSame(['2027-03-10', null, $this->room], [$form['today'], $form['requester'], $form['areas'][0]['rooms'][0]['id']]);
        self::assertSame(204, $this->submit());
        self::assertSame(['accueil@example.test', 'zoe@example.test'], $this->sent->recipients());
        self::assertStringContainsString('12/03/2027 10:30', (string) $this->sent->mails[0]->getHtmlBody());
        self::assertSame(0, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM grr_entry'));

        $this->login('BOB');
        self::assertSame(1, $this->getJson('/api/me')['pendingRequests']);
        $request = $this->getJson('/api/booking-requests')['requests'][0];
        self::assertSame(["Zoé O'Neil", ['date' => '2027-03-12', 'time' => '12:00'], false], [$request['requester']['name'], $request['end'], $request['isPlaceTaken']]);
        self::assertSame(204, $this->decide($request['id'], ['isAccepted' => true]));

        $id = (int) $this->connection->fetchOne('SELECT entry_id FROM grr_demande_resa WHERE statut = 1');
        self::assertSame("Zoé O'Neil", $this->getJson("/api/bookings/$id")['beneficiary']['name']);
        self::assertSame(['Réunion &lt;b&gt;annuelle&lt;/b&gt;', 'A', 'BOB'], $this->connection->fetchNumeric('SELECT name, type, create_by FROM grr_entry WHERE id = ?', [$id]));
        self::assertSame('zoe@example.test', $this->sent->recipients()[2]);
        self::assertSame(404, $this->decide($request['id'], ['isAccepted' => false]));
    }

    public function testRefusesWithAReason(): void
    {
        $this->submit();
        $id = (int) $this->connection->fetchOne('SELECT id FROM grr_demande_resa');
        $this->login('ALICE');
        self::assertSame(404, $this->decide($id, ['isAccepted' => false]));
        $this->getJson('/api/booking-requests', 403);

        $this->login('BOB');
        self::assertSame(204, $this->decide($id, ['isAccepted' => false, 'reason' => 'Travaux']));

        self::assertStringContainsString('Travaux', (string) $this->sent->mails[2]->getHtmlBody());
        self::assertSame([], $this->getJson('/api/booking-requests')['requests']);
    }

    public function testATakenPlaceCannotBeAccepted(): void
    {
        $this->submit();
        $this->insertBooking($this->time('2027-03-12 11:00'), $this->time('2027-03-12 13:00'));
        $this->login('BOB');
        $request = $this->getJson('/api/booking-requests')['requests'][0];

        self::assertTrue($request['isPlaceTaken']);
        self::assertSame(409, $this->decide($request['id'], ['isAccepted' => true]));
    }

    public function testChecksTheRequest(): void
    {
        self::assertSame(422, $this->submit(['email' => 'zoe']));
        self::assertSame(422, $this->submit(['subject' => ' ']));
        self::assertSame(422, $this->submit(['durationMinutes' => 0]));
        self::assertSame(422, $this->submit(['date' => '2028-01-10']));
        $hidden = $this->createRoom($this->createArea(['access' => 'r']));
        self::assertSame(422, $this->submit(['roomId' => $hidden]));

        $this->setting('mail_contact_resa_captcha', '1');
        self::assertSame(422, $this->submit(['captcha' => 'x']));
        self::assertSame('captcha_incorrect', $this->responseJson()['error']);
        $this->client->request('GET', '/api/captcha');
        self::assertResponseHeaderSame('Content-Type', 'image/jpeg');

        $this->setting('mail_etat_destinataire', '0');
        $this->getJson('/api/booking-request-form', 403);
    }

    /** @param array<string, scalar> $changes */
    private function submit(array $changes = []): int
    {
        $this->client->jsonRequest('POST', '/api/booking-request-form', [...self::REQUEST, 'roomId' => $this->room, ...$changes]);

        return $this->client->getResponse()->getStatusCode();
    }

    /** @param array<string, scalar> $decision */
    private function decide(int $id, array $decision): int
    {
        $this->client->jsonRequest('POST', "/api/booking-requests/$id", $decision);

        return $this->client->getResponse()->getStatusCode();
    }
}
