<?php

declare(strict_types=1);

namespace App\Administration\Settings;

use App\Access\AccessLevel;
use App\Account\PlaceChoices;
use App\Administration\AdminPage;
use App\Booking\BookingPurge;
use App\Booking\BookingType;
use App\Booking\BookingTypeRepository;
use App\Calendar\BookingPeriod;
use App\Content\ContentPages;
use App\Planning\BookingField;
use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use App\User\Preferences;
use App\User\User;
use Symfony\Component\HttpFoundation\InputBag;

/** Règles des réservations, fonctions proposées et présentation des plannings. */
final readonly class BookingSettings extends SettingsForm
{
    /** Personnes à qui les plannings montrent plus ou moins d'informations : non connecté, visiteur, usager, gestionnaire, administrateur. */
    private const AUDIENCES = ['nc', 'vi', 'us', 'gr', 'ad'];
    private const NOT_SIGNED_IN = ['nc', 'vi'];

    /** Texte affiché avant le formulaire de demande de réservation. */
    private const INTRODUCTION = 'contactresa';

    public function __construct(Settings $settings, private BookingTypeRepository $types, private PlaceChoices $places, private ContentPages $pages, private BookingPurge $purge, private BookingPeriod $period)
    {
        parent::__construct($settings);
    }

    public function page(): AdminPage
    {
        return AdminPage::BookingSettings;
    }

    protected function fields(): array
    {
        $level = Field::choice(array_column(AccessLevel::cases(), 'value'));

        return [
            'visu_fiche_description' => $level,
            'acces_fiche_reservation' => $level,
            'acces_config' => Field::choice([3, 4, 5, 6]),
            'allow_user_delete_after_begin' => Field::choice([0, 1, 2]),
            'allow_gestionnaire_modify_del' => Field::choice([0, 1], 1),
            // -1 : sans limite
            'UserAllRoomsMaxBooking' => Field::number(min: -1, default: -1),
            'select_date_directe' => Field::toggle(true),
            'periodicite' => Field::toggle(true),
            'periodicite_hors_feries' => Field::toggle(true),
            'periodicite_hors_vacances' => Field::toggle(true),
            'show_courrier' => Field::toggle(),
            'fct_echange_resa' => Field::toggle(),
            'fct_drag_drop' => Field::toggle(),
            'jours_cycles_actif' => Field::toggle(),
            'mail_etat_destinataire' => Field::choice([0, 1, 2]),
            'mail_destinataire' => Field::text(),
            'mail_user_destinataire' => Field::toggle(),
            'mail_contact_resa_captcha' => Field::toggle(),
            // 0 : le type par défaut du domaine
            'demande_resa_type' => Field::choice([0, ...array_map(static fn (BookingType $type): int => $type->id(), $this->types->findAll())]),
            'area_list_format' => Field::choice(Preferences::LIST_TYPES, 'item'),
            'default_site' => Field::number(min: -1, default: -1),
            'default_area' => Field::number(min: -1, default: -1),
            // Ressource, ou vue de tout le domaine : voir App\Planning\HomePage
            'default_room' => Field::number(min: -4, default: -1),
            'menu_gauche' => Field::choice([0, 1, 2], 1),
            'calcul_plus_semaine_all' => Field::toggle(true),
            'calcul_plus_mois' => Field::toggle(true),
            'calcul_plus_mois2_all' => Field::toggle(true),
            // Ces trois-là cachent au lieu de montrer
            'legend' => Field::toggle(true),
            'legend_icones' => Field::toggle(true),
            'imprimante' => Field::toggle(true),
            'pdf' => Field::toggle(),
            'show_feries' => Field::toggle(),
            'show_holidays' => Field::toggle(),
            'nb_calendar' => Field::choice(range(0, 6), 1),
            'max_resa_affiche' => Field::number(min: 1, default: 11),
            'pview_new_windows' => Field::toggle(true),
            'display_level_view_entry' => Field::toggle(),
            'javascript_info_disabled' => Field::toggle(),
            'display_level_email' => $level,
            'longueur_liste_ressources_max' => Field::number(min: 1, default: 20),
            'form_layout_centered' => Field::choice([0, 1]),
            ...$this->planningFields(),
        ];
    }

    public function context(): array
    {
        return [
            'bookingTypes' => array_map(
                static fn (BookingType $type): array => ['id' => $type->id(), 'letter' => $type->letter(), 'name' => $type->name()],
                $this->types->findBy([], ['position' => 'ASC', 'letter' => 'ASC']),
            ),
            ...$this->places->all(),
        ];
    }

    public function values(): array
    {
        return [
            ...parent::values(),
            'introductionHtml' => $this->pages->find(self::INTRODUCTION)['html'] ?? '',
            ...$this->period->toArray(),
        ];
    }

    /**
     * « deletesOutsideBookings » confirme l'effacement des réservations qui sortent de la nouvelle période.
     *
     * @param InputBag<string|int|float|bool|null> $values
     */
    public function save(InputBag $values, User $user): array
    {
        $first = $this->day($values->getString('firstDay'));
        $last = $this->day($values->getString('lastDay'));
        $changesPeriod = null !== $first && null !== $last && ['firstDay' => $first->format('Y-m-d'), 'lastDay' => $last->format('Y-m-d')] !== $this->period->toArray();
        [$start, $end] = $changesPeriod ? [$first->getTimestamp(), $last->setTime(23, 59, 59)->getTimestamp()] : [0, 0];
        if ($start > $end) {
            throw new ApiProblem(422, 'title_begin_end_bookings');
        }
        $lostBookings = $changesPeriod ? $this->purge->countOutsideOf($start, $end) : 0;
        if ($lostBookings > 0 && !$values->getBoolean('deletesOutsideBookings')) {
            throw new ApiProblem(409, 'admin_confirm_change_date_bookings', details: ['lostBookings' => $lostBookings]);
        }

        $notices = parent::save($values, $user);
        if ($values->has('introductionHtml')) {
            $this->pages->write(self::INTRODUCTION, trim($values->getString('introductionHtml')));
        }
        if ($changesPeriod) {
            $this->settings->writeAll(['begin_bookings' => (string) $start, 'end_bookings' => (string) $end]);
            $this->purge->outsideOf($start, $end);
        }

        return $notices;
    }

    private function day(string $text): ?\DateTimeImmutable
    {
        if ('' === $text) {
            return null;
        }
        $day = \DateTimeImmutable::createFromFormat('!Y-m-d', $text, $this->settings->timezone());

        return $day && $day->format('Y-m-d') === $text ? $day : throw new ApiProblem(422, 'invalid_parameters');
    }

    /** @return array<string, Field> 0 : caché, 1 : dans la case, 2 : dans l'infobulle */
    private function planningFields(): array
    {
        $fields = [];
        foreach (BookingField::cases() as $information) {
            foreach (self::AUDIENCES as $audience) {
                // Une personne connectée voit toujours les horaires
                $isAlwaysShown = BookingField::Hours === $information && !\in_array($audience, self::NOT_SIGNED_IN, true);
                $fields["display_{$information->value}_$audience"] = Field::choice($isAlwaysShown ? [1, 2] : [0, 1, 2]);
            }
        }

        return $fields;
    }
}
