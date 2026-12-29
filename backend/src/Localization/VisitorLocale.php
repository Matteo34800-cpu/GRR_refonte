<?php

declare(strict_types=1);

namespace App\Localization;

use Symfony\Component\HttpFoundation\Request;

/** Langue des pages affichées avant que GRR ait des réglages et des comptes : celle demandée, sinon celle du navigateur. */
final readonly class VisitorLocale
{
    public function of(Request $request): string
    {
        foreach ([$request->query->getString('langue'), ...$request->getLanguages()] as $language) {
            if (null !== $locale = Locales::match($language)) {
                return $locale;
            }
        }

        return Locales::DEFAULT;
    }
}
