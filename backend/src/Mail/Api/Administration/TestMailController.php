<?php

declare(strict_types=1);

namespace App\Mail\Api\Administration;

use App\Administration\AdminGuard;
use App\Administration\AdminPage;
use App\Mail\Mailer;
use App\Mail\MailTemplates;
use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;
use App\User\User;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/** Envoie un mail d'essai avec les réglages enregistrés. */
final readonly class TestMailController
{
    public function __construct(private AdminGuard $guard, private Settings $settings, private MailTemplates $templates, private Mailer $mailer)
    {
    }

    #[Route('/api/admin/test-mail', methods: ['POST'])]
    public function __invoke(Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        $this->guard->open(AdminPage::MailServer, $user);
        $address = trim(Payload::of($request)->string('address'));
        $message = $this->templates->fill('test', $request->getLocale(), []);
        if (null === $message || false === filter_var($address, \FILTER_VALIDATE_EMAIL)) {
            throw new ApiProblem(422, 'invalid_parameters');
        }
        if (!$this->settings->mailEnabled()) {
            throw new ApiProblem(422, 'attention_mail_desactive');
        }

        return new JsonResponse(['errors' => $this->mailer->attempt($message, [$address])]);
    }
}
