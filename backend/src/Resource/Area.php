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

    #[ORM\Column(name: 'enable_periods', length: 1)]
    private string $usesPeriods = 'n';

    #[ORM\Column(name: 'display_days', length: 7)]
    private string $displayedDays = 'yyyyyyy';

    #[ORM\Column(name: 'max_booking')]
    private int $maxBookingsPerUser = -1;

    /** @var Collection<int, Site> un seul site en pratique, mais l'ancien schéma passe par une table de liaison */
    #[ORM\ManyToMany(targetEntity: Site::class)]
    #[ORM\JoinTable(name: 'j_site_area')]
    #[ORM\JoinColumn(name: 'id_area')]
    #[ORM\InverseJoinColumn(name: 'id_site')]
    private Collection $sites;

    public function __construct()
    {
        $this->sites = new ArrayCollection();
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
}
