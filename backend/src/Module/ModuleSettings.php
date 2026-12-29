<?php

declare(strict_types=1);

namespace App\Module;

use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use App\Shared\Security\SecretCipher;
use Symfony\Component\HttpFoundation\InputBag;

/** Réglages des modules, rangés avec ceux de GRR sous « module_<module>_<réglage> ». */
final readonly class ModuleSettings
{
    public function __construct(private Settings $settings, private SecretCipher $cipher)
    {
    }

    public function get(HasSettings $module, string $name): string
    {
        $field = $module->settings()[$name] ?? throw new \LogicException("Le module {$module->id()} n'a pas de réglage « $name ».");
        $value = $this->settings->string(self::key($module, $name), $field->default);

        return $field->isSecret() ? $this->cipher->decrypt($value) : $value;
    }

    /** @return list<array<string, mixed>> description et valeur de chaque réglage, sauf celle des secrets */
    public function describe(HasSettings $module): array
    {
        $fields = [];
        foreach ($module->settings() as $name => $field) {
            $value = $this->get($module, $name);
            $fields[] = [
                'name' => $name,
                'kind' => $field->kind,
                'label' => $field->label,
                'help' => $field->help,
                'value' => $field->isSecret() ? null : $value,
                'hasStored' => $field->isSecret() && '' !== $value,
            ];
        }

        return $fields;
    }

    /**
     * Un réglage absent ou nul ne change pas.
     *
     * @param InputBag<string|int|float|bool|null> $values
     */
    public function save(HasSettings $module, InputBag $values): void
    {
        $changes = [];
        foreach ($module->settings() as $name => $field) {
            if (null === $values->get($name)) {
                continue;
            }
            $value = trim($values->getString($name));
            if ('toggle' === $field->kind && !\in_array($value, ['0', '1'], true)) {
                throw new ApiProblem(400, 'invalid_parameters');
            }
            $changes[self::key($module, $name)] = $field->isSecret() ? $this->cipher->encrypt($value) : $value;
        }
        $this->settings->writeAll($changes);
    }

    private static function key(Module $module, string $name): string
    {
        return "module_{$module->id()}_$name";
    }
}
