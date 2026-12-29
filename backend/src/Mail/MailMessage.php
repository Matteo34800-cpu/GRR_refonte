<?php

declare(strict_types=1);

namespace App\Mail;

/** Mail prêt à être adressé, sans l'en-tête ni le pied communs à tous. */
final readonly class MailMessage
{
    /** @param string $template nom du modèle, sans la langue, gardé dans le journal */
    public function __construct(public string $template, public string $locale, public string $subject, public string $html)
    {
    }
}
