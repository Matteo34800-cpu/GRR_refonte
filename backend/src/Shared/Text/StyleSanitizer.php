<?php

declare(strict_types=1);

namespace App\Shared\Text;

use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\AttributeSanitizerInterface;

/** Dans un attribut « style », garde ce qui met en forme un texte, mais ni adresse ni ce qui sortirait du cadre. */
final readonly class StyleSanitizer implements AttributeSanitizerInterface
{
    private const PROPERTIES = '/^(?:color|background-color|font(?:-\w+)?|text-(?:align|decoration(?:-\w+)*|indent|transform)|line-height|letter-spacing|vertical-align|white-space'
        .'|(?:margin|padding|border)(?:-[a-z]+)*|(?:min-|max-)?(?:width|height)|float|clear|display|list-style(?:-type)?)$/';

    public function getSupportedElements(): ?array
    {
        return null;
    }

    public function getSupportedAttributes(): array
    {
        return ['style'];
    }

    public function sanitizeAttribute(string $element, string $attribute, string $value, HtmlSanitizerConfig $config): ?string
    {
        $kept = [];
        foreach (explode(';', $value) as $declaration) {
            [$property, $content] = array_map(trim(...), explode(':', $declaration, 2)) + [1 => ''];
            if (1 === preg_match(self::PROPERTIES, strtolower($property)) && 1 === preg_match('/^[\w\s#%.,()"\'!+-]+$/u', $content) && !str_contains(strtolower($content), 'url')) {
                $kept[] = "$property: $content";
            }
        }

        return [] === $kept ? null : implode('; ', $kept);
    }
}
