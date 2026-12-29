<?php

declare(strict_types=1);

namespace App\ExternalLogin\Settings;

use App\Administration\AdminPage;
use App\Administration\Settings\Field;
use App\Administration\Settings\SettingsForm;
use App\ExternalLogin\Ldap\LdapConfiguration;
use App\Settings\Settings;

/** Usage de l'annuaire LDAP. Son adresse se règle à part, dans LdapController. */
final readonly class LdapSettings extends SettingsForm
{
    public function __construct(Settings $settings, private LdapConfiguration $configuration)
    {
        parent::__construct($settings);
    }

    public function page(): AdminPage
    {
        return AdminPage::Ldap;
    }

    public function context(): array
    {
        return ['isAvailable' => $this->configuration->isAvailable()];
    }

    protected function fields(): array
    {
        return [
            'ldap_statut' => Field::choice(['', 'visiteur', 'utilisateur']),
            'ConvertLdapUtf8toIso' => Field::toggle(),
            'ActiveModeDiagnostic' => Field::toggle(),
            // Plusieurs attributs, séparés par « | »
            'ldap_champ_recherche' => self::attribute('uid', '|'),
            'ldap_champ_nom' => self::attribute('sn'),
            'ldap_champ_prenom' => self::attribute('givenname'),
            'ldap_champ_email' => self::attribute('mail'),
            'se3_liste_groupes_autorises' => Field::text(),
        ];
    }

    private static function attribute(string $default, string $separator = ''): Field
    {
        return Field::text($default, static fn (string $name): string => (string) preg_replace('/[^a-zA-Z0-9_\-'.preg_quote($separator, '/').']/', '', $name) ?: $default);
    }
}
