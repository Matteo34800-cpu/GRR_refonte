<?php

declare(strict_types=1);

namespace App\Account;

use App\Access\AccessLevel;
use App\Access\UserAccess;
use App\Localization\Locales;
use App\Mail\MailQueue;
use App\Mail\MailTemplates;
use App\Settings\Settings;
use App\User\User;
use App\User\UserDetails;
use App\User\UserRepository;
use App\User\UserStatus;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;

/** Demandes de création de compte. Un compte n'est créé qu'une fois la demande acceptée par un gestionnaire. */
final readonly class AccountRequests
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserRepository $users,
        private MailTemplates $templates,
        private MailQueue $mails,
        private Settings $settings,
        private Accounts $accounts,
        private Locales $locales,
        private ClockInterface $clock,
    ) {
    }

    public function areOpen(): bool
    {
        return $this->settings->bool('fct_crea_cpt');
    }

    public function needsCaptcha(): bool
    {
        return $this->settings->bool('fct_crea_cpt_captcha');
    }

    /** Confirme au demandeur, et prévient les gestionnaires d'utilisateurs ou, à défaut, les administrateurs. */
    public function submit(AccountRequest $request, string $locale): void
    {
        $this->entityManager->persist($request);
        $this->entityManager->flush();
        $message = $this->templates->fill('demandecompte', $locale, self::values($request));
        if (null === $message) {
            return;
        }
        $this->mails->add($message, [$request->email()]);
        $managers = $this->users->emailsOf(UserStatus::UserManager) ?: $this->users->emailsOf(UserStatus::Administrator);
        if ([] !== $managers) {
            $this->mails->add($message, $managers, $request->email());
        }
    }

    /** @return list<AccountRequest> */
    public function pending(): array
    {
        return $this->entityManager->getRepository(AccountRequest::class)->findBy(['status' => AccountRequest::PENDING], ['lastName' => 'ASC', 'firstName' => 'ASC']);
    }

    /** Crée le compte, avec le mot de passe choisi lors de la demande. */
    public function accept(AccountRequest $request, string $login, UserStatus $status, User $manager): void
    {
        $details = new UserDetails(
            lastName: $request->lastName(),
            firstName: $request->firstName(),
            email: $request->email(),
            mobilePhone: $request->phone(),
            status: $status,
        );
        $user = $this->accounts->create($login, $details, [], $request->passwordHash(), $manager);
        $this->close($request, true, $manager, 'demandecompte2', ['identifiant' => $user->getUserIdentifier()]);
    }

    public function refuse(AccountRequest $request, User $manager): void
    {
        $this->close($request, false, $manager, 'demandecompte3');
    }

    /** Identifiant proposé, selon la forme choisie dans les réglages. */
    public function suggestedLogin(AccountRequest $request): string
    {
        [$lastName, $firstName] = [$request->lastName(), $request->firstName()];
        $login = match ($this->settings->int('fct_crea_cpt_login')) {
            1 => $lastName,
            3 => $lastName.$firstName,
            4 => $firstName,
            5, 6 => mb_substr($firstName, 0, 1).'.'.$lastName,
            7 => mb_substr($firstName, 0, 2).'.'.$lastName,
            8 => $firstName.'.'.$lastName,
            9 => $firstName.$lastName,
            10 => $request->email(),
            default => $lastName.'.'.$firstName,
        };

        return Accounts::toLogin($login);
    }

    /** @param array<string, string> $values */
    private function close(AccountRequest $request, bool $isAccepted, User $manager, string $template, array $values = []): void
    {
        $request->decide($isAccepted, $manager->getUserIdentifier(), $this->clock->now());
        $this->entityManager->flush();
        $message = $this->templates->fill($template, $this->locales->default(), [...self::values($request), ...$values]);
        if (null !== $message) {
            $this->mails->add($message, [$request->email()]);
        }
    }

    /** @return array<string, string> */
    private static function values(AccountRequest $request): array
    {
        return [
            'formnom' => $request->lastName(),
            'formprenom' => $request->firstName(),
            'formemail' => $request->email(),
            'formtelephone' => $request->phone(),
            'formcommentaire' => $request->comment(),
        ];
    }

    public function countPending(UserAccess $access): int
    {
        $isManager = $access->managesUsers || AccessLevel::Administrator === $access->highestLevel();

        return $isManager && $this->areOpen()
            ? $this->entityManager->getRepository(AccountRequest::class)->count(['status' => AccountRequest::PENDING])
            : 0;
    }
}
