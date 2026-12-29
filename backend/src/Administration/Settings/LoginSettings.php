<?php

declare(strict_types=1);

namespace App\Administration\Settings;

use App\Administration\AdminPage;
use App\Authentication\TwoFactor\TwoFactorMode;
use App\Localization\Locales;
use App\Mail\Mailer;
use App\Mail\MailMessage;
use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use App\User\User;
use Symfony\Contracts\Translation\TranslatorInterface;

/** Connexion : restrictions, présentation, demandes de compte, mot de passe oublié et double authentification. */
final readonly class LoginSettings extends SettingsForm
{
    private const TIME = '/^([01]\d|2[0-3]):[0-5]\d$/';

    public function __construct(Settings $settings, private Mailer $mailer, private Locales $locales, private TranslatorInterface $translator)
    {
        parent::__construct($settings);
    }

    public function page(): AdminPage
    {
        return AdminPage::LoginSettings;
    }

    protected function fields(): array
    {
        $time = Field::text(normalize: static fn (string $time): ?string => '' === $time || 1 === preg_match(self::TIME, $time) ? $time : null);

        return [
            'disable_login' => Field::toggle(),
            'ip_autorise' => Field::text(normalize: self::ipAddresses(...), error: 'admin_msg_ip_autorise_format'),
            'horaireconnexionde' => $time,
            'horaireconnexiona' => $time,
            'sessionMaxLength' => Field::number(min: 1, default: 60),
            'url_disconnect' => Field::text(),
            'connexion_echecs_max' => Field::number(0, 100, 5, 'connexion_echecs_max_erreur'),
            'connexion_duree_blocage' => Field::number(1, 1440, 15, 'connexion_duree_blocage_erreur'),
            'login_template' => Field::choice([1, 2]),
            'title_home_page' => Field::text(),
            'message_home_page' => Field::html(),
            'login_logo' => Field::toggle(),
            'login_nom' => Field::toggle(),
            'fct_crea_cpt' => Field::toggle(),
            'fct_crea_cpt_login' => Field::choice(range(1, 10)),
            'fct_crea_cpt_statut' => Field::choice([1, 2]),
            'fct_crea_cpt_captcha' => Field::toggle(),
            'fct_reinit_mdp' => Field::toggle(),
            'fct_reinit_mdp_captcha' => Field::toggle(),
            'fct_reinit_mdp_duree' => Field::number(5, 1440, 60, 'reinit_mdp_admin_duree_erreur'),
            'double_auth' => Field::choice(array_column(TwoFactorMode::cases(), 'value'), TwoFactorMode::Off->value),
            'double_auth_confiance' => Field::number(0, 365, 30, 'double_auth_admin_confiance_erreur'),
        ];
    }

    public function context(): array
    {
        return [
            'mailEnabled' => $this->settings->mailEnabled(),
            'hasSiteUrl' => '' !== $this->settings->siteUrl(),
            'uniqueEmails' => $this->settings->bool('mail_user_unique'),
        ];
    }

    /** Avant d'activer la double authentification, un mail de contrôle doit partir : sinon plus personne ne pourrait se connecter. */
    protected function check(array &$changes, User $user): array
    {
        if ((int) ($changes['double_auth'] ?? 0) === TwoFactorMode::Off->value || $this->settings->int('double_auth') !== TwoFactorMode::Off->value) {
            return [];
        }
        if ('' === $user->email()) {
            throw new ApiProblem(422, 'double_auth_admin_sans_email');
        }
        $locale = $this->locales->orDefault($user->locale());
        $text = fn (string $key): string => $this->translator->trans($key, locale: $locale);
        if (!$this->mailer->send(new MailMessage('doubleauth', $locale, $text('double_auth_titre'), htmlspecialchars($text('double_auth_admin_test_message'))), [$user->email()])) {
            throw new ApiProblem(422, 'double_auth_admin_test_erreur');
        }

        return [['level' => 'info', 'text' => 'double_auth_admin_test_ok', 'params' => ['%email%' => $user->email()]]];
    }

    /** « 192.0.2.1;192.0.2.2 » */
    private static function ipAddresses(string $input): ?string
    {
        $addresses = array_filter(array_map(trim(...), explode(';', $input)));

        return $addresses === array_filter($addresses, static fn (string $address): bool => false !== filter_var($address, \FILTER_VALIDATE_IP)) ? implode(';', $addresses) : null;
    }
}
