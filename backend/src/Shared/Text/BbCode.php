<?php

declare(strict_types=1);

namespace App\Shared\Text;

/** Mise en forme « [b]…[/b] » permise dans les titres et les descriptions. */
final class BbCode
{
    private const TAG = '~\[/?(b|i|u|center|right|justify|color|size|url|email|img|hr)?( ?= ?[^\]]*)?\]~i';

    public static function strip(string $text): string
    {
        return (string) preg_replace(self::TAG, '', $text);
    }
}
