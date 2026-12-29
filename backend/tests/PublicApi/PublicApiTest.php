<?php

declare(strict_types=1);

namespace App\Tests\PublicApi;

use App\Tests\Support\DatabaseTestCase;
use App\Tests\Support\DocumentedAnswers;
use Symfony\Component\Routing\RouterInterface;

final class PublicApiTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->setting('api_actif', '1');
        $this->setting('begin_bookings', '0');
        $this->setting('end_bookings', '2147483647');
        $this->createUser('ALICE');
    }

    public function testAnswersOnlyWhenEnabled(): void
    {
        self::assertSame(1, $this->call('GET', 'status')['data']['api_version']);
        self::assertResponseHeaderSame('X-GRR-API-Version', '1');
        $this->setting('api_actif', '0');
        self::assertSame('api_disabled', $this->refusal('GET', 'status', 503));
    }

    public function testPasswordGivesATokenThatCanBeRevoked(): void
    {
        $answer = $this->call('POST', 'auth/token', ['login' => 'alice', 'password' => 'secret', 'device_name' => 'Borne'], 201)['data'];
        self::assertSame("O'Neil", $answer['user']['last_name']);
        self::assertSame('Borne', $this->connection->fetchOne('SELECT nom FROM grr_api_token'));
        self::assertNotContains($answer['token'], $this->connection->fetchAssociative('SELECT * FROM grr_api_token') ?: []);
        self::assertSame('API REST', $this->connection->fetchOne("SELECT REFERER FROM grr_log WHERE LOGIN = 'ALICE'"));
        self::assertSame([], $this->client->getResponse()->headers->getCookies());

        self::assertSame('ALICE', $this->call('GET', 'me', token: $answer['token'])['data']['login']);
        $this->call('DELETE', 'auth/token', token: $answer['token'], status: 204);
        self::assertSame('invalid_token', $this->refusal('GET', 'me', 401, token: $answer['token']));
        self::assertSame('unauthenticated', $this->refusal('GET', 'me', 401));
        self::assertResponseHeaderSame('WWW-Authenticate', 'Bearer realm="GRR"');
    }

    public function testChangingThePasswordRevokesTokens(): void
    {
        $token = $this->token();
        $this->connection->update('grr_utilisateurs', ['password' => 'autre'], ['login' => 'ALICE']);
        self::assertSame('invalid_token', $this->refusal('GET', 'me', 401, token: $token));
        self::assertSame(0, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM grr_api_token'));
    }

    public function testLoginRulesAlsoApplyToTokens(): void
    {
        $token = $this->token();
        $this->setting('disable_login', '1');
        self::assertSame('login_disabled', $this->refusal('GET', 'me', 403, token: $token));
        self::assertSame('login_disabled', $this->refusal('POST', 'auth/token', 403, ['login' => 'ALICE', 'password' => 'secret']));
        $this->setting('disable_login', '0');
        $this->connection->update('grr_utilisateurs', ['changepwd' => 1], ['login' => 'ALICE']);
        $this->clearEntities();
        self::assertSame('password_change_required', $this->refusal('POST', 'auth/token', 403, ['login' => 'ALICE', 'password' => 'secret']));
    }

    public function testStopsPasswordGuessing(): void
    {
        $this->setting('connexion_echecs_max', '0');
        self::assertSame('validation_failed', $this->refusal('POST', 'auth/token', 422, ['login' => 'ALICE']));
        for ($try = 0; $try < 10; ++$try) {
            self::assertSame('invalid_credentials', $this->refusal('POST', 'auth/token', 401, ['login' => "ALICE$try", 'password' => 'faux']));
        }
        self::assertSame('too_many_attempts', $this->refusal('POST', 'auth/token', 429, ['login' => 'ALICE', 'password' => 'secret']));
        self::assertResponseHeaderSame('Retry-After', '900');
    }

    public function testTwoFactorNeedsAMailServer(): void
    {
        $this->connection->update('grr_utilisateurs', ['double_auth' => 'mail'], ['login' => 'ALICE']);
        $this->setting('double_auth', '1');
        self::assertSame('two_factor_unavailable', $this->refusal('POST', 'auth/token', 403, ['login' => 'ALICE', 'password' => 'secret']));
        self::assertSame('two_factor_expired', $this->refusal('POST', 'auth/token/verify', 401, ['challenge' => 'inconnu', 'code' => '123456']));
        self::assertSame(1, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM grr_api_echec'));
    }

    public function testCatalogShowsOnlyWhatThePersonSees(): void
    {
        $area = $this->createArea();
        $hidden = $this->createArea(['access' => 'r']);
        $room = $this->createRoom($area, ['room_name' => 'A &amp; B']);
        $this->createRoom($area, ['who_can_see' => 6]);
        $token = $this->token();

        $areas = array_column($this->call('GET', 'areas', token: $token)['data'], 'id');
        self::assertContains($area, $areas);
        self::assertNotContains($hidden, $areas);
        self::assertSame('not_found', $this->refusal('GET', "areas/$hidden", 404, token: $token));
        $rooms = $this->call('GET', "areas/$area/rooms", token: $token)['data'];
        self::assertSame([[$room, 'A & B', true]], array_map(static fn (array $found): array => [$found['id'], $found['name'], $found['can_book']], $rooms));
        self::assertSame('time', $this->call('GET', "areas/$area", token: $token)['data']['mode']);
        self::assertSame([], $this->call('GET', 'sites', token: $token)['data']);
    }

    public function testDescribesWhatABookingNeeds(): void
    {
        $this->setting('module_multisite', '1');
        $site = $this->insert('site', ['sitecode' => 'S1', 'sitename' => 'Annexe']);
        $area = $this->createArea();
        $this->insert('j_site_area', ['id_site' => $site, 'id_area' => $area]);
        $this->insert('overload', ['id_area' => $area, 'fieldname' => 'Matériel', 'fieldtype' => 'list', 'fieldlist' => 'Micro|Écran', 'obligatoire' => 'y', 'confidentiel' => 'n', 'affichage' => 'n', 'overload_mail' => 'n', 'mail_spec' => '']);
        $token = $this->token();

        self::assertContains('Annexe', array_column($this->call('GET', 'sites', token: $token)['data'], 'name'));
        self::assertSame([$area], array_column($this->call('GET', "areas?site_id=$site", token: $token)['data'], 'id'));
        self::assertContains('A', array_column($this->call('GET', "areas/$area/types", token: $token)['data'], 'letter'));
        self::assertSame([['Micro', 'Écran']], array_column($this->call('GET', "areas/$area/extra-fields", token: $token)['data'], 'choices'));
        self::assertSame(1, $this->call('DELETE', 'auth/tokens', token: $token)['data']['revoked']);
    }

    public function testBooksListsAndDeletes(): void
    {
        [$area, $room] = $this->place();
        $field = $this->insert('overload', ['id_area' => $area, 'fieldname' => 'Matériel', 'fieldtype' => 'list', 'fieldlist' => 'Micro|Écran', 'obligatoire' => 'y', 'confidentiel' => 'n', 'affichage' => 'n', 'overload_mail' => 'n', 'mail_spec' => '']);
        $token = $this->token();
        $day = $this->day();
        $request = ['room_id' => $room, 'start' => "{$day}T10:00", 'end' => "{$day}T11:00", 'name' => 'Réunion <b>', 'type' => 'a', 'extra_fields' => [$field => 'Micro']];

        $booking = $this->call('POST', 'entries', $request, 201, $token)['data'];
        self::assertSame(['Réunion <b>', 'A', 'ALICE', true, true], [$booking['name'], $booking['type']['letter'], $booking['beneficiary'], $booking['mine'], $booking['can_delete']]);
        self::assertSame([['id' => $field, 'name' => 'Matériel', 'value' => 'Micro']], $booking['extra_fields']);
        self::assertStringEndsWith("/api/v1/entries/{$booking['id']}", (string) $this->client->getResponse()->headers->get('Location'));

        self::assertSame('slot_unavailable', $this->refusal('POST', 'entries', 409, $request, $token));
        self::assertSame([$booking['id']], array_column($this->responseJson()['error']['details']['conflicts'], 'id'));

        self::assertSame([$booking['id']], array_column($this->call('GET', "entries?from=$day&room_id=$room", token: $token)['data'], 'id'));
        self::assertSame([$booking['id']], array_column($this->call('GET', 'me/entries', token: $token)['data'], 'id'));
        $this->createUser('BOB');
        self::assertSame('delete_not_allowed', $this->refusal('DELETE', "entries/{$booking['id']}", 403, token: $this->token('BOB')));
        $this->call('DELETE', "entries/{$booking['id']}", token: $token, status: 204);
        self::assertSame('not_found', $this->refusal('GET', "entries/{$booking['id']}", 404, token: $token));
    }

    public function testExplainsEveryInvalidField(): void
    {
        [$area, $room] = $this->place();
        $token = $this->token();
        $this->refusal('POST', 'entries', 422, ['room_id' => 'x', 'start' => '2026-02-30T10:00', 'end' => 'demain', 'type' => 'ABC', 'notify' => 'non'], $token);
        self::assertSame(['room_id', 'start', 'end', 'name', 'type', 'notify'], array_keys($this->responseJson()['error']['details']['fields']));

        $day = $this->day();
        $request = ['room_id' => $room, 'start' => "{$day}T10:00", 'end' => "{$day}T11:00", 'name' => 'Test', 'type' => 'A'];
        self::assertSame('outside_opening_hours', $this->refusal('POST', 'entries', 422, ['start' => "{$day}T03:00"] + $request, $token));
        self::assertSame('booking_in_past', $this->refusal('POST', 'entries', 422, ['start' => '2020-01-07T10:00', 'end' => '2020-01-07T11:00'] + $request, $token));
        self::assertSame('booking_for_others_not_allowed', $this->refusal('POST', 'entries', 403, ['beneficiary' => 'ADMINISTRATEUR'] + $request, $token));
        self::assertSame('validation_failed', $this->refusal('POST', 'entries', 422, ['extra_fields' => ['99' => 'x']] + $request, $token));
        $this->connection->update('grr_area', ['enable_periods' => 'y'], ['id' => $area]);
        $this->clearEntities();
        self::assertSame('periods_not_supported', $this->refusal('POST', 'entries', 422, $request, $token));
        self::assertSame('invalid_period', $this->refusal('GET', 'entries?from=2026-01-01&to=2027-06-01', 422, token: $token));
    }

    public function testRefusesValuesOfTheWrongKind(): void
    {
        $token = $this->token();
        $this->refusal('POST', 'entries', 422, ['start' => '99999999999999999999', 'end' => 99999999999], $token);
        $fields = $this->responseJson()['error']['details']['fields'];
        self::assertArrayHasKey('start', $fields);
        self::assertArrayHasKey('end', $fields);
        self::assertSame('invalid_field', $this->refusal('GET', 'entries?from=99999999999999999999', 422, token: $token));
        self::assertSame('validation_failed', $this->refusal('POST', 'auth/token', 422, ['login' => ['a'], 'password' => ['b' => 'c']]));
    }

    public function testHidesConfidentialBookings(): void
    {
        [, $room] = $this->place(['confidentiel_resa' => 1]);
        $day = $this->day();
        $this->call('POST', 'entries', ['room_id' => $room, 'start' => "{$day}T10:00", 'end' => "{$day}T11:00", 'name' => 'Secret', 'type' => 'A'], 201, $this->token());
        $this->createUser('BOB');
        [$seen] = $this->call('GET', "entries?from=$day", token: $this->token('BOB'))['data'];
        self::assertSame([true, null, null, null], [$seen['confidential'], $seen['name'], $seen['beneficiary'], $seen['type']]);
    }

    public function testOtherErrorsHaveTheSameForm(): void
    {
        self::assertSame('not_found', $this->refusal('GET', 'inexistant', 404));
        self::assertSame('method_not_allowed', $this->refusal('PUT', 'me', 405));
        $this->client->request('POST', '/api/v1/auth/token', server: ['CONTENT_TYPE' => 'application/json'], content: '{"login": ');
        self::assertSame('invalid_json', $this->responseJson()['error']['code']);
    }

    /**
     * @param array<string, scalar> $room
     *
     * @return array{int, int} domaine et ressource
     */
    private function place(array $room = []): array
    {
        $area = $this->createArea();

        return [$area, $this->createRoom($area, $room)];
    }

    /** Un mardi dans un mois. */
    private function day(): string
    {
        return (new \DateTimeImmutable('+30 days'))->modify('next tuesday')->format('Y-m-d');
    }

    private function token(string $login = 'ALICE'): string
    {
        return $this->call('POST', 'auth/token', ['login' => $login, 'password' => 'secret'], 201)['data']['token'];
    }

    /**
     * @param array<array-key, mixed>|null $body
     *
     * @return array<string, mixed>
     */
    private function call(string $method, string $path, ?array $body = null, int $status = 200, ?string $token = null): array
    {
        $this->client->request(
            $method,
            "/api/v1/$path",
            server: ['CONTENT_TYPE' => 'application/json', ...$token ? ['HTTP_AUTHORIZATION' => "Bearer $token"] : []],
            content: null === $body ? null : json_encode($body, \JSON_THROW_ON_ERROR),
        );
        self::assertSame($status, $this->client->getResponse()->getStatusCode(), (string) $this->client->getResponse()->getContent());
        $this->checkDocumentation($method, $status);

        return 204 === $status ? [] : $this->responseJson();
    }

    /** Chaque réponse obtenue dans ces tests doit être celle que la documentation annonce. */
    private function checkDocumentation(string $method, int $status): void
    {
        $route = $this->client->getRequest()->attributes->get('_route');
        if (null === $route) {
            return;
        }
        $path = (string) static::getContainer()->get(RouterInterface::class)->getRouteCollection()->get($route)?->getPath();
        $documentation = static::getContainer()->get('nelmio_api_doc.generator.default')->generate()->toJson();
        (new DocumentedAnswers(json_decode($documentation, true, flags: \JSON_THROW_ON_ERROR)))
            ->check($method, $path, $status, (string) $this->client->getResponse()->getContent());
    }

    /** @param array<array-key, mixed>|null $body */
    private function refusal(string $method, string $path, int $status, ?array $body = null, ?string $token = null): string
    {
        return $this->call($method, $path, $body, $status, $token)['error']['code'];
    }
}
