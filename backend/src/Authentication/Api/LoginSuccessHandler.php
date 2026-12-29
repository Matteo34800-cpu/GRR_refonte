<?php

declare(strict_types=1);

namespace App\Authentication\Api;

use App\Authentication\PasswordPolicy;
use App\Settings\Settings;
use App\User\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationSuccessHandlerInterface;

final readonly class LoginSuccessHandler implements AuthenticationSuccessHandlerInterface
{
    public function __construct(
        private Settings $settings,
        private PasswordPolicy $policy,
        private EntityManagerInterface $entityManager,
        private CurrentUserView $view,
    ) {
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token): JsonResponse
    {
        $user = $token->getUser();
        \assert($user instanceof User);
        // Le mot de passe en clair n'est connu qu'ici : c'est le seul moment où vérifier qu'il respecte les règles en vigueur
        if ($this->settings->bool('pass_change_conditions') && !$this->policy->accepts($request->getPayload()->getString('password'))) {
            $user->requirePasswordChange();
            $this->entityManager->flush();
        }

        return new JsonResponse(['user' => $this->view->of($user)]);
    }
}
