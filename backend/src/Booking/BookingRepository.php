<?php

declare(strict_types=1);

namespace App\Booking;

use App\Resource\Room;
use App\Shared\Database\Tables;
use App\User\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Query\Parameter;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Booking> */
class BookingRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry, private readonly Tables $tables)
    {
        parent::__construct($registry, Booking::class);
    }

    /**
     * @param list<Room> $rooms
     * @param User|null  $of    seulement celles que cette personne a créées ou dont elle est bénéficiaire
     *
     * @return list<Booking> triées par heure de début
     */
    public function between(array $rooms, int $start, int $end, ?User $of = null, ?int $limit = null): array
    {
        $query = $this->createQueryBuilder('booking')
            ->where('booking.room IN (:rooms)')
            ->andWhere('booking.start < :end AND booking.end > :start AND booking.deleted = false')
            ->orderBy('booking.start')->addOrderBy('booking.id')
            ->setParameter('rooms', $rooms)
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->setMaxResults($limit);
        if (null !== $of) {
            $query->andWhere('booking.beneficiary = :login OR booking.creator = :login')->setParameter('login', $of->getUserIdentifier());
        }
        /** @var list<Booking> $bookings */
        $bookings = $query->getQuery()->getResult();

        return $bookings;
    }

    /** @return list<Booking> réservations en cours ou à venir, dans toutes les ressources */
    public function unfinished(int $now): array
    {
        /** @var list<Booking> $bookings */
        $bookings = $this->createQueryBuilder('booking')
            ->select('booking', 'room', 'area')
            ->join('booking.room', 'room')->join('room.area', 'area')
            ->where('booking.end > :now AND booking.deleted = false')
            ->orderBy('booking.start')->addOrderBy('room.id')
            ->setParameter('now', $now)
            ->getQuery()->getResult();

        return $bookings;
    }

    /** @return list<Booking> réservations d'une personne finies après ce moment, y compris supprimées */
    public function ofBeneficiary(User $user, int $since): array
    {
        /** @var list<Booking> $bookings */
        $bookings = $this->createQueryBuilder('booking')
            ->select('booking', 'room', 'area')
            ->join('booking.room', 'room')->join('room.area', 'area')
            ->where('booking.beneficiary = :login AND booking.end >= :since')
            ->orderBy('booking.start')->addOrderBy('booking.id')
            ->setParameter('login', $user->getUserIdentifier())
            ->setParameter('since', $since)
            ->getQuery()->getResult();

        return $bookings;
    }

    /** @return list<Booking> les plus proches d'abord */
    public function awaitingModeration(): array
    {
        /** @var list<Booking> $bookings */
        $bookings = $this->createQueryBuilder('booking')
            ->select('booking', 'room', 'area')
            ->join('booking.room', 'room')->join('room.area', 'area')
            ->where('booking.moderation = :pending AND booking.deleted = false')
            ->orderBy('booking.start')->addOrderBy('booking.id')
            ->setParameter('pending', ModerationState::Pending->value)
            ->getQuery()->getResult();

        return $bookings;
    }

    /** @return list<Booking> */
    public function ofSeries(int $seriesId): array
    {
        return $this->findBy(['seriesId' => $seriesId, 'deleted' => false], ['start' => 'ASC']);
    }

    /**
     * Nombre de réservations en cours ou à venir d'une personne, par ressource.
     *
     * @return array<int, array{area: int, count: int}>
     */
    public function countUpcomingByRoom(User $user, int $now): array
    {
        /** @var list<array{roomId: int, areaId: int, total: int}> $rows */
        $rows = $this->createQueryBuilder('booking')
            ->select('IDENTITY(booking.room) AS roomId', 'IDENTITY(room.area) AS areaId', 'COUNT(booking.id) AS total')
            ->join('booking.room', 'room')
            ->where('booking.beneficiary = :login AND booking.end > :now AND booking.deleted = false')
            ->groupBy('booking.room', 'room.area')
            ->setParameter('login', $user->getUserIdentifier())
            ->setParameter('now', $now)
            ->getQuery()->getArrayResult();

        $counts = [];
        foreach ($rows as $row) {
            $counts[(int) $row['roomId']] = ['area' => (int) $row['areaId'], 'count' => (int) $row['total']];
        }

        return $counts;
    }

    /** @return list<Booking> réservations « sous réserve » qui devaient être confirmées avant ce moment */
    public function unconfirmedBefore(int $time): array
    {
        /** @var list<Booking> $bookings */
        $bookings = $this->createQueryBuilder('booking')
            ->join('booking.room', 'room')
            ->where('room.confirmationDays > 0 AND booking.confirmBefore > 0 AND booking.confirmBefore < :time AND booking.deleted = false')
            ->setParameter('time', $time)
            ->getQuery()->getResult();

        return $bookings;
    }

    /** @return list<Booking> réservations finies avant ce moment, dont il faut réclamer la ressource */
    public function lateBefore(int $time): array
    {
        /** @var list<Booking> $bookings */
        $bookings = $this->createQueryBuilder('booking')
            ->where('booking.borrowing = :borrowing AND booking.end < :time AND booking.deleted = false')
            ->setParameters(new ArrayCollection([new Parameter('borrowing', Borrowing::BorrowedWithReminder->value), new Parameter('time', $time)]))
            ->getQuery()->getResult();

        return $bookings;
    }

    /**
     * @param list<Room> $rooms
     *
     * @return list<Booking> réservations pour lesquelles une ressource n'a pas été rendue, la plus récente d'abord
     */
    public function borrowed(array $rooms): array
    {
        return $this->findBy(['room' => $rooms, 'borrowing' => [Borrowing::Borrowed->value, Borrowing::BorrowedWithReminder->value], 'deleted' => false], ['id' => 'DESC']);
    }

    /**
     * @param list<Room> $rooms
     *
     * @return array<int, int> identifiant de la réservation pour laquelle chaque ressource est actuellement empruntée
     */
    public function currentBorrowings(array $rooms): array
    {
        $borrowings = [];
        foreach ($this->borrowed($rooms) as $booking) {
            $borrowings[$booking->room()->id()] = $booking->id();
        }

        return $borrowings;
    }

    public function acceptAll(): void
    {
        $this->createQueryBuilder('booking')->update()
            ->set('booking.moderation', ModerationState::Accepted->value)
            ->where('booking.moderation = :pending')->setParameter('pending', ModerationState::Pending->value)
            ->getQuery()->execute();
    }

    /** Un prêt ou une clé non rendus n'ont plus de sens si la ressource n'est plus suivie. */
    public function returnAll(Room $room, bool $keys, bool $loans): void
    {
        foreach (['keyGiven' => $keys ? 0 : null, 'borrowing' => $loans ? Borrowing::Returned->value : null] as $property => $value) {
            if (null !== $value) {
                $this->createQueryBuilder('booking')->update()
                    ->set("booking.$property", ':value')->setParameter('value', $value)
                    ->where('booking.room = :room')->setParameter('room', $room)
                    ->getQuery()->execute();
            }
        }
    }

    /** Efface la valeur d'un champ additionnel dans toutes les réservations, passées comprises. */
    public function forgetCustomField(CustomField $field): void
    {
        foreach (['entry', 'entry_moderate', 'repeat'] as $table) {
            $this->getEntityManager()->getConnection()->executeStatement(
                "UPDATE {$this->tables->name($table)} SET overload_desc = REGEXP_REPLACE(overload_desc, ?, '') WHERE overload_desc LIKE ?",
                [\sprintf('@%1$d@[^@]*@/%1$d@', $field->id()), \sprintf('%%@%d@%%', $field->id())],
            );
        }
    }
}
