<?php

declare(strict_types=1);

namespace App\Account;

use App\Access\Grants;
use App\Access\Group;
use App\Access\GroupRepository;
use App\Authentication\LoginAttempts;
use App\Authentication\TwoFactor\CodeRequests;
use App\Authentication\TwoFactor\TrustedDevices;
use App\Shared\Api\ApiProblem;
use App\Shared\Database\Tables;
use App\User\User;
use App\User\UserDetails;
use App\User\UserRepository;
use App\User\UserStatus;
use Doctrine\ORM\EntityManagerInterface;

/** Crée, modifie et supprime les comptes des autres. Un gestionnaire d'utilisateurs ne peut rien sur un compte qui vaut le sien ou plus. */
final readonly class Accounts
{
    private const LOGIN = '/^[A-Z0-9_@.-]{1,190}$/';
    private const ACCENTS = ['À' => 'A', 'Á' => 'A', 'Â' => 'A', 'Ã' => 'A', 'Ä' => 'A', 'Å' => 'A', 'Æ' => 'AE', 'Ç' => 'C', 'È' => 'E', 'É' => 'E', 'Ê' => 'E', 'Ë' => 'E', 'Ì' => 'I', 'Í' => 'I', 'Î' => 'I', 'Ï' => 'I', 'Ñ' => 'N', 'Ò' => 'O', 'Ó' => 'O', 'Ô' => 'O', 'Õ' => 'O', 'Ö' => 'O', 'Œ' => 'OE', 'Ù' => 'U', 'Ú' => 'U', 'Û' => 'U', 'Ü' => 'U', 'Ý' => 'Y', 'Ÿ' => 'Y'];

    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserRepository $users,
        private EmailPolicy $emails,
        private GroupRepository $groups,
        private Grants $grants,
        private LoginAttempts $loginAttempts,
        private CodeRequests $codes,
        private TrustedDevices $devices,
        private Tables $tables,
    ) {
    }

    public static function toLogin(string $text): string
    {
        return (string) preg_replace('/[^A-Z0-9_@.-]/', '', strtr(mb_strtoupper($text), self::ACCENTS));
    }

    /**
     * @param list<int> $groups
     * @param ?string   $passwordHash nul pour un compte extérieur
     */
    public function create(string $login, UserDetails $details, array $groups, #[\SensitiveParameter] ?string $passwordHash, User $manager): User
    {
        $login = strtoupper($login);
        if (1 !== preg_match(self::LOGIN, $login)) {
            throw new ApiProblem(422, 'erreur_caract_login');
        }
        if (null !== $this->users->find($login)) {
            throw new ApiProblem(409, 'error_exist_login');
        }
        $user = new User($login);
        $this->entityManager->wrapInTransaction(function () use ($user, $details, $groups, $passwordHash, $manager): void {
            // Un ancien compte du même nom ne transmet ni ses droits ni ses groupes
            $this->forgetLinks($user);
            $this->save($user, $details, $groups, $passwordHash, $manager);
        });

        return $user;
    }

    /** Compte d'une personne reconnue par un service extérieur, sans gestionnaire pour le créer. */
    public function import(string $login, UserDetails $details): User
    {
        $user = new User($login);
        $this->entityManager->wrapInTransaction(function () use ($user, $details): void {
            $this->forgetLinks($user);
            $user->configure($details);
            $this->entityManager->persist($user);
        });

        return $user;
    }

    /**
     * @param list<int> $groups
     * @param ?string   $passwordHash nul pour garder l'ancien
     */
    public function update(User $user, UserDetails $details, array $groups, #[\SensitiveParameter] ?string $passwordHash, User $manager): void
    {
        $this->denyUnlessManageable($user, $manager);
        if (!$details->isActive && $user === $manager) {
            throw new ApiProblem(422, 'norights');
        }
        $this->entityManager->wrapInTransaction(fn () => $this->save($user, $details, $groups, $passwordHash, $manager));
    }

    public function activate(User $user, bool $isActive): void
    {
        $user->activate($isActive);
        $this->entityManager->flush();
        // Les membres inactifs d'un groupe n'en ont pas les droits
        $this->groups->changeGroupsOf($user, $this->groups->idsOf($user));
    }

    /** Ses réservations restent. */
    public function remove(User $user): void
    {
        $this->entityManager->wrapInTransaction(function () use ($user): void {
            $this->forgetLinks($user);
            $this->entityManager->remove($user);
        });
    }

    public function resetTwoFactor(User $user): void
    {
        $user->chooseTwoFactorMethod('');
        $this->codes->forget($user);
        $this->devices->forget($user);
        $this->entityManager->flush();
    }

    public static function canManage(User $user, User $manager): bool
    {
        return $manager->isAdministrator() || !self::isProtected($user->status());
    }

    /** @return list<UserStatus> */
    public static function statusesGivenBy(User $manager): array
    {
        return array_values(array_filter(UserStatus::cases(), static fn (UserStatus $status): bool => $manager->isAdministrator() || !self::isProtected($status)));
    }

    private static function isProtected(UserStatus $status): bool
    {
        return \in_array($status, [UserStatus::UserManager, UserStatus::Administrator], true);
    }

    /** @param list<int> $groups */
    private function save(User $user, UserDetails $details, array $groups, #[\SensitiveParameter] ?string $passwordHash, User $manager): void
    {
        if (!\in_array($details->status, self::statusesGivenBy($manager), true)) {
            throw new ApiProblem(403, 'erreur_choix_statut');
        }
        if ($details->email !== $user->email()) {
            $this->emails->check($details->email, $user);
        }
        if ($details->isLocal && null === $passwordHash && '' === $user->getPassword()) {
            throw new ApiProblem(422, 'passwd_error');
        }
        $user->configure($details);
        if ($details->isLocal && null !== $passwordHash) {
            $user->setPassword($passwordHash);
            $this->loginAttempts->forget($user->getUserIdentifier());
        }
        $this->entityManager->persist($user);
        $this->entityManager->flush();
        $this->grants->trim($user);
        if (!$user->isActive() || UserStatus::Visitor === $user->status()) {
            $this->unsubscribe($user);
        }
        $this->groups->changeGroupsOf($user, $this->allowedGroups($user, $groups, $manager));
    }

    /**
     * Seul un administrateur ajoute ou retire quelqu'un d'un groupe qui administre quelque chose.
     *
     * @param list<int> $wished
     *
     * @return list<int>
     */
    private function allowedGroups(User $user, array $wished, User $manager): array
    {
        $current = $this->groups->idsOf($user);
        $protected = $manager->isAdministrator() ? [] : $this->grants->powerfulGroups();
        $known = array_map(static fn (Group $group): int => $group->id(), $this->groups->findBy(['id' => $wished]));

        return [...array_values(array_diff($known, $protected)), ...array_values(array_intersect($current, $protected))];
    }

    private function denyUnlessManageable(User $user, User $manager): void
    {
        if (!self::canManage($user, $manager)) {
            throw new ApiProblem(403, 'norights');
        }
    }

    private function forgetLinks(User $user): void
    {
        $this->grants->forgetPerson($user->getUserIdentifier());
        $this->entityManager->getConnection()->delete($this->tables->name('utilisateurs_groupes'), ['login' => $user->getUserIdentifier()]);
        $this->unsubscribe($user);
        $this->codes->forget($user);
        $this->devices->forget($user);
    }

    /** Ne plus recevoir les mails des réservations d'une ressource. */
    private function unsubscribe(User $user): void
    {
        $this->entityManager->getConnection()->delete($this->tables->name('j_mailuser_room'), ['login' => $user->getUserIdentifier()]);
    }
}
