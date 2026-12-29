<?php

declare(strict_types=1);

namespace App\Booking;

/** À qui un mail automatique était adressé, avec les numéros du journal des mails. */
enum MailRecipient: int
{
    case Administrator = 1;
    case Beneficiary = 2;
    case Manager = 3;

    public function key(): string
    {
        return lcfirst($this->name);
    }
}
