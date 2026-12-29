<?php

declare(strict_types=1);

namespace App\Booking\Editing;

use App\Access\AccessLevel;
use App\Access\UserAccess;
use App\Booking\Booking;
use App\Booking\BookingAction;
use App\Booking\BookingDeletion;
use App\Booking\BookingHistory;
use App\Booking\BookingRules;
use App\Booking\BookingSaved;
use App\Booking\BookingTime;
use App\Booking\BookingType;
use App\Booking\BookingTypeRepository;
use App\Booking\CustomField;
use App\Booking\ModerationState;
use App\Resource\Room;
use App\Resource\RoomRepository;
use App\Shared\Api\ApiProblem;
use App\User\User;
use Doctrine\ORM\EntityManagerInterface;
use Psr\EventDispatcher\EventDispatcherInterface;

/** Crée et modifie des réservations. */
final readonly class BookingEditor
{
    public function __construct(
        private RoomRepository $rooms,
        private BookingTypeRepository $types,
        private TimeRangeReader $timeRanges,
        private SubmissionChecks $checks,
        private ConflictFinder $conflicts,
        private ContentBuilder $contents,
        private BookingRules $rules,
        private BookingDeletion $deletion,
        private BookingHistory $history,
        private BookingTime $time,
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

    /** @return non-empty-list<Booking> une par ressource */
    public function save(BookingInput $input, ?Booking $existing, User $user, UserAccess $access): array
    {
        $submission = $this->submission($input, $existing, $user, $access);
        $fields = $this->entityManager->getRepository(CustomField::class)->findBy(['areaId' => $submission->area()->id()]);
        $this->checks->verifyRequiredTexts($submission, ...$fields);
        $this->verifyType($submission);

        $saved = $this->lock->during(function () use ($submission, $fields): array {
            $this->checks->verify($submission);
            $replaced = $this->conflictsToDelete($submission);

            return $this->entityManager->wrapInTransaction(function () use ($submission, $fields, $replaced): array {
                $this->deletion->remove($replaced, $submission->user);

                return array_map(fn (Room $room): BookingSaved => $this->write($submission, $room, $fields), $submission->rooms);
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

        return new Submission($input, $rooms, $this->timeRanges->read($input, $rooms[0]->area()), $existing, $user, $access);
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
        if (ConflictPolicy::Delete === $submission->input->conflictPolicy && $this->conflicts->canOverride($submission)) {
            return $this->conflicts->find($submission);
        }
        $this->conflicts->refuse($submission);

        return [];
    }

    /** @param list<CustomField> $fields */
    private function write(Submission $submission, Room $room, array $fields): BookingSaved
    {
        $content = $this->contents->build($submission, $room, $fields);
        $existing = $submission->existingIn($room);
        $range = $submission->range;
        if (null === $existing) {
            $booking = new Booking($room, $range->start, $range->end, $submission->user);
            $booking->describe($content);
            $booking->moderate($this->moderation($submission, $room, null));
            $this->entityManager->persist($booking);
            $this->entityManager->flush();
            $this->history->add($booking, BookingAction::Created, $submission->user);
        } else {
            $booking = $existing;
            $changes = new BookingChanges($booking, $this->time);
            $booking->move($room, $range->start, $range->end);
            $booking->describe($content);
            $booking->changeAlone();
            $booking->moderate($this->moderation($submission, $room, $booking));
            $this->entityManager->flush();
            $this->history->add($booking, BookingAction::Changed, $submission->user, $changes->toHtml());
        }
        $isManager = $submission->access->levelOn($room)->atLeast(AccessLevel::RoomManager);

        return new BookingSaved(
            $booking,
            null === $existing ? BookingAction::Created : BookingAction::Changed,
            $submission->user,
            !$isManager || $submission->input->notifiesBeneficiary,
        );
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
