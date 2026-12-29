<?php

declare(strict_types=1);

namespace App\Tests\Administration;

use App\Settings\CustomStyles;
use App\Tests\Support\DatabaseTestCase;

final class AppearanceTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->createUser('CHEF', ['statut' => 'administrateur']);
        $this->createUser('GESTION', ['statut' => 'gestionnaire_utilisateur']);
        $this->login('CHEF');
    }

    protected function tearDown(): void
    {
        self::getContainer()->get(CustomStyles::class)->writeCss('');
        parent::tearDown();
    }

    public function testChoosesTheColorsOfTheCustomTheme(): void
    {
        $page = '/api/admin/settings/admin_couleurs';
        self::assertNull($this->getJson('/api/config')['customColors']);
        self::assertSame('#337AB7', $this->getJson($page)['values']['sp_header_text']);

        self::assertSame(422, $this->send('PUT', $page, ['sp_header_text' => 'red;}']));
        self::assertSame(200, $this->send('PUT', $page, ['sp_header_text' => '#a1c', 'sp_cal_current_day_color' => '#123456']));
        self::assertSame('#aa11cc', $this->getJson($page)['values']['sp_header_text']);
        self::assertSame(":root {\n  --header-text: #aa11cc;\n  --cal-current-day-col: #123456;\n}\n", $this->sheet('customColors'));

        self::assertSame(204, $this->send('DELETE', '/api/admin/styles/colors'));
        self::assertNull($this->getJson('/api/config')['customColors']);
    }

    public function testAddsCss(): void
    {
        foreach (['a{}</style><script>', '@import "x"', 'a{background:url(JavaScript:x)}', 'a{width:expression(1)}'] as $css) {
            self::assertSame(422, $this->send('PUT', '/api/admin/styles/css', ['css' => $css]), $css);
        }
        $css = "a > b { color: red; }\n@media (width < 600px) { a { color: blue; } }";
        self::assertSame(204, $this->send('PUT', '/api/admin/styles/css', ['css' => $css]));
        self::assertSame($css, $this->sheet('customCss'));
        self::assertSame($css, $this->getJson('/api/admin/settings/admin_couleurs')['context']['css']);

        self::assertSame(204, $this->send('PUT', '/api/admin/styles/css', ['css' => ' ']));
        self::assertNull($this->getJson('/api/config')['customCss']);
    }

    public function testManagesLinks(): void
    {
        $this->connection->executeStatement('DELETE FROM grr_page WHERE emplacement > 0');
        $link = ['title' => "L'été", 'url' => 'page?a=1&b=2', 'minimumStatus' => 'administrateur', 'opensNewTab' => false, 'order' => 2];
        self::assertSame(201, $this->send('POST', '/api/admin/links', ['place' => 1, ...$link]));
        self::assertSame(201, $this->send('POST', '/api/admin/links', ['place' => 2, ...$link]));
        self::assertSame(422, $this->send('POST', '/api/admin/links', ['place' => 1, ...$link, 'url' => "java\tscript:alert(1)"]));
        self::assertSame(422, $this->send('POST', '/api/admin/links', ['place' => 1, ...$link, 'title' => ' ']));

        [$header, $login] = array_values($this->getJson('/api/admin/links'));
        self::assertSame($link, array_diff_key($header['links'][0], ['id' => 0]));
        self::assertSame('nc', $login['links'][0]['minimumStatus']);
        self::assertSame([['label' => "L'été", 'url' => 'page?a=1&b=2', 'opensNewTab' => false]], $this->getJson('/api/me')['headerLinks']);

        $url = '/api/admin/links/'.$header['links'][0]['id'];
        self::assertSame(204, $this->send('PUT', $url, [...$link, 'title' => 'Aide']));
        self::assertSame('Aide', array_values($this->getJson('/api/admin/links'))[0]['links'][0]['title']);
        self::assertSame(204, $this->send('DELETE', $url));
        self::assertSame(404, $this->send('DELETE', $url));
        self::assertSame(404, $this->send('DELETE', '/api/admin/links/cgu'), 'une page n’est pas un lien');
    }

    public function testWritesTheTerms(): void
    {
        $this->connection->executeStatement("DELETE FROM grr_page WHERE nom = 'cgu'");
        self::assertSame(['title' => '', 'html' => ''], $this->getJson('/api/admin/terms'));
        foreach (['Règles & usages', 'Charte'] as $title) {
            self::assertSame(204, $this->send('PUT', '/api/admin/terms', ['title' => $title, 'html' => '<b>Merci</b>']));
            self::assertSame(['title' => $title, 'html' => '<b>Merci</b>'], $this->getJson('/api/pages/cgu'));
        }
    }

    public function testIsReservedToAdministrators(): void
    {
        $this->login('GESTION');
        $this->getJson('/api/admin/links', 403);
        $this->getJson('/api/admin/terms', 403);
        self::assertSame(403, $this->send('PUT', '/api/admin/styles/css', ['css' => '']));
    }

    /** @param array<string, mixed> $body */
    private function send(string $method, string $url, array $body = []): int
    {
        $this->client->jsonRequest($method, $url, $body);

        return $this->client->getResponse()->getStatusCode();
    }

    private function sheet(string $name): string
    {
        $this->client->request('GET', $this->getJson('/api/config')[$name]);
        self::assertSame('text/css; charset=UTF-8', $this->client->getResponse()->headers->get('Content-Type'));

        return (string) $this->client->getResponse()->getContent();
    }
}
