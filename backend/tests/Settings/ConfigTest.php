<?php

declare(strict_types=1);

namespace App\Tests\Settings;

use App\Tests\Support\DatabaseTestCase;

final class ConfigTest extends DatabaseTestCase
{
    public function testExposesPublicSettingsOnly(): void
    {
        $this->setting('company', 'Lycée A &amp; B');
        $this->setting('message_home_page', '<b>Bonjour</b><script>alert(1)</script>');
        $this->setting('langues_dispo', 'fr-fr;en-gb');
        $this->setting('grr_mail_Password', 'secret');

        $config = $this->getJson('/api/config');

        self::assertSame('Lycée A & B', $config['company']);
        self::assertSame('<b>Bonjour</b>', $config['homeMessageHtml']);
        self::assertSame(['fr-fr', 'en-gb'], array_column($config['locales'], 'code'));
        self::assertTrue($config['authenticationRequired']);
        self::assertStringNotContainsString('secret', (string) $this->client->getResponse()->getContent());
    }
}
