<?php

declare(strict_types=1);

namespace App\Administration;

use App\Settings\Settings;
use App\Shared\Security\SecretCipher;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/** Réglages à corriger, signalés sur le tableau de bord. */
final readonly class Warnings
{
    private const MONTH = 2592000;

    public function __construct(private Settings $settings, private SecretCipher $cipher, private ClockInterface $clock, private RequestStack $requests)
    {
    }

    /**
     * @return list<array{severity: string, message: string, action: string|null, page: string|null}>
     *                                                                                                « message » et « action » sont des clés de traduction, « page » une page de l'administration ou une adresse
     */
    public function all(): array
    {
        $now = $this->clock->now()->getTimestamp();
        $warnings = [];
        if (1 === preg_match('/a|b|RC/i', GrrWebsite::INSTALLED_VERSION)) {
            $warnings[] = self::warning('danger', 'admin_alerte_version_dev', 'admin_alerte_version_dev_lien', 'https://github.com/JeromeDevome/GRR/releases');
        }
        if (!$this->isBookable($now)) {
            $warnings[] = self::warning('danger', 'admin_alerte_dates_fermees', 'admin_alerte_dates_lien', AdminPage::BookingSettings->value);
        } elseif (!$this->isBookable($now + self::MONTH)) {
            $warnings[] = self::warning('warning', 'admin_alerte_dates_bientot', 'admin_alerte_dates_lien', AdminPage::BookingSettings->value);
        }
        if ($this->settings->int('backup_date') < $now - self::MONTH) {
            $warnings[] = self::warning('warning', 'admin_alerte_sauvegarde', 'admin_alerte_sauvegarde_lien', AdminPage::DatabaseCleaning->value);
        }
        if (true !== $this->requests->getMainRequest()?->isSecure()) {
            $warnings[] = self::warning('warning', 'admin_alerte_https', 'admin_alerte_https_lien', AdminPage::GeneralSettings->value);
        }
        if (!$this->cipher->isReady()) {
            $warnings[] = self::warning('warning', 'admin_alerte_cle_secrete_courte');
        }
        $mailPassword = $this->settings->string('grr_mail_Password');
        if ('' !== $mailPassword && '' === $this->cipher->decrypt($mailPassword)) {
            $warnings[] = self::warning('danger', 'admin_alerte_smtp_pwd_illisible', 'admin_alerte_smtp_pwd_illisible_lien', AdminPage::MailServer->value);
        }
        if ($this->settings->bool('ActiveModeDemo')) {
            $warnings[] = self::warning('info', 'admin_alerte_demo');
        }

        return $warnings;
    }

    private function isBookable(int $time): bool
    {
        return $time >= $this->settings->int('begin_bookings') && $time <= $this->settings->int('end_bookings');
    }

    /** @return array{severity: string, message: string, action: string|null, page: string|null} */
    private static function warning(string $severity, string $message, ?string $action = null, ?string $page = null): array
    {
        return ['severity' => $severity, 'message' => $message, 'action' => $action, 'page' => $page];
    }
}
