<?php

declare(strict_types=1);

namespace App\Module;

use App\Shared\Database\Tables;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Contracts\Service\ResetInterface;

/** Modules présents sur le serveur, et ceux que l'administrateur a activés. */
final class Modules implements ResetInterface
{
    /** @var array<string, bool>|null modules installés, et s'ils sont actifs */
    private ?array $installed = null;

    /** @param iterable<Module> $modules */
    public function __construct(#[AutowireIterator(Module::class)] private readonly iterable $modules, private readonly Connection $connection, private readonly Tables $tables)
    {
    }

    /** @return array<string, Module> par identifiant */
    public function all(): array
    {
        $modules = [];
        foreach ($this->modules as $module) {
            $modules[$module->id()] = $module;
        }
        ksort($modules);

        return $modules;
    }

    /**
     * @template T of Module
     *
     * @param class-string<T> $ability ce que les modules doivent savoir faire
     *
     * @return list<T>
     */
    public function active(string $ability): array
    {
        return array_values(array_filter($this->all(), fn (Module $module): bool => $module instanceof $ability && $this->isActive($module)));
    }

    public function isActive(Module $module): bool
    {
        return $this->installed()[$module->id()] ?? false;
    }

    public function isInstalled(Module $module): bool
    {
        return isset($this->installed()[$module->id()]);
    }

    /** Installe le module s'il ne l'est pas encore. */
    public function activate(Module $module, bool $isActive): void
    {
        $this->connection->executeStatement(
            "INSERT INTO {$this->tables->name('modulesext')} (nom, actif, version) VALUES (?, ?, 0) ON DUPLICATE KEY UPDATE actif = VALUES(actif)",
            [$module->id(), (int) $isActive],
        );
        $this->reset();
    }

    public function reset(): void
    {
        $this->installed = null;
    }

    /** @return array<string, bool> */
    private function installed(): array
    {
        if (null === $this->installed) {
            $this->installed = [];
            foreach ($this->connection->fetchAllKeyValue("SELECT nom, actif FROM {$this->tables->name('modulesext')}") as $id => $isActive) {
                $this->installed[(string) $id] = (bool) $isActive;
            }
        }

        return $this->installed;
    }
}
