<?php

declare(strict_types=1);

namespace App\Settings;

final readonly class PublicImages
{
    private const DIRECTORY = __DIR__.'/../../../personnalisation/images/logos/';

    public function __construct(private Settings $settings)
    {
    }

    /** Chemin du fichier, ou null si aucune image n'est choisie ou si elle a disparu. */
    public function path(PublicImage $image): ?string
    {
        $file = basename($this->settings->string($image->setting()));
        $path = self::DIRECTORY.$file;

        return '' !== $file && is_file($path) ? $path : null;
    }
}
