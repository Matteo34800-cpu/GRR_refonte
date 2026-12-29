<?php

declare(strict_types=1);

namespace App\Booking\Bulk;

use App\Booking\Booking;
use App\Booking\BookingAction;
use App\Booking\BookingContent;
use App\Booking\BookingDeletion;
use App\Booking\BookingHistory;
use App\Booking\BookingRepository;
use App\Booking\BookingSeries;
use App\Booking\Editing\BookingLock;
use App\Booking\Editing\TimeRange;
use App\Booking\Repetition;
use App\Booking\SeriesContent;
use App\Resource\PeriodNames;
use App\Resource\Room;
use App\User\User;
use Doctrine\ORM\EntityManagerInterface;

/** Réserve ou libère d'un coup le même horaire, sur plusieurs journées et plusieurs ressources. */
final readonly class BulkBooking
{
    public function __construct(
        private BookingRepository $bookings,
        private BookingDeletion $deletion,
        private BookingHistory $history,
        private BookingLock $lock,
        private PeriodNames $periodNames,
        private SeriesContent $seriesContent,
        private EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * Ce qui occupe déjà la place est supprimé.
     *
     * @param list<Room>                         $rooms
     * @param non-empty-list<\DateTimeImmutable> $days    dans l'ordre
     * @param ?BookingContent                    $content null pour seulement libérer la place
     *
     * @return array{created: int, deleted: int} nombre de réservations
     */
    public function run(array $rooms, array $days, DailyHours $hours, ?BookingContent $content, User $user): array
    {
        return $this->lock->during(function () use ($rooms, $days, $hours, $content, $user): array {
            [$deleted, $created] = [[], []];
            foreach ($rooms as $room) {
                $periods = $this->periodNames->of($room->area());
                $ranges = array_map(static fn (\DateTimeImmutable $day): TimeRange => $hours->on($day, $room->area(), $periods), $days);
                $deleted = [...$deleted, ...$this->occupying($room, $ranges)];
                if (null !== $content) {
                    $created = [...$created, ...array_map(static fn (TimeRange $range): Booking => self::booking($room, $range, $content, $user), $ranges)];
                }
            }
            $this->entityManager->wrapInTransaction(function () use ($deleted, $created, $user): void {
                $this->deletion->remove($deleted, $user);
                array_map($this->entityManager->persist(...), $created);
                $this->entityManager->flush();
                foreach ($created as $booking) {
                    $this->history->add($booking, BookingAction::Created, $user);
                }
            });

            return ['created' => \count($created), 'deleted' => \count($deleted)];
        });
    }

    /**
     * Crée une série. Ce qui occupe déjà la place est supprimé.
     *
     * @param non-empty-list<TimeRange> $ranges dans l'ordre
     *
     * @return int nombre de réservations supprimées
     */
    public function createSeries(Room $room, Repetition $repetition, array $ranges, BookingContent $content, User $user): int
    {
        return $this->lock->during(function () use ($room, $repetition, $ranges, $content, $user): int {
            $deleted = $this->occupying($room, $ranges);
            $this->entityManager->wrapInTransaction(function () use ($room, $repetition, $ranges, $content, $user, $deleted): void {
                $this->deletion->remove($deleted, $user);
                $series = new BookingSeries($repetition, $room->id(), $ranges[0]->start, $ranges[0]->end, false, false);
                $this->entityManager->persist($series);
                $this->entityManager->flush();
                $created = [];
                foreach ($ranges as $range) {
                    $booking = self::booking($room, $range, $content, $user);
                    $booking->joinSeries($series, 0);
                    $this->entityManager->persist($booking);
                    $created[] = $booking;
                }
                $this->entityManager->flush();
                $this->seriesContent->copy($created[0], $series);
                foreach ($created as $booking) {
                    $this->history->add($booking, BookingAction::Created, $user);
                }
            });

            return \count($deleted);
        });
    }

    /**
     * @param non-empty-list<TimeRange> $ranges dans l'ordre
     *
     * @return list<Booking>
     */
    private function occupying(Room $room, array $ranges): array
    {
        $around = $this->bookings->between([$room], $ranges[0]->start->getTimestamp(), $ranges[array_key_last($ranges)]->end->getTimestamp());

        return array_values(array_filter($around, static function (Booking $booking) use ($ranges): bool {
            foreach ($ranges as $range) {
                if ($range->overlaps($booking)) {
                    return true;
                }
            }

            return false;
        }));
    }

    private static function booking(Room $room, TimeRange $range, BookingContent $content, User $user): Booking
    {
        $booking = new Booking($room, $range->start, $range->end, $user->getUserIdentifier());
        $booking->describe($content);

        return $booking;
    }
}
