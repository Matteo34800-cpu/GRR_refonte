<?php

declare(strict_types=1);

namespace App\ExternalLogin\SingleSignOn\Api;

use App\ExternalLogin\ExternalPerson;
use App\ExternalLogin\SingleSignOn\CasFailure;
use App\ExternalLogin\SingleSignOn\CasServer;
use App\ExternalLogin\SingleSignOn\CasSessions;
use App\ExternalLogin\SingleSignOn\SingleSignOn;
use App\ExternalLogin\SingleSignOn\SsoKind;
use App\Settings\Settings;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\AuthenticationException;

/** Le navigateur ouvre ces adresses lui-même : elles répondent par des redirections. */
#[Route('/api/sso')]
final readonly class SingleSignOnController
{
    private const RETURN_KEY = 'single_sign_on_return';

    /** @param string $serviceUrl adresse que le serveur CAS connaît, si ce n'est pas celle du site */
    public function __construct(private SingleSignOn $singleSignOn, private CasServer $cas, private Settings $settings, private LoggerInterface $logger, private string $serviceUrl)
    {
    }

    /** « url » : page à ouvrir ensuite. « silent » : ne rien demander à la personne. Avec HTTP et LemonLDAP, le serveur web protège cette adresse. */
    #[Route('/login', methods: ['GET'])]
    public function login(Request $request, Security $security): Response
    {
        $kind = $this->singleSignOn->kind() ?? throw new NotFoundHttpException();
        $request->getSession()->set(self::RETURN_KEY, self::safePath($request->query->getString('url')));
        if (SsoKind::Cas === $kind) {
            return new RedirectResponse($this->cas->loginUrl($this->service($request), $request->query->getBoolean('silent')));
        }
        $person = $this->singleSignOn->fromServer($request);

        return null === $person ? self::refuse('connexion_a_grr_non_autorisee') : $this->open($person, $request, $security);
    }

    /** Retour du serveur CAS. */
    #[Route('/cas', methods: ['GET'])]
    public function returnFromCas(Request $request, Security $security, CasSessions $sessions): Response
    {
        $this->denyUnlessCas();
        $ticket = $request->query->getString('ticket') ?: $request->query->getString('SAMLart');
        if ('' === $ticket) {
            return new RedirectResponse($this->returnPath($request));
        }
        try {
            $person = $this->cas->identify($ticket, $this->service($request));
        } catch (CasFailure $failure) {
            $this->logger->error('Échec de la connexion par CAS.', ['cause' => $failure->getMessage()]);

            return self::refuse('echec_authentification_cas');
        }
        $response = $this->open($person, $request, $security);
        if ($request->getSession()->has(SingleSignOn::SESSION_KEY)) {
            $sessions->remember($ticket, $request->getSession()->getId());
        }

        return $response;
    }

    /** Le serveur CAS prévient que la personne s'est déconnectée. */
    #[Route('/cas', methods: ['POST'])]
    public function endFromCas(Request $request, CasSessions $sessions): Response
    {
        $this->denyUnlessCas();
        $ticket = CasServer::endedTicket($request->request->getString('logoutRequest'));
        if (null !== $ticket) {
            $sessions->close($ticket);
        }

        return new Response(null, 204);
    }

    private function open(ExternalPerson $person, Request $request, Security $security): Response
    {
        $path = $this->returnPath($request);
        try {
            $security->login($this->singleSignOn->open($person), 'json_login', 'main');
        } catch (AuthenticationException $refusal) {
            return self::refuse($refusal->getMessageKey());
        }
        $request->getSession()->set(SingleSignOn::SESSION_KEY, true);

        return new RedirectResponse($path);
    }

    private function returnPath(Request $request): string
    {
        $path = $request->getSession()->remove(self::RETURN_KEY);

        return self::safePath(\is_string($path) ? $path : '');
    }

    private function service(Request $request): string
    {
        return ($this->serviceUrl ?: rtrim($this->settings->siteUrl() ?: $request->getSchemeAndHttpHost(), '/')).'/api/sso/cas';
    }

    private function denyUnlessCas(): void
    {
        if (SsoKind::Cas !== $this->singleSignOn->kind()) {
            throw new NotFoundHttpException();
        }
    }

    private static function refuse(string $reason): Response
    {
        return new RedirectResponse('/login?'.http_build_query(['local' => '', 'refus' => $reason]));
    }

    /** Seulement une page de GRR. */
    private static function safePath(string $url): string
    {
        return 1 === preg_match('#^/(?![/\\\\])[^\\\\\r\n]*$#', $url) ? $url : '/';
    }
}
