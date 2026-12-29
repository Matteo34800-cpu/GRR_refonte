<?php

declare(strict_types=1);

namespace App\ExternalLogin;

use App\User\UserStatus;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/** Service extérieur qui vérifie les mots de passe des comptes que GRR ne gère pas. Pour en ajouter un : une classe qui implémente cette interface. */
#[AutoconfigureTag]
interface PasswordSource
{
    /** Choisi et configuré par l'administrateur. */
    public function isActive(): bool;

    /** Statut de ceux qui se connectent pour la première fois. */
    public function defaultStatus(): UserStatus;

    /**
     * @return ?ExternalPerson nul si l'identifiant ou le mot de passe est faux
     *
     * @throws LoginRefused si le service ne répond pas, ou refuse cette personne
     */
    public function recognize(string $login, #[\SensitiveParameter] string $password): ?ExternalPerson;
}
