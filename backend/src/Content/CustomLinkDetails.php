<?php

declare(strict_types=1);

namespace App\Content;

/** Ce que l'administrateur choisit pour un lien. */
final readonly class CustomLinkDetails
{
    public function __construct(
        public string $title,
        public string $url,
        /** Statut à partir duquel le lien est montré. */
        public string $minimumStatus,
        public bool $opensNewTab,
        public int $order,
    ) {
    }

    /** Relatif, ancre, ou d'un type sans danger : « javascript: » et « data: » sont refusés. */
    public function hasSafeUrl(): bool
    {
        // Les navigateurs ignorent les espaces et caractères de contrôle : « java\tscript: »
        $url = (string) preg_replace('/[\x00-\x20]/', '', $this->url);

        return 1 !== preg_match('/^([a-z][a-z0-9+.\-]*):/i', $url, $scheme) || \in_array(strtolower($scheme[1]), ['http', 'https', 'mailto', 'tel'], true);
    }
}
