<?php

declare(strict_types=1);

namespace App\Account;

use App\Access\UserAccessLoader;
use App\Settings\Settings;
use App\User\User;

/** Ce que l'administrateur laisse chacun changer dans son propre compte. */
final readonly class AccountRights
{
    public function __construct(private UserAccessLoader $accessLoader, private Settings $settings)
    {
    }

    /** Un compte géré ailleurs peut aussi être protégé. */
    public function canChangeName(User $user): bool
    {
        return $this->isIdentityOpen($user) && $this->reaches($user, 'allow_users_modify_profil');
    }

    public function canChangeEmail(User $user): bool
    {
        return $this->isIdentityOpen($user) && $this->reaches($user, 'allow_users_modify_email');
    }

    public function canChangePhones(User $user): bool
    {
        return $this->isIdentityOpen($user) && $this->reaches($user, 'allow_users_modify_telephone');
    }

    public function canChangePassword(User $user): bool
    {
        return $user->isLocal() && ($user->mustChangePassword() || $this->reaches($user, 'allow_users_modify_mdp'));
    }

    public function canChooseListType(User $user): bool
    {
        return $this->reaches($user, 'allow_users_modify_affichage');
    }

    /** Site, domaine et ressource affichés à l'ouverture. */
    public function canChoosePlaces(User $user): bool
    {
        return $this->reaches($user, 'allow_users_modify_domaine');
    }

    public function canChooseTheme(User $user): bool
    {
        return $this->reaches($user, 'allow_users_modify_theme');
    }

    public function canChooseLocale(User $user): bool
    {
        return $this->reaches($user, 'allow_users_modify_langue');
    }

    /** Une personne sans nom doit le compléter avant d'utiliser l'application, si elle le peut. */
    public function mustCompleteName(User $user): bool
    {
        return ('' === trim($user->firstName()) || '' === trim($user->lastName())) && $this->canChangeName($user);
    }

    private function isIdentityOpen(User $user): bool
    {
        return $user->isLocal() || 'y' !== $this->settings->string('sso_IsNotAllowedModify');
    }

    private function reaches(User $user, string $setting): bool
    {
        return $this->accessLoader->load($user)->highestLevel()->atLeast($this->settings->int($setting));
    }
}
