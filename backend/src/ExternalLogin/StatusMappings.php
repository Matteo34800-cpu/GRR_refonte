<?php

declare(strict_types=1);

namespace App\ExternalLogin;

use App\Shared\Api\ApiProblem;
use App\Shared\Database\Tables;
use App\User\UserStatus;
use Doctrine\DBAL\Connection;

/** Statut GRR donné, à la première connexion, selon la fonction que transmet le serveur CAS. */
final readonly class StatusMappings
{
    private const CODE_LENGTH = 30;
    private const LABEL_LENGTH = 200;

    private string $table;

    public function __construct(private Connection $connection, Tables $tables)
    {
        $this->table = $tables->name('correspondance_statut');
    }

    /** @return list<array{id: int, code: string, label: string, status: string}> */
    public function all(): array
    {
        return array_map(
            static fn (array $row): array => ['id' => (int) $row['id'], 'code' => $row['code_fonction'], 'label' => $row['libelle_fonction'], 'status' => $row['statut_grr']],
            $this->connection->fetchAllAssociative("SELECT id, code_fonction, libelle_fonction, statut_grr FROM {$this->table} ORDER BY code_fonction"),
        );
    }

    /** Une fonction encore inconnue est ajoutée à la liste, pour que l'administrateur lui choisisse un statut. */
    public function statusOf(string $code, string $label, UserStatus $default): UserStatus
    {
        $code = mb_substr($code, 0, self::CODE_LENGTH);
        $status = $this->connection->fetchOne("SELECT statut_grr FROM {$this->table} WHERE code_fonction = ?", [$code]);
        if (\is_string($status)) {
            return UserStatus::tryFrom($status) ?? $default;
        }
        $this->insert($code, mb_substr($label, 0, self::LABEL_LENGTH), $default);

        return $default;
    }

    public function add(string $code, string $label, UserStatus $status): void
    {
        $code = mb_strtoupper($code);
        if ('' === $code || '' === $label) {
            throw new ApiProblem(422, 'champs_non_remplis');
        }
        if (mb_strlen($code) > self::CODE_LENGTH || mb_strlen($label) > self::LABEL_LENGTH) {
            throw new ApiProblem(422, 'admin_corresp_statut_trop_long');
        }
        if (false !== $this->connection->fetchOne("SELECT 1 FROM {$this->table} WHERE code_fonction = ?", [$code])) {
            throw new ApiProblem(409, 'admin_corresp_statut_existe');
        }
        $this->insert($code, mb_strtoupper(mb_substr($label, 0, 1)).mb_substr($label, 1), $status);
    }

    /** @throws ApiProblem si la correspondance n'existe plus */
    public function current(int $id): ?UserStatus
    {
        $status = $this->connection->fetchOne("SELECT statut_grr FROM {$this->table} WHERE id = ?", [$id]);

        return \is_string($status) ? UserStatus::tryFrom($status) : throw new ApiProblem(404, 'message_records_error');
    }

    public function change(int $id, UserStatus $status): void
    {
        $this->connection->update($this->table, ['statut_grr' => $status->value], ['id' => $id]);
    }

    public function remove(int $id): void
    {
        $this->connection->delete($this->table, ['id' => $id]);
    }

    private function insert(string $code, string $label, UserStatus $status): void
    {
        $this->connection->insert($this->table, ['code_fonction' => $code, 'libelle_fonction' => $label, 'statut_grr' => $status->value]);
    }
}
