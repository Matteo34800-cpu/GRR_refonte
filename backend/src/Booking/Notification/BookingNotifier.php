<?php

declare(strict_types=1);

namespace App\Booking\Notification;

use App\Booking\Booking;
use App\Booking\CustomField;
use App\Booking\MailRecipient;
use App\Booking\ModerationState;
use App\Localization\Locales;
use App\Mail\HtmlValue;
use App\Mail\LoggedBooking;
use App\Mail\MailQueue;
use App\Mail\MailTemplates;
use App\Resource\Room;
use App\Settings\Settings;
use App\User\User;
use App\User\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/** Prévient par mail le bénéficiaire d'une réservation, ses gestionnaires et les personnes choisies par l'administrateur. */
final readonly class BookingNotifier
{
    public function __construct(
        private BookingValues $values,
        private RoomManagers $managers,
        private UserRepository $users,
        private MailTemplates $templates,
        private MailQueue $queue,
        private Locales $locales,
        private Settings $settings,
        private EntityManagerInterface $entityManager,
        private TranslatorInterface $translator,
    ) {
    }

    public function isEnabled(): bool
    {
        return $this->settings->bool('automatic_mail');
    }

    /**
     * @param User|null                       $by    personne qui a agi, null pour une tâche automatique
     * @param array<string, string|HtmlValue> $extra codes propres à cette occasion
     */
    public function notify(NotificationKind $kind, Booking $booking, ?User $by = null, ?Room $previousRoom = null, array $extra = []): void
    {
        if (!$this->isEnabled()) {
            return;
        }
        $locale = $by?->locale() ?: $this->locales->default();
        $values = [...$this->values->of($booking, $by, $locale, $previousRoom), ...$extra];
        $sender = $kind->isFromSite() ? null : $by?->email();
        $beneficiary = $this->beneficiaryEmail($booking);
        if (NotificationKind::Late === $kind && null !== $beneficiary) {
            $values['maildestinataire'] = $this->translator->trans('un_email_envoye', locale: $locale).$beneficiary;
        }

        foreach ($this->recipients($kind, $booking, $by, $beneficiary) as [$recipient, $emails, $reason]) {
            $values['raisonmail'] = null === $reason ? '' : $this->translator->trans($reason, locale: $locale);
            $message = $this->templates->fill("resa_{$kind->value}_$recipient->value", $locale, $values);
            if (null !== $message && [] !== $emails) {
                $this->queue->add($message, $emails, $sender ?: null, new LoggedBooking($booking->id(), $recipient->value));
            }
        }
    }

    /** Adresse où prévenir le bénéficiaire, null s'il ne peut pas l'être. */
    public function beneficiaryEmail(Booking $booking): ?string
    {
        if ('' === $booking->beneficiaryLogin()) {
            return $booking->externalBeneficiaryEmail() ?: null;
        }
        $user = $this->users->findOneBy(['login' => $booking->beneficiaryLogin()]);

        return true === $user?->canBeNotified() ? $user->email() : null;
    }

    /** @return iterable<array{MailRecipient, list<string>, ?string}> à quel titre, à quelles adresses et pour quelle raison */
    private function recipients(NotificationKind $kind, Booking $booking, ?User $by, ?string $beneficiary): iterable
    {
        yield [MailRecipient::Administrator, [...$this->managers->followersOf($booking->room()), ...$this->fieldEmails($booking)], 'mail_raison_5'];

        $isTheirOwnAction = $kind->isKnownToActor() && $booking->isFor($by) && !$this->settings->bool('send_always_mail_to_creator');
        if (null !== $beneficiary && !$isTheirOwnAction) {
            yield [MailRecipient::Beneficiary, [$beneficiary], 'mail_raison_6'];
        }

        $isAboutModeration = ModerationState::None !== $booking->moderation() && \in_array($kind, [NotificationKind::Changed, NotificationKind::Deleted], true);
        if ($isAboutModeration || NotificationKind::AwaitingModeration === $kind || NotificationKind::Late === $kind) {
            ['emails' => $emails, 'reason' => $reason] = $this->managers->toNotify($booking->room());
            yield [MailRecipient::Manager, $emails, $reason];
        }
    }

    /** @return list<string> adresses liées aux champs additionnels remplis */
    private function fieldEmails(Booking $booking): array
    {
        $emails = [];
        foreach ($this->entityManager->getRepository(CustomField::class)->findBy(['areaId' => $booking->room()->area()->id()]) as $field) {
            if (!\in_array($booking->customFieldValue($field->id()), ['', '0'], true)) {
                array_push($emails, ...$field->notifiedEmails());
            }
        }

        return $emails;
    }
}
