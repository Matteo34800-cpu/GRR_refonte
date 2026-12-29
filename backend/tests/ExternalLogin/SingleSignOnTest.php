<?php

declare(strict_types=1);

namespace App\Tests\ExternalLogin;

use App\Tests\Support\DatabaseTestCase;
use App\Tests\Support\HttpAnswers;

final class SingleSignOnTest extends DatabaseTestCase
{
    private const SUCCESS = '<cas:serviceResponse xmlns:cas="http://www.yale.edu/tp/cas"><cas:authenticationSuccess><cas:user>bob</cas:user><cas:attributes><cas:sn>Dupont</cas:sn><cas:lang>en</cas:lang><cas:job>PROF</cas:job></cas:attributes></cas:authenticationSuccess></cas:serviceResponse>';
    private const FAILURE = '<cas:serviceResponse xmlns:cas="http://www.yale.edu/tp/cas"><cas:authenticationFailure code="INVALID_TICKET"/></cas:serviceResponse>';
    private const SAML = '<Envelope><Response><Status><StatusCode Value="samlp:Success"/></Status><Assertion><AttributeStatement><Subject><NameIdentifier>bob</NameIdentifier></Subject><Attribute AttributeName="sn"><AttributeValue>Dupont</AttributeValue></Attribute></AttributeStatement><AuthenticationStatement><Subject><NameIdentifier>bob</NameIdentifier></Subject></AuthenticationStatement></Assertion></Response></Envelope>';

    protected function setUp(): void
    {
        parent::setUp();
        $settings = ['sso_statut' => 'cas_visiteur', 'cas_serveur' => 'cas.lycee.fr', 'cas_port' => '443', 'cas_racine' => '/cas', 'cas_version' => 'CAS_VERSION_3_0', 'grr_url' => 'https://grr.lycee.fr/',
            'cas_nom' => 'sn', 'cas_language' => 'lang', 'cas_code_fonction' => 'job', 'cas_libelle_fonction' => 'job'];
        foreach ($settings as $name => $value) {
            $this->setting($name, $value);
        }
    }

    public function testCasOpensTheRequestedPage(): void
    {
        $this->setting('sso_ac_corr_profil_statut', '1');
        $this->insert('correspondance_statut', ['code_fonction' => 'PROF', 'libelle_fonction' => 'Professeur', 'statut_grr' => 'utilisateur']);
        $this->client->request('GET', '/api/sso/login?url='.urlencode('/jour?area=1'));
        self::assertResponseRedirects('https://cas.lycee.fr:443/cas/login?service=https%3A%2F%2Fgrr.lycee.fr%2Fapi%2Fsso%2Fcas');

        $asked = $this->answer(self::SUCCESS);
        $this->client->request('GET', '/api/sso/cas?ticket=ST-1');
        self::assertResponseRedirects('/jour?area=1');
        self::assertSame(['https://cas.lycee.fr/cas/p3/serviceValidate?service=https%3A%2F%2Fgrr.lycee.fr%2Fapi%2Fsso%2Fcas&ticket=ST-1'], $asked->urls);
        self::assertSame(['Dupont', 'en-gb', 'utilisateur'], $this->connection->fetchNumeric("SELECT nom, default_language, statut FROM grr_utilisateurs WHERE login = 'BOB'"));

        $this->setting('cacher_lien_deconnecter', '1');
        $this->setting('Url_portail_sso', 'https://portail.fr');
        self::assertSame(['isOffered' => false, 'portalUrl' => 'https://portail.fr'], $this->getJson('/api/me')['signOut']);

        // Le serveur CAS annonce la déconnexion
        $this->client->request('POST', '/api/sso/cas', ['logoutRequest' => '<samlp:LogoutRequest xmlns:samlp="p"><samlp:SessionIndex>ST-1</samlp:SessionIndex></samlp:LogoutRequest>']);
        self::assertResponseStatusCodeSame(204);
        self::assertNull($this->getJson('/api/me')['user']);
    }

    public function testOtherCasProtocols(): void
    {
        foreach (['SAML_VERSION_1_1' => self::SAML, 'CAS_VERSION_1_0' => "yes\nbob\n"] as $version => $answer) {
            $this->setting('cas_version', $version);
            $this->answer($answer);
            $this->client->request('GET', '/api/sso/cas?ticket=ST-1');
            self::assertResponseRedirects('/');
            self::assertSame('Dupont', $this->getJson('/api/me')['user']['lastName']);
        }
    }

    public function testARefusedTicketOpensNothing(): void
    {
        foreach ([self::FAILURE, '', '<!DOCTYPE x [<!ENTITY e SYSTEM "file:///etc/passwd">]><x>&e;</x>'] as $answer) {
            $this->answer($answer);
            $this->client->request('GET', '/api/sso/cas?ticket=ST-1');
            self::assertResponseRedirects('/login?local=&refus=echec_authentification_cas');
        }
        self::assertNull($this->getJson('/api/me')['user']);

        // Un compte propre à GRR ne s'ouvre pas par CAS, et l'adresse de retour reste dans GRR
        $this->createUser('BOB');
        $this->client->request('GET', '/api/sso/login?silent=1&url='.urlencode('//pirate.fr'));
        self::assertStringEndsWith('&gateway=true', (string) $this->client->getResponse()->headers->get('Location'));
        $this->answer(self::SUCCESS);
        $this->client->request('GET', '/api/sso/cas?ticket=ST-1');
        self::assertResponseRedirects('/login?local=&refus=importation_impossible');
        $this->client->request('GET', '/api/sso/cas');
        self::assertResponseRedirects('/');
    }

    public function testTheWebServerIdentifiesPeople(): void
    {
        foreach (['sso_statut' => 'http_visiteur', 'http_champ_nom' => 'SN', 'http_champ_email' => 'MAIL', 'http_sso_domain' => 'lycee.fr', 'http_sso_statut_domain' => 'utilisateur'] as $name => $value) {
            $this->setting($name, $value);
        }
        // Ce qu'un visiteur envoie lui-même ne compte pas
        $this->client->request('GET', '/api/sso/login', server: ['PHP_AUTH_USER' => 'ADMINISTRATEUR', 'HTTP_REMOTE_USER' => 'ADMINISTRATEUR']);
        self::assertResponseRedirects('/login?local=&refus=connexion_a_grr_non_autorisee');

        $this->client->request('GET', '/api/sso/login', server: ['REMOTE_USER' => 'bob', 'SN' => 'Dupont', 'MAIL' => 'bob@lycee.fr']);
        self::assertResponseRedirects('/');
        self::assertSame(['Dupont', 'utilisateur'], $this->connection->fetchNumeric("SELECT nom, statut FROM grr_utilisateurs WHERE login = 'BOB'"));
        $this->client->request('GET', '/api/sso/cas?ticket=ST-1');
        self::assertResponseStatusCodeSame(404);
    }

    private function answer(string $body): HttpAnswers
    {
        $answers = static::getContainer()->get(HttpAnswers::class);  // @phpstan-ignore symfonyContainer.serviceNotFound
        self::assertInstanceOf(HttpAnswers::class, $answers);
        $answers->body = $body;

        return $answers;
    }
}
