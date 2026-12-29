<?php

declare(strict_types=1);

namespace App\Resource;

use App\Settings\Settings;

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

    private function directoryOf(Room $room): string
    {
        return \sprintf('%s/%d-%s/', $this->directory, $room->id(), hash('ripemd128', $room->id().$this->settings->string('tokenprivee')));
    }
}
