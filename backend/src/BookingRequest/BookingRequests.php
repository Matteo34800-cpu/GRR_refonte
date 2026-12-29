<?php

declare(strict_types=1);

namespace App\BookingRequest;

use App\Access\AccessLevel;
use App\Access\UserAccess;
use App\Booking\Booking;
use App\Booking\BookingAction;
use App\Booking\BookingContent;
use App\Booking\BookingHistory;
use App\Booking\BookingRepository;
use App\Booking\BookingSaved;
use App\Booking\BookingTime;
use App\Booking\BookingType;
use App\Booking\BookingTypeRepository;
use App\Booking\Editing\BookingLock;
use App\Resource\Area;
use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use App\User\User;
use App\User\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Psr\EventDispatcher\EventDispatcherInterface;

/** Une demande n'apparaît pas dans les plannings : un gestionnaire de la ressource l'accepte, ce qui crée la réservation, ou la refuse. */
final readonly class BookingRequests
{
    private const TITLE_LENGTH = 80;

    public function __construct(
        private EntityManagerInterface $entityManager,
        private BookingRepository $bookings,
        private BookingTypeRepository $types,
        private UserRepository $users,
        private BookingHistory $history,
        private BookingLock $lock,
        private BookingTime $time,
        private RequestMailer $mailer,
        private Settings $settings,
        private EventDispatcherInterface $events,
        private ClockInterface $clock,
    ) {
    }

    public function submit(BookingRequest $request, string $locale): void
    {
        $this->entityManager->persist($request);
        $this->entityManager->flush();
        $this->mailer->announce($request, $locale);
    }

    /** @return list<BookingRequest> demandes que cette personne peut traiter, les plus proches d'abord */
    public function pending(UserAccess $access): array
    {
        if (!$access->highestLevel()->atLeast(AccessLevel::RoomManager)) {
            return [];
        }
        $requests = $this->entityManager->getRepository(BookingRequest::class)->findBy(['status' => RequestStatus::Pending->value], ['start' => 'ASC']);

        return array_values(array_filter($requests, static fn (BookingRequest $request): bool => self::isManagedBy($access, $request)));
    }

    public function isPlaceTaken(BookingRequest $request): bool
    {
        return [] !== $this->bookings->between([$request->room()], $request->start(), $request->end());
    }

    /** @throws ApiProblem si la place n'est plus libre */
    public function accept(int $id, User $manager, UserAccess $access): void
    {
        $this->lock->during(function () use ($id, $manager, $access): void {
            $request = $this->find($id, $access);
            if ($this->isPlaceTaken($request)) {
                throw new ApiProblem(409, 'demande_resa_creneau_occupe');
            }
            $type = $this->typeFor($request->room()->area()) ?? throw new ApiProblem(422, 'demande_resa_aucun_type');
            $booking = $this->entityManager->wrapInTransaction(function () use ($request, $manager, $type): Booking {
                $booking = new Booking($request->room(), $this->time->local($request->start()), $this->time->local($request->end()), $manager->getUserIdentifier());
                $booking->describe($this->contentOf($request, $type));
                $this->entityManager->persist($booking);
                $this->entityManager->flush();
                $this->history->add($booking, BookingAction::Created, $manager);
                $request->accept($manager, $booking, $this->clock->now());

                return $booking;
            });
            // Le demandeur reçoit déjà le mail d'acceptation
            $this->events->dispatch(new BookingSaved($booking, BookingAction::Created, $manager, false));
            $this->mailer->announceDecision($request);
        });
    }

    public function refuse(int $id, User $manager, UserAccess $access, string $reason): void
    {
        $request = $this->find($id, $access);
        $request->refuse($manager, $reason, $this->clock->now());
        $this->entityManager->flush();
        $this->mailer->announceDecision($request);
    }

    private function find(int $id, UserAccess $access): BookingRequest
    {
        $request = $this->entityManager->find(BookingRequest::class, $id);
        // Quelqu'un d'autre vient peut-être de la traiter
        if (null !== $request) {
            $this->entityManager->refresh($request);
        }
        if (null === $request || !$request->isPending() || !self::isManagedBy($access, $request)) {
            throw new ApiProblem(404, 'demande_resa_introuvable');
        }

        return $request;
    }

    private static function isManagedBy(UserAccess $access, BookingRequest $request): bool
    {
        return $access->levelOn($request->room())->atLeast(AccessLevel::RoomManager);
    }

    private function contentOf(BookingRequest $request, BookingType $type): BookingContent
    {
        $requester = $request->requester();
        $account = '' === $request->login() ? null : $this->users->findOneBy(['login' => $request->login()]);

        return new BookingContent(
            title: mb_substr(trim((string) preg_replace('/\s+/u', ' ', $request->subject())), 0, self::TITLE_LENGTH),
            description: $request->subject(),
            typeLetter: $type->letter(),
            beneficiary: $account?->getUserIdentifier() ?? '',
            externalName: null === $account ? $requester->fullName() : '',
            externalEmail: null === $account ? $requester->email : '',
        );
    }

    /** Type choisi par l'administrateur pour les demandes, sinon celui du domaine, sinon le premier proposé. */
    private function typeFor(Area $area): ?BookingType
    {
        $types = $this->types->usedIn($area);
        foreach ([$this->settings->int('demande_resa_type'), $area->defaultBookingType()] as $preferred) {
            foreach ($types as $type) {
                if ($type->id() === $preferred) {
                    return $type;
                }
            }
        }

        return $types[0] ?? null;
    }
}
