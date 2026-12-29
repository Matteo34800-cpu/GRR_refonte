<?php

declare(strict_types=1);

namespace App\Mail\Api\Administration;

use App\Administration\AdminPage;
use App\Localization\Locales;
use App\Mail\MailTemplates;
use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Textes des mails, par langue. */
#[Route('/api/admin/mail-templates')]
#[IsGranted(AdminPage::MailTemplates->value)]
final readonly class MailTemplateController
{
    public function __construct(private MailTemplates $templates)
    {
    }

    #[Route('/{locale}', methods: ['GET'])]
    public function show(string $locale): JsonResponse
    {
        return new JsonResponse($this->templates->inLocale(self::known($locale)));
    }

    /** « templates » : ceux qui ont changé, toutes langues confondues. */
    #[Route(methods: ['PUT'])]
    public function save(Request $request): JsonResponse
    {
        $changes = [];
        foreach (Payload::of($request)->children('templates') as $template) {
            $changes[] = [$this->existing($template->string('name')), self::known($template->string('locale')), $template->string('subject'), $template->string('body')];
        }
        foreach ($changes as $change) {
            $this->templates->write(...$change);
        }

        return new JsonResponse(null, 204);
    }

    #[Route('/{locale}/{name}', methods: ['DELETE'])]
    public function reset(string $locale, string $name): JsonResponse
    {
        $this->templates->reset($this->existing($name), self::known($locale));

        return new JsonResponse(null, 204);
    }

    #[Route(methods: ['DELETE'])]
    public function resetAll(): JsonResponse
    {
        $this->templates->resetAll();

        return new JsonResponse(null, 204);
    }

    private function existing(string $name): string
    {
        return \in_array($name, $this->templates->names(), true) ? $name : throw new ApiProblem(404, 'invalid_parameters');
    }

    private static function known(string $locale): string
    {
        return Locales::exists($locale) ? $locale : throw new ApiProblem(404, 'invalid_parameters');
    }
}
