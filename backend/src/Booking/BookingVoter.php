<?php

declare(strict_types=1);

namespace App\Booking;

use App\Access\CurrentAccess;
use App\User\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Pouvoirs d'une personne sur une réservation. Les règles elles-mêmes sont dans BookingRules et Moderation.
 *
 * @extends Voter<string, Booking>
 */
final class BookingVoter extends Voter
{
    public const OPEN = 'BOOKING_OPEN';
    public const COPY = 'BOOKING_COPY';
    public const CHANGE = 'BOOKING_CHANGE';
    /** Changer de place ou de durée à la souris, dans un planning. */
    public const DRAG = 'BOOKING_DRAG';
    public const DELETE = 'BOOKING_DELETE';
    public const MODERATE = 'BOOKING_MODERATE';
    public const PARTICIPATE = 'BOOKING_PARTICIPATE';
    public const REGISTER_OTHERS = 'BOOKING_REGISTER_OTHERS';
    public const SEE_ATTACHMENTS = 'BOOKING_SEE_ATTACHMENTS';
    public const ATTACH = 'BOOKING_ATTACH';
    public const DELETE_ATTACHMENTS = 'BOOKING_DELETE_ATTACHMENTS';
    public const SEE_HISTORY = 'BOOKING_SEE_HISTORY';
    public const TRACK_LENDING = 'BOOKING_TRACK_LENDING';
    public const WRITE_CONFIRMATION = 'BOOKING_WRITE_CONFIRMATION';

    private const ALL = [
        self::OPEN, self::COPY, self::CHANGE, self::DRAG, self::DELETE, self::MODERATE, self::PARTICIPATE, self::REGISTER_OTHERS,
        self::SEE_ATTACHMENTS, self::ATTACH, self::DELETE_ATTACHMENTS, self::SEE_HISTORY, self::TRACK_LENDING, self::WRITE_CONFIRMATION,
    ];

    public function __construct(private readonly CurrentAccess $access, private readonly BookingRules $rules, private readonly Moderation $moderation)
    {
    }

    public function supportsAttribute(string $attribute): bool
    {
        return \in_array($attribute, self::ALL, true);
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $this->supportsAttribute($attribute) && $subject instanceof Booking;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();
        $user = $user instanceof User ? $user : null;
        $access = $this->access->of($user);

        return match ($attribute) {
            self::OPEN => $this->rules->canOpen($user, $access, $subject),
            self::COPY => $this->rules->canOpen($user, $access, $subject) && $this->rules->canBook($user, $access, $subject->room()),
            self::CHANGE => $this->rules->canChange($user, $access, $subject),
            self::DRAG => $this->rules->canDrag($user),
            self::DELETE => $this->rules->canDelete($user, $access, $subject),
            self::MODERATE => $this->moderation->canModerate($access, $subject),
            self::PARTICIPATE => $this->rules->canParticipate($user, $access, $subject),
            self::REGISTER_OTHERS => $this->rules->canRegisterOthers($user, $access, $subject),
            self::SEE_ATTACHMENTS => $this->rules->canSeeAttachments($access, $subject->room()),
            self::ATTACH => $this->rules->canAttach($user, $access, $subject),
            self::DELETE_ATTACHMENTS => $this->rules->canDeleteAttachments($user, $access, $subject),
            self::SEE_HISTORY => $this->rules->canSeeHistory($access, $subject),
            self::TRACK_LENDING => $this->rules->canTrackLending($access, $subject),
            self::WRITE_CONFIRMATION => $this->rules->canWriteConfirmation($access, $subject),
            default => false,
        };
    }
}
