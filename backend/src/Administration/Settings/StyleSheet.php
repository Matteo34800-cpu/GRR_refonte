<?php

declare(strict_types=1);

namespace App\Administration\Settings;

use App\Settings\CustomStyles;
use Symfony\Component\Validator\Constraints as Assert;

/** CSS ajouté au site. */
final readonly class StyleSheet
{
    public function __construct(
        public string $css = '',
    ) {
    }

    #[Assert\IsTrue(message: 'admin_msg_css_interdit')]
    public function isAcceptable(): bool
    {
        return CustomStyles::isAcceptable($this->css);
    }
}
