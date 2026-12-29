<?php

declare(strict_types=1);

namespace App\Authentication;

use App\Settings\Settings;
use App\User\User;
use Doctrine\ORM\EntityManagerInterface;

/** Demande de changer un mot de passe qui ne respecte plus les règles en vigueur. Il n'est connu en clair qu'à la connexion. */
final readonly class WeakPasswords
{
    public function __construct(private Settings $settings, private PasswordPolicy $policy, private EntityManagerInterface $entityManager)
    {
    }

    public function flag(User $user, #[\SensitiveParameter] string $password): void
    {
        if ($this->settings->bool('pass_change_conditions') && !$this->policy->accepts($password)) {
            $user->requirePasswordChange();
            $this->entityManager->flush();
        }
    }
}
