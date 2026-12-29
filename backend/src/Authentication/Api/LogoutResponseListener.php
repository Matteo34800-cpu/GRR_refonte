<?php

declare(strict_types=1);

namespace App\Authentication\Api;

use App\Settings\Settings;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Security\Http\Event\LogoutEvent;

/** Indique l'adresse vers laquelle l'administrateur veut envoyer les utilisateurs déconnectés, s'il en a choisi une. */
#[AsEventListener(priority: 100)]
final readonly class LogoutResponseListener
{
    public function __construct(private Settings $settings)
    {
    }

    public function __invoke(LogoutEvent $event): void
    {
        $event->setResponse(new JsonResponse(['redirectUrl' => $this->settings->string('url_disconnect') ?: null]));
    }
}
