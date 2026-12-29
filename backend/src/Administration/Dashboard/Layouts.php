<?php

declare(strict_types=1);

namespace App\Administration\Dashboard;

use App\Settings\Settings;
use App\Shared\Database\Tables;
use App\User\User;
use Doctrine\DBAL\Connection;

/**
 * Disposition du tableau de bord : celle de la personne, sinon celle de l'établissement, sinon celle d'origine.
 * Enregistrée au format de l'ancienne version, [{"id": "atraiter", "w": 6}, …] ; un bloc absent est masqué.
 */
final readonly class Layouts
{
    private const DEFAULT_SETTING = 'admin_tdb_defaut';

    public function __construct(private Connection $connection, private Tables $tables, private Settings $settings)
    {
    }

    /** @return array<string, int> largeur par bloc, dans l'ordre d'affichage */
    public function of(User $user): array
    {
        $stored = $this->connection->fetchOne("SELECT admin_tdb FROM {$this->tables->name('utilisateurs')} WHERE login = ?", [$user->getUserIdentifier()]);

        return self::decode(\is_string($stored) ? $stored : '') ?? self::decode($this->settings->string(self::DEFAULT_SETTING)) ?? self::original();
    }

    /** @param array<string, int>|null $layout null : revient à celle de l'établissement */
    public function save(User $user, ?array $layout): void
    {
        $this->connection->update($this->tables->name('utilisateurs'), ['admin_tdb' => null === $layout ? null : self::encode($layout)], ['login' => $user->getUserIdentifier()]);
    }

    /** @param array<string, int> $layout */
    public function saveDefault(array $layout): void
    {
        $this->settings->write(self::DEFAULT_SETTING, self::encode($layout));
    }

    /** @return array<string, int> */
    private static function original(): array
    {
        $layout = [];
        foreach (Widget::cases() as $widget) {
            $layout[$widget->value] = $widget->defaultWidth();
        }

        return $layout;
    }

    /** @param array<string, int> $layout */
    private static function encode(array $layout): string
    {
        return json_encode(array_map(static fn (string $id, int $width): array => ['id' => $id, 'w' => $width], array_keys($layout), $layout), \JSON_THROW_ON_ERROR);
    }

    /** @return array<string, int>|null */
    private static function decode(string $stored): ?array
    {
        $items = json_decode($stored, true);
        if (!\is_array($items)) {
            return null;
        }
        $layout = [];
        foreach ($items as $item) {
            $widget = \is_array($item) && \is_string($item['id'] ?? null) ? Widget::tryFrom($item['id']) : null;
            if (null !== $widget) {
                $layout[$widget->value] ??= Widget::closestWidth((int) ($item['w'] ?? $widget->defaultWidth()));
            }
        }

        return $layout;
    }
}
