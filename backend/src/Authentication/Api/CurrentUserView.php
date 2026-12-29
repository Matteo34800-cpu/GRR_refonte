<?php

declare(strict_types=1);

namespace App\Authentication\Api;

use App\Access\AccessLevel;
use App\Access\UserAccessLoader;
use App\Account\AccountRequests;
use App\Account\AccountRights;
use App\Authentication\SessionLog;
use App\Authentication\TwoFactor\TwoFactor;
use App\Authentication\TwoFactor\TwoFactorMode;
use App\Booking\Moderation;
use App\BookingRequest\BookingRequests;
use App\BookingRequest\RequestForm;
use App\Content\ContentPages;
use App\Content\LinkPlace;
use App\ExternalLogin\SingleSignOn\SingleSignOn;
use App\Settings\Settings;
use App\User\User;
use Symfony\Component\HttpFoundation\RequestStack;

/** Ce que l'interface a besoin de savoir sur la personne qui l'utilise, connectée ou non. */
final readonly class CurrentUserView
{
    public function __construct(
        private UserAccessLoader $accessLoader,
        private Settings $settings,
        private SessionLog $sessions,
        private Moderation $moderation,
        private RequestForm $requestForm,
        private BookingRequests $requests,
        private ContentPages $pages,
        private AccountRequests $accountRequests,
        private AccountRights $accountRights,
        private TwoFactor $twoFactor,
        private RequestStack $requestStack,
    ) {
    }

    /** @return array<string, mixed> */
    public function of(?User $user): array
    {
        $access = $this->accessLoader->load($user);
        $level = $access->highestLevel();

        return [
            'user' => $user ? [
                'login' => $user->getUserIdentifier(),
                'firstName' => $user->firstName(),
                'lastName' => $user->lastName(),
                'mustChangePassword' => $user->mustChangePassword(),
                'mustCompleteName' => $this->accountRights->mustCompleteName($user),
                'theme' => $user->theme() ?: null,
                'locale' => $user->locale() ?: null,
            ] : null,
            'permissions' => [
                'administrate' => $access->canAdministrate(),
                'search' => $level->atLeast($this->settings->int('allow_search_level')),
                'twoFactor' => null !== $user && TwoFactorMode::Off !== $this->twoFactor->mode(),
                'myConnections' => null !== $user && $this->settings->bool('allow_my_connections'),
                'myBookings' => null !== $user && $this->settings->bool('allow_my_reservations'),
                'requestBooking' => $this->requestForm->isOfferedTo($user, $level),
            ],
            'signOut' => $this->signOut(),
            'headerLinks' => $this->pages->links(LinkPlace::Header, $level),
            'hasAnnouncement' => $this->hasAnnouncement($user),
            'pendingModerations' => \count($this->moderation->pending($access)),
            'pendingRequests' => \count($this->requests->pending($access)),
            'pendingAccountRequests' => $this->accountRequests->countPending($access),
            'connectedUsers' => AccessLevel::Administrator === $level ? $this->sessions->countOpenSessions() : null,
        ];
    }

    /** @return array{isOffered: bool, portalUrl: ?string} lien de déconnexion, qu'un lien vers le portail peut remplacer */
    private function signOut(): array
    {
        $request = $this->requestStack->getMainRequest();
        if (null === $request || !$request->hasPreviousSession() || !$request->getSession()->has(SingleSignOn::SESSION_KEY)) {
            return ['isOffered' => true, 'portalUrl' => null];
        }
        $url = $this->settings->text('Url_portail_sso');

        return ['isOffered' => !$this->settings->bool('cacher_lien_deconnecter'), 'portalUrl' => 1 === preg_match('#^https?://#i', $url) ? $url : null];
    }

    private function hasAnnouncement(?User $user): bool
    {
        return null !== $user && $user->hasUnreadAnnouncement() && '' !== ($this->pages->find(ContentPages::ANNOUNCEMENT)['html'] ?? '');
    }
}
