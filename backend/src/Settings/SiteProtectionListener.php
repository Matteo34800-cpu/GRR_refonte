<?php

declare(strict_types=1);

namespace App\Settings;

use Doctrine\DBAL\Exception as DatabaseException;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/** Applique deux réglages de sécurité : passer en HTTPS, et ne se laisser afficher dans un cadre que par les sites permis. */
final readonly class SiteProtectionListener
{
    private const BEFORE_ROUTING = 40;

    public function __construct(private Settings $settings)
    {
    }

    #[AsEventListener(KernelEvents::REQUEST, priority: self::BEFORE_ROUTING)]
    public function redirectToHttps(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if ($event->isMainRequest() && $request->isMethodSafe() && !$request->isSecure() && $this->hasSettings() && $this->settings->bool('redirection_https')) {
            $event->setResponse(new RedirectResponse('https://'.$request->getHost().$request->getRequestUri()));
        }
    }

    #[AsEventListener(KernelEvents::RESPONSE)]
    public function restrictFrames(ResponseEvent $event): void
    {
        $headers = $event->getResponse()->headers;
        $sites = $this->hasSettings() ? FrameAncestors::normalize($this->settings->string('iframe_sites_autorises')) ?? '' : '';
        if (!$event->isMainRequest() || FrameAncestors::EVERY_SITE === $sites || $headers->has('Content-Security-Policy')) {
            return;
        }
        $headers->set('Content-Security-Policy', rtrim("frame-ancestors 'self' $sites"));
        if ('' === $sites) {
            $headers->set('X-Frame-Options', 'SAMEORIGIN');
        }
    }

    /** Faux avant l'installation, ou si la base ne répond pas : la réponse doit quand même partir. */
    private function hasSettings(): bool
    {
        try {
            $this->settings->string('version');

            return true;
        } catch (DatabaseException) {
            return false;
        }
    }
}
