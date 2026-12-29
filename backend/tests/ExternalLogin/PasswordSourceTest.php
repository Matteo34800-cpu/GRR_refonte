<?php

declare(strict_types=1);

namespace App\Tests\ExternalLogin;

use App\ExternalLogin\ExternalAccounts;
use App\ExternalLogin\ExternalPerson;
use App\ExternalLogin\Ldap\LdapEntry;
use App\ExternalLogin\Ldap\LdapServer;
use App\Tests\Support\DatabaseTestCase;
use App\Tests\Support\FakeLdapServer;
use App\User\UserStatus;
use PHPUnit\Framework\Attributes\TestWith;

final class PasswordSourceTest extends DatabaseTestCase
{
    private FakeLdapServer $ldap;

    protected function setUp(): void
    {
        parent::setUp();
        $ldap = static::getContainer()->get(LdapServer::class);
        self::assertInstanceOf(FakeLdapServer::class, $ldap);
        $this->ldap = $ldap;
        $this->ldap->entries = [
            new LdapEntry('uid=bob', ['uid' => ['bob'], 'sn' => ['élan'], 'givenname' => ['Bob'], 'mail' => ['bob@lycee.fr']]),
            new LdapEntry('uid=eve', ['uid' => ['eve'], 'sn' => ['Eve']]),
            new LdapEntry('cn=profs', ['cn' => ['profs'], 'memberuid' => ['bob']]),
        ];
    }

    public function testTheDirectoryCreatesThenRefreshesAccounts(): void
    {
        $this->useLdap();
        $this->attempt('bob', 'faux', 401, 'wrong_pwd');
        $this->attempt('inconnu', 'faux', 401, 'wrong_pwd');
        self::assertFalse($this->account('BOB'));

        $this->attempt('bob', 'secret de uid=bob');
        self::assertSame(['nom' => 'Élan', 'prenom' => 'Bob', 'email' => 'bob@lycee.fr', 'statut' => 'utilisateur', 'source' => 'ext', 'password' => ''], $this->account('BOB'));

        $this->ldap->entries[0] = new LdapEntry('uid=bob', ['uid' => ['bob'], 'sn' => ['Dupont']]);
        $this->attempt('BOB', 'secret de uid=bob');
        self::assertSame(['Dupont', 'Bob', 'bob@lycee.fr'], \array_slice(array_values($this->account('BOB') ?: []), 0, 3));
    }

    public function testExtraSpacesDoNotMakeAnotherAccount(): void
    {
        $accounts = self::getContainer()->get(ExternalAccounts::class);
        foreach (['bob', ' bob', "bob\n"] as $login) {
            self::assertSame('BOB', $accounts->open(new ExternalPerson($login), UserStatus::Visitor)->getUserIdentifier());
        }
    }

    public function testLocalAccountsNeverDependOnTheDirectory(): void
    {
        $this->useLdap();
        $this->ldap->problem = 'admin_config_ldap_erreur_connexion';
        $this->createUser('EVE');
        $this->attempt('eve', 'secret');
        $this->attempt('eve', 'secret de uid=eve', 401, 'wrong_pwd');
        $this->attempt('bob', 'secret de uid=bob', 401, 'echec_authentification_ldap');
    }

    public function testOnlyMembersOfAllowedGroupsEnter(): void
    {
        $this->useLdap(['se3_liste_groupes_autorises' => 'absent;profs']);
        $this->attempt('bob', 'secret de uid=bob');
        $this->attempt('eve', 'secret de uid=eve', 401, 'connexion_a_grr_non_autorisee');
        self::assertFalse($this->account('EVE'));
    }

    public function testDiagnosticModeExplainsRefusals(): void
    {
        $this->useLdap(['ActiveModeDiagnostic' => '1', 'ldap_champ_recherche' => 'uid']);
        $this->attempt('inconnu', 'x', 401, 'ldap_recherche_identifiant_aucun_resultats');
        $this->ldap->entries[] = $this->ldap->entries[0];
        $this->attempt('bob', 'x', 401, 'ldap_doublon_identifiant');
    }

    #[TestWith(['/imap', ''])]
    #[TestWith(['/pop3', 'pop'])]
    public function testAMailServerChecksPasswords(string $type, string $server): void
    {
        foreach (['imap_statut' => 'visiteur', 'imap_adresse' => '127.0.0.1', 'imap_type' => $type, 'imap_ssl' => '', 'imap_tls' => ''] as $name => $value) {
            $this->setting($name, $value);
        }
        $this->withMailServer($server, fn () => $this->attempt('bob@lycee.fr', 'faux', 401, 'wrong_pwd'));
        $this->withMailServer($server, fn () => $this->attempt('bob@lycee.fr', 'se"cret'));
        self::assertSame(['nom' => 'BOB', 'prenom' => '', 'email' => 'bob@lycee.fr', 'statut' => 'visiteur', 'source' => 'ext', 'password' => ''], array_map(static fn (mixed $value): mixed => 'bob' === $value ? 'BOB' : $value, $this->account('BOB') ?: []));
        $this->attempt('bob@lycee.fr', 'se"cret', 401, 'echec_authentification_imap');
    }

    public function testTheConnectionWizardKeepsThePasswordSecret(): void
    {
        $this->createUser('CHEF', ['statut' => 'administrateur']);
        $this->login('CHEF');
        $form = ['address' => 'ldap://annuaire', 'port' => 389, 'login' => 'cn=grr', 'password' => 'abc', 'usesTls' => false];
        $this->client->jsonRequest('POST', '/api/admin/ldap/paths', $form);
        self::assertSame(['paths' => ['dc=lycee,dc=fr']], $this->responseJson());
        $this->client->jsonRequest('PUT', '/api/admin/ldap', $form + ['base' => 'dc=lycee,dc=fr', 'filter' => '(&(a=b)(c=d))']);
        self::assertResponseIsSuccessful();
        $saved = $this->getJson('/api/admin/ldap');
        self::assertSame(['password' => null, 'hasPassword' => true, 'address' => 'ldap://annuaire', 'port' => 389, 'login' => 'cn=grr', 'usesTls' => false, 'base' => 'dc=lycee,dc=fr', 'filter' => '(&(a=b)(c=d))'], $saved['access']);

        $this->client->jsonRequest('POST', '/api/admin/ldap/paths', ['password' => null] + $form);
        self::assertSame('abc', $this->ldap->access?->password);
        foreach ([['address' => 'ldap://ailleurs'], ['port' => 3890], ['login' => 'cn=autre']] as $change) {
            $this->client->jsonRequest('POST', '/api/admin/ldap/paths', ['password' => null, ...$change] + $form);
            self::assertSame('', $this->ldap->access->password);
        }
        $this->client->jsonRequest('POST', '/api/admin/ldap/paths', ['address' => 'http://annuaire'] + $form);
        self::assertResponseStatusCodeSame(422);
    }

    /** @param array<string, string> $settings */
    private function useLdap(array $settings = []): void
    {
        foreach ($settings + ['ldap_statut' => 'utilisateur', 'ldap_adresse' => 'ldap://annuaire', 'ldap_base' => 'dc=lycee,dc=fr', 'ldap_champ_recherche' => 'cn|uid'] as $name => $value) {
            $this->setting($name, $value);
        }
    }

    private function attempt(string $login, string $password, int $status = 200, string $error = ''): void
    {
        $this->client->jsonRequest('POST', '/api/login', ['login' => $login, 'password' => $password]);
        self::assertResponseStatusCodeSame($status);
        if ('' !== $error) {
            self::assertSame($error, $this->responseJson()['error']);
        }
    }

    /** @return array<string, mixed>|false */
    private function account(string $login): array|false
    {
        return $this->connection->fetchAssociative('SELECT nom, prenom, email, statut, source, password FROM grr_utilisateurs WHERE login = ?', [$login]);
    }

    private function withMailServer(string $kind, \Closure $test): void
    {
        $process = proc_open([\PHP_BINARY, __DIR__.'/../Support/mail-server.php', $kind], [1 => ['pipe', 'w']], $pipes);
        self::assertIsResource($process);
        $this->setting('imap_port', trim((string) fgets($pipes[1])));
        try {
            $test();
        } finally {
            proc_terminate($process);
            proc_close($process);
        }
    }
}
