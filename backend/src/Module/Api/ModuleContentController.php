<?php

declare(strict_types=1);

namespace App\Module\Api;

use App\Module\Modules;
use App\Module\Place;
use App\Module\ShowsContent;
use App\User\User;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/** Ce que les modules actifs ajoutent aux pages. */
final readonly class ModuleContentController
{
    #[Route('/api/module-content', methods: ['GET'])]
    public function __invoke(Request $request, #[CurrentUser] ?User $user, Modules $modules, LoggerInterface $logger): JsonResponse
    {
        $contents = [];
        foreach ($modules->active(ShowsContent::class) as $module) {
            foreach (Place::cases() as $place) {
                $roomId = Place::RoomForm === $place ? $request->query->getInt('room') : 0;
                if (Place::RoomForm === $place && 0 === $roomId) {
                    continue;
                }
                try {
                    $contents[$place->value][] = $module->contentAt($place, $user, $roomId ?: null);
                } catch (\Throwable $error) {
                    $logger->error('Un module n’a pas pu montrer son contenu.', ['module' => $module->id(), 'exception' => $error]);
                }
            }
        }

        return new JsonResponse((object) array_map(static fn (array $parts): array => array_values(array_filter($parts, static fn (string $part): bool => '' !== $part)), $contents));
    }
}
