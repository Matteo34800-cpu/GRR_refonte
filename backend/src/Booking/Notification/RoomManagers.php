<?php

declare(strict_types=1);

namespace App\Booking\Notification;

use App\Resource\Room;
use App\Settings\Settings;
use App\Shared\Database\Tables;
use Doctrine\DBAL\Connection;

/** Trouve qui prévenir pour une ressource : ses gestionnaires, sinon ceux du domaine, puis du site, puis les administrateurs. */
final readonly class RoomManagers
{
    public function __construct(private Connection $connection, private Tables $tables, private Settings $settings)
    {
    }

    /** @return array{emails: list<string>, reason: ?string} « reason » dit à ces personnes pourquoi elles reçoivent le mail */
    public function toNotify(Room $room): array
    {
        $site = $this->settings->bool('module_multisite') ? $room->area()->site()?->id() : null;
        $candidates = [
            'mail_raison_1' => fn (): array => $this->linkedTo('j_user_room', 'id_room', $room->id()),
            'mail_raison_2' => fn (): array => $this->linkedTo('j_useradmin_area', 'id_area', $room->area()->id()),
            'mail_raison_3' => fn (): array => null === $site ? [] : $this->linkedTo('j_useradmin_site', 'id_site', $site),
            'mail_raison_4' => fn (): array => $this->emails("statut = 'administrateur'"),
        ];
        foreach ($candidates as $reason => $find) {
            $emails = $find();
            if ([] !== $emails) {
                return ['emails' => $emails, 'reason' => $reason];
            }
        }

        return ['emails' => [], 'reason' => null];
    }

    /** @return list<string> personnes choisies par l'administrateur pour suivre cette ressource */
    public function followersOf(Room $room): array
    {
        return $this->linkedTo('j_mailuser_room', 'mail_resa = 1 AND id_room', $room->id());
    }

    /** @return list<string> */
    private function linkedTo(string $table, string $column, int $id): array
    {
        return $this->emails(\sprintf('login IN (SELECT login FROM %s WHERE %s = ?)', $this->tables->name($table), $column), $id);
    }

    /** @return list<string> */
    private function emails(string $condition, int ...$params): array
    {
        /** @var list<string> $emails */
        $emails = $this->connection->fetchFirstColumn(
            \sprintf("SELECT DISTINCT email FROM %s WHERE etat = 'actif' AND desactive_mail = 0 AND %s ORDER BY email", $this->tables->name('utilisateurs'), $condition),
            array_values($params),
        );

        return array_values(array_filter($emails, static fn (string $email): bool => false !== filter_var($email, \FILTER_VALIDATE_EMAIL)));
    }
}
