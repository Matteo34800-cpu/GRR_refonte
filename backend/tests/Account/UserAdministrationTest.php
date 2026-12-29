<?php

declare(strict_types=1);

namespace App\Tests\Account;

use App\Tests\Support\DatabaseTestCase;
use App\Tests\Support\SentMails;
use Symfony\Component\Mailer\Transport\TransportInterface;

final class UserAdministrationTest extends DatabaseTestCase
{
    private const PASSWORD = 'Mot-De-Passe-42';
    private const DETAILS = [
        'lastName' => 'Dupont', 'firstName' => 'Émile', 'email' => 'emile@example.org', 'status' => 'utilisateur', 'isActive' => true, 'isLocal' => true,
        'preferences' => ['listType' => 'item', 'site' => -1, 'area' => -1, 'room' => -1],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->setting('grr_mail_method', 'smtp');
        $this->setting('webmaster_email', 'site@example.org');
        $this->createUser('CHEF', ['statut' => 'administrateur']);
        $this->createUser('GESTION', ['statut' => 'gestionnaire_utilisateur']);
        $this->createUser('ALICE', ['email' => 'alice@example.org']);
    }

    public function testCreation(): void
    {
        $group = $this->insert('groupes', ['nom' => 'Équipe', 'description' => '']);
        $this->login('GESTION');
        self::assertTrue($this->getJson('/api/admin/users/new')['details']['mustChangePassword']);
        $account = [...self::DETAILS, 'login' => 'emile.dupont', 'password' => self::PASSWORD, 'groups' => [$group, 99], 'sendsMail' => true];

        self::assertSame(422, $this->send('POST', '/api/admin/users', [...$account, 'login' => 'émile dupont']));
        self::assertSame(422, $this->send('POST', '/api/admin/users', [...$account, 'password' => '']));
        self::assertSame(409, $this->send('POST', '/api/admin/users', [...$account, 'login' => 'alice']));
        self::assertSame(403, $this->send('POST', '/api/admin/users', [...$account, 'status' => 'administrateur']));
        self::assertSame(201, $this->send('POST', '/api/admin/users', $account));
        self::assertSame('EMILE.DUPONT', $this->responseJson()['login']);
        self::assertSame(['emile@example.org'], $this->recipients());

        $shown = $this->getJson('/api/admin/users/EMILE.DUPONT');
        self::assertSame(['Émile', [$group]], [$shown['details']['firstName'], $shown['groups']]);
        $this->login('EMILE.DUPONT', self::PASSWORD);
    }

    public function testUserManagersCannotTouchTheirPeers(): void
    {
        $this->login('GESTION');
        $this->getJson('/api/admin/users/CHEF', 403);
        self::assertSame(403, $this->send('DELETE', '/api/admin/users/CHEF'));
        self::assertSame(403, $this->send('PUT', '/api/admin/users/ALICE', [...self::DETAILS, 'status' => 'gestionnaire_utilisateur']));
        self::assertSame(200, $this->send('POST', '/api/admin/users/bulk', ['action' => 'delete', 'logins' => ['CHEF', 'GESTION', 'ALICE']]));
        self::assertSame(1, $this->responseJson()['count']);
        self::assertSame(['ADMINISTRATEUR', 'CHEF', 'GESTION'], self::sorted(array_column($this->getJson('/api/admin/users'), 'login')));
    }

    public function testLosingAStatusLosesItsRights(): void
    {
        $area = $this->createArea();
        $powerful = $this->insert('groupes', ['nom' => 'Chefs', 'description' => '']);
        $this->insert('j_groupadmin_area', ['idgroupes' => $powerful, 'id_area' => $area]);
        $this->insert('utilisateurs_groupes', ['idgroupes' => $powerful, 'login' => 'ALICE']);
        $this->insert('j_useradmin_area', ['login' => 'ALICE', 'id_area' => $area]);
        $this->login('GESTION');
        $list = array_column($this->getJson('/api/admin/users'), null, 'login');
        self::assertSame(['area'], $list['ALICE']['privileges']);
        self::assertTrue($this->getJson('/api/admin/users/ALICE')['privileges']['areas'][0]['administers']);

        // Un gestionnaire ne peut pas la retirer d'un groupe qui administre
        self::assertSame(204, $this->send('PUT', '/api/admin/users/ALICE', [...self::DETAILS, 'groups' => []]));
        self::assertSame(['0', (string) $powerful], array_map(strval(...), $this->connection->fetchFirstColumn('SELECT idgroupes FROM grr_j_useradmin_area ORDER BY 1')));

        self::assertSame(204, $this->send('PUT', '/api/admin/users/ALICE', [...self::DETAILS, 'status' => 'visiteur', 'groups' => []]));
        self::assertSame(0, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM grr_j_useradmin_area'));
    }

    public function testPasswordAndTwoFactorAreResetOnDemand(): void
    {
        $this->setting('double_auth', '1');
        $this->connection->executeStatement("UPDATE grr_utilisateurs SET double_auth = 'mail' WHERE login = 'ALICE'");
        $this->login('CHEF');
        self::assertTrue($this->getJson('/api/admin/users/ALICE')['hasTwoFactor']);
        self::assertSame(204, $this->send('PUT', '/api/admin/users/ALICE', self::DETAILS));
        self::assertSame('mail', $this->connection->fetchOne("SELECT double_auth FROM grr_utilisateurs WHERE login = 'ALICE'"));
        self::assertSame(204, $this->send('PUT', '/api/admin/users/ALICE', [...self::DETAILS, 'password' => self::PASSWORD, 'resetsTwoFactor' => true]));
        $this->login('ALICE', self::PASSWORD);
    }

    public function testOneCannotDeactivateOneself(): void
    {
        $this->login('CHEF');
        self::assertSame(422, $this->send('PUT', '/api/admin/users/CHEF', [...self::DETAILS, 'status' => 'administrateur', 'isActive' => false]));
        self::assertSame(403, $this->send('DELETE', '/api/admin/users/CHEF'));
    }

    public function testAccountRequests(): void
    {
        $this->setting('fct_crea_cpt', '1');
        $this->setting('fct_crea_cpt_statut', '2');
        $request = ['nom' => 'Néant', 'prenom' => 'Zoé', 'email' => 'zoe@example.org', 'telephone' => '', 'mdp' => password_hash(self::PASSWORD, \PASSWORD_DEFAULT), 'commentaire' => '', 'datedemande' => '2026-01-02'];
        $accepted = $this->insert('utilisateurs_demandes', $request);
        $refused = $this->insert('utilisateurs_demandes', $request);
        $this->login('GESTION');
        $page = $this->getJson('/api/admin/account-requests');
        self::assertSame(['utilisateur', 'NEANT.ZOE'], [$page['defaultStatus'], $page['requests'][0]['suggestedLogin']]);

        self::assertSame(422, $this->send('POST', "/api/admin/account-requests/$accepted/accept", ['login' => 'ZOE', 'status' => 'administrateur']));
        self::assertSame(204, $this->send('POST', "/api/admin/account-requests/$accepted/accept", ['login' => 'ZOE', 'status' => 'utilisateur']));
        self::assertSame(['zoe@example.org'], $this->recipients());
        self::assertSame(204, $this->send('POST', "/api/admin/account-requests/$refused/refuse"));
        self::assertSame(404, $this->send('POST', "/api/admin/account-requests/$refused/accept", ['login' => 'ZOE2', 'status' => 'utilisateur']));
        self::assertSame([], $this->getJson('/api/admin/account-requests')['requests']);
        $this->login('ZOE', self::PASSWORD);
    }

    /**
     * @param list<string> $values
     *
     * @return list<string>
     */
    private static function sorted(array $values): array
    {
        sort($values);

        return $values;
    }

    /** @return list<string> */
    private function recipients(): array
    {
        $sent = static::getContainer()->get(TransportInterface::class);
        self::assertInstanceOf(SentMails::class, $sent);

        return $sent->recipients();
    }

    /** @param array<string, mixed> $body */
    private function send(string $method, string $url, array $body = []): int
    {
        $this->client->jsonRequest($method, $url, $body);

        return $this->client->getResponse()->getStatusCode();
    }
}
