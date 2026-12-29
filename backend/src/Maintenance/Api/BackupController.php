<?php

declare(strict_types=1);

namespace App\Maintenance\Api;

use App\Administration\AdminPage;
use App\Administration\DemoModeListener;
use App\Maintenance\Backup;
use App\Maintenance\Restoration;
use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Attribute\MapUploadedFile;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Sauvegarde et restauration de la base. */
#[IsGranted(AdminPage::DatabaseCleaning->value)]
final readonly class BackupController
{
    public function __construct()
    {
    }

    #[Route('/api/admin/backup', methods: ['GET'])]
    public function download(Backup $backup, Settings $settings): StreamedResponse
    {
        // Une sauvegarde contient les comptes de tout le monde
        if ($settings->bool('ActiveModeDemo')) {
            throw new ApiProblem(403, DemoModeListener::MESSAGE);
        }

        return $backup->download();
    }

    /** Première étape, sans rien changer : ce que contient le fichier. */
    #[Route('/api/admin/restoration/check', methods: ['POST'])]
    public function check(#[MapUploadedFile] UploadedFile $file, Restoration $restoration): JsonResponse
    {
        return new JsonResponse($restoration->read($file));
    }

    /** Déconnecte tout le monde : le journal des connexions est remplacé lui aussi. */
    #[Route('/api/admin/restoration', methods: ['POST'])]
    public function restore(#[MapUploadedFile] UploadedFile $file, Restoration $restoration): JsonResponse
    {
        return new JsonResponse($restoration->run($file));
    }
}
