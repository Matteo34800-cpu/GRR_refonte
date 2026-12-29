<?php

declare(strict_types=1);

namespace App\Settings;

use App\Shared\Upload\ImageUpload;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final readonly class PublicImages
{
    public function __construct(private Settings $settings, private string $directory)
    {
    }

    /** Chemin du fichier, ou null si aucune image n'est choisie ou si elle a disparu. */
    public function path(PublicImage $image): ?string
    {
        $file = basename($this->settings->string($image->setting()));
        $path = $this->directory.'/'.$file;

        return '' !== $file && is_file($path) ? $path : null;
    }

    /** Remplace l'image. */
    public function save(PublicImage $image, UploadedFile $file): void
    {
        $name = ImageUpload::save($file, $this->directory, $image->setting());
        $previous = $this->path($image);
        if (null !== $previous && basename($previous) !== $name) {
            unlink($previous);
        }
        $this->settings->write($image->setting(), $name);
    }

    public function remove(PublicImage $image): void
    {
        $path = $this->path($image);
        if (null !== $path) {
            unlink($path);
        }
        $this->settings->write($image->setting(), '');
    }
}
