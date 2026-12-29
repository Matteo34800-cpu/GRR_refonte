<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use App\Upgrade\LegacyMigration;

/** Colonnes et réglages qui ont changé de nom. */
final class Version20261229100000 extends LegacyMigration
{
    public function getDescription(): string
    {
        return 'Ancienne base : noms qui ont changé';
    }

    protected function upgrade(int $version): void
    {
        if ($this->hasColumn('type_area', 'couleur_texte')) {
            $this->addSql(\sprintf("ALTER TABLE %s CHANGE couleur_texte couleurtexte VARCHAR(10) NOT NULL DEFAULT '#000000'", $this->tables->name('type_area')));
        }
        if ($this->hasColumn('participants', 'participant')) {
            $this->addSql(\sprintf("ALTER TABLE %s CHANGE participant beneficiaire VARCHAR(200) NOT NULL DEFAULT ''", $this->tables->name('participants')));
        }
        foreach (['nombre_jours_Jours/Cycles' => 'nombre_jours_Jours_Cycles', 'jour_debut_Jours/Cycles' => 'jour_debut_Jours_Cycles'] as $old => $new) {
            $this->addSql(\sprintf('UPDATE IGNORE %s SET NAME = ? WHERE NAME = ?', $this->tables->name('setting')), [$new, $old]);
        }
    }
}
