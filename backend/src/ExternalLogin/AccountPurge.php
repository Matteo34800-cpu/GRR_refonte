<?php

declare(strict_types=1);

namespace App\ExternalLogin;

use App\Account\Accounts;
use App\Booking\BookingPurge;
use App\Shared\Database\Tables;
use App\User\User;
use App\User\UserRepository;
use App\User\UserStatus;
use Doctrine\DBAL\Connection;

/** Efface les comptes créés par une connexion externe. Ceux des administrateurs restent. */
final readonly class AccountPurge
{
    private const PRIVILEGES = ['j_mailuser_room', 'j_user_area', 'j_user_room', 'j_useradmin_area', 'j_useradmin_site'];
    private const LINKS = [...self::PRIVILEGES, 'j_userbook_room', 'utilisateurs_groupes'];

    public function __construct(private Connection $connection, private Tables $tables, private UserRepository $users, private Accounts $accounts, private BookingPurge $bookings)
    {
    }

    /** @return int nombre de droits et d'abonnements effacés, dont le compte n'existait plus */
    public function cleanLinks(): int
    {
        $count = 0;
        foreach (self::LINKS as $table) {
            $count += (int) $this->connection->executeStatement("DELETE link FROM {$this->tables->name($table)} link LEFT JOIN {$this->tables->name('utilisateurs')} person ON person.login = link.login WHERE person.login IS NULL");
        }

        return $count;
    }

    /**
     * @param bool $keepsPrivileged garder les comptes qui ont des droits
     *
     * @return array{bookings: ?int, links: int, accounts: int} ce qui a été effacé
     */
    public function run(bool $keepsPrivileged, bool $removesBookings): array
    {
        $accounts = array_filter(
            $this->users->findBy(['source' => 'ext']),
            fn (User $user): bool => UserStatus::Administrator !== $user->status() && !($keepsPrivileged && $this->hasPrivileges($user)),
        );
        $before = $this->countLinks();
        $bookings = $removesBookings ? $this->bookings->ofPeople(array_values(array_map(static fn (User $user): string => $user->getUserIdentifier(), $accounts))) : null;
        foreach ($accounts as $account) {
            $this->accounts->remove($account);
        }

        return ['bookings' => $bookings, 'links' => $before - $this->countLinks(), 'accounts' => \count($accounts)];
    }

    private function hasPrivileges(User $user): bool
    {
        foreach (self::PRIVILEGES as $table) {
            if (false !== $this->connection->fetchOne("SELECT 1 FROM {$this->tables->name($table)} WHERE login = ? LIMIT 1", [$user->getUserIdentifier()])) {
                return true;
            }
        }

        return false;
    }

    private function countLinks(): int
    {
        return array_sum(array_map(fn (string $table): int => (int) $this->connection->fetchOne("SELECT COUNT(*) FROM {$this->tables->name($table)}"), self::LINKS));
    }
}
