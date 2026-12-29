<?php

declare(strict_types=1);

namespace App\ExternalLogin;

use App\Account\Accounts;
use App\Localization\Locales;
use App\User\Preferences;
use App\User\User;
use App\User\UserDetails;
use App\User\UserRepository;
use App\User\UserStatus;
use Doctrine\ORM\EntityManagerInterface;

/** Compte GRR d'une personne reconnue ailleurs : créé à sa première connexion, puis tenu à jour. */
final readonly class ExternalAccounts
{
    private const LOGIN = '/^[A-Z0-9_@. -]{1,190}$/D';
    private const EMAIL_LENGTH = 100;

    public function __construct(private UserRepository $users, private Accounts $accounts, private EntityManagerInterface $entityManager)
    {
    }

    /** @throws LoginRefused si l'identifiant est déjà celui d'un compte propre à GRR */
    public function open(ExternalPerson $person, UserStatus $statusIfNew): User
    {
        // Un annuaire ignore les espaces en trop : « marie » et «  marie » sont le même compte
        $login = strtoupper(trim((string) preg_replace('/\s+/', ' ', $person->login)));
        if (1 !== preg_match(self::LOGIN, $login)) {
            throw new LoginRefused('importation_impossible');
        }
        $user = $this->users->find($login);
        if (null === $user) {
            return $this->accounts->import($login, $this->describe($person, $statusIfNew));
        }
        if ($user->isLocal()) {
            throw new LoginRefused('importation_impossible');
        }
        $this->refresh($user, $person);

        return $user;
    }

    /** Une information que le service ne donne pas reste celle du compte. */
    private function refresh(User $user, ExternalPerson $person): void
    {
        $user->rename($person->lastName ?: $user->lastName(), $person->firstName ?: $user->firstName());
        $user->changeEmail(self::email($person) ?: $user->email());
        $this->entityManager->flush();
    }

    private function describe(ExternalPerson $person, UserStatus $status): UserDetails
    {
        return new UserDetails(
            lastName: $person->lastName ?: $person->login,
            firstName: $person->firstName,
            email: self::email($person),
            status: $status,
            isLocal: false,
            preferences: new Preferences(locale: Locales::match($person->locale) ?? ''),
        );
    }

    private static function email(ExternalPerson $person): string
    {
        return \strlen($person->email) <= self::EMAIL_LENGTH && false !== filter_var($person->email, \FILTER_VALIDATE_EMAIL) ? $person->email : '';
    }
}
