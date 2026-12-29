<?php

declare(strict_types=1);

namespace App\Account;

use App\Authentication\PasswordPolicy;
use App\Localization\Locales;
use App\Settings\Settings;
use App\Settings\Theme;
use App\Shared\Api\ApiProblem;
use App\User\Preferences;
use App\User\User;
use App\User\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/** Modifie le compte de la personne connectée. Ce qu'elle n'a pas le droit de changer est ignoré. */
final readonly class AccountEditor
{
    private const MAX_EMAIL_LENGTH = 100;

    public function __construct(
        private AccountRights $rights,
        private PasswordPolicy $policy,
        private UserPasswordHasherInterface $hasher,
        private UserRepository $users,
        private Settings $settings,
        private EntityManagerInterface $entityManager,
    ) {
    }

    /** @throws ApiProblem si le mot de passe actuel est faux, ou si le nouveau est refusé */
    public function changePassword(User $user, #[\SensitiveParameter] string $current, #[\SensitiveParameter] string $new): void
    {
        if (!$this->rights->canChangePassword($user)) {
            throw new ApiProblem(403, 'user_change_pwd_interdit');
        }
        if (!$this->hasher->isPasswordValid($user, $current)) {
            throw new ApiProblem(422, 'wrong_old_pwd');
        }
        if ($current === $new) {
            throw new ApiProblem(422, 'wrong_pwd3');
        }
        $this->policy->check($new);
        $user->changePassword($this->hasher->hashPassword($user, $new));
    }

    public function rename(User $user, string $lastName, string $firstName): void
    {
        if (!$this->rights->canChangeName($user)) {
            return;
        }
        [$lastName, $firstName] = [trim($lastName), trim($firstName)];
        if ('' === $lastName || '' === $firstName) {
            throw new ApiProblem(422, 'required');
        }
        $user->rename($lastName, $firstName);
    }

    public function changeEmail(User $user, string $email): void
    {
        $email = trim($email);
        if (!$this->rights->canChangeEmail($user) || $email === $user->email()) {
            return;
        }
        if ('' === $email && $this->settings->bool('mail_user_obligatoire')) {
            throw new ApiProblem(422, 'mail_user_obligatoire');
        }
        if ('' !== $email && (false === filter_var($email, \FILTER_VALIDATE_EMAIL) || \strlen($email) > self::MAX_EMAIL_LENGTH)) {
            throw new ApiProblem(422, 'admin_import_err_email');
        }
        if ('' !== $email && $this->settings->bool('mail_user_unique')) {
            foreach ($this->users->findBy(['email' => $email]) as $owner) {
                if ($owner !== $user) {
                    throw new ApiProblem(422, 'mail_user_unique_error');
                }
            }
        }
        $user->changeEmail($email);
    }

    public function changePhones(User $user, string $mobilePhone, string $landlinePhone): void
    {
        if ($this->rights->canChangePhones($user)) {
            $user->changePhones(trim($mobilePhone), trim($landlinePhone));
        }
    }

    public function prefer(User $user, Preferences $wished): void
    {
        $current = $user->preferences();
        $keepsPlaces = !$this->rights->canChoosePlaces($user);
        $isKnown = ('' === $wished->listType || \in_array($wished->listType, Preferences::LIST_TYPES, true))
            && ('' === $wished->theme || null !== Theme::tryFrom($wished->theme))
            && ('' === $wished->locale || Locales::exists($wished->locale));
        if (!$isKnown) {
            throw new ApiProblem(400, 'invalid_parameters');
        }
        $user->prefer(new Preferences(
            $this->rights->canChooseListType($user) ? $wished->listType : $current->listType,
            $keepsPlaces ? $current->site : $wished->site,
            $keepsPlaces ? $current->area : $wished->area,
            $keepsPlaces ? $current->room : $wished->room,
            $this->rights->canChooseTheme($user) ? $wished->theme : $current->theme,
            $this->rights->canChooseLocale($user) ? $wished->locale : $current->locale,
        ));
    }

    /** Rien n'est enregistré si une des modifications a été refusée. */
    public function save(): void
    {
        $this->entityManager->flush();
    }
}
