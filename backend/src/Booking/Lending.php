<?php

declare(strict_types=1);

namespace App\Booking;

use App\Access\AccessLevel;
use App\Access\UserAccess;
use App\Resource\Room;
use App\Settings\Settings;
use App\User\PersonPresenter;
use App\User\UserRepository;
use Doctrine\ORM\EntityManagerInterface;

/** Suivi, par le gestionnaire, de la ressource prêtée, de sa clé et du courrier de validation. */
final readonly class Lending
{
    public function __construct(
        private BookingRepository $bookings,
        private UserRepository $users,
        private PersonPresenter $people,
        private Settings $settings,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function canTrack(UserAccess $access, Booking $booking): bool
    {
        return $booking->room()->tracksBorrowing()
            && !$booking->awaitsModeration()
            && $access->levelOn($booking->room())->atLeast(AccessLevel::RoomManager);
    }

    /** @return array<string, mixed> état actuel et choix proposés */
    public function describe(Booking $booking, UserAccess $access): array
    {
        $room = $booking->room();
        $current = $this->bookings->borrowed([$room])[0] ?? null;
        $level = $access->levelOn($room);

        return [
            // Rien n'est choisi d'avance tant qu'une autre réservation retient la ressource
            'state' => $booking->isBorrowed() || null === $current ? $booking->borrowing()->key() : null,
            'current' => null === $current ? null : [
                'bookingId' => $current->id(),
                'borrower' => '' !== $current->beneficiaryLogin()
                    ? $this->people->account($current->beneficiaryLogin(), $level)
                    : $this->people->external($current->externalBeneficiaryName(), $current->externalBeneficiaryEmail(), $level),
            ],
            'canRemind' => $this->canRemind($booking),
            'tracksKey' => $room->tracksKeys(),
            'tracksMail' => $this->settings->bool('show_courrier'),
        ];
    }

    /** Une ressource n'est prêtée que pour une réservation à la fois. Ce qui vaut null n'est pas changé. */
    public function track(Booking $booking, ?Borrowing $borrowing, ?bool $isKeyGiven, ?bool $isMailReceived): void
    {
        if (null !== $borrowing) {
            foreach ($this->bookings->borrowed([$booking->room()]) as $other) {
                $other->lend(Borrowing::Returned);
            }
            $booking->lend($borrowing);
        }
        if (null !== $isKeyGiven && $booking->room()->tracksKeys()) {
            $booking->giveKey($isKeyGiven);
        }
        if (null !== $isMailReceived && $this->settings->bool('show_courrier')) {
            $booking->receiveMail($isMailReceived);
        }
        $this->entityManager->flush();
    }

    /** Quand une ressource n'est plus suivie, tout ce qui était prêté est considéré comme rendu. */
    public function returnEverythingUntracked(Room $room): void
    {
        $this->bookings->returnAll($room, keys: !$room->tracksKeys(), loans: !$room->tracksBorrowing());
    }

    /** Il faut pouvoir écrire à l'emprunteur. */
    public function canRemind(Booking $booking): bool
    {
        $email = '' !== $booking->beneficiaryLogin()
            ? $this->users->findOneBy(['login' => $booking->beneficiaryLogin()])?->email() ?? ''
            : $booking->externalBeneficiaryEmail();

        return '' !== $email && $this->settings->bool('automatic_mail');
    }
}
