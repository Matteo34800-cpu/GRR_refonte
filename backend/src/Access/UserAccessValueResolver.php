<?php

declare(strict_types=1);

namespace App\Access;

use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Controller\ValueResolverInterface;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;

/** Donne à un contrôleur les droits de la personne connectée : il lui suffit d'un argument de type UserAccess. */
final readonly class UserAccessValueResolver implements ValueResolverInterface
{
    public function __construct(private Security $security, private CurrentAccess $access)
    {
    }

    /** @return list<UserAccess> */
    public function resolve(Request $request, ArgumentMetadata $argument): array
    {
        return UserAccess::class === $argument->getType() ? [$this->access->of($this->security->getUser())] : [];
    }
}
