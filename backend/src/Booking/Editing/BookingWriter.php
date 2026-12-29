<?php

declare(strict_types=1);

namespace App\Booking\Editing;

use App\Access\AccessLevel;
use App\Booking\Booking;
use App\Booking\BookingAction;
use App\Booking\BookingContent;
use App\Booking\BookingHistory;
use App\Booking\BookingSaved;
use App\Booking\BookingSeries;
use App\Booking\BookingTime;
use App\Booking\CustomField;
use App\Booking\ModerationDecisions;
use App\Booking\ModerationState;
use App\Booking\Repetition;
use App\Booking\RepetitionCalendar;
use App\Resource\Room;
use App\Shared\Database\Tables;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;

/** Enregistre une saisie déjà vérifiée. */
final readonly class BookingWriter
{
    public function __construct(
        private ContentBuilder $contents,
        private BookingHistory $history,
        private BookingTime $time,
        private RepetitionCalendar $repetitions,
        private ModerationDecisions $decisions,
        private EntityManagerInterface $entityManager,
        private Connection $connection,
        private Tables $tables,
    ) {
    }

    /**
     * @param list<TimeRange>   $occurrences
     * @param list<CustomField> $fields      champs additionnels du domaine
     */
    public function write(Submission $submission, Room $room, array $occurrences, array $fields): BookingSaved
    {
        $content = $this->contents->build($submission, $room, $fields);
        $existing = $submission->existingIn($room);
        $moderation = $this->moderation($submission, $room, $existing);
        $booking = match (true) {
            null !== $submission->input->repetition => $this->createSeries($submission, $submission->input->repetition, $room, $occurrences, $content, $moderation),
            null !== $existing => $this->change($existing, $submission, $room, $content, $moderation),
            default => $this->create($submission, $room, $occurrences[0], $content, $moderation),
        };
        $isManager = $submission->access->levelOn($room)->atLeast(AccessLevel::RoomManager);

        return new BookingSaved(
            $booking,
            null === $existing ? BookingAction::Created : BookingAction::Changed,
            $submission->user,
            !$isManager || $submission->input->notifiesBeneficiary,
        );
    }

    private function create(Submission $submission, Room $room, TimeRange $range, BookingContent $content, ModerationState $moderation, ?BookingSeries $series = null): Booking
    {
        $booking = new Booking($room, $range->start, $range->end, $submission->existingIn($room)?->creatorLogin() ?? $submission->user->getUserIdentifier());
        $booking->describe($content);
        $booking->moderate($moderation);
        if (null !== $series) {
            $booking->joinSeries($series, $submission->input->repetition->cycleDay ?? 0);
        }
        $this->entityManager->persist($booking);
        $this->entityManager->flush();
        $this->history->add($booking, BookingAction::Created, $submission->user);
        // Une série déjà acceptée puis modifiée par un gestionnaire le reste
        if (ModerationState::Accepted === $moderation) {
            $this->decisions->record($booking, $submission->user);
        }

        return $booking;
    }

    /**
     * @param list<TimeRange> $occurrences
     *
     * @return Booking la première de la série
     */
    private function createSeries(Submission $submission, Repetition $repetition, Room $room, array $occurrences, BookingContent $content, ModerationState $moderation): Booking
    {
        $series = new BookingSeries(
            $repetition,
            $room->id(),
            $submission->occurrences[0]->start,
            $submission->occurrences[0]->end,
            $this->repetitions->skipsPublicHolidays($repetition),
            $this->repetitions->skipsSchoolHolidays($repetition),
        );
        $this->entityManager->persist($series);
        $this->entityManager->flush();
        $bookings = array_map(fn (TimeRange $range): Booking => $this->create($submission, $room, $range, $content, $moderation, $series), $occurrences);
        $this->copyContentToSeries($bookings[0], $series);

        return $bookings[0];
    }

    /** L'ancienne version relit le contenu d'une série dans sa propre table. */
    private function copyContentToSeries(Booking $booking, BookingSeries $series): void
    {
        $columns = ['create_by', 'beneficiaire', 'beneficiaire_ext', 'name', 'type', 'description', 'overload_desc', 'courrier', 'nbparticipantmax'];
        $this->connection->executeStatement(\sprintf(
            'UPDATE %s series JOIN %s booking ON booking.id = ? SET %s WHERE series.id = ?',
            $this->tables->name('repeat'),
            $this->tables->name('entry'),
            implode(', ', array_map(static fn (string $column): string => "series.$column = booking.$column", $columns)),
        ), [$booking->id(), $series->id()]);
    }

    private function change(Booking $booking, Submission $submission, Room $room, BookingContent $content, ModerationState $moderation): Booking
    {
        $changes = new BookingChanges($booking, $this->time);
        $booking->move($room, $submission->occurrences[0]->start, $submission->occurrences[0]->end);
        $booking->describe($content);
        $booking->changeAlone();
        $booking->moderate($moderation);
        $this->entityManager->flush();
        $this->history->add($booking, BookingAction::Changed, $submission->user, $changes->toHtml());

        return $booking;
    }

    /** Dans une ressource modérée, tout ce que fait un simple utilisateur est à valider, même une modification. */
    private function moderation(Submission $submission, Room $room, ?Booking $existing): ModerationState
    {
        return match (true) {
            !$room->isModerated() => ModerationState::None,
            !$submission->access->levelOn($room)->atLeast(AccessLevel::RoomManager) => ModerationState::Pending,
            default => $existing?->moderation() ?? ModerationState::None,
        };
    }
}
