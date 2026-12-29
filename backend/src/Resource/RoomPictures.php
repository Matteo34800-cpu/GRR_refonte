<?php

declare(strict_types=1);

namespace App\Resource;

use App\Settings\Settings;
use App\Shared\Upload\ImageUpload;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/** Photos d'une ressource : toutes les images de son dossier. La base ne garde que le nom de la photo principale. */
final readonly class RoomPictures
{
    private const FILE_NAME = '/^img_\d+(_[A-Za-z0-9]+)?\.(jpg|jpeg|png|gif|webp)$/i';

    public function __construct(private string $directory, private Settings $settings)
    {
    }

    /** @return list<string> noms des fichiers : la photo principale, puis les autres dans l'ordre d'ajout */
    public function names(Room $room): array
    {
        $directory = $this->directoryOf($room);
        $main = $room->mainPicture();
        $names = array_filter(
            is_dir($directory) ? scandir($directory) ?: [] : [],
            // Les versions précédentes nommaient la photo principale autrement
            static fn (string $name): bool => is_file($directory.$name) && ($name === $main || 1 === preg_match(self::FILE_NAME, $name)),
        );
        usort($names, static fn (string $a, string $b): int => [$b === $main, $a] <=> [$a === $main, $b]);

        return $names;
    }

    /** Chemin du fichier, ou null si la ressource n'a pas cette photo. */
    public function path(Room $room, string $name): ?string
    {
        return \in_array($name, $this->names($room), true) ? $this->directoryOf($room).$name : null;
    }

    /** @return string nom donné à la photo : il commence par l'heure, qui donne l'ordre d'ajout */
    public function add(Room $room, UploadedFile $file): string
    {
        $time = base_convert((string) (int) (microtime(true) * 1000), 10, 36);

        return ImageUpload::save($file, rtrim($this->directoryOf($room), '/'), \sprintf('img_%d_%s%s', $room->id(), $time, bin2hex(random_bytes(3))));
    }

    public function remove(Room $room, string $name): void
    {
        $path = $this->path($room, $name);
        if (null !== $path) {
            unlink($path);
        }
    }

    public function removeAll(Room $room): void
    {
        foreach ($this->names($room) as $name) {
            $this->remove($room, $name);
        }
        if (is_dir($this->directoryOf($room))) {
            // Reste en place s'il contient autre chose que des photos
            @rmdir($this->directoryOf($room));
        }
    }

    private function directoryOf(Room $room): string
    {
        return \sprintf('%s/%d-%s/', $this->directory, $room->id(), hash('ripemd128', $room->id().$this->settings->string('tokenprivee')));
    }
}
