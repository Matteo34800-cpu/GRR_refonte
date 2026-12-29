<?php

declare(strict_types=1);

namespace App\ExternalLogin\Settings;

use App\Administration\AdminPage;
use App\Administration\Settings\Field;
use App\Administration\Settings\SettingsForm;
use App\ExternalLogin\Mailbox\Mailboxes;
use App\Settings\Settings;

/** Serveur de courrier qui vérifie les mots de passe. */
final readonly class MailboxSettings extends SettingsForm
{
    public function __construct(Settings $settings, private Mailboxes $mailboxes)
    {
        parent::__construct($settings);
    }

    public function page(): AdminPage
    {
        return AdminPage::Imap;
    }

    public function context(): array
    {
        return ['canTest' => $this->mailboxes->isActive()];
    }

    protected function fields(): array
    {
        return [
            'imap_statut' => Field::choice(['no_imap', 'visiteur', 'utilisateur']),
            'imap_domaine' => Field::text(),
            'imap_adresse' => Field::text('', static fn (string $address): string => (string) preg_replace('/[^A-Za-z0-9.\-\[\]:]/', '', $address)),
            'imap_port' => Field::number(min: 1, max: 65535, default: 993),
            'imap_type' => Field::choice(['/imap', '/pop3']),
            'imap_ssl' => Field::choice(['', '/ssl']),
            'imap_cert' => Field::choice(['', '/novalidate-cert', '/validate-cert']),
            'imap_tls' => Field::choice(['', '/tls', '/notls']),
        ];
    }
}
