<?php

declare(strict_types=1);

namespace App\Tests\Support;

use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\RawMessage;

/** Garde les mails au lieu de les envoyer. */
final class SentMails implements TransportInterface
{
    /** @var list<Email> */
    public array $mails = [];
    public bool $fails = false;

    public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
    {
        if ($this->fails) {
            throw new TransportException('Serveur injoignable');
        }
        \assert($message instanceof Email);
        $this->mails[] = $message;

        return null;
    }

    /** @return list<string> destinataires, dans l'ordre des envois */
    public function recipients(): array
    {
        return array_values(array_merge(...array_map(static fn (Email $mail): array => array_map(static fn ($address): string => $address->getAddress(), $mail->getTo()), $this->mails)));
    }

    public function __toString(): string
    {
        return 'test://';
    }
}
