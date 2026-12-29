<?php

declare(strict_types=1);

namespace App\Mail\Api\Administration;

final readonly class MailTemplateText
{
    public function __construct(
        public string $name,
        public string $locale,
        public string $subject = '',
        public string $body = '',
    ) {
    }
}
