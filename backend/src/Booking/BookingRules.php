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
    /** Valeurs du réglage « allow_user_delete_after_begin » : ce qu'on peut faire d'une réservation commencée. */
    private const STARTED_CAN_BE_CHANGED_AND_DELETED = 1;
    private const STARTED_CAN_BE_CHANGED = 2;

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
        return null !== $user && $this->isOpenTo($access, $room) && $this->isUnderQuota($user, $access, $room);
    }

    /** La ressource est-elle réservable par cette personne, sans regarder combien de réservations elle a déjà ? */
    public function isOpenTo(UserAccess $access, Room $room): bool
    {
        $level = $access->levelOn($room);

        return ($level->atLeast(AccessLevel::User) || $this->isOpenToVisitors($level, $room))
            && ($room->isAvailable() || $level->atLeast(AccessLevel::RoomManager))
            && $access->canSeeArea($room->area())
            && $access->isOnBookingListOf($room);
    }

    /**
     * Peut-on ajouter des réservations sans dépasser les limites de la ressource, du domaine et de l'établissement ?
     *
     * @param int $newInRoom nouvelles réservations dans cette ressource
     * @param int $newInAll  nouvelles réservations, les autres ressources du même domaine comprises
     */
    public function isUnderQuota(User $user, UserAccess $access, Room $room, int $newInRoom = 1, int $newInAll = 1): bool
    {
        $area = $room->area();
        $limits = [$this->settings->int('UserAllRoomsMaxBooking', self::UNLIMITED), $area->maxBookingsPerUser(), $room->maxBookingsPerUser()];
        if ($access->levelOn($room)->atLeast(AccessLevel::RoomManager) || max($limits) < 0) {
            return true;
        }
        $upcoming = $this->bookings->countUpcomingByRoom($user, $this->now($area)->getTimestamp());
        $inArea = array_filter($upcoming, static fn (array $count): bool => $count['area'] === $area->id());
        $totals = [
            array_sum(array_column($upcoming, 'count')) + $newInAll,
            array_sum(array_column($inArea, 'count')) + $newInAll,
            ($upcoming[$room->id()]['count'] ?? 0) + $newInRoom,
        ];
        foreach ($limits as $index => $limit) {
            if ($limit >= 0 && $totals[$index] > $limit) {
                return false;
            }
        }

        return true;
    }

    /** L'heure demandée est-elle permise ? À vérifier en plus de canBook(). */
    public function isTimeAllowed(UserAccess $access, Room $room, int $start): bool
    {
        $level = $access->levelOn($room);

        return $this->isNotPast($level, $room, $start)
            && $this->isSoonEnough($access, $room, $start)
            && $this->isLateEnough($access, $room, $start);
    }

    /** Une ressource peut limiter combien de jours à l'avance on la réserve. */
    public function isSoonEnough(UserAccess $access, Room $room, int $start): bool
    {
        return self::UNLIMITED === $room->maxDaysAhead()
            || $access->levelOn($room)->atLeast(AccessLevel::RoomManager)
            || $start <= $this->localTime()->setTime(0, 0)->getTimestamp() + $room->maxDaysAhead() * self::DAY + 1;
    }

    /** Une ressource peut demander d'être réservée un certain temps à l'avance. */
    public function isLateEnough(UserAccess $access, Room $room, int $start): bool
    {
        return 0 === $room->minMinutesAhead()
            || $access->levelOn($room)->atLeast(AccessLevel::RoomManager)
            || $start >= $this->earliestStart($room, $start);
    }

    public function isPast(UserAccess $access, Room $room, int $start): bool
    {
        return !$this->isNotPast($access->levelOn($room), $room, $start);
    }

    /** Une réservation commencée peut être modifiable, mais pas au point de finir avant maintenant. */
    public function endsInPast(UserAccess $access, Room $room, int $end): bool
    {
        return !$this->ignoresPast($access->levelOn($room), $room) && $end < $this->now($room->area())->getTimestamp();
    }

    public function isShortEnough(UserAccess $access, Room $room, int $seconds): bool
    {
        $area = $room->area();

        return $area->maxDuration() < 0
            || $access->levelOn($room)->atLeast(AccessLevel::RoomManager)
            || $seconds <= $area->maxDuration() * ($area->usesPeriods() ? self::DAY : 60);
    }

    /** Écart le plus grand entre la première et la dernière réservation d'une série. Null : pas de limite ; 0 : pas de série. */
    public function maxSeriesDays(UserAccess $access, Room $room): ?int
    {
        if (!$this->settings->bool('periodicite')) {
            return 0;
        }
        $days = $room->area()->maxSeriesDays();

        return $days < 0 || $access->levelOn($room)->atLeast(AccessLevel::RoomManager) ? null : $days;
    }

    public function canBookForOthers(UserAccess $access, Room $room): bool
    {
        return $access->levelOn($room)->atLeast($room->minimumLevelToBookForOthers());
    }

    /** Remplacer les réservations déjà posées par les siennes. */
    public function canOverrideConflicts(UserAccess $access, Room $room): bool
    {
        return $access->levelOn($room)->atLeast(AccessLevel::AreaAdministrator);
    }

    /** Cette personne peut-elle ouvrir la fiche de la réservation ? */
    public function canOpen(?User $user, UserAccess $access, Booking $booking): bool
    {
        $room = $booking->room();
        $level = $access->levelOn($room);
        if (!$access->canSeeArea($room->area()) || !$this->canSeeDetails($user, $access, $booking)) {
            return false;
        }

        return $level->atLeast($this->settings->int('acces_fiche_reservation')) || $booking->isCreatedBy($user);
    }

    /** Les détails des réservations d'une ressource confidentielle sont réservés à leur bénéficiaire et aux gestionnaires. */
    public function canSeeDetails(?User $user, UserAccess $access, Booking $booking): bool
    {
        $room = $booking->room();

        return !$room->isConfidential() || $booking->isFor($user) || $access->levelOn($room)->atLeast(AccessLevel::RoomManager);
    }

    public function canChange(?User $user, UserAccess $access, Booking $booking): bool
    {
        return $this->mayChange($user, $access, $booking) && $this->isChangeTimely($access, $booking);
    }

    /** Droit de modifier, sans regarder la date : gestionnaires, et selon la ressource bénéficiaire ou créateur. */
    public function mayChange(?User $user, UserAccess $access, Booking $booking): bool
    {
        $room = $booking->room();
        $level = $access->levelOn($room);
        if ($level->atLeast($this->settings->bool('allow_gestionnaire_modify_del') ? AccessLevel::RoomManager : AccessLevel::AreaAdministrator)) {
            return true;
        }
        if (!$booking->isFor($user) && !$booking->isCreatedBy($user)) {
            return false;
        }

        return $level->atLeast(AccessLevel::RoomManager)
            || ($room->letsUsersChangeBookings()
                && $access->isOnBookingListOf($room)
                && ($booking->isFor($user) || $level->atLeast($room->minimumLevelToBookForOthers())));
    }

    public function canDelete(?User $user, UserAccess $access, Booking $booking): bool
    {
        $isStarted = $booking->start() < $this->now($booking->room()->area())->getTimestamp();
        $keepsStarted = self::STARTED_CAN_BE_CHANGED === $this->settings->int('allow_user_delete_after_begin');

        return $this->canChange($user, $access, $booking)
            && (!$isStarted || !$keepsStarted || $this->ignoresPast($access->levelOn($booking->room()), $booking->room()));
    }

    public function canSeeAttachments(UserAccess $access, Room $room): bool
    {
        $area = $room->area();

        return $area->acceptsAttachments() && $access->levelOn($room)->atLeast($area->minimumLevelToSeeAttachments());
    }

    /** Joindre un fichier à une réservation que l'on peut enregistrer dans cette ressource. */
    public function canAttachIn(UserAccess $access, Room $room): bool
    {
        return $this->canSeeAttachments($access, $room) && $access->levelOn($room)->atLeast($room->area()->minimumLevelToAttach());
    }

    public function canAttach(?User $user, UserAccess $access, Booking $booking): bool
    {
        return $this->canAttachIn($access, $booking->room()) && ($booking->isCreatedBy($user) || $this->mayChange($user, $access, $booking));
    }

    public function canDeleteAttachments(?User $user, UserAccess $access, Booking $booking): bool
    {
        return $this->canSeeAttachments($access, $booking->room()) && $this->mayChange($user, $access, $booking);
    }

    /** S'inscrire comme participant, ou se désinscrire. */
    public function canParticipate(?User $user, UserAccess $access, Booking $booking): bool
    {
        $level = $access->levelOn($booking->room());
        $minimum = $booking->room()->minimumLevelToParticipate();
        $limit = self::STARTED_CAN_BE_CHANGED_AND_DELETED === $this->settings->int('allow_user_delete_after_begin') ? $booking->end() : $booking->start();

        return null !== $user && $booking->maxParticipants() > 0 && $minimum > 0 && $level->atLeast($minimum)
            && (AccessLevel::Administrator === $level || $limit >= $this->now($booking->room()->area())->getTimestamp());
    }

    /** Choisir qui participe. */
    public function canRegisterOthers(?User $user, UserAccess $access, Booking $booking): bool
    {
        return null !== $user && $booking->maxParticipants() > 0 && $this->canBookForOthers($access, $booking->room());
    }

    public function canSeeHistory(UserAccess $access, Booking $booking): bool
    {
        return $access->levelOn($booking->room())->atLeast(AccessLevel::RoomManager);
    }

    /** Changer une réservation à la souris, si l'administrateur l'a permis. Le droit de la modifier se vérifie en plus. */
    public function canDrag(?User $user): bool
    {
        return null !== $user && $this->settings->bool('fct_drag_drop');
    }

    /** Suivre la ressource prêtée, sa clé et son courrier. */
    public function canTrackLending(UserAccess $access, Booking $booking): bool
    {
        return $booking->room()->tracksBorrowing()
            && !$booking->awaitsModeration()
            && $access->levelOn($booking->room())->atLeast(AccessLevel::RoomManager);
    }

    /** Éditer la lettre de confirmation. */
    public function canWriteConfirmation(UserAccess $access, Booking $booking): bool
    {
        return $this->settings->bool('pdf') && $access->levelOn($booking->room())->atLeast(AccessLevel::User);
    }

    public function isUpcoming(Booking $booking): bool
    {
        return $booking->start() > $this->localTime()->getTimestamp();
    }

    private function isChangeTimely(UserAccess $access, Booking $booking): bool
    {
        $room = $booking->room();
        $level = $access->levelOn($room);
        $allowsStarted = \in_array($this->settings->int('allow_user_delete_after_begin'), [self::STARTED_CAN_BE_CHANGED_AND_DELETED, self::STARTED_CAN_BE_CHANGED], true);
        $limit = $allowsStarted ? $booking->end() : $booking->start();

        return ($this->ignoresPast($level, $room) || $limit >= $this->now($room->area())->getTimestamp())
            && $this->isLateEnough($access, $room, $booking->start());
    }

    private function ignoresPast(AccessLevel $level, Room $room): bool
    {
        return AccessLevel::Administrator === $level || $room->allowsPast();
    }

    private function isOpenToVisitors(AccessLevel $level, Room $room): bool
    {
        return AccessLevel::Visitor === $level && \in_array($room->id(), $this->visitorRooms, true);
    }

    private function isNotPast(AccessLevel $level, Room $room, int $start): bool
    {
        if ($this->ignoresPast($level, $room)) {
            return true;
        }
        // Le créneau en cours reste réservable si l'administrateur l'a permis
        $tolerance = $this->settings->bool('allow_user_delete_after_begin') ? $room->area()->slotSeconds() : 0;

        return $start > $this->now($room->area())->getTimestamp() - $tolerance;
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
