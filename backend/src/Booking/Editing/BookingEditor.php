<?php

declare(strict_types=1);

namespace App\Booking\Editing;

use App\Access\UserAccess;
use App\Booking\Booking;
use App\Booking\BookingDeletion;
use App\Booking\BookingRules;
use App\Booking\BookingSaved;
use App\Booking\BookingType;
use App\Booking\BookingTypeRepository;
use App\Booking\CustomField;
use App\Booking\DeletionCause;
use App\Booking\DeletionScope;
use App\Booking\RepetitionCalendar;
use App\Resource\Area;
use App\Resource\Room;
use App\Resource\RoomRepository;
use App\Shared\Api\ApiProblem;
use App\User\User;
use Doctrine\ORM\EntityManagerInterface;
use Psr\EventDispatcher\EventDispatcherInterface;

/** Crée et modifie des réservations. */
final readonly class BookingEditor
{
    private const MAX_OCCURRENCES = 365;

    public function __construct(
        private RoomRepository $rooms,
        private BookingTypeRepository $types,
        private TimeRangeReader $timeRanges,
        private SubmissionChecks $checks,
        private ConflictFinder $conflicts,
        private BookingWriter $writer,
        private BookingRules $rules,
        private BookingDeletion $deletion,
        private RepetitionCalendar $repetitions,
        private BookingLock $lock,
        private EntityManagerInterface $entityManager,
        private EventDispatcherInterface $events,
    ) {
    }

    /** Lève un ApiProblem si la réservation serait refusée. N'enregistre rien. */
    public function check(BookingInput $input, ?Booking $existing, User $user, UserAccess $access): void
    {
        $submission = $this->submission($input, $existing, $user, $access);
        $this->checks->verify($submission);
        $this->conflicts->refuse($submission);
    }

    /** @return non-empty-list<Booking> une par ressource, la première d'une série */
    public function save(BookingInput $input, ?Booking $existing, User $user, UserAccess $access): array
    {
        $submission = $this->submission($input, $existing, $user, $access);
        $fields = $this->entityManager->getRepository(CustomField::class)->findBy(['areaId' => $submission->area()->id()]);
        $this->checks->verifyRequiredTexts($submission, ...$fields);
        $this->verifyType($submission);

        $saved = $this->lock->during(function () use ($submission, $fields): array {
            $this->checks->verify($submission);
            $occurrences = $this->allowedOccurrences($submission);
            $replaced = $this->conflictsToDelete($submission);

            return $this->entityManager->wrapInTransaction(function () use ($submission, $fields, $occurrences, $replaced): array {
                $this->deletion->remove($replaced, $submission->user);
                if ($submission->isSeries()) {
                    $this->deletion->remove($submission->freed, $submission->user, DeletionCause::Replaced);
                }

                return array_map(fn (Room $room): BookingSaved => $this->writer->write($submission, $room, $occurrences[$room->id()] ?? [], $fields), $submission->rooms);
            });
        });
        foreach ($saved as $event) {
            $this->events->dispatch($event);
        }

        return array_map(static fn (BookingSaved $event): Booking => $event->booking, $saved);
    }

    private function submission(BookingInput $input, ?Booking $existing, User $user, UserAccess $access): Submission
    {
        if (null !== $existing && !$this->rules->canChange($user, $access, $existing)) {
            throw new ApiProblem(403, 'norights');
        }
        $rooms = [];
        foreach ($input->roomIds as $id) {
            $rooms[] = $this->rooms->find($id) ?? throw new ApiProblem(422, 'choose_a_room');
        }
        if ([] === $rooms) {
            throw new ApiProblem(422, 'choose_a_room');
        }
        foreach ($rooms as $room) {
            if ($room->area() !== $rooms[0]->area()) {
                throw new ApiProblem(400, 'invalid_parameters');
            }
        }

        $freed = null === $existing ? [] : $this->freedBy($input, $existing, $user, $access);

        return new Submission($input, $rooms, $this->occurrences($input, $rooms[0]->area()), $existing, $freed, $user, $access);
    }

    /** @return list<Booking> */
    private function freedBy(BookingInput $input, Booking $existing, User $user, UserAccess $access): array
    {
        // Les réservations passées que la personne ne peut plus supprimer restent en place
        return $input->changesSeries ? $this->deletion->deletable($existing, DeletionScope::Series, $user, $access) : [$existing];
    }

    /** @return non-empty-list<TimeRange> */
    private function occurrences(BookingInput $input, Area $area): array
    {
        $range = $this->timeRanges->read($input, $area);
        if (null === $input->repetition) {
            return [$range];
        }
        $days = $this->repetitions->days($input->repetition, $range->start->setTime(0, 0), $area);
        if ([] === $days) {
            throw new ApiProblem(422, 'all_entries_in_conflict');
        }
        if (\count($days) > self::MAX_OCCURRENCES) {
            throw new ApiProblem(422, 'too_may_entrys');
        }

        return array_map($range->on(...), $days);
    }

    /**
     * Occurrences à poser dans chaque ressource : toutes, ou seulement celles qui ne gênent rien si c'est demandé.
     *
     * @return array<int, list<TimeRange>>
     */
    private function allowedOccurrences(Submission $submission): array
    {
        $skips = $this->overrides($submission, ConflictPolicy::Skip);
        $allowed = [];
        foreach ($submission->rooms as $room) {
            $allowed[$room->id()] = $skips
                ? $this->conflicts->freeOccurrences($submission, $room)
                : $submission->occurrences;
            if ([] === $allowed[$room->id()]) {
                throw new ApiProblem(422, 'all_entries_in_conflict');
            }
        }

        return $allowed;
    }

    private function overrides(Submission $submission, ConflictPolicy $policy): bool
    {
        return $policy === $submission->input->conflictPolicy && $this->conflicts->canOverride($submission);
    }

    /** Un type retiré depuis de ce domaine reste accepté sur les réservations qui l'ont déjà. */
    private function verifyType(Submission $submission): void
    {
        $letter = $submission->input->type;
        $offered = array_map(static fn (BookingType $type): string => $type->letter(), $this->types->offeredTo($submission->access, $submission->area()));
        if ([] !== $offered && !\in_array($letter, $offered, true) && $letter !== $submission->existing?->typeLetter()) {
            throw new ApiProblem(422, 'choose_a_type');
        }
    }

    /** @return list<Booking> */
    private function conflictsToDelete(Submission $submission): array
    {
        if ($this->overrides($submission, ConflictPolicy::Delete)) {
            return $this->conflicts->find($submission);
        }
        if (!$this->overrides($submission, ConflictPolicy::Skip)) {
            $this->conflicts->refuse($submission);
        }

        return [];
    }
}
