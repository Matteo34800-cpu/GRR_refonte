<?php

declare(strict_types=1);

namespace App\Resource;

use App\Shared\Text\StoredText;
use Doctrine\ORM\Mapping as ORM;

/** Ressource réservable : une salle, un véhicule, un appareil… */
#[ORM\Entity(repositoryClass: RoomRepository::class)]
#[ORM\Table(name: 'room')]
class Room
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private int $id;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'area_id', nullable: false)]
    private Area $area;

    #[ORM\Column(name: 'room_name', length: 60)]
    private string $name = '';

    #[ORM\Column(length: 60)]
    private string $description = '';

    #[ORM\Column]
    private int $capacity = 0;

    #[ORM\Column(name: 'max_booking')]
    private int $maxBookingsPerUser = -1;

    #[ORM\Column(name: 'statut_room', length: 1)]
    private string $available = '1';

    #[ORM\Column(name: 'show_fic_room', length: 1)]
    private string $hasSheet = 'n';

    #[ORM\Column(name: 'comment_room', type: 'text')]
    private string $comment = '';

    #[ORM\Column(name: 'picture_room', length: 50)]
    private string $mainPicture = '';

    #[ORM\Column(name: 'show_comment', length: 1)]
    private string $showsComment = 'n';

    #[ORM\Column(name: 'delais_max_resa_room')]
    private int $maxDaysAhead = -1;

    #[ORM\Column(name: 'delais_min_resa_room')]
    private int $minMinutesAhead = 0;

    #[ORM\Column(name: 'allow_action_in_past', length: 1)]
    private string $allowsPast = 'n';

    /** Les simples utilisateurs ne peuvent alors ni modifier ni supprimer leurs réservations. */
    #[ORM\Column(name: 'dont_allow_modify', length: 1)]
    private string $locksBookings = 'n';

    #[ORM\Column(name: 'qui_peut_reserver_pour', length: 1)]
    private string $minimumLevelToBookForOthers = '5';

    #[ORM\Column(name: 'order_display')]
    private int $position = 0;

    #[ORM\Column(name: 'delais_option_reservation')]
    private int $confirmationDays = 0;

    #[ORM\Column(name: 'moderate', nullable: true)]
    private ?bool $moderated = false;

    #[ORM\Column(name: 'active_ressource_empruntee', length: 1)]
    private string $tracksBorrowing = 'y';

    #[ORM\Column(name: 'active_cle', length: 1)]
    private string $tracksKeys = 'y';

    #[ORM\Column(name: 'active_participant')]
    private int $participantLevel = 0;

    #[ORM\Column(name: 'inscription_participant')]
    private int $minimumLevelToParticipate = 1;

    #[ORM\Column(name: 'nb_participant_defaut')]
    private int $defaultMaxParticipants = 0;

    /** 0 : on choisit une durée ; sinon une date et une heure de fin. */
    #[ORM\Column(name: 'type_affichage_reser')]
    private int $endInput = 0;

    #[ORM\Column(name: 'who_can_see')]
    private int $minimumLevelToSee = 0;

    #[ORM\Column(name: 'who_can_book')]
    private bool $bookableByEveryone = true;

    #[ORM\Column(name: 'confidentiel_resa')]
    private bool $confidential = false;

    #[ORM\Column(name: 'couleur_active')]
    private bool $hasOwnColor = false;

    #[ORM\Column(name: 'couleur_fond', length: 10)]
    private string $backgroundColor = '';

    #[ORM\Column(name: 'couleur_texte', length: 10)]
    private string $textColor = '';

    #[ORM\Column(name: 'couleur_icone', length: 10)]
    private string $iconColor = '';

    public function __construct(Area $area, string $name)
    {
        $this->area = $area;
        $this->name = StoredText::encode($name);
    }

    public function id(): int
    {
        return $this->id;
    }

    public function area(): Area
    {
        return $this->area;
    }

    public function name(): string
    {
        return StoredText::decode($this->name);
    }

    public function description(): string
    {
        return StoredText::decode($this->description);
    }

    /** Saisie par l'administrateur avec un éditeur : c'est du HTML. */
    public function commentHtml(): string
    {
        return $this->comment;
    }

    public function capacity(): int
    {
        return $this->capacity;
    }

    /** Nom du fichier, vide s'il n'y a pas de photo. */
    public function mainPicture(): string
    {
        return $this->mainPicture;
    }

    /** -1 : pas de limite. */
    public function maxBookingsPerUser(): int
    {
        return $this->maxBookingsPerUser;
    }

    public function isAvailable(): bool
    {
        return '0' !== $this->available;
    }

    public function hasSheet(): bool
    {
        return 'y' === $this->hasSheet;
    }

    /** Commentaire en HTML, à nettoyer avant affichage. Vide s'il ne doit pas apparaître dans les plannings. */
    public function planningCommentHtml(): string
    {
        return 'y' === $this->showsComment ? $this->comment : '';
    }

    /** -1 : pas de limite. */
    public function maxDaysAhead(): int
    {
        return $this->maxDaysAhead;
    }

    public function minMinutesAhead(): int
    {
        return $this->minMinutesAhead;
    }

    public function allowsPast(): bool
    {
        return 'y' === $this->allowsPast;
    }

    public function letsUsersChangeBookings(): bool
    {
        return 'y' !== $this->locksBookings;
    }

    public function minimumLevelToBookForOthers(): int
    {
        return (int) $this->minimumLevelToBookForOthers;
    }

    public function position(): int
    {
        return $this->position;
    }

    /** Délai pour confirmer une réservation posée « sous réserve » ; 0 si la ressource n'utilise pas cette option. */
    public function confirmationDays(): int
    {
        return $this->confirmationDays;
    }

    public function isModerated(): bool
    {
        return true === $this->moderated;
    }

    public function tracksBorrowing(): bool
    {
        return 'y' === $this->tracksBorrowing;
    }

    public function tracksKeys(): bool
    {
        return 'y' === $this->tracksKeys;
    }

    public function acceptsParticipants(): bool
    {
        return $this->participantLevel > 0;
    }

    /** Niveau de droits à partir duquel on peut ouvrir une réservation aux participants ; 0 : personne. */
    public function participantLevel(): int
    {
        return $this->participantLevel;
    }

    /** Niveau de droits à partir duquel on peut s'inscrire à une réservation ; 0 : personne. */
    public function minimumLevelToParticipate(): int
    {
        return $this->minimumLevelToParticipate;
    }

    public function defaultMaxParticipants(): int
    {
        return $this->defaultMaxParticipants;
    }

    /** Dans le formulaire, choisit-on une durée plutôt qu'une date de fin ? */
    public function asksDuration(): bool
    {
        return 0 === $this->endInput;
    }

    public function minimumLevelToSee(): int
    {
        return $this->minimumLevelToSee;
    }

    public function hasBookingList(): bool
    {
        return !$this->bookableByEveryone;
    }

    public function isConfidential(): bool
    {
        return $this->confidential;
    }

    /** Couleur propre à la ressource, prioritaire sur celle du type de réservation. */
    public function color(): ?Color
    {
        return $this->hasOwnColor ? new Color($this->backgroundColor, $this->textColor, $this->iconColor) : null;
    }
}
