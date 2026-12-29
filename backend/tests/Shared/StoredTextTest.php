<?php

declare(strict_types=1);

namespace App\Tests\Shared;

use App\Shared\Text\StoredText;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class StoredTextTest extends TestCase
{
    #[TestWith(['Réunion', 'Réunion'])]
    #[TestWith(['A &amp; B', 'A & B'])]
    #[TestWith(['l&amp;#039;équipe', "l'équipe"])]
    #[TestWith([null, ''])]
    public function testDecodesStoredText(?string $stored, string $expected): void
    {
        self::assertSame($expected, StoredText::decode($stored));
    }

    public function testNeverCutsAnEscapedCharacter(): void
    {
        self::assertSame('ab&lt;', StoredText::encode('ab<<', 9));
    }
}
