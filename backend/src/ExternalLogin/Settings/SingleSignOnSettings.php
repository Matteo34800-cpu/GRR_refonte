<?php

declare(strict_types=1);

namespace App\ExternalLogin\Settings;

use App\Administration\AdminPage;
use App\Administration\Settings\Field;
use App\Administration\Settings\SettingsForm;
use App\User\User;

/** Connexion unique : CAS, LemonLDAP ou HTTP. */
final readonly class SingleSignOnSettings extends SettingsForm
{
    public function page(): AdminPage
    {
        return AdminPage::SingleSignOn;
    }

    protected function fields(): array
    {
        $port = static fn (string $port): ?string => '' === $port || (ctype_digit($port) && (int) $port >= 1 && (int) $port <= 65535) ? $port : null;

        return [
            'sso_statut' => Field::choice(['', 'cas_visiteur', 'cas_utilisateur', 'lemon_visiteur', 'lemon_utilisateur', 'http_visiteur', 'http_utilisateur']),
            'cas_serveur' => Field::text(),
            'cas_port' => Field::text('', $port),
            'cas_racine' => Field::text(),
            'cas_proxy_server' => Field::text(),
            'cas_proxy_port' => Field::text('', $port),
            'cas_version' => Field::choice(['CAS_VERSION_1_0', 'CAS_VERSION_2_0', 'CAS_VERSION_3_0', 'SAML_VERSION_1_1'], 'CAS_VERSION_2_0'),
            'sso_redirection_accueil_grr' => Field::toggle(),
            'sso_ac_corr_profil_statut' => Field::toggle(),
            'cas_nom' => Field::text(),
            'cas_prenom' => Field::text(),
            'cas_language' => Field::text(),
            'cas_code_fonction' => Field::text(),
            'cas_libelle_fonction' => Field::text(),
            'cas_mail' => Field::text(),
            'cacher_lien_deconnecter' => Field::toggle(),
            'sso_IsNotAllowedModify' => Field::choice(['n', 'y']),
            'Url_portail_sso' => Field::text(),
            'http_champ_nom' => Field::text(),
            'http_champ_prenom' => Field::text(),
            'http_champ_email' => Field::text(),
            'http_sso_domain' => Field::text(),
            'http_sso_statut_domain' => Field::choice(['', 'visiteur', 'utilisateur']),
        ];
    }

    protected function check(array &$changes, User $user): array
    {
        // Ces choix n'existent qu'avec CAS
        if (isset($changes['sso_statut']) && !str_starts_with($changes['sso_statut'], 'cas_')) {
            $changes['sso_redirection_accueil_grr'] = '0';
            $changes['sso_ac_corr_profil_statut'] = '0';
        }
        if (isset($changes['http_sso_domain'])) {
            $changes['http_sso_statut_domain'] = '' === $changes['http_sso_domain'] ? '' : (($changes['http_sso_statut_domain'] ?? '') ?: 'visiteur');
        }

        return [];
    }
}
