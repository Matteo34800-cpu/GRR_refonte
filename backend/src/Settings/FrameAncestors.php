<?php

declare(strict_types=1);

namespace App\Settings;

/** Sites autorisés à montrer GRR dans un cadre (iframe) : des adresses séparées par des espaces, « * » pour tous, rien pour aucun. */
final class FrameAncestors
{
    public const EVERY_SITE = '*';

    private const MAX_SITES = 20;
    private const LABEL = '[a-z0-9](?:[a-z0-9-]*[a-z0-9])?';
    private const SITE = '#^(https?://(?:\*\.)?'.self::LABEL.'(?:\.'.self::LABEL.')*(?::[0-9]{1,5})?)(?:/.*)?$#';

    /** @return ?string la liste remise en forme, sans les chemins ; null si une adresse est refusée */
    public static function normalize(string $input): ?string
    {
        if (self::EVERY_SITE === trim($input)) {
            return self::EVERY_SITE;
        }
        $sites = [];
        foreach (preg_split('/[\s,;]+/', $input, -1, \PREG_SPLIT_NO_EMPTY) ?: [] as $site) {
            if (1 !== preg_match(self::SITE, strtolower($site), $match)) {
                return null;
            }
            $sites[$match[1]] = true;
        }

        return \count($sites) <= self::MAX_SITES ? implode(' ', array_keys($sites)) : null;
    }
}
