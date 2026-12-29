<?php

declare(strict_types=1);

namespace App\Application;

use App\Administration\AdminPage;
use App\Administration\Settings\Field;
use App\Administration\Settings\SettingsForm;
use App\PublicApi\AccessTokens;
use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use App\Task\ScheduledPassword;
use App\Task\ScheduledTaskSettings;
use App\User\User;

/** Ce que d'autres programmes peuvent demander à GRR : l'API et les tâches planifiées. */
final readonly class ApplicationSettings extends SettingsForm
{
    private const API_PATH = 'api/v1/';

    public function __construct(Settings $settings, private AccessTokens $tokens)
    {
        parent::__construct($settings);
    }

    public function page(): AdminPage
    {
        return AdminPage::InternalApplications;
    }

    protected function fields(): array
    {
        return [
            'api_actif' => Field::toggle(),
            'api_token_duree' => Field::number(min: 1, max: 365, default: 30, error: 'api_admin_duree_erreur'),
            ScheduledTaskSettings::IS_SCHEDULED => Field::toggle(),
            ScheduledTaskSettings::TASKS_PASSWORD => Field::secret(ScheduledPassword::hash(...)),
            ScheduledTaskSettings::BACKUP_PASSWORD => Field::secret(ScheduledPassword::hash(...)),
        ];
    }

    public function context(): array
    {
        return [
            'apiUrl' => $this->settings->siteUrl(self::API_PATH),
            'activeTokens' => $this->tokens->countActive(),
            'hasTasksPassword' => '' !== $this->settings->string(ScheduledTaskSettings::TASKS_PASSWORD),
            'hasBackupPassword' => '' !== $this->settings->string(ScheduledTaskSettings::BACKUP_PASSWORD),
        ];
    }

    protected function check(array &$changes, User $user): array
    {
        $isScheduled = $changes[ScheduledTaskSettings::IS_SCHEDULED] ?? null;
        if ('0' === $isScheduled) {
            $changes[ScheduledTaskSettings::TASKS_PASSWORD] = '';
        } elseif ('1' === $isScheduled && '' === ($changes[ScheduledTaskSettings::TASKS_PASSWORD] ?? $this->settings->string(ScheduledTaskSettings::TASKS_PASSWORD))) {
            throw new ApiProblem(422, 'verif_reservation_auto_mdp_requis');
        }

        return [];
    }
}
