<?php

declare(strict_types=1);

namespace App\Shared\Upload;

use App\Shared\Api\ApiProblem;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/** Enregistre une image envoyée. Elle est redessinée : rien de ce que le fichier cache d'autre n'est gardé. */
final class ImageUpload
{
    /**
     * @param string $name sans extension
     *
     * @return string nom du fichier enregistré
     *
     * @throws ApiProblem si ce n'est pas une image acceptée
     */
    public static function save(UploadedFile $file, string $directory, string $name): string
    {
        if (!$file->isValid()) {
            throw new ApiProblem(422, $file->getErrorMessage());
        }
        $path = $file->getPathname();
        [$extension, $image] = match ((new \finfo(\FILEINFO_MIME_TYPE))->file($path)) {
            'image/gif' => ['gif', @imagecreatefromgif($path)],
            'image/jpeg' => ['jpg', @imagecreatefromjpeg($path)],
            'image/png' => ['png', @imagecreatefrompng($path)],
            'image/webp' => ['webp', @imagecreatefromwebp($path)],
            default => ['', false],
        };
        if (false === $image) {
            throw new ApiProblem(422, "{$file->getClientOriginalName()} : l'image n'a pas pu être enregistrée. Formats acceptés : gif, png, jpg et webp.");
        }
        imagepalettetotruecolor($image);
        imagealphablending($image, true);
        imagesavealpha($image, true);
        if (!is_dir($directory) && !mkdir($directory, 0o775, true) && !is_dir($directory)) {
            throw new ApiProblem(500, 'admin_edit_ressource_img_droits');
        }
        $target = "$directory/$name.$extension";
        $isSaved = match ($extension) {
            'gif' => imagegif($image, $target),
            'jpg' => imagejpeg($image, $target),
            'png' => imagepng($image, $target),
            default => imagewebp($image, $target),
        };

        return $isSaved ? basename($target) : throw new ApiProblem(500, 'admin_edit_ressource_img_droits');
    }
}
