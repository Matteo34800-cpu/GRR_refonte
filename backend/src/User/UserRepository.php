<?php

declare(strict_types=1);

namespace App\User;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bridge\Doctrine\Security\User\UserLoaderInterface;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;

/** @extends ServiceEntityRepository<User> */
class UserRepository extends ServiceEntityRepository implements UserLoaderInterface, PasswordUpgraderInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    /** Seuls les comptes locaux se connectent avec le mot de passe enregistré dans GRR. */
    public function loadUserByIdentifier(string $identifier): ?User
    {
        return $this->findOneBy(['login' => $identifier, 'source' => 'local']);
    }

    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!$user instanceof User) {
            throw new UnsupportedUserException();
        }
        $user->setPassword($newHashedPassword);
        $this->getEntityManager()->flush();
    }

    /**
     * @param list<string> $logins
     *
     * @return array<string, string> « prénom nom » par identifiant en majuscules
     */
    public function fullNames(array $logins): array
    {
        $names = [];
        foreach ($this->findBy(['login' => $logins]) as $user) {
            $names[$user->getUserIdentifier()] = $user->firstName().' '.$user->lastName();
        }

        return $names;
    }
}
