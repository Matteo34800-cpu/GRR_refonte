<?php

declare(strict_types=1);

namespace App\Administration\Dashboard;

use App\Access\AccessLevel;
use App\Access\UserAccess;
use App\Account\AccountRequests;
use App\Administration\GrrWebsite;
use App\Administration\Warnings;
use App\Authentication\SessionLog;
use App\Booking\Booking;
use App\Booking\BookingRepository;
use App\Booking\BookingTime;
use App\Booking\Moderation;
use App\BookingRequest\BookingRequests;
use App\Mail\MailLog;
use App\Resource\RoomRepository;
use App\Settings\Settings;
use App\Shared\Database\Tables;
use App\User\UserRepository;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Psr\Clock\ClockInterface;

/** Contenu des blocs du tableau de bord, limité aux ressources que la personne gère. */
final readonly class WidgetData
{
    private const ACTIVITY_DAYS = 30;
    private const NEXT_BOOKINGS = 10;
    private const TOP_ROOMS = 5;
    private const CONNECTIONS = 5;
    private const MAILS = 6;

    public function __construct(
        private Connection $connection,
        private Tables $tables,
        private Settings $settings,
        private ClockInterface $clock,
        private Warnings $warnings,
        private GrrWebsite $website,
        private SessionLog $sessions,
        private MailLog $mails,
        private UserRepository $users,
        private RoomRepository $rooms,
        private BookingRepository $bookings,
        private BookingTime $time,
        private Moderation $moderation,
        private BookingRequests $bookingRequests,
        private AccountRequests $accountRequests,
    ) {
    }

    /** @return array<string, mixed>|list<mixed>|null null quand l'interface n'a besoin de rien */
    public function of(Widget $widget, UserAccess $access): ?array
    {
        return match ($widget) {
            Widget::Shortcuts => null,
            Widget::KeyFigures => $this->keyFigures($access),
            Widget::ToDo => $this->toDo($access),
            Widget::Warnings => $this->warnings->all(),
            Widget::Version => ['installed' => GrrWebsite::INSTALLED_VERSION, 'latest' => $this->website->latestVersion()],
            Widget::News => ['html' => $this->website->news()],
            Widget::Moderation => array_map($this->summarize(...), $this->moderation->pending($access)),
            Widget::Activity => $this->activity($access),
            Widget::TopRooms => $this->topRooms($access),
            Widget::NextBookings => $this->nextBookings($access),
            Widget::Mails => $this->mails->latest(self::MAILS),
            Widget::Connections => $this->sessions->latest(self::CONNECTIONS),
        };
    }

    /** @return array<string, int> */
    private function keyFigures(UserAccess $access): array
    {
        $today = $this->today();

        return [
            'connected' => $this->sessions->countOpenSessions(),
            'users' => $this->users->count(['state' => 'actif']),
            'bookingsToday' => \count($this->starts($access, 'start_time < :until AND end_time > :since', $today, $today->modify('+1 day'))),
            'toDo' => array_sum(array_filter($this->toDo($access))),
            'warnings' => \count($this->warnings->all()),
        ];
    }

    /** @return array{moderations: int|null, bookingRequests: int|null, accountRequests: int|null} null : ne concerne pas cette personne */
    private function toDo(UserAccess $access): array
    {
        $managesRooms = $access->highestLevel()->atLeast(AccessLevel::AreaAdministrator);
        $managesUsers = $access->managesUsers || AccessLevel::Administrator === $access->highestLevel();

        return [
            'moderations' => $managesRooms ? \count($this->moderation->pending($access)) : null,
            'bookingRequests' => $managesRooms ? \count($this->bookingRequests->pending($access)) : null,
            'accountRequests' => $managesUsers && $this->accountRequests->areOpen() ? $this->accountRequests->countPending($access) : null,
        ];
    }

    /** @return list<array{date: string, count: int}> un jour par ligne, sans trou */
    private function activity(UserAccess $access): array
    {
        $tomorrow = $this->today()->modify('+1 day');
        $first = $tomorrow->modify('-'.self::ACTIVITY_DAYS.' days');
        $counts = [];
        for ($day = $first; $day < $tomorrow; $day = $day->modify('+1 day')) {
            $counts[$day->format('Y-m-d')] = 0;
        }
        foreach ($this->starts($access, 'start_time >= :since AND start_time < :until', $first, $tomorrow) as $start) {
            ++$counts[$first->setTimestamp($start)->format('Y-m-d')];
        }

        return array_map(static fn (string $date, int $count): array => ['date' => $date, 'count' => $count], array_keys($counts), $counts);
    }

    /** @return array{month: string, rooms: list<array{name: string, count: int}>} */
    private function topRooms(UserAccess $access): array
    {
        $month = $this->today()->modify('first day of this month');
        $names = $this->managedRooms($access);
        $rows = $this->connection->fetchAllKeyValue(
            "SELECT room_id, COUNT(*) AS total FROM {$this->tables->name('entry')}
                WHERE supprimer = 0 AND room_id IN (:rooms) AND start_time >= :since AND start_time < :until
                GROUP BY room_id ORDER BY total DESC, room_id LIMIT ".self::TOP_ROOMS,
            ['rooms' => array_keys($names), 'since' => $month->getTimestamp(), 'until' => $month->modify('+1 month')->getTimestamp()],
            ['rooms' => ArrayParameterType::INTEGER],
        );

        return [
            'month' => $month->format('Y-m'),
            'rooms' => array_map(static fn (int $room, mixed $count): array => ['name' => $names[$room], 'count' => (int) $count], array_keys($rows), $rows),
        ];
    }

    /** @return list<array<string, mixed>> de maintenant à demain soir */
    private function nextBookings(UserAccess $access): array
    {
        $now = $this->clock->now()->getTimestamp();
        $rooms = array_values(array_filter($this->rooms->findAll(), static fn ($room): bool => $access->levelOn($room)->atLeast(AccessLevel::RoomManager)));
        $bookings = $this->bookings->between($rooms, $now, $this->today()->modify('+2 days')->getTimestamp());
        usort($bookings, static fn (Booking $a, Booking $b): int => $a->start() <=> $b->start());

        return array_map($this->summarize(...), \array_slice($bookings, 0, self::NEXT_BOOKINGS));
    }

    /** @return array<string, mixed> */
    private function summarize(Booking $booking): array
    {
        return [
            'id' => $booking->id(),
            'title' => $booking->title(),
            'room' => $booking->room()->name(),
            'start' => $this->time->start($booking->start(), $booking->room()->area()),
            'creator' => $booking->creatorLogin(),
            'beneficiary' => $booking->beneficiaryLogin() ?: $booking->externalBeneficiaryName(),
            'isPending' => $booking->awaitsModeration(),
        ];
    }

    /** @return list<int> début des réservations qui répondent à cette condition */
    private function starts(UserAccess $access, string $condition, \DateTimeImmutable $since, \DateTimeImmutable $until): array
    {
        return array_map(intval(...), $this->connection->fetchFirstColumn(
            "SELECT start_time FROM {$this->tables->name('entry')} WHERE supprimer = 0 AND room_id IN (:rooms) AND $condition",
            ['rooms' => array_keys($this->managedRooms($access)), 'since' => $since->getTimestamp(), 'until' => $until->getTimestamp()],
            ['rooms' => ArrayParameterType::INTEGER],
        ));
    }

    /** @return array<int, string> noms par identifiant */
    private function managedRooms(UserAccess $access): array
    {
        $names = [];
        foreach ($this->rooms->findAll() as $room) {
            if ($access->levelOn($room)->atLeast(AccessLevel::RoomManager)) {
                $names[$room->id()] = $room->name();
            }
        }

        return $names;
    }

    private function today(): \DateTimeImmutable
    {
        return $this->clock->now()->setTimezone($this->settings->timezone())->setTime(0, 0);
    }
}
