<?php

declare(strict_types=1);

namespace App\Contact;

final readonly class ContactMessage
{
    public function __construct(public string $replyTo, public string $subject, public string $text)
    {
    }
}
