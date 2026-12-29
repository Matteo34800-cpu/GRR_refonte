<?php

declare(strict_types=1);

namespace App\Account;

use App\Access\AccessLevel;
use App\Access\UserAccess;
use App\Mail\MailQueue;
use App\Mail\MailTemplates;
use App\Settings\Settings;
use App\User\UserRepository;
use App\User\UserStatus;
use Doctrine\ORM\EntityManagerInterface;

/** Demandes de création de compte. Un compte n'est créé qu'une fois la demande acceptée par un gestionnaire. */
final readonly class AccountRequests
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserRepository $users,
        private MailTemplates $templates,
        private MailQueue $mails,
        private Settings $settings,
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
        $message = $this->templates->fill('demandecompte', $locale, [
            'formnom' => $request->lastName(),
            'formprenom' => $request->firstName(),
            'formemail' => $request->email(),
            'formtelephone' => $request->phone(),
            'formcommentaire' => $request->comment(),
        ]);
        if (null === $message) {
            return;
        }
        $this->mails->add($message, [$request->email()]);
        $managers = $this->users->emailsOf(UserStatus::UserManager) ?: $this->users->emailsOf(UserStatus::Administrator);
        if ([] !== $managers) {
            $this->mails->add($message, $managers, $request->email());
        }
    }

    public function countPending(UserAccess $access): int
    {
        $isManager = $access->managesUsers || AccessLevel::Administrator === $access->highestLevel();

        return $isManager && $this->areOpen()
            ? $this->entityManager->getRepository(AccountRequest::class)->count(['status' => AccountRequest::PENDING])
            : 0;
    }
}
