<?php

declare(strict_types=1);

namespace App\Planning;

use App\Booking\Booking;
use App\Booking\BookingTypeRepository;
use App\Booking\CustomField;
use App\Booking\Participants;
use App\Resource\Area;
use App\Shared\Database\Tables;
use App\User\User;
use App\User\UserRepository;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;

final readonly class BookingsContextLoader
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserRepository $users,
        private BookingTypeRepository $types,
        private Participants $participants,
        private Connection $connection,
        private Tables $tables,
    ) {
    }

    /** @param list<Booking> $bookings */
    public function load(array $bookings, Area $area, ?User $viewer): BookingsContext
    {
        $ids = array_map(static fn (Booking $booking): int => $booking->id(), $bookings);
        $logins = [];
        foreach ($bookings as $booking) {
            $logins[] = $booking->beneficiaryLogin();
            $logins[] = $booking->creatorLogin();
        }

        return new BookingsContext(
            $this->users->fullNames(array_values(array_unique($logins))),
            $this->types->byLetter(),
            $this->entityManager->getRepository(CustomField::class)->findBy(['areaId' => $area->id()], ['name' => 'ASC']),
            $this->participants->count($ids),
            $viewer ? $this->participants->bookingsJoinedBy($viewer, $ids) : [],
            $this->withAttachment($ids),
        );
    }

    /**
     * @param list<int> $bookingIds
     *
     * @return list<int>
     */
    private function withAttachment(array $bookingIds): array
    {
        /** @var list<int> $ids */
        $ids = $this->connection->fetchFirstColumn(
            \sprintf('SELECT DISTINCT id_entry FROM %s WHERE id_entry IN (?)', $this->tables->name('files')),
            [$bookingIds],
            [ArrayParameterType::INTEGER],
        );

        return $ids;
    }
}
