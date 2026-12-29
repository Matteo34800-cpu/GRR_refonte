<?php

declare(strict_types=1);

namespace App\Mail\Api\Administration;

use App\Administration\AdminPage;
use App\Mail\MailLog;
use App\Shared\Api\ApiProblem;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/admin/mail-log')]
#[IsGranted(AdminPage::MailLog->value)]
final readonly class MailLogController
{
    public function __construct(private MailLog $log, private HtmlSanitizerInterface $htmlSanitizer)
    {
    }

    #[Route(methods: ['GET'])]
    public function all(): JsonResponse
    {
        return new JsonResponse($this->log->all());
    }

    #[Route('/{id}', requirements: ['id' => Requirement::DIGITS], methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $mail = $this->log->find($id) ?? throw new ApiProblem(404, 'invalid_parameters');

        return new JsonResponse([...$mail, 'html' => $this->htmlSanitizer->sanitize($mail['html'])]);
    }
}
