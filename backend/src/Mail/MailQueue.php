<?php

declare(strict_types=1);

namespace App\Mail;

use Symfony\Component\Console\ConsoleEvents;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\TerminateEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Contracts\Service\ResetInterface;

/** Mails à envoyer une fois la réponse partie : personne n'attend le serveur de mail, et rien n'est envoyé si l'enregistrement échoue. */
final class MailQueue implements ResetInterface
{
    /** @var list<array{MailMessage, list<string>, ?string, ?LoggedBooking}> */
    private array $waiting = [];

    public function __construct(private readonly Mailer $mailer)
    {
    }

    /** @param list<string> $recipients */
    public function add(MailMessage $message, array $recipients, ?string $sender = null, ?LoggedBooking $booking = null): void
    {
        $this->waiting[] = [$message, $recipients, $sender, $booking];
    }

    #[AsEventListener(KernelEvents::TERMINATE)]
    public function onTerminate(TerminateEvent $event): void
    {
        if ($event->getResponse()->isServerError()) {
            $this->reset();
        }
        $this->flush();
    }

    #[AsEventListener(ConsoleEvents::TERMINATE)]
    public function flush(): void
    {
        $mails = $this->waiting;
        $this->reset();
        foreach ($mails as $mail) {
            $this->mailer->send(...$mail);
        }
    }

    public function reset(): void
    {
        $this->waiting = [];
    }
}
