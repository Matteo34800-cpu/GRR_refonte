<?php

declare(strict_types=1);

namespace App\Tests\Localization;

use App\Tests\Support\DatabaseTestCase;

final class TranslationTest extends DatabaseTestCase
{
    public function testReturnsTheExistingCatalogue(): void
    {
        self::assertSame('Accès refusé', $this->getJson('/api/translations/fr-fr')['accessdenied']);
        self::assertNotSame('Accès refusé', $this->getJson('/api/translations/en-gb')['accessdenied']);
    }

    public function testUnknownLocaleIsNotFound(): void
    {
        self::assertSame(['error' => 'Langue inconnue.'], $this->getJson('/api/translations/xx-xx', 404));
    }
}
