<?php

declare(strict_types=1);

namespace App\Tests\Account;

use App\Tests\Support\DatabaseTestCase;

final class AccountTest extends DatabaseTestCase
{
    private const PROFILE = ['lastName' => "O'Neil", 'firstName' => 'Zoé', 'email' => 'zoe@example.test', 'mobilePhone' => '0601020304', 'landlinePhone' => ''];
    private const PREFERENCES = ['listType' => 'select', 'site' => -1, 'area' => -1, 'room' => -2, 'theme' => 'vert', 'locale' => 'en-gb'];

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['profil', 'email', 'telephone', 'mdp', 'affichage', 'domaine', 'theme', 'langue'] as $name) {
            $this->setting("allow_users_modify_$name", '2');
        }
        foreach (['allow_my_reservations' => '1', 'allow_my_connections' => '1', 'pass_leng' => '8', 'mail_user_unique' => '0', 'mail_user_obligatoire' => '0'] as $name => $value) {
            $this->setting($name, $value);
        }
        $this->createUser('ALICE');
    }

    public function testChangesTheProfileAndPreferences(): void
    {
        $this->createArea(['area_name' => 'Ouvert']);
        $this->createArea(['area_name' => 'Fermé', 'access' => 'r']);
        $this->login('ALICE');
        self::assertNotContains('Fermé', array_column($this->getJson('/api/account')['areas'], 'name'));

        self::assertSame(204, $this->put('', [...self::PROFILE, 'preferences' => self::PREFERENCES]));

        $this->clearEntities();
        $account = $this->getJson('/api/account');
        self::assertSame(self::PROFILE, array_intersect_key($account, self::PROFILE));
        self::assertSame(self::PREFERENCES, $account['preferences']);
        self::assertSame('O&#039;Neil', $this->connection->fetchOne("SELECT nom FROM grr_utilisateurs WHERE login = 'ALICE'"));

        $this->client->jsonRequest('DELETE', '/api/account/preferences');
        self::assertSame('', $this->getJson('/api/account')['preferences']['theme']);
    }

    public function testIgnoresWhatTheAdministratorDoesNotAllow(): void
    {
        $this->setting('allow_users_modify_profil', '6');
        $this->setting('allow_users_modify_theme', '6');
        $this->login('ALICE');

        self::assertSame(204, $this->put('', [...self::PROFILE, 'preferences' => self::PREFERENCES]));

        $account = $this->getJson('/api/account');
        self::assertSame(['Alice', 'zoe@example.test', '', 'select'], [$account['firstName'], $account['email'], $account['preferences']['theme'], $account['preferences']['listType']]);
    }

    public function testAnEmailCanBeRequiredAndUnique(): void
    {
        $this->createUser('BOB', ['email' => 'zoe@example.test']);
        $this->setting('mail_user_unique', '1');
        $this->login('ALICE');
        self::assertSame(422, $this->put('', self::PROFILE));
        self::assertSame('mail_user_unique_error', $this->responseJson()['error']);
        self::assertSame(422, $this->put('', [...self::PROFILE, 'email' => 'zoe']));
        self::assertSame('Alice', $this->connection->fetchOne("SELECT prenom FROM grr_utilisateurs WHERE login = 'ALICE'"));
    }

    public function testChangingThePasswordKeepsTheSession(): void
    {
        $this->login('ALICE');
        self::assertSame(422, $this->put('/password', ['current' => 'faux', 'new' => 'Nouveau-2027']));
        self::assertSame(422, $this->put('/password', ['current' => 'secret', 'new' => 'court']));

        self::assertSame(204, $this->put('/password', ['current' => 'secret', 'new' => 'Nouveau-2027']));

        $this->getJson('/api/account');
        self::assertSame('ALICE', $this->login('ALICE', 'Nouveau-2027')['user']['login']);
    }

    public function testAWeakPasswordBlocksEverythingElse(): void
    {
        $this->setting('allow_users_modify_mdp', '6');
        $this->connection->executeStatement("UPDATE grr_utilisateurs SET changepwd = 1, password = ? WHERE login = 'ALICE'", [password_hash('Ancien-2026', \PASSWORD_BCRYPT, ['cost' => 4])]);
        $this->login('ALICE', 'Ancien-2026');
        $this->getJson('/api/account/bookings', 403);

        self::assertSame(204, $this->put('/password', ['current' => 'Ancien-2026', 'new' => 'Nouveau-2027']));

        $this->getJson('/api/account/bookings');
    }

    public function testListsBookingsAndConnections(): void
    {
        $room = $this->createRoom($this->createArea());
        foreach (['Finie' => -7200, 'Prévue' => 7200] as $title => $offset) {
            $this->insert('entry', ['room_id' => $room, 'start_time' => time() + $offset, 'end_time' => time() + $offset + 3600, 'name' => $title, 'beneficiaire' => 'ALICE', 'create_by' => 'ALICE', 'type' => 'A', 'beneficiaire_ext' => '', 'overload_desc' => '']);
        }
        $this->login('ALICE');

        self::assertSame([['Prévue', 'upcoming']], array_map(static fn (array $booking): array => [$booking['title'], $booking['state']], $this->getJson('/api/account/bookings')));
        self::assertSame(['past', 'upcoming'], array_column($this->getJson('/api/account/bookings?all=1'), 'state'));
        self::assertSame(['open'], array_column($this->getJson('/api/account/connections'), 'state'));

        $this->setting('allow_my_connections', '0');
        $this->getJson('/api/account/connections', 403);
    }

    /** @param array<string, mixed> $body */
    private function put(string $path, array $body): int
    {
        $this->client->jsonRequest('PUT', "/api/account$path", $body);

        return $this->client->getResponse()->getStatusCode();
    }
}
