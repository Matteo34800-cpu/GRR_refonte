<?php

declare(strict_types=1);

namespace App\Mail;

/** Valeur à insérer telle quelle dans un mail. Les simples textes, eux, sont échappés. */
final readonly class HtmlValue
{
    public function __construct(public string $html)
    {
    }

    public static function of(string|self $value): string
    {
        return $value instanceof self ? $value->html : nl2br(htmlspecialchars($value), false);
    }
}
