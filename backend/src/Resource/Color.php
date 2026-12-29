<?php

declare(strict_types=1);

namespace App\Resource;

/** Couleurs d'une réservation dans les plannings. */
final readonly class Color implements \JsonSerializable
{
    public function __construct(private string $background, private string $text, private string $icon)
    {
    }

    /** @return array{background: string, text: string, icon: string} */
    public function jsonSerialize(): array
    {
        return ['background' => self::hexadecimal($this->background), 'text' => self::hexadecimal($this->text), 'icon' => self::hexadecimal($this->icon)];
    }

    /** Une valeur invalide en base ne doit pas pouvoir casser la feuille de style. */
    private static function hexadecimal(string $color): string
    {
        return 1 === preg_match('/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i', $color) ? $color : '#000000';
    }
}
