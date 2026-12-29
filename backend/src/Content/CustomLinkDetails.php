<?php

declare(strict_types=1);

namespace App\Content;

use Symfony\Component\Validator\Constraints as Assert;

/** Ce que l'administrateur choisit pour un lien. */
final readonly class CustomLinkDetails
{
    public function __construct(
        #[Assert\NotBlank(message: 'admin_page_champs_obligatoires')]
        public string $title,
        #[Assert\NotBlank(message: 'admin_page_champs_obligatoires')]
        public string $url,
        /** Statut à partir duquel le lien est montré. */
        public string $minimumStatus = ContentPages::FOR_EVERYONE,
        public bool $opensNewTab = false,
        public int $order = 0,
    ) {
    }

    /** Relatif, ancre, ou d'un type sans danger : « javascript: » et « data: » sont refusés. */
    #[Assert\IsTrue(message: 'admin_page_lien_invalide')]
    public function hasSafeUrl(): bool
    {
        // Les navigateurs ignorent les espaces et caractères de contrôle : « java\tscript: »
        $url = (string) preg_replace('/[\x00-\x20]/', '', $this->url);

        return 1 !== preg_match('/^([a-z][a-z0-9+.\-]*):/i', $url, $scheme) || \in_array(strtolower($scheme[1]), ['http', 'https', 'mailto', 'tel'], true);
    }
}
