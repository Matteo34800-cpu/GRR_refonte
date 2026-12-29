<?php

declare(strict_types=1);

namespace App\Booking\Notification;

use App\Booking\Booking;
use App\Booking\BookingRepository;
use App\Booking\BookingTime;
use App\Booking\BookingTypeRepository;
use App\Booking\CustomField;
use App\Localization\Locales;
use App\Mail\MailMessage;
use App\Mail\MailQueue;
use App\Resource\RoomRepository;
use App\Shared\Database\Tables;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Twig\Environment;

/** Liste, chaque semaine, les prochaines réservations des ressources que l'administrateur a fait suivre à quelqu'un. */
final readonly class WeeklyReminder
{
    private const REMINDER_DAYS = 7;

    public function __construct(
        private Connection $connection,
        private Tables $tables,
        private RoomRepository $rooms,
        private BookingRepository $bookings,
        private BookingTypeRepository $types,
        private BookingTime $time,
        private EntityManagerInterface $entityManager,
        private Environment $twig,
        private MailQueue $queue,
        private ClockInterface $clock,
        private Locales $locales,
    ) {
    }

    public function send(): void
    {
        foreach ($this->roomsByEmail() as $email => $roomIds) {
            $bookings = $this->upcoming($roomIds);
            $limit = $this->time->local($this->clock->now()->getTimestamp())->setTime(0, 0)->modify(\sprintf('+%d days', self::REMINDER_DAYS + 1))->getTimestamp();
            $isSoon = static fn (Booking $booking): bool => $booking->start() < $limit;
            $soon = array_values(array_filter($bookings, $isSoon));
            // Rien de proche : le mail attendra la semaine suivante
            if ([] === $soon) {
                continue;
            }
            $later = array_values(array_filter($bookings, static fn (Booking $booking): bool => !$isSoon($booking)));
            $fields = $this->fields();
            $html = $this->twig->render('mail/weekly_reminder.html.twig', [
                'days' => self::REMINDER_DAYS,
                'fields' => $fields,
                'soon' => $this->rows($soon, $fields),
                'later' => $this->rows($later, $fields),
            ]);
            $this->queue->add(new MailMessage('hebdo', $this->locales->default(), 'RAPPEL RESERVATION SALLE', $html), [$email]);
        }
    }

    /** @return array<string, list<int>> */
    private function roomsByEmail(): array
    {
        $rows = $this->connection->fetchAllAssociative(\sprintf(
            "SELECT user.email, follower.id_room FROM %s follower JOIN %s user ON user.login = follower.login WHERE follower.mail_hebdo = 1 AND user.etat = 'actif' AND user.desactive_mail = 0 AND user.email <> ''",
            $this->tables->name('j_mailuser_room'),
            $this->tables->name('utilisateurs'),
        ));
        $rooms = [];
        foreach ($rows as $row) {
            $rooms[$row['email']][] = (int) $row['id_room'];
        }

        return $rooms;
    }

    /**
     * @param list<int> $roomIds
     *
     * @return list<Booking> réservations qui commencent dans le mois
     */
    private function upcoming(array $roomIds): array
    {
        $now = $this->clock->now();
        $bookings = array_filter(
            $this->bookings->between($this->rooms->findBy(['id' => $roomIds]), $now->getTimestamp(), $now->modify('+1 month')->getTimestamp()),
            static fn (Booking $booking): bool => $booking->start() >= $now->getTimestamp(),
        );
        usort($bookings, static fn (Booking $a, Booking $b): int => $a->start() <=> $b->start());

        return $bookings;
    }

    /** @return list<string> noms des champs additionnels à montrer, tous domaines confondus */
    private function fields(): array
    {
        $names = [];
        foreach ($this->entityManager->getRepository(CustomField::class)->findAll() as $field) {
            if ($field->isShownInMails()) {
                $names[] = $field->name();
            }
        }

        return array_values(array_unique($names));
    }

    /**
     * @param list<Booking> $bookings
     * @param list<string>  $fieldNames
     *
     * @return list<array{id: int, date: string, description: string, room: string, type: string, values: list<string>}>
     */
    private function rows(array $bookings, array $fieldNames): array
    {
        $fields = [];
        foreach ($this->entityManager->getRepository(CustomField::class)->findAll() as $field) {
            $fields[$field->areaId()][$field->name()] = $field->id();
        }

        return array_map(fn (Booking $booking): array => [
            'id' => $booking->id(),
            'date' => $this->time->local($booking->start())->format('d/m/Y'),
            'description' => $booking->description(),
            'room' => $booking->room()->name(),
            'type' => ($this->types->byLetter()[$booking->typeLetter()] ?? null)?->name() ?? '',
            'values' => array_map(static function (string $name) use ($booking, $fields): string {
                $id = $fields[$booking->room()->area()->id()][$name] ?? null;

                return (null === $id ? '' : $booking->customFieldValue($id)) ?: '-';
            }, $fieldNames),
        ], $bookings);
    }
}
