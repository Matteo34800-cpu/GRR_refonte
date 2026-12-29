<?php

declare(strict_types=1);

namespace App\Administration\Settings;

use App\Administration\AdminPage;
use App\Settings\CustomStyles;
use App\Settings\Settings;
use App\Shared\Api\Payload;
use App\User\User;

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

    public function save(Payload $payload, User $user): array
    {
        $notices = parent::save($payload, $user);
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
