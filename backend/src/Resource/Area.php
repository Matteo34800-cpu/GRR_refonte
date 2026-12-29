<?php

declare(strict_types=1);

namespace App\Resource;

use App\Shared\Text\StoredText;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/** Domaine : un ensemble de ressources qui partagent les mêmes horaires. */
#[ORM\Entity(repositoryClass: AreaRepository::class)]
#[ORM\Table(name: 'area')]
class Area
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private int $id;

    #[ORM\Column(name: 'area_name', length: 30)]
    private string $name = '';

    #[ORM\Column(length: 1)]
    private string $access = '';

    #[ORM\Column(name: 'order_display')]
    private int $position = 0;

    #[ORM\Column(name: 'ip_adr', length: 15)]
    private string $ipAddress = '';

    #[ORM\Column(name: 'morningstarts_area')]
    private int $openingHour = 0;

    #[ORM\Column(name: 'eveningends_area')]
    private int $closingHour = 0;

    #[ORM\Column(name: 'eveningends_minutes_area')]
    private int $closingMinutes = 0;

    #[ORM\Column(name: 'resolution_area')]
    private int $slotSeconds = 0;

    #[ORM\Column(name: 'weekstarts_area')]
    private int $weekStart = 0;

    #[ORM\Column(name: 'twentyfourhour_format_area')]
    private int $twentyFourHourFormat = 0;

    /** « y » : les horaires de l'ancien fichier de configuration s'appliquaient. */
    #[ORM\Column(name: 'calendar_default_values', length: 1)]
    private string $usesDefaultSchedule = 'n';

    #[ORM\Column(name: 'enable_periods', length: 1)]
    private string $usesPeriods = 'n';

    #[ORM\Column(name: 'display_days', length: 7)]
    private string $displayedDays = 'yyyyyyy';

    #[ORM\Column(name: 'max_booking')]
    private int $maxBookingsPerUser = -1;

    /** Durée proposée pour une nouvelle réservation ; 0 : un créneau. */
    #[ORM\Column(name: 'duree_par_defaut_reservation_area')]
    private int $defaultDuration = 0;

    #[ORM\Column(name: 'duree_max_resa_area')]
    private int $maxDuration = -1;

    #[ORM\Column(name: 'duree_max_periodicite')]
    private int $maxSeriesDays = -1;

    #[ORM\Column(name: 'id_type_par_defaut')]
    private int $defaultBookingType = -1;

    #[ORM\Column(name: 'access_file', nullable: true)]
    private ?int $acceptsAttachments = 0;

    #[ORM\Column(name: 'user_right', nullable: true)]
    private ?int $minimumLevelToSeeAttachments = 1;

    #[ORM\Column(name: 'upload_file', nullable: true)]
    private ?int $minimumLevelToAttach = 1;

    #[ORM\Column(name: 'description_breve', nullable: true)]
    private ?int $titlePolicy = 1;

    #[ORM\Column(name: 'description_complete', nullable: true)]
    private ?int $descriptionPolicy = 0;

    /** @var Collection<int, Site> un seul site en pratique, mais l'ancien schéma passe par une table de liaison */
    #[ORM\ManyToMany(targetEntity: Site::class)]
    #[ORM\JoinTable(name: 'j_site_area')]
    #[ORM\JoinColumn(name: 'id_area')]
    #[ORM\InverseJoinColumn(name: 'id_site')]
    private Collection $sites;

    public function __construct(AreaDetails $details)
    {
        $this->sites = new ArrayCollection();
        $this->configure($details);
    }

    public function configure(AreaDetails $details): void
    {
        $this->rename($details->name);
        $this->position = $details->position;
        $this->access = $details->isRestricted ? 'r' : 'a';
        $this->weekStart = $details->weekStart;
        $this->displayedDays = implode('', array_map(static fn (int $day): string => \in_array($day, $details->displayedDays, true) ? 'y' : 'n', range(0, 6)));
        $this->usesDefaultSchedule = 'n';
        $this->usesPeriods = $details->usesPeriods ? 'y' : 'n';
        $this->openingHour = $details->openingHour;
        $this->closingHour = $details->closingHour;
        $this->closingMinutes = $details->closingMinutes;
        $this->slotSeconds = $details->slotSeconds;
        $this->defaultDuration = $details->defaultDuration;
        $this->twentyFourHourFormat = $details->usesTwentyFourHourFormat ? 1 : 0;
        $this->titlePolicy = $details->titlePolicy;
        $this->descriptionPolicy = $details->descriptionPolicy;
        $this->acceptsAttachments = $details->acceptsAttachments ? 1 : 0;
        $this->minimumLevelToSeeAttachments = $details->minimumLevelToSeeAttachments;
        $this->minimumLevelToAttach = $details->minimumLevelToAttach;
        $this->ipAddress = StoredText::encode($details->ipAddress, 15);
        $this->maxBookingsPerUser = $details->maxBookingsPerUser;
        $this->maxDuration = $details->maxDuration;
        $this->maxSeriesDays = $details->maxSeriesDays;
    }

    /** @param list<string> $periods intitulés des créneaux, enregistrés à part */
    public function details(array $periods = []): AreaDetails
    {
        return new AreaDetails(
            name: $this->name(),
            position: $this->position,
            isRestricted: $this->isRestricted(),
            weekStart: $this->weekStart,
            displayedDays: $this->displayedDays(),
            usesPeriods: $this->usesPeriods(),
            periods: $periods,
            openingHour: $this->openingHour,
            closingHour: $this->closingHour,
            closingMinutes: $this->closingMinutes,
            slotSeconds: $this->slotSeconds,
            defaultDuration: $this->defaultDuration(),
            usesTwentyFourHourFormat: $this->usesTwentyFourHourFormat(),
            titlePolicy: $this->titlePolicy()->value,
            descriptionPolicy: $this->descriptionPolicy()->value,
            acceptsAttachments: $this->acceptsAttachments(),
            minimumLevelToSeeAttachments: $this->minimumLevelToSeeAttachments(),
            minimumLevelToAttach: $this->minimumLevelToAttach(),
            ipAddress: StoredText::decode($this->ipAddress),
            maxBookingsPerUser: $this->maxBookingsPerUser,
            maxDuration: $this->maxDuration,
            maxSeriesDays: $this->maxSeriesDays,
        );
    }

    public function rename(string $name): void
    {
        $this->name = StoredText::encode($name, 30);
    }

    public function moveTo(Site $site): void
    {
        $this->sites->clear();
        $this->sites->add($site);
    }

    public function id(): int
    {
        return $this->id;
    }

    public function name(): string
    {
        return StoredText::decode($this->name);
    }

    public function isRestricted(): bool
    {
        return 'r' === $this->access;
    }

    public function acceptsAttachments(): bool
    {
        return 1 === $this->acceptsAttachments;
    }

    public function minimumLevelToSeeAttachments(): int
    {
        return $this->minimumLevelToSeeAttachments ?? 1;
    }

    public function minimumLevelToAttach(): int
    {
        return $this->minimumLevelToAttach ?? 1;
    }

    public function site(): ?Site
    {
        return $this->sites->first() ?: null;
    }

    public function position(): int
    {
        return $this->position;
    }

    /** Domaine proposé d'office aux postes qui ont cette adresse. */
    public function ipAddress(): string
    {
        return $this->ipAddress;
    }

    public function openingHour(): int
    {
        return $this->openingHour;
    }

    public function closingHour(): int
    {
        return $this->closingHour;
    }

    public function closingMinutes(): int
    {
        return $this->closingMinutes;
    }

    /** Durée du plus petit créneau réservable. Les créneaux intitulés sont enregistrés comme des minutes. */
    public function bookingUnit(): int
    {
        return $this->usesPeriods() ? 60 : max(1, $this->slotSeconds);
    }

    public function slotSeconds(): int
    {
        return $this->slotSeconds;
    }

    /** Les créneaux sont-ils des intitulés (« M1 », « M2 »…) plutôt que des heures ? */
    public function usesPeriods(): bool
    {
        return 'y' === $this->usesPeriods;
    }

    public function usesTwentyFourHourFormat(): bool
    {
        return 0 !== $this->twentyFourHourFormat;
    }

    /** Premier jour affiché dans une semaine : 0 pour dimanche, 1 pour lundi… */
    public function weekStart(): int
    {
        return $this->weekStart;
    }

    /** @return list<int> jours affichés, 0 pour dimanche */
    public function displayedDays(): array
    {
        return array_values(array_filter(range(0, 6), fn (int $day): bool => 'n' !== ($this->displayedDays[$day] ?? 'y')));
    }

    /** -1 : pas de limite. */
    public function maxBookingsPerUser(): int
    {
        return $this->maxBookingsPerUser;
    }

    /** Durée en secondes proposée pour une nouvelle réservation. */
    public function defaultDuration(): int
    {
        return $this->defaultDuration ?: $this->slotSeconds;
    }

    /** En minutes, ou en jours si le domaine utilise des créneaux intitulés. -1 : pas de limite. */
    public function maxDuration(): int
    {
        return $this->maxDuration;
    }

    /** Étendue maximale d'une série en jours ; 0 : pas de série, -1 : pas de limite. */
    public function maxSeriesDays(): int
    {
        return $this->maxSeriesDays;
    }

    /** Identifiant du type de réservation proposé d'office ; -1 : aucun. */
    public function defaultBookingType(): int
    {
        return $this->defaultBookingType;
    }

    public function offerByDefault(?int $bookingType): void
    {
        $this->defaultBookingType = $bookingType ?? -1;
    }

    public function titlePolicy(): TitlePolicy
    {
        return TitlePolicy::tryFrom($this->titlePolicy ?? 1) ?? TitlePolicy::Required;
    }

    public function descriptionPolicy(): DescriptionPolicy
    {
        return DescriptionPolicy::tryFrom($this->descriptionPolicy ?? 0) ?? DescriptionPolicy::Optional;
    }
}
