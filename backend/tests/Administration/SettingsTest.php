<?php

declare(strict_types=1);

namespace App\Tests\Administration;

use App\Tests\Support\DatabaseTestCase;
use App\Tests\Support\SentMails;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Mailer\Transport\TransportInterface;

final class SettingsTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->createUser('CHEF', ['statut' => 'administrateur', 'email' => 'chef@example.org']);
        $this->createUser('ALICE');
        $this->login('CHEF');
    }

    /** @return iterable<string, array{string}> */
    public static function pages(): iterable
    {
        foreach (['admin_page_generale', 'admin_page_compte', 'admin_page_connexion', 'admin_page_stat', 'admin_page_reservation', 'admin_mail_serveur'] as $page) {
            yield $page => [$page];
        }
    }

    #[DataProvider('pages')]
    public function testAPageAcceptsWhatItShows(string $page): void
    {
        $values = $this->getJson("/api/admin/settings/$page")['values'];

        self::assertSame(200, $this->save($page, $values), (string) $this->client->getResponse()->getContent());
        self::assertSame($values, $this->getJson("/api/admin/settings/$page")['values']);
    }

    public function testOnlyAdministratorsChangeSettings(): void
    {
        $this->getJson('/api/admin/settings/admin_accueil', 404);
        $this->login('ALICE');
        $this->getJson('/api/admin/settings/admin_page_generale', 403);
        self::assertSame(403, $this->save('admin_page_generale', []));
    }

    public function testNothingIsSavedWhenOneValueIsRefused(): void
    {
        self::assertSame(422, $this->save('admin_page_generale', ['company' => 'Lycée', 'iframe_sites_autorises' => 'https://ok.fr/page <script>']));
        self::assertNotSame('Lycée', $this->getJson('/api/config')['company']);

        self::assertSame(200, $this->save('admin_page_generale', ['company' => 'Lycée "A"', 'iframe_sites_autorises' => 'https://ok.fr/page; HTTPS://*.a.fr', 'langues_dispo' => ['en-gb', 'xx'], 'default_language' => 'es-es']));
        $config = $this->getJson('/api/config');
        self::assertSame(['Lycée "A"', 'es-es', ['en-gb', 'es-es']], [$config['company'], $config['defaultLocale'], array_column($config['locales'], 'code')]);
        self::assertSame("frame-ancestors 'self' https://ok.fr https://*.a.fr", $this->client->getResponse()->headers->get('Content-Security-Policy'));
        self::assertFalse($this->client->getResponse()->headers->has('X-Frame-Options'));
    }

    public function testHttpsCanBeImposed(): void
    {
        $this->setting('redirection_https', '1');
        $this->client->request('GET', '/login?a=1');

        self::assertSame('https://localhost/login?a=1', $this->client->getResponse()->headers->get('Location'));
    }

    public function testPasswordRulesMustFitInTheLength(): void
    {
        $rules = ['pass_leng' => 6, 'pass_nb_min' => 2, 'pass_nb_maj' => 2, 'pass_nb_ch' => 2, 'pass_nb_sp' => 1];
        self::assertSame(422, $this->save('admin_page_compte', $rules));
        self::assertSame(200, $this->save('admin_page_compte', [...$rules, 'pass_leng' => 7]));

        $this->createUser('BOB', ['email' => 'chef@example.org']);
        self::assertSame(422, $this->save('admin_page_compte', ['mail_user_unique' => true]));
    }

    public function testTwoFactorNeedsWorkingMails(): void
    {
        self::assertSame(422, $this->save('admin_page_connexion', ['ip_autorise' => '192.0.2.1;ici']));
        $this->setting('double_auth', '0');
        $this->setting('grr_mail_method', 'bloque');
        self::assertSame(422, $this->save('admin_page_connexion', ['double_auth' => 1]));

        $this->setting('grr_mail_method', 'smtp');
        $this->setting('webmaster_email', 'site@example.org');
        self::assertSame(200, $this->save('admin_page_connexion', ['double_auth' => 1]));
        self::assertSame('double_auth_admin_test_ok', $this->responseJson()['notices'][0]['text']);
        $sent = static::getContainer()->get(TransportInterface::class);
        self::assertInstanceOf(SentMails::class, $sent);
        self::assertSame(['chef@example.org'], $sent->recipients());

        self::assertSame(200, $this->save('admin_page_connexion', ['double_auth' => 2]));
        self::assertSame([], $this->responseJson()['notices']);
    }

    public function testAShorterPeriodErasesBookingsOnlyOnceConfirmed(): void
    {
        $room = $this->createRoom($this->createArea());
        foreach (['2027-01-10', '2027-06-10'] as $day) {
            $start = (int) strtotime("$day 12:00 UTC");
            $this->insert('entry', ['room_id' => $room, 'start_time' => $start, 'end_time' => $start + 3600, 'name' => $day, 'beneficiaire' => 'BOB', 'create_by' => 'BOB', 'type' => 'A', 'beneficiaire_ext' => '', 'overload_desc' => '']);
        }
        self::assertSame(200, $this->save('admin_page_reservation', ['firstDay' => '2027-01-01', 'lastDay' => '2027-12-31', 'deletesOutsideBookings' => true]));
        $shorter = ['firstDay' => '2027-02-01', 'lastDay' => '2027-12-31', 'periodicite' => false, 'introductionHtml' => '<p>Bonjour</p>'];

        self::assertSame(409, $this->save('admin_page_reservation', $shorter));
        self::assertSame(1, $this->responseJson()['details']['lostBookings']);
        self::assertTrue($this->getJson('/api/admin/settings/admin_page_reservation')['values']['periodicite']);

        self::assertSame(200, $this->save('admin_page_reservation', [...$shorter, 'deletesOutsideBookings' => true]));
        self::assertSame(['2027-06-10'], $this->connection->fetchFirstColumn('SELECT name FROM grr_entry'));
        self::assertSame('<p>Bonjour</p>', $this->getJson('/api/admin/settings/admin_page_reservation')['values']['introductionHtml']);
        self::assertSame(422, $this->save('admin_page_reservation', ['firstDay' => '2027-02-01', 'lastDay' => '2027-01-31']));
    }

    public function testPreferencesOfEveryoneAreReplaced(): void
    {
        $this->connection->executeStatement("UPDATE grr_utilisateurs SET default_style = 'rouge', default_room = 12");
        $this->setting('default_room', '-2');
        foreach (['theme', 'places'] as $preference) {
            $this->client->jsonRequest('POST', "/api/admin/preferences/$preference/sync");
            self::assertResponseStatusCodeSame(204);
        }

        self::assertSame(['default_style' => '', 'default_room' => -2], $this->connection->fetchAssociative("SELECT default_style, default_room FROM grr_utilisateurs WHERE login = 'ALICE'"));
    }

    public function testTheLogoIsReplacedThenRemoved(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'logo').'.png';
        imagepng(imagecreatetruecolor(2, 2), $file);
        $this->client->request('POST', '/api/admin/images/logo', files: ['file' => new UploadedFile($file, 'logo.png', test: true)]);
        self::assertResponseStatusCodeSame(204);
        self::assertSame('/api/images/logo', $this->getJson('/api/config')['logo']);

        $this->client->request('DELETE', '/api/admin/images/logo');
        self::assertNull($this->getJson('/api/config')['logo']);
    }

    /** @param array<string, mixed> $values */
    private function save(string $page, array $values): int
    {
        $this->client->jsonRequest('PUT', "/api/admin/settings/$page", $values);

        return $this->client->getResponse()->getStatusCode();
    }
}
