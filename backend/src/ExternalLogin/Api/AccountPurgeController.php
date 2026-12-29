<?php

declare(strict_types=1);

namespace App\ExternalLogin\Api;

use App\Administration\AdminGuard;
use App\Administration\AdminPage;
use App\ExternalLogin\AccountPurge;
use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;
use App\User\User;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final readonly class AccountPurgeController
{
    /** Renvoie le nombre de réservations, de droits et de comptes effacés ; nul pour ce qui n'était pas demandé. */
    #[Route('/api/admin/account-purge', methods: ['POST'])]
    public function __invoke(Request $request, #[CurrentUser] ?User $user, AdminGuard $guard, AccountPurge $purge): JsonResponse
    {
        $guard->open(AdminPage::AccountPurge, $user);

        return new JsonResponse(match (Payload::of($request)->string('action')) {
            'links' => ['bookings' => null, 'links' => $purge->cleanLinks(), 'accounts' => null],
            'unprivileged' => $purge->run(keepsPrivileged: true, removesBookings: false),
            'accounts' => $purge->run(keepsPrivileged: false, removesBookings: false),
            'bookings' => $purge->run(keepsPrivileged: false, removesBookings: true),
            default => throw new ApiProblem(400, 'invalid_parameters'),
        });
    }
}
