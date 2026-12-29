<?php

declare(strict_types=1);

namespace App\Mail;

use App\User\User;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

/** Efface les vieux mails du journal quand un administrateur se connecte : GRR n'a pas besoin d'une tâche planifiée pour cela. */
#[AsEventListener]
final readonly class MailLogCleaner
{
    public function __construct(private MailLog $log)
    {
    }

    public function __invoke(LoginSuccessEvent $event): void
    {
        $user = $event->getUser();
        if ($user instanceof User && $user->isAdministrator()) {
            $this->log->purge();
        }
    }
}
