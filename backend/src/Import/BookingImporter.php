<?php

declare(strict_types=1);

namespace App\Import;

use App\Booking\Booking;
use App\Booking\BookingAction;
use App\Booking\BookingContent;
use App\Booking\BookingHistory;
use App\Booking\BookingRepository;
use App\Booking\BookingTypeRepository;
use App\Booking\Editing\BookingLock;
use App\Booking\Editing\PlaceChecks;
use App\Booking\Editing\TimeRange;
use App\Resource\Room;
use App\Resource\RoomRepository;
use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use Doctrine\ORM\EntityManagerInterface;

final readonly class BookingImporter extends RowImporter
{
    private const DATES = ['resa_date_debut', 'resa_date_fin'];
    private const TIMES = ['resa_heure_debut', 'resa_heure_fin'];

    public function __construct(
        private RoomRepository $rooms,
        private BookingTypeRepository $types,
        private BookingRepository $bookings,
        private PlaceChecks $places,
        private BookingHistory $history,
        private BookingLock $lock,
        private Settings $settings,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function type(): string
    {
        return 'reservations';
    }

    public function fields(): array
    {
        return [
            new ImportField('resa_date_debut', isRequired: true),
            new ImportField('resa_heure_debut', isRequired: true),
            new ImportField('resa_date_fin'),
            new ImportField('resa_heure_fin', isRequired: true),
            new ImportField('resa_ressource', isRequired: true),
            new ImportField('resa_description', isRequired: true),
            new ImportField('resa_type', isRequired: true),
        ];
    }

    /** Accepte aussi « 18/09/2026 » et « 8h00 ». Sans date de fin, la réservation finit le jour où elle commence. */
    public function normalize(array $row): array
    {
        foreach (array_intersect_key($row, array_flip(self::DATES)) as $field => $date) {
            $row[$field] = (string) preg_replace('#^(\d{2})[/-](\d{2})[/-](\d{4})$#', '$3-$2-$1', $date);
        }
        foreach (array_intersect_key($row, array_flip(self::TIMES)) as $field => $time) {
            $row[$field] = (string) preg_replace_callback('/^(\d{1,2})[h:](\d{2})$/i', static fn (array $parts): string => \sprintf('%02d:%s', $parts[1], $parts[2]), $time);
        }
        if ('' === ($row['resa_date_fin'] ?? '') && isset($row['resa_date_debut'])) {
            $row['resa_date_fin'] = $row['resa_date_debut'];
        }

        return $row;
    }

    public function checkField(string $field, array $row, ImportContext $context): void
    {
        $value = $row[$field];
        $problem = match (true) {
            \in_array($field, self::DATES, true) => 1 === preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $parts) && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]) ? null : 'admin_import_err_date',
            \in_array($field, self::TIMES, true) => 1 === preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $value) ? null : 'admin_import_err_heure',
            'resa_ressource' === $field => null === $this->rooms->named($value) ? 'admin_import_err_ressource' : null,
            'resa_type' === $field => null === $this->types->findOneBy(['letter' => $value]) ? 'admin_import_err_type_reservation' : null,
            default => null,
        };
        if (null !== $problem) {
            throw new ApiProblem(422, $problem);
        }
    }

    public function checkRow(array $row, ImportContext $context): void
    {
        $this->checkPlace($this->room($row), $this->range($row), $context);
    }

    public function exists(array $row): bool
    {
        return false;
    }

    protected function save(array $row, ImportContext $context): void
    {
        [$room, $range] = [$this->room($row), $this->range($row)];
        $this->lock->during(function () use ($row, $room, $range, $context): void {
            // Une ligne précédente du fichier a pu prendre la place
            $this->checkPlace($room, $range, $context);
            $booking = new Booking($room, $range->start, $range->end, $context->user->getUserIdentifier());
            $booking->describe(new BookingContent($row['resa_description'], $row['resa_description'], $row['resa_type'], $context->user->getUserIdentifier()));
            $this->entityManager->persist($booking);
            $this->entityManager->flush();
            $this->history->add($booking, BookingAction::Created, $context->user);
        });
    }

    private function checkPlace(Room $room, TimeRange $range, ImportContext $context): void
    {
        if ($range->seconds() <= 0) {
            throw new ApiProblem(422, 'admin_import_err_plage');
        }
        $this->places->verifyOpening($range, $room->area());
        $this->places->verifyDelays($range, $room, $context->access, false);
        if ([] !== $this->bookings->between([$room], $range->start->getTimestamp(), $range->end->getTimestamp())) {
            throw new ApiProblem(422, 'admin_import_err_occupe');
        }
    }

    /** @param array<string, string> $row */
    private function room(array $row): Room
    {
        return $this->rooms->named($row['resa_ressource']) ?? throw new ApiProblem(422, 'admin_import_err_ressource');
    }

    /** @param array<string, string> $row */
    private function range(array $row): TimeRange
    {
        $timezone = $this->settings->timezone();

        return new TimeRange(new \DateTimeImmutable("$row[resa_date_debut] $row[resa_heure_debut]", $timezone), new \DateTimeImmutable("$row[resa_date_fin] $row[resa_heure_fin]", $timezone));
    }
}
