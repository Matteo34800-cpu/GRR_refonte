<?php

declare(strict_types=1);

namespace App\Account;

use App\Authentication\LoginAttempts;
use App\Mail\HtmlValue;
use App\Mail\MailQueue;
use App\Mail\MailTemplates;
use App\Settings\Settings;
use App\User\User;
use App\User\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Mot de passe oublié. Le lien envoyé par mail contient l'identifiant, une date limite et une signature qui dépend du mot de passe
 * actuel : rien n'est enregistré, et le lien ne sert qu'une fois.
 */
final readonly class PasswordReset
{
    private const DEFAULT_MINUTES = 60;
    private const MIN_MINUTES = 5;
    private const MAX_MINUTES = 1440;

    public function __construct(
        #[Autowire('%kernel.secret%')] private string $secret,
        private Settings $settings,
        private UserRepository $users,
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $hasher,
        private LoginAttempts $attempts,
        private MailTemplates $templates,
        private MailQueue $mails,
        private ClockInterface $clock,
    ) {
    }

    /** Sans mail ni adresse du site, le lien ne pourrait pas être envoyé. */
    public function isEnabled(): bool
    {
        return $this->settings->bool('fct_reinit_mdp') && $this->settings->mailEnabled() && '' !== $this->settings->siteUrl();
    }

    public function needsCaptcha(): bool
    {
        return $this->settings->bool('fct_reinit_mdp_captcha');
    }

    /** Une adresse ne désigne un compte que si l'administrateur les impose uniques. */
    public function findsByEmail(): bool
    {
        return $this->settings->bool('mail_user_unique');
    }

    public function validityMinutes(): int
    {
        $minutes = $this->settings->int('fct_reinit_mdp_duree');

        return $minutes <= 0 ? self::DEFAULT_MINUTES : max(self::MIN_MINUTES, min(self::MAX_MINUTES, $minutes));
    }

    /** Ne dit pas si le compte existe : la page ne doit pas permettre de deviner les identifiants. */
    public function sendLink(string $loginOrEmail, string $locale): void
    {
        $user = $this->find(trim($loginOrEmail));
        if (null === $user) {
            return;
        }
        $link = htmlspecialchars($this->settings->siteUrl('reinitmdp?token='.$this->tokenFor($user)));
        $message = $this->templates->fill('reinitmdp', $locale, [
            'identifiant' => $user->getUserIdentifier(),
            'nom' => $user->lastName(),
            'prenom' => $user->firstName(),
            'lienreinit' => new HtmlValue("<a href=\"$link\">$link</a>"),
            'dureevalidite' => (string) $this->validityMinutes(),
        ]);
        if (null !== $message) {
            $this->mails->add($message, [$user->email()]);
        }
    }

    /** @return User|null null si le lien n'est pas valable, a expiré ou a déjà servi */
    public function userOf(#[\SensitiveParameter] string $token): ?User
    {
        $parts = explode('.', $token);
        if (3 !== \count($parts) || !ctype_digit($parts[1]) || (int) $parts[1] < $this->clock->now()->getTimestamp()) {
            return null;
        }
        $login = base64_decode(strtr($parts[0], '-_', '+/'), true);
        $user = $login ? $this->users->findOneBy(['login' => $login]) : null;

        return null !== $user && $this->canReset($user) && hash_equals($this->sign($user, (int) $parts[1]), $parts[2]) ? $user : null;
    }

    public function changePassword(User $user, #[\SensitiveParameter] string $password): void
    {
        $user->changePassword($this->hasher->hashPassword($user, $password));
        $this->entityManager->flush();
        $this->attempts->forget($user->getUserIdentifier());
    }

    private function find(string $loginOrEmail): ?User
    {
        $user = $this->users->findOneBy(['login' => $loginOrEmail]);
        if (null === $user && $this->findsByEmail() && str_contains($loginOrEmail, '@')) {
            $matches = $this->users->findBy(['email' => $loginOrEmail], limit: 2);
            $user = 1 === \count($matches) ? $matches[0] : null;
        }

        return null !== $user && '' !== $user->email() && $this->canReset($user) ? $user : null;
    }

    /** Le mot de passe des autres comptes n'est pas géré par GRR. */
    private function canReset(User $user): bool
    {
        return $user->isActive() && $user->isLocal();
    }

    private function tokenFor(User $user): string
    {
        $expires = $this->clock->now()->getTimestamp() + $this->validityMinutes() * 60;

        return rtrim(strtr(base64_encode($user->getUserIdentifier()), '+/', '-_'), '=').".$expires.".$this->sign($user, $expires);
    }

    private function sign(User $user, int $expires): string
    {
        return hash_hmac('sha256', "{$user->getUserIdentifier()}\n$expires\n{$user->getPassword()}", hash('sha256', "grr-password-reset|$this->secret", true));
    }
}
