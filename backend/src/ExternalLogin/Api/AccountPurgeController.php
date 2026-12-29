<?php

declare(strict_types=1);

namespace App\ExternalLogin\Api;

use App\Administration\AdminPage;
use App\ExternalLogin\AccountPurge;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted(AdminPage::AccountPurge->value)]
final readonly class AccountPurgeController
{
    /** Renvoie le nombre de réservations, de droits et de comptes effacés ; nul pour ce qui n'était pas demandé. */
    #[Route('/api/admin/account-purge', methods: ['POST'])]
    public function __invoke(#[MapRequestPayload] PurgeRequest $request, AccountPurge $purge): JsonResponse
    {
        return new JsonResponse(match ($request->action) {
            PurgeAction::Links => ['bookings' => null, 'links' => $purge->cleanLinks(), 'accounts' => null],
            PurgeAction::Unprivileged => $purge->run(keepsPrivileged: true, removesBookings: false),
            PurgeAction::Accounts => $purge->run(keepsPrivileged: false, removesBookings: false),
            PurgeAction::AccountsAndBookings => $purge->run(keepsPrivileged: false, removesBookings: true),
        });
    }
}
