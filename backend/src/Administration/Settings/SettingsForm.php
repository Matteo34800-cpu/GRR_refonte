<?php

declare(strict_types=1);

namespace App\Administration\Settings;

use App\Administration\AdminPage;
use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use App\User\User;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\HttpFoundation\InputBag;

/** Page de réglages de l'administration. Pour en ajouter une : une classe comme celles de ce dossier, et sa page dans le site. */
#[AutoconfigureTag]
abstract readonly class SettingsForm
{
    public function __construct(protected Settings $settings)
    {
    }

    abstract public function page(): AdminPage;

    /** @return array<string, Field> réglages de la page, par nom */
    abstract protected function fields(): array;

    /** @return array<string, mixed> listes et indications qui accompagnent les champs */
    public function context(): array
    {
        return [];
    }

    /** @return array<string, mixed> */
    public function values(): array
    {
        $values = [];
        foreach ($this->fields() as $name => $field) {
            $values[$name] = $field->read($this->settings->has($name) ? $this->settings->string($name) : null);
        }

        return $values;
    }

    /**
     * Tout est enregistré, ou rien si une valeur est refusée. Un réglage absent de la demande, ou nul, ne change pas.
     *
     * @param InputBag<string|int|float|bool|null> $values
     *
     * @return list<array{level: string, text: string, params: array<string, string>}> remarques à montrer après l'enregistrement
     *
     * @throws ApiProblem
     */
    public function save(InputBag $values, User $user): array
    {
        $changes = [];
        foreach ($this->fields() as $name => $field) {
            if (null !== $values->get($name)) {
                $changes[$name] = $field->write($values->get($name));
            }
        }
        $notices = $this->check($changes, $user);
        $this->settings->writeAll($changes);

        return $notices;
    }

    /**
     * Ce qui dépend de plusieurs réglages, ou d'autre chose que d'eux.
     *
     * @param array<string, string> $changes
     *
     * @return list<array{level: string, text: string, params: array<string, string>}>
     *
     * @throws ApiProblem pour ne rien enregistrer
     */
    protected function check(array &$changes, User $user): array
    {
        return [];
    }
}
