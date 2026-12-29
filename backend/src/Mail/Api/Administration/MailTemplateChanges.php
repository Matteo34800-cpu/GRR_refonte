<?php

declare(strict_types=1);

namespace App\Mail\Api\Administration;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class MailTemplateChanges
{
    public function __construct(
        /** @var list<MailTemplateText> ceux qui ont changé, toutes langues confondues */
        #[Assert\Valid]
        public array $templates = [],
    ) {
    }
}
