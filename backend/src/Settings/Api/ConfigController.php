<?php

declare(strict_types=1);

namespace App\Settings\Api;

use App\Access\AccessLevel;
use App\Account\PasswordReset;
use App\Content\ContentPages;
use App\Content\LinkPlace;
use App\ExternalLogin\SingleSignOn\SingleSignOn;
use App\ExternalLogin\SingleSignOn\SsoKind;
use App\Localization\Locales;
use App\Settings\CustomStyles;
use App\Settings\PublicImage;
use App\Settings\PublicImages;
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
        private PublicImages $images,
        private HtmlSanitizerInterface $htmlSanitizer,
        private ContentPages $pages,
        private PasswordReset $passwordReset,
        private CustomStyles $styles,
        private SingleSignOn $singleSignOn,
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
            'logo' => $this->images->path(PublicImage::Logo) ? '/api/images/logo' : null,
            'loginImage' => $this->images->path(PublicImage::Login) ? '/api/images/login' : null,
            'theme' => $this->settings->string('default_css', 'default') ?: 'default',
            'customColors' => '' === $this->styles->colorSheet() ? null : '/api/styles/colors.css?'.$this->styles->version(),
            'customCss' => '' === $this->styles->css() ? null : '/api/styles/custom.css?'.$this->styles->version(),
            'loginTemplate' => 2 === $this->settings->int('login_template') ? 2 : 1,
            'loginShowsLogo' => $this->settings->bool('login_logo'),
            'loginShowsCompany' => $this->settings->bool('login_nom'),
            'loginDisabled' => $this->settings->bool('disable_login'),
            'passwordResetEnabled' => $this->passwordReset->isEnabled(),
            'accountRequestsEnabled' => $this->settings->bool('fct_crea_cpt'),
            'bookingRequestsEnabled' => $this->settings->bool('mail_etat_destinataire'),
            'bookingsOpenInPopup' => !$this->settings->bool('display_level_view_entry'),
            'singleSignOn' => $this->singleSignOn(),
            'loginLinks' => $this->pages->links(LinkPlace::LoginPage, AccessLevel::Anonymous),
            'administratorContactUrl' => $this->administratorContactUrl(),
            'authenticationRequired' => $this->settings->bool('authentification_obli', true),
            'defaultLocale' => $this->locales->default(),
            'locales' => $this->locales->available(),
        ]);
    }

    /** @return ?array{label: string, isCas: bool, isOptional: bool} */
    private function singleSignOn(): ?array
    {
        $kind = $this->singleSignOn->kind();

        return null === $kind ? null : ['label' => $kind->label(), 'isCas' => SsoKind::Cas === $kind, 'isOptional' => $this->singleSignOn->isOptional()];
    }

    private function administratorContactUrl(): ?string
    {
        $email = $this->settings->string('webmaster_email');

        return match (true) {
            '' === $email => null,
            $this->settings->bool('envoyer_email_avec_formulaire') => '/contact?cible=contact_administrateur&type_cible=identifiant:non',
            default => 'mailto:'.$email,
        };
    }
}
