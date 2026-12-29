<?php

declare(strict_types=1);

namespace App\Booking\Notification;

use App\Booking\Booking;
use App\Booking\BookingSeries;
use App\Booking\BookingTime;
use App\Booking\BookingTypeRepository;
use App\Booking\CustomField;
use App\Booking\RepetitionRule;
use App\Mail\HtmlValue;
use App\Resource\Area;
use App\Resource\Room;
use App\Settings\Settings;
use App\Shared\Text\BbCode;
use App\User\User;
use App\User\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/** Remplace les codes des modèles de mails par ce qui concerne une réservation. */
final readonly class BookingValues
{
    private const WEEKS = [1 => 'every_week', 2 => 'week_1_of_2', 3 => 'week_1_of_3', 4 => 'week_1_of_4', 5 => 'week_1_of_5'];

    public function __construct(
        private BookingTypeRepository $types,
        private UserRepository $users,
        private BookingTime $time,
        private EntityManagerInterface $entityManager,
        private Settings $settings,
        private TranslatorInterface $translator,
    ) {
    }

    /** @return array<string, string|HtmlValue> */
    public function of(Booking $booking, ?User $by, string $locale, ?Room $previousRoom = null): array
    {
        $room = $booking->room();
        $area = $room->area();
        $t = fn (string $key): string => $this->translator->trans($key, locale: $locale);
        $title = BbCode::strip($booking->title());
        $description = BbCode::strip($booking->description());

        return [
            'identifiantuser' => $by?->getUserIdentifier() ?? '',
            'logincompletuser' => null === $by ? '' : self::nameAndEmail($by->fullName(), $by->email()),
            'identifiantbeneficiaire' => $booking->beneficiaryLogin(),
            'logincompletbeneficiaire' => $this->beneficiary($booking, $t),
            'domaine' => $area->name(),
            'ressource' => (null === $previousRoom || $previousRoom === $room ? '' : $previousRoom->name().' => ').$room->name(),
            'ressourcedescription' => $room->description(),
            'ressourcecomment' => new HtmlValue($room->commentHtml()),
            'ressourcecapacity' => (string) $room->capacity(),
            'resanom' => '' === $title ? $t('entryid').$booking->id() : "{$t('namebooker')} {$t('deux_points')} $title",
            'resadescription' => '' === $description ? '' : "{$t('description')} $description\n",
            'resadatedebut' => $this->moment($this->time->start($booking->start(), $area), $area, $locale),
            'resadatefin' => $this->moment($this->time->end($booking->end(), $area), $area, $locale),
            'resaduree' => implode(', ', array_map(static fn (array $part): string => "{$part['count']} {$t($part['unit'])}", $this->time->duration($booking->start(), $booking->end(), $area))),
            'resatype' => ($this->types->byLetter()[$booking->typeLetter()] ?? null)?->name() ?? "?{$booking->typeLetter()}?",
            'resachampsadditionnels' => $this->customFields($booking, $t),
            'resaperiodique' => $this->repetition($booking, $locale, $t),
            'resaconfirmation' => null === $booking->confirmBefore() ? '' : "*** {$t('reservation_a_confirmer_au_plus_tard_le')} {$this->day($booking->confirmBefore(), $locale)} ***\n",
            'enattentemoderation' => $booking->awaitsModeration() ? " ({$t('en_attente_moderation')})" : '',
            'urldetail' => $this->settings->siteUrl("vuereservation?id={$booking->id()}"),
            'decisionmoderation' => '',
            'decisionmotif' => '',
            'maildestinataire' => '',
        ];
    }

    /** @param callable(string): string $t */
    private function beneficiary(Booking $booking, callable $t): string
    {
        if ('' === $booking->beneficiaryLogin()) {
            return self::nameAndEmail($booking->externalBeneficiaryName(), $booking->externalBeneficiaryEmail());
        }
        $user = $this->users->findOneBy(['login' => $booking->beneficiaryLogin()]);

        return null === $user ? $t('utilisateur_inconnu').$booking->beneficiaryLogin() : self::nameAndEmail($user->fullName(), $user->email());
    }

    private static function nameAndEmail(string $name, string $email): string
    {
        return '' === $email ? $name : "$name ($email)";
    }

    /** @param callable(string): string $t */
    private function customFields(Booking $booking, callable $t): string
    {
        $lines = '';
        foreach ($this->entityManager->getRepository(CustomField::class)->findBy(['areaId' => $booking->room()->area()->id()], ['name' => 'ASC']) as $field) {
            $value = $booking->customFieldValue($field->id());
            if ($field->isShownInMails() && '' !== $value) {
                $lines .= $field->name().$t('deux_points').BbCode::strip($value)."\n";
            }
        }

        return $lines;
    }

    /** @param callable(string): string $t */
    private function repetition(Booking $booking, string $locale, callable $t): string
    {
        $series = null === $booking->seriesId() ? null : $this->entityManager->find(BookingSeries::class, $booking->seriesId());
        $rule = $series?->rule();
        if (null === $series || null === $rule) {
            return '';
        }
        $label = RepetitionRule::Weekly === $rule ? self::WEEKS[$series->weeksInterval()] ?? 'every_week' : "rep_type_$rule->value";
        $lines = ["{$t('rep_type')} {$t($label)}"];
        if (RepetitionRule::Weekly === $rule && [] !== $series->weekdays()) {
            // Le 4 janvier 1970 était un dimanche
            $names = array_map(static fn (int $weekday): string => self::format(new \DateTimeImmutable(\sprintf('1970-01-%02d', 4 + $weekday)), 'EEEE', $locale), $series->weekdays());
            $lines[] = "{$t('rep_rep_day')} ".implode(' ', $names);
        }
        if (RepetitionRule::CycleDay === $rule && $this->settings->bool('jours_cycles_actif')) {
            $lines[] = "{$t('rep_type_6')}{$t('deux_points')}{$booking->cycleDay()}";
        }
        $lines[] = "{$t('rep_end_date')} {$this->day($series->lastDay(), $locale)}";

        return implode("\n", $lines)."\n";
    }

    /** @param array{date: string, time: string} $moment */
    private function moment(array $moment, Area $area, string $locale): string
    {
        $day = self::format(new \DateTimeImmutable($moment['date']), 'EEEE dd MMMM y', $locale);

        return $area->usesPeriods() ? "{$moment['time']}, $day" : "$day - {$moment['time']}";
    }

    private function day(int $timestamp, string $locale): string
    {
        return self::format($this->time->local($timestamp), 'EEEE dd MMMM y', $locale);
    }

    private static function format(\DateTimeInterface $date, string $pattern, string $locale): string
    {
        return (string) \IntlDateFormatter::formatObject($date, $pattern, $locale);
    }
}
