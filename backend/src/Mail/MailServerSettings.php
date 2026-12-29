<?php

declare(strict_types=1);

namespace App\Mail;

use App\Administration\AdminPage;
use App\Administration\Settings\Field;
use App\Administration\Settings\SettingsForm;
use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use App\Shared\Security\SecretCipher;
use App\User\User;

/** Comment les mails partent, et combien de temps leur journal est gardé. */
final readonly class MailServerSettings extends SettingsForm
{
    private const PASSWORD = 'grr_mail_Password';
    private const LOG_DAYS = 'log_mail_jours';

    /** @param string $imposedSender adresse que l'administrateur ne peut pas changer, vide sinon */
    public function __construct(Settings $settings, private SecretCipher $cipher, private MailLog $log, private string $imposedSender, private bool $isServerFunctionDisabled)
    {
        parent::__construct($settings);
    }

    public function page(): AdminPage
    {
        return AdminPage::MailServer;
    }

    protected function fields(): array
    {
        return [
            'automatic_mail' => Field::toggle(),
            'grr_mail_method' => Field::choice(['bloque', 'mail', 'smtp']),
            'mail_serveur_from' => Field::text(),
            'grr_mail_smtp' => Field::text(),
            'grr_mail_Username' => Field::text(),
            self::PASSWORD => Field::secret($this->cipher->encrypt(...)),
            'grr_mail_from' => Field::text(),
            'grr_mail_fromname' => Field::text(),
            'smtp_secure' => Field::text('', strtolower(...)),
            'smtp_port' => Field::number(min: 0, max: 65535, default: 25),
            'smtp_verify_peer' => Field::toggle(true),
            'smtp_verify_peer_name' => Field::toggle(true),
            'smtp_verify_depth' => Field::number(min: 0, default: 3),
            'smtp_allow_self_signed' => Field::toggle(),
            'grr_mail_Bcc' => Field::toggle(),
            'log_mail' => Field::toggle(true),
            self::LOG_DAYS => Field::number(min: 0),
        ];
    }

    public function values(): array
    {
        $values = parent::values();
        // La limite a pu être abaissée depuis l'enregistrement
        $values[self::LOG_DAYS] = min($values[self::LOG_DAYS], $this->log->maxDays() ?? \PHP_INT_MAX);

        return $values;
    }

    public function context(): array
    {
        return [
            'hasPassword' => '' !== $this->settings->string(self::PASSWORD),
            'imposedSender' => $this->imposedSender,
            'isServerFunctionDisabled' => $this->isServerFunctionDisabled,
            'maxLogDays' => $this->log->maxDays(),
        ];
    }

    protected function check(array &$changes, User $user): array
    {
        $maxDays = $this->log->maxDays();
        if (null !== $maxDays && (int) ($changes[self::LOG_DAYS] ?? 0) > $maxDays) {
            throw new ApiProblem(422, 'log_mail_jours_max', ['%max%' => $maxDays]);
        }
        if ($this->isServerFunctionDisabled && 'mail' === ($changes['grr_mail_method'] ?? '')) {
            throw new ApiProblem(422, 'methode_mail_desactive');
        }
        // Sans utilisateur, le mot de passe ne sert plus
        if ('' === ($changes['grr_mail_Username'] ?? null)) {
            $changes[self::PASSWORD] = '';
        }

        return [];
    }
}
