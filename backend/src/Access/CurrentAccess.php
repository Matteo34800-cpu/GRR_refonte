<?php

declare(strict_types=1);

namespace App\Access;

use App\User\User;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Contracts\Service\ResetInterface;

/** Droits de la personne connectée, tels qu'au début de la requête : lus une seule fois pour les voters et les contrôleurs. */
final class CurrentAccess implements ResetInterface
{
    private ?User $user = null;
    private ?UserAccess $access = null;

    public function __construct(private readonly UserAccessLoader $loader)
    {
    }

    public function of(?UserInterface $user): UserAccess
    {
        $user = $user instanceof User ? $user : null;
        if (null === $this->access || $user !== $this->user) {
            $this->user = $user;
            $this->access = $this->loader->load($user);
        }

        return $this->access;
    }

    public function reset(): void
    {
        $this->user = $this->access = null;
    }
}
