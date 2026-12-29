<?php

declare(strict_types=1);

namespace App\Administration\Settings;

use App\Administration\AdminPage;
use App\Shared\Api\ApiProblem;
use App\User\User;

/** Longueur et départ du cycle de jours. */
final readonly class CycleSettings extends SettingsForm
{
    public const LENGTH = 'nombre_jours_Jours_Cycles';
    public const FIRST_NUMBER = 'jour_debut_Jours_Cycles';
    private const MAX_LENGTH = 20;

    public function page(): AdminPage
    {
        return AdminPage::CycleDays;
    }

    protected function fields(): array
    {
        $number = Field::number(min: 1, max: self::MAX_LENGTH, default: 1, error: 'admin_calend_jour_cycle_debut_invalide');

        return [self::LENGTH => $number, self::FIRST_NUMBER => $number];
    }

    protected function check(array &$changes, User $user): array
    {
        $values = $changes + $this->values();
        if ((int) $values[self::FIRST_NUMBER] > (int) $values[self::LENGTH]) {
            throw new ApiProblem(422, 'admin_calend_jour_cycle_debut_invalide');
        }

        return [];
    }
}
