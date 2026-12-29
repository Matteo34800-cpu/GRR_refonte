<?php

declare(strict_types=1);

namespace App\Settings\Api;

use App\Localization\Locales;
use App\Settings\Settings;
use App\Shared\Text\StoredText;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final readonly class ConfigController
{
    public function __construct(
        private Settings $settings,
        private Locales $locales,
        private HtmlSanitizerInterface $htmlSanitizer,
    ) {
    }

    /** Réglages d'affichage nécessaires avant toute connexion. */
    #[Route('/api/config', methods: ['GET'])]
    public function __invoke(): JsonResponse
    {
        return new JsonResponse([
            'company' => StoredText::decode($this->settings->string('company')),
            'homeTitle' => StoredText::decode($this->settings->string('title_home_page')),
            'homeMessageHtml' => $this->htmlSanitizer->sanitize($this->settings->string('message_home_page')),
            'headerMessageHtml' => $this->htmlSanitizer->sanitize($this->settings->string('message_accueil')),
            'logo' => $this->settings->string('logo') ?: null,
            'theme' => $this->settings->string('default_css', 'default') ?: 'default',
            'loginShowsLogo' => $this->settings->bool('login_logo'),
            'loginShowsCompany' => $this->settings->bool('login_nom'),
            'loginDisabled' => $this->settings->bool('disable_login'),
            'authenticationRequired' => $this->settings->bool('authentification_obli', true),
            'defaultLocale' => $this->locales->default(),
            'locales' => $this->locales->available(),
        ]);
    }
}
