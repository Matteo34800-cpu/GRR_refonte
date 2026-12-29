<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use App\Administration\GrrWebsite;
use App\Upgrade\LegacyData;
use App\Upgrade\LegacyMigration;

final class Version20261229100200 extends LegacyMigration
{
    private const BENEFICIARY_SHOWN = 400000;
    private const PAGE_PLACES = 400006;

    public function getDescription(): string
    {
        return 'Ancienne base : réglages et données au format de GRR 5';
    }

    protected function upgrade(int $version): void
    {
        $this->upgradeTypes();
        $this->upgradePages($version);
        $this->upgradeLanguages();
        $this->upgradeSettings($version);
        $this->announce();
        // En dernier : c'est ce qui rouvre le site
        $this->setSetting('previousversion', $this->setting('version') ?? '');
        $this->setSetting('version', GrrWebsite::DATABASE_VERSION);
    }

    private function upgradeTypes(): void
    {
        $types = $this->tables->name('type_area');
        foreach (LegacyData::TYPE_COLORS as $number => $color) {
            $this->addSql("UPDATE $types SET couleurhexa = ? WHERE couleurhexa = '' AND couleur = ?", [$color, $number]);
        }
        $this->addSql("UPDATE $types SET couleurhexa = ? WHERE couleurhexa = ''", [LegacyData::OTHER_TYPE_COLOR]);
    }

    private function upgradePages(int $version): void
    {
        $pages = $this->tables->name('page');
        $this->addSql("UPDATE $pages SET nom = 'cgu', titre = IF(titre = '', 'CGU', titre) WHERE nom = 'CGU'");
        foreach (['cgu' => ['CGU', 'Les CGU', ''], 'contactresa' => ['contactresa', '', ''], 'popup' => ['Information', '', '1']] as $name => [$title, $text, $status]) {
            $this->addSql("INSERT IGNORE INTO $pages (nom, titre, valeur, statutmini, lien, emplacement) VALUES (?, ?, ?, ?, '', 0)", [$name, $title, $text, $status]);
        }
        if ($version < self::PAGE_PLACES) {
            $this->addSql("UPDATE $pages SET emplacement = 0");
        }
        foreach (LegacyData::MAIL_TEMPLATES as $old => $new) {
            foreach (LegacyData::LANGUAGES as $locale) {
                $this->addSql("UPDATE IGNORE $pages SET nom = ? WHERE nom = ?", ["{$new}_$locale", "{$old}_$locale"]);
            }
        }
    }

    private function upgradeLanguages(): void
    {
        foreach (LegacyData::LANGUAGES as $old => $locale) {
            $this->addSql(\sprintf("UPDATE %s SET VALUE = ? WHERE NAME = 'default_language' AND VALUE = ?", $this->tables->name('setting')), [$locale, $old]);
            $this->addSql(\sprintf('UPDATE %s SET default_language = ? WHERE default_language = ?', $this->tables->name('utilisateurs')), [$locale, $old]);
        }
    }

    private function upgradeSettings(int $version): void
    {
        $settings = $this->tables->name('setting');
        foreach (LegacyData::YES_NO_SETTINGS as $name) {
            $value = $this->setting($name);
            if (null !== $value) {
                $this->setSetting($name, \in_array(strtoupper($value), LegacyData::YES, true) ? '1' : '0');
            }
        }
        foreach (LegacyData::PER_STATUS_SETTINGS as $name) {
            // GRR 4.0 a ajouté le nom du bénéficiaire sur les plannings, masqué dans les bases existantes
            $default = 'display_beneficiaire' === $name && $version < self::BENEFICIARY_SHOWN ? '0' : '1';
            foreach (LegacyData::STATUSES as $status) {
                $this->addSetting("{$name}_$status", $this->setting($name) ?? $default);
            }
            $this->addSql("DELETE FROM $settings WHERE NAME = ?", [$name]);
        }
        foreach (['remplissage_description_breve' => 'description_breve', 'remplissage_description_complete' => 'description_complete'] as $name => $column) {
            $value = $this->setting($name) ?? '';
            if ('' !== $value) {
                $this->addSql(\sprintf('UPDATE %s SET %s = ?', $this->tables->name('area'), $column), [(int) $value]);
            }
            $this->addSql("DELETE FROM $settings WHERE NAME = ?", [$name]);
        }
        if (\in_array(strtoupper($this->setting('show_holidays') ?? ''), LegacyData::YES, true)) {
            $this->addSetting('show_feries', '1');
        }
        // Connexion par Lasso, retirée de GRR 5 : retour aux comptes de GRR
        $this->addSql("DELETE FROM $settings WHERE NAME = 'versionRC' OR NAME = 'sso_statut' AND VALUE LIKE 'lasso\\_%'");
        foreach ([...LegacyData::SETTINGS_KEEPING_BEHAVIOR, 'mail_serveur_from' => $this->setting('webmaster_email') ?? '', ...$this->newSettings()] as $name => $value) {
            $this->addSetting($name, $value);
        }
    }

    /** @return array<string, string> */
    private function newSettings(): array
    {
        return array_diff_key($this->alignment->defaultSettings(), LegacyData::SETTINGS_KEEPING_BEHAVIOR, ['version' => '']);
    }

    /** Un message prévient les administrateurs à leur prochaine connexion. */
    private function announce(): void
    {
        $this->addSql(\sprintf("UPDATE %s SET popup = 1 WHERE statut = 'administrateur'", $this->tables->name('utilisateurs')));
        $this->addSql(\sprintf("UPDATE %s SET valeur = ? WHERE nom = 'popup'", $this->tables->name('page')), [
            'Votre GRR a été mis à jour vers la version '.GrrWebsite::INSTALLED_VERSION.'. N\'oubliez pas de vérifier les nouvelles options disponibles dans la documentation.',
        ]);
    }

    private function addSetting(string $name, string $value): void
    {
        $this->addSql(\sprintf('INSERT IGNORE INTO %s (NAME, VALUE) VALUES (?, ?)', $this->tables->name('setting')), [$name, $value]);
    }

    private function setSetting(string $name, string $value): void
    {
        $this->addSql(\sprintf('REPLACE INTO %s (NAME, VALUE) VALUES (?, ?)', $this->tables->name('setting')), [$name, $value]);
    }
}
