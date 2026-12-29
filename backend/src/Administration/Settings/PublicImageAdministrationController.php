<?php

declare(strict_types=1);

namespace App\Administration\Settings;

use App\Administration\AdminPageVoter;
use App\Settings\PublicImage;
use App\Settings\PublicImages;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapUploadedFile;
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
    public function upload(PublicImage $image, #[MapUploadedFile] UploadedFile $file): JsonResponse
    {
        $this->images->save($image, $file);

        return new JsonResponse(null, 204);
    }

    #[Route(methods: ['DELETE'])]
    public function delete(PublicImage $image): JsonResponse
    {
        $this->images->remove($image);

        return new JsonResponse(null, 204);
    }
}
