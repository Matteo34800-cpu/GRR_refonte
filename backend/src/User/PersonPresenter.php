<?php

declare(strict_types=1);

namespace App\User;

use App\Access\AccessLevel;
use App\Settings\Settings;

/** Nom d'une personne, et le moyen de lui écrire si l'administrateur le montre à ce niveau de droits. */
final readonly class PersonPresenter
{
    public function __construct(private UserRepository $users, private Settings $settings)
    {
    }

    /** @return array{name: string, isUnknown: bool, contactUrl: ?string} */
    public function account(string $login, AccessLevel $viewerLevel): array
    {
        $user = $this->users->findOneBy(['login' => $login]);
        if (null === $user) {
            return ['name' => $login, 'isUnknown' => true, 'contactUrl' => null];
        }
        $form = '/contact?'.http_build_query(['cible' => $user->getUserIdentifier(), 'type_cible' => 'identifiant:oui']);

        return [
            'name' => $user->fullName(),
            'isUnknown' => false,
            'contactUrl' => $this->contactUrl($user->email(), $viewerLevel, $form),
        ];
    }

    /** @return array{name: string, isUnknown: bool, contactUrl: ?string} */
    public function external(string $name, string $email, AccessLevel $viewerLevel): array
    {
        return ['name' => $name, 'isUnknown' => false, 'contactUrl' => $this->contactUrl($email, $viewerLevel, null)];
    }

    /** Avec le formulaire de contact, l'adresse mail n'est jamais montrée. */
    private function contactUrl(string $email, AccessLevel $viewerLevel, ?string $form): ?string
    {
        if ('' === $email || !$viewerLevel->atLeast($this->settings->int('display_level_email'))) {
            return null;
        }

        return $this->settings->bool('envoyer_email_avec_formulaire') ? $form : 'mailto:'.$email;
    }
}
