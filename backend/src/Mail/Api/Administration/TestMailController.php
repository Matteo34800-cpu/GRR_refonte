<?php

declare(strict_types=1);

namespace App\Mail\Api\Administration;

use App\Administration\AdminPage;
use App\Mail\Mailer;
use App\Mail\MailTemplates;
use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Envoie un mail d'essai avec les réglages enregistrés. */
#[IsGranted(AdminPage::MailServer->value)]
final readonly class TestMailController
{
    public function __construct(private Settings $settings, private MailTemplates $templates, private Mailer $mailer)
    {
    }

    #[Route('/api/admin/test-mail', methods: ['POST'])]
    public function __invoke(#[MapRequestPayload] TestAddress $recipient, Request $request): JsonResponse
    {
        $message = $this->templates->fill('test', $request->getLocale(), []);
        if (null === $message) {
            throw new ApiProblem(422, 'invalid_parameters');
        }
        if (!$this->settings->mailEnabled()) {
            throw new ApiProblem(422, 'attention_mail_desactive');
        }

        return new JsonResponse(['errors' => $this->mailer->attempt($message, [$recipient->address])]);
    }
}
