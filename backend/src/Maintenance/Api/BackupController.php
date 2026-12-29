<?php

declare(strict_types=1);

namespace App\Maintenance\Api;

use App\Administration\AdminGuard;
use App\Administration\AdminPage;
use App\Administration\DemoModeListener;
use App\Maintenance\Backup;
use App\Maintenance\Restoration;
use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use App\User\User;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/** Sauvegarde et restauration de la base. */
final readonly class BackupController
{
    public function __construct(private AdminGuard $guard)
    {
    }

    #[Route('/api/admin/backup', methods: ['GET'])]
    public function download(#[CurrentUser] ?User $user, Backup $backup, Settings $settings): StreamedResponse
    {
        $this->guard->open(AdminPage::DatabaseCleaning, $user);
        // Une sauvegarde contient les comptes de tout le monde
        if ($settings->bool('ActiveModeDemo')) {
            throw new ApiProblem(403, DemoModeListener::MESSAGE);
        }

        return new StreamedResponse($backup->sql(), headers: [
            'Content-Type' => 'application/sql',
            'Content-Disposition' => HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, $backup->fileName()),
            'Cache-Control' => 'no-store',
        ]);
    }

    /** Première étape, sans rien changer : ce que contient le fichier. */
    #[Route('/api/admin/restoration/check', methods: ['POST'])]
    public function check(Request $request, #[CurrentUser] ?User $user, Restoration $restoration): JsonResponse
    {
        $this->guard->open(AdminPage::DatabaseCleaning, $user);

        return new JsonResponse($restoration->read(self::file($request)));
    }

    /** Déconnecte tout le monde : le journal des connexions est remplacé lui aussi. */
    #[Route('/api/admin/restoration', methods: ['POST'])]
    public function restore(Request $request, #[CurrentUser] ?User $user, Restoration $restoration): JsonResponse
    {
        $this->guard->open(AdminPage::DatabaseCleaning, $user);

        return new JsonResponse($restoration->run(self::file($request)));
    }

    private static function file(Request $request): UploadedFile
    {
        $file = $request->files->get('file');

        return $file instanceof UploadedFile ? $file : throw new ApiProblem(422, 'admin_import_users_csv11');
    }
}
