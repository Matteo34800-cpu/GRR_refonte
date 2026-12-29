<?php

declare(strict_types=1);

namespace App\Content\Api;

use App\Content\ContentPages;
use App\Shared\Api\ApiProblem;
use App\User\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/** Les pages sont publiques, comme les conditions d'utilisation proposées avant la connexion. L'annonce est réservée aux personnes connectées. */
#[Route('/api/pages')]
final readonly class ContentPageController
{
    #[Route('/{name}', methods: ['GET'])]
    public function show(string $name, #[CurrentUser] ?User $user, ContentPages $pages): JsonResponse
    {
        if (ContentPages::ANNOUNCEMENT === $name && null === $user) {
            throw new ApiProblem(403, 'norights');
        }

        return new JsonResponse($pages->find($name) ?? throw new ApiProblem(404, "Impossible d'y accéder."));
    }

    #[Route('/'.ContentPages::ANNOUNCEMENT.'/dismissal', methods: ['POST'])]
    public function dismissAnnouncement(#[CurrentUser] ?User $user, EntityManagerInterface $entityManager): JsonResponse
    {
        $user?->dismissAnnouncement();
        $entityManager->flush();

        return new JsonResponse(null, 204);
    }
}
