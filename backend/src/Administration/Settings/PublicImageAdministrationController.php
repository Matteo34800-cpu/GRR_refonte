<?php

declare(strict_types=1);

namespace App\Administration\Settings;

use App\Administration\AdminPageVoter;
use App\Settings\PublicImage;
use App\Settings\PublicImages;
use App\Shared\Api\ApiProblem;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Logo du site et image de la page de connexion. */
#[Route('/api/admin/images/{image}')]
#[IsGranted(AdminPageVoter::OPEN, 'image')]
final readonly class PublicImageAdministrationController
{
    public function __construct(private PublicImages $images)
    {
    }

    #[Route(methods: ['POST'])]
    public function upload(PublicImage $image, Request $request): JsonResponse
    {
        $file = $request->files->get('file');
        $this->images->save($image, $file instanceof UploadedFile ? $file : throw new ApiProblem(400, 'invalid_parameters'));

        return new JsonResponse(null, 204);
    }

    #[Route(methods: ['DELETE'])]
    public function delete(PublicImage $image): JsonResponse
    {
        $this->images->remove($image);

        return new JsonResponse(null, 204);
    }
}
