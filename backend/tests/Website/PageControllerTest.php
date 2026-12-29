<?php

declare(strict_types=1);

namespace App\Tests\Website;

use App\Tests\Support\DatabaseTestCase;
use App\Website\PageController;

final class PageControllerTest extends DatabaseTestCase
{
    private string $file;

    protected function setUp(): void
    {
        parent::setUp();
        $this->file = (string) tempnam(sys_get_temp_dir(), 'grr');
        file_put_contents($this->file, '<div id="root"></div>');
        self::getContainer()->set(PageController::class, new PageController($this->file));
    }

    protected function tearDown(): void
    {
        unlink($this->file);
        parent::tearDown();
    }

    public function testOpensTheApplicationAtEveryPage(): void
    {
        $this->client->disableReboot();
        foreach (['/', '/jour?area=1', '/admin/admin.php?p=admin_config', '/page/inconnue'] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseIsSuccessful($url);
            self::assertResponseHeaderSame('Content-Type', 'text/html; charset=UTF-8');
            self::assertResponseHeaderSame('X-Frame-Options', 'SAMEORIGIN');
        }
    }

    public function testLeavesTheApiAndMissingFilesAlone(): void
    {
        foreach (['/api/inconnue', '/assets/ancien.js', '/styles/absent.css'] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseStatusCodeSame(404, $url);
        }
    }

    public function testRedirectsPagesToHttps(): void
    {
        $this->setting('redirection_https', '1');
        $this->client->request('GET', '/jour?area=1');
        self::assertResponseRedirects('https://localhost/jour?area=1');
    }
}
