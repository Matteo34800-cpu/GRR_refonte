<?php

declare(strict_types=1);

namespace App\Mail;

use App\Settings\Settings;
use App\Shared\Database\Tables;
use Doctrine\DBAL\Connection;

/** Désinscription des notifications sans connexion, par un lien qui contient l'adresse signée du destinataire. */
final readonly class Unsubscription
{
    private const KEY_SETTING = 'mail_desinscription_cle';

    public function __construct(private Connection $connection, private Tables $tables, private Settings $settings)
    {
    }

    /** Les autres mails, comme un mot de passe oublié, partent toujours. */
    public static function appliesTo(string $template): bool
    {
        return 1 === preg_match('/^(resa_|hebdo)/', $template);
    }

    /** @return string|null null si l'adresse n'est celle d'aucun compte */
    public function url(string $email): ?string
    {
        if ('' === $this->settings->siteUrl() || 0 === $this->countAccounts($email)) {
            return null;
        }
        $token = rtrim(strtr(base64_encode($email), '+/', '-_'), '=').'.'.$this->sign($email);

        return $this->settings->siteUrl("desinscription?token=$token");
    }

    /** Adresse contenue dans le lien, ou null s'il n'est pas valable. */
    public function emailOf(string $token): ?string
    {
        $parts = explode('.', $token);
        $email = base64_decode(strtr($parts[0], '-_', '+/'), true);
        if (2 !== \count($parts) || !$email || !hash_equals($this->sign($email), $parts[1]) || 0 === $this->countAccounts($email)) {
            return null;
        }

        return $email;
    }

    public function unsubscribe(string $email): void
    {
        $this->connection->update($this->tables->name('utilisateurs'), ['desactive_mail' => 1], ['email' => $email]);
    }

    public function isUnsubscribed(string $email): bool
    {
        $accounts = $this->countAccounts($email);

        return $accounts > 0 && $accounts === $this->countAccounts($email, 'AND desactive_mail = 1');
    }

    private function countAccounts(string $email, string $condition = ''): int
    {
        return (int) $this->connection->fetchOne(\sprintf('SELECT COUNT(*) FROM %s WHERE email = ? %s', $this->tables->name('utilisateurs'), $condition), [$email]);
    }

    private function sign(string $email): string
    {
        return hash_hmac('sha256', "grr-mail-unsubscribe|$email", $this->key());
    }

    /** La clé est créée au premier envoi. */
    private function key(): string
    {
        if ('' === $this->settings->string(self::KEY_SETTING)) {
            $this->settings->writeOnce(self::KEY_SETTING, bin2hex(random_bytes(32)));
        }

        return $this->settings->string(self::KEY_SETTING);
    }
}
