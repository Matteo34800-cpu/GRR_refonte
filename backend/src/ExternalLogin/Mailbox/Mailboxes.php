<?php

declare(strict_types=1);

namespace App\ExternalLogin\Mailbox;

use App\ExternalLogin\ExternalPerson;
use App\ExternalLogin\LoginRefused;
use App\ExternalLogin\PasswordSource;
use App\Settings\Settings;
use App\User\UserStatus;
use Psr\Log\LoggerInterface;

/** Boîtes aux lettres : le mot de passe de GRR est celui du courrier. */
final readonly class Mailboxes implements PasswordSource
{
    public function __construct(private Settings $settings, private MailboxServer $server, private LoggerInterface $logger)
    {
    }

    public function isActive(): bool
    {
        return !\in_array($this->settings->string('imap_statut'), ['', 'no_imap'], true) && null !== $this->access();
    }

    public function defaultStatus(): UserStatus
    {
        return UserStatus::tryFrom($this->settings->string('imap_statut')) ?? UserStatus::Visitor;
    }

    /** L'identifiant peut être une adresse : le compte GRR porte ce qui précède « @ ». */
    public function recognize(string $login, #[\SensitiveParameter] string $password): ?ExternalPerson
    {
        try {
            $isAccepted = $this->server->accepts($this->access() ?? throw new MailboxFailure('Non configuré'), $login, $password);
        } catch (MailboxFailure $failure) {
            $this->logger->error('Serveur de courrier indisponible.', ['cause' => $failure->getMessage()]);
            throw new LoginRefused('echec_authentification_imap');
        }

        return $isAccepted ? new ExternalPerson(explode('@', $login)[0], email: $login) : null;
    }

    public function access(): ?MailboxAccess
    {
        $address = $this->settings->text('imap_adresse');
        $port = $this->settings->int('imap_port');

        return '' === $address || 0 === $port ? null : new MailboxAccess(
            $address,
            $port,
            '/pop3' === $this->settings->string('imap_type'),
            '/ssl' === $this->settings->string('imap_ssl'),
            ['/tls' => true, '/notls' => false][$this->settings->string('imap_tls')] ?? null,
            '/novalidate-cert' !== $this->settings->string('imap_cert'),
        );
    }
}
