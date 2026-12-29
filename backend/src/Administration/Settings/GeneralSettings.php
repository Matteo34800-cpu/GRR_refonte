<?php

declare(strict_types=1);

namespace App\Administration\Settings;

use App\Administration\AdminPage;
use App\Localization\Locales;
use App\Settings\FrameAncestors;
use App\Settings\Settings;
use App\Settings\Theme;
use App\User\User;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\InputBag;

final readonly class GeneralSettings extends SettingsForm
{
    public function __construct(Settings $settings, private Locales $locales, private ClockInterface $clock)
    {
        parent::__construct($settings);
    }

    public function page(): AdminPage
    {
        return AdminPage::GeneralSettings;
    }

    protected function fields(): array
    {
        return [
            'authentification_obli' => Field::toggle(true),
            'redirection_https' => Field::toggle(),
            'iframe_sites_autorises' => Field::text(normalize: FrameAncestors::normalize(...), error: 'iframe_sites_erreur'),
            'company' => Field::text(),
            'grr_url' => Field::text(),
            'use_grr_url' => Field::toggle(),
            'webmaster_name' => Field::text(),
            'webmaster_email' => Field::text(),
            'technical_support_email' => Field::text(),
            // Vide : le fuseau de PHP
            'fuseau_horaire' => Field::choice(['', ...\DateTimeZone::listIdentifiers()], error: 'fuseau_horaire_invalide'),
            'message_accueil' => Field::html(),
            'default_css' => Field::choice(array_column(Theme::cases(), 'value')),
            'default_language' => Field::choice(Locales::codes(), Locales::DEFAULT),
            'envoyer_email_avec_formulaire' => Field::toggle(),
        ];
    }

    public function context(): array
    {
        return [
            'locales' => Locales::codes(),
            'themes' => Theme::choices(),
            'timezones' => \DateTimeZone::listIdentifiers(),
            'phpTimezone' => date_default_timezone_get(),
            'now' => $this->clock->now()->setTimezone($this->settings->timezone())->format('Y-m-d H:i'),
        ];
    }

    public function values(): array
    {
        return [...parent::values(), 'langues_dispo' => array_column($this->locales->available(), 'code')];
    }

    /** @param InputBag<string|int|float|bool|null> $values */
    public function save(InputBag $values, User $user): array
    {
        $notices = parent::save($values, $user);
        if ($values->has('langues_dispo')) {
            // La langue par défaut est toujours disponible
            $codes = array_unique([...array_filter($values->all('langues_dispo'), is_string(...)), $this->locales->default()]);
            $this->settings->write('langues_dispo', implode(';', array_filter($codes, Locales::exists(...))));
        }

        return $notices;
    }
}
