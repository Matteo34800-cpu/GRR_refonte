<?php

declare(strict_types=1);

namespace App\Import;

/** Colonne que l'on peut trouver dans un fichier. Son nom sert dans l'API et dans la clé de traduction « admin_import_champ_… ». */
final readonly class ImportField
{
    /**
     * @param bool $isUnique   s'il existe déjà, l'élément est modifié au lieu d'être créé
     * @param bool $isMultiple contient plusieurs valeurs, séparées par le caractère choisi
     */
    public function __construct(public string $name, public bool $isRequired = false, public bool $isUnique = false, public bool $isMultiple = false)
    {
    }
}
