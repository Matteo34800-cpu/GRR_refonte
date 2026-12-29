<?php

declare(strict_types=1);

namespace App\Booking;

use App\Access\AccessLevel;
use App\Access\UserAccess;
use App\Calendar\Calendars;
use App\Resource\Area;
use App\Resource\Room;
use App\Settings\Settings;
use App\User\User;
use Psr\Clock\ClockInterface;

/** Règles qui décident si une personne peut réserver une ressource à une heure donnée. */
final readonly class BookingRules
{
    private const UNLIMITED = -1;
    private const DAY = 86400;

    /** @param list<int> $visitorRooms ressources que les simples visiteurs peuvent réserver */
    public function __construct(
        private Settings $settings,
        private BookingRepository $bookings,
        private Calendars $calendars,
        private ClockInterface $clock,
        private array $visitorRooms = [],
    ) {
    }

    /** Cette personne peut-elle réserver cette ressource, sans regarder la date ? */
    public function canBook(?User $user, UserAccess $access, Room $room): bool
    {
        $level = $access->levelOn($room);
        if (null === $user || !$level->atLeast(AccessLevel::User) && !$this->isOpenToVisitors($level, $room)) {
            return false;
        }

        return ($room->isAvailable() || $level->atLeast(AccessLevel::RoomManager))
            && $access->isOnBookingListOf($room)
            && ($level->atLeast(AccessLevel::RoomManager) || $this->isUnderQuota($user, $room));
    }

    /** L'heure demandée est-elle permise ? À vérifier en plus de canBook(). */
    public function isTimeAllowed(UserAccess $access, Room $room, int $start): bool
    {
        $level = $access->levelOn($room);

        return $this->isNotPast($level, $room, $start)
            && ($level->atLeast(AccessLevel::RoomManager) || $this->isWithinDelays($room, $start));
    }

    private function isOpenToVisitors(AccessLevel $level, Room $room): bool
    {
        return AccessLevel::Visitor === $level && \in_array($room->id(), $this->visitorRooms, true);
    }

    private function isUnderQuota(User $user, Room $room): bool
    {
        $area = $room->area();
        $limits = [$this->settings->int('UserAllRoomsMaxBooking', self::UNLIMITED), $area->maxBookingsPerUser(), $room->maxBookingsPerUser()];
        if (max($limits) < 0) {
            return true;
        }
        $upcoming = $this->bookings->countUpcomingByRoom($user, $this->now($area)->getTimestamp());
        $inArea = array_filter($upcoming, static fn (array $count): bool => $count['area'] === $area->id());
        $used = [array_sum(array_column($upcoming, 'count')), array_sum(array_column($inArea, 'count')), $upcoming[$room->id()]['count'] ?? 0];
        foreach ($limits as $index => $limit) {
            if ($limit >= 0 && $used[$index] >= $limit) {
                return false;
            }
        }

        return true;
    }

    private function isNotPast(AccessLevel $level, Room $room, int $start): bool
    {
        if (AccessLevel::Administrator === $level || $room->allowsPast()) {
            return true;
        }
        // Le créneau en cours reste réservable si l'administrateur l'a permis
        $tolerance = $this->settings->bool('allow_user_delete_after_begin') ? $room->area()->slotSeconds() : 0;

        return $start > $this->now($room->area())->getTimestamp() - $tolerance;
    }

    private function isWithinDelays(Room $room, int $start): bool
    {
        $today = $this->localTime()->setTime(0, 0);
        if (self::UNLIMITED !== $room->maxDaysAhead() && $start > $today->getTimestamp() + $room->maxDaysAhead() * self::DAY + 1) {
            return false;
        }

        return 0 === $room->minMinutesAhead() || $start >= $this->earliestStart($room, $start);
    }

    /** Fin du délai minimal avant réservation, allongé des jours fermés si le réglage « jours ouvrés » est actif. */
    private function earliestStart(Room $room, int $start): int
    {
        $area = $room->area();
        $now = $this->localTime();
        $earliest = $now->setTime((int) $now->format('H'), (int) $now->format('i'))->modify("+{$room->minMinutesAhead()} minutes");
        if ($area->usesPeriods()) {
            $earliest = $earliest->setTime(0, 0);
        }
        $today = $now->setTime(0, 0);
        if ($this->settings->bool('delai_ouvert') && $earliest >= $today->modify('+1 day')) {
            for ($day = $today; $day->getTimestamp() < $start && $earliest->getTimestamp() <= $start; $day = $day->modify('+1 day')) {
                if ($this->calendars->isClosed($day, $area)) {
                    $earliest = $earliest->modify('+1 day');
                }
            }
        }

        return $earliest->getTimestamp();
    }

    /** Avec des créneaux intitulés, sans heure, toute la journée en cours reste réservable. */
    private function now(Area $area): \DateTimeImmutable
    {
        return $area->usesPeriods() ? $this->localTime()->setTime(0, 0) : $this->localTime();
    }

    private function localTime(): \DateTimeImmutable
    {
        return $this->clock->now()->setTimezone($this->settings->timezone());
    }
}
