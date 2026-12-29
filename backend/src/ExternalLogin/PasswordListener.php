<?php

declare(strict_types=1);

namespace App\ExternalLogin;

use App\Module\AcceptsPasswords;
use App\Module\Modules;
use App\User\User;
use App\User\UserRepository;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\PasswordUpgradeBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Credentials\PasswordCredentials;
use Symfony\Component\Security\Http\Event\CheckPassportEvent;

/** Fait vérifier ailleurs le mot de passe des comptes que GRR ne gère pas. */
#[AsEventListener(priority: self::BETWEEN_THROTTLING_AND_ACCOUNT)]
final readonly class PasswordListener
{
    /** Après le blocage des échecs répétés, et avant la lecture du compte, qui n'existe peut-être pas encore. */
    private const BETWEEN_THROTTLING_AND_ACCOUNT = 512;

    /** @param iterable<PasswordSource> $sources */
    public function __construct(
        #[AutowireIterator(PasswordSource::class)] private iterable $sources,
        private UserRepository $users,
        private ExternalAccounts $accounts,
        private Modules $modules,
        private LoggerInterface $logger,
    ) {
    }

    public function __invoke(CheckPassportEvent $event): void
    {
        $passport = $event->getPassport();
        $badge = $passport->getBadge(UserBadge::class);
        $credentials = $passport->getBadge(PasswordCredentials::class);
        if (!$badge instanceof UserBadge || !$credentials instanceof PasswordCredentials || $credentials->isResolved()) {
            return;
        }
        $login = $badge->getUserIdentifier();
        $password = $credentials->getPassword();
        if ('' === $password || true === $this->users->find(strtoupper($login))?->isLocal()) {
            return;
        }
        $user = $this->fromModules($login, $password) ?? $this->fromSources($login, $password);
        if (null !== $user) {
            $badge->setUserLoader(static fn (): User => $user);
            $credentials->markResolved();
            // Ce mot de passe ne doit pas être enregistré dans GRR
            $passport->addBadge(new PasswordUpgradeBadge(''));
        }
    }

    private function fromModules(string $login, #[\SensitiveParameter] string $password): ?User
    {
        foreach ($this->modules->active(AcceptsPasswords::class) as $module) {
            try {
                $account = $module->accountFor($login, $password);
            } catch (\Throwable $error) {
                $this->logger->error('Un module n’a pas pu vérifier un mot de passe.', ['module' => $module->id(), 'exception' => $error]);
                continue;
            }
            if (null !== $account) {
                return $this->users->find(strtoupper($account)) ?? throw new BadCredentialsException();
            }
        }

        return null;
    }

    /** Le premier service configuré décide seul. */
    private function fromSources(string $login, #[\SensitiveParameter] string $password): ?User
    {
        foreach ($this->sources as $source) {
            if ($source->isActive()) {
                $person = $source->recognize($login, $password) ?? throw new BadCredentialsException();

                return $this->accounts->open($person, $source->defaultStatus());
            }
        }

        return null;
    }
}
