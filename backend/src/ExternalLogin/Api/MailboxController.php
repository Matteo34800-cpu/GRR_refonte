<?php

declare(strict_types=1);

namespace App\ExternalLogin\Api;

use App\Administration\AdminGuard;
use App\Administration\AdminPage;
use App\ExternalLogin\Mailbox\Mailboxes;
use App\ExternalLogin\Mailbox\MailboxFailure;
use App\ExternalLogin\Mailbox\MailboxServer;
use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;
use App\User\User;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final readonly class MailboxController
{
    /** Essaie le serveur de courrier enregistré avec un vrai compte. Son mot de passe n'est pas gardé. */
    #[Route('/api/admin/mailbox/test', methods: ['POST'])]
    public function test(Request $request, #[CurrentUser] ?User $user, AdminGuard $guard, Mailboxes $mailboxes, MailboxServer $server): JsonResponse
    {
        $guard->open(AdminPage::Imap, $user);
        $access = $mailboxes->isActive() ? $mailboxes->access() : null;
        if (null === $access) {
            throw new ApiProblem(422, 'invalid_parameters');
        }
        $payload = Payload::of($request);
        $error = null;
        try {
            $isAccepted = $server->accepts($access, $payload->string('login'), $payload->password());
        } catch (MailboxFailure $failure) {
            $isAccepted = false;
            $error = $failure->getMessage();
        }

        return new JsonResponse(['isAccepted' => $isAccepted, 'server' => "{$access->address}:{$access->port}", 'error' => $error]);
    }
}
