<?php

declare(strict_types=1);

namespace App\Shared\Text;

use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\AttributeSanitizerInterface;

/** N'accepte de cadre que pour les lecteurs de vidéos que propose l'éditeur de texte. */
final readonly class VideoSanitizer implements AttributeSanitizerInterface
{
    private const PLAYERS = '#^(?:https:)?//(?:www\.youtube(?:-nocookie)?\.com/embed/|player\.vimeo\.com/video/|www\.dailymotion\.com/embed/video/)[\w?=&;-]+$#';

    public function getSupportedElements(): array
    {
        return ['iframe'];
    }

    public function getSupportedAttributes(): array
    {
        return ['src'];
    }

    public function sanitizeAttribute(string $element, string $attribute, string $value, HtmlSanitizerConfig $config): ?string
    {
        return 1 === preg_match(self::PLAYERS, $value) ? $value : null;
    }
}
