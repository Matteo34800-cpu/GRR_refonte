<?php

declare(strict_types=1);

namespace App\Administration\Settings;

use App\Administration\AdminPage;
use App\Settings\CustomStyles;
use App\Settings\Settings;
use App\User\User;
use Symfony\Component\HttpFoundation\InputBag;

/** Couleurs du thème « perso ». */
final readonly class ColorSettings extends SettingsForm
{
    public function __construct(Settings $settings, private CustomStyles $styles)
    {
        parent::__construct($settings);
    }

    public function page(): AdminPage
    {
        return AdminPage::Colors;
    }

    public function context(): array
    {
        return ['css' => $this->styles->css()];
    }

    /** @param InputBag<string|int|float|bool|null> $values */
    public function save(InputBag $values, User $user): array
    {
        $notices = parent::save($values, $user);
        $this->styles->touch();

        return $notices;
    }

    protected function fields(): array
    {
        $fields = [];
        foreach (CustomStyles::COLORS as $name => $default) {
            $fields[CustomStyles::setting($name)] = Field::color($default);
        }

        return $fields;
    }
}
