<?php

declare(strict_types=1);

namespace App\PublicApi;

use App\Access\UserAccess;
use App\Booking\Booking;
use App\Booking\BookingRepository;
use App\Booking\BookingRules;
use App\Booking\CustomField;
use App\Booking\CustomFieldType;
use App\Booking\Editing\BookingEditor;
use App\Booking\Editing\BookingInput;
use App\Booking\Editing\ConflictPolicy;
use App\Booking\Editing\MomentInput;
use App\PublicApi\View\BookingView;
use App\PublicApi\View\CatalogView;
use App\Resource\Area;
use App\Resource\Room;
use App\Resource\RoomRepository;
use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use App\User\User;
use App\User\UserRepository;
use Doctrine\ORM\EntityManagerInterface;

/** Enregistre la réservation demandée par une autre application, avec les mêmes règles que le formulaire. */
final readonly class BookingCreation
{
    private const TITLE_LENGTH = 80;

    public function __construct(
        private RoomRepository $rooms,
        private Catalog $catalog,
        private CatalogView $catalogView,
        private BookingRepository $bookings,
        private BookingView $bookingView,
        private BookingRules $rules,
        private BookingEditor $editor,
        private UserRepository $users,
        private EntityManagerInterface $entityManager,
        private Settings $settings,
    ) {
    }

    /** @param array<array-key, mixed> $body */
    public function create(array $body, User $user, UserAccess $access): Booking
    {
        [$start, $end] = $this->verifyForm($body);
        $room = $this->rooms->find((int) $body['room_id']);
        if (null === $room || !$this->catalog->isVisible($room, $access)) {
            throw PublicApiProblem::invalid('Ressource introuvable.', ['room_id' => 'Ressource introuvable ou non accessible.']);
        }
        $area = $room->area();
        if ($area->usesPeriods()) {
            throw new PublicApiProblem(422, 'periods_not_supported', "Ce domaine fonctionne par créneaux nommés : réservation non disponible via l'API v1.");
        }
        if (!$this->rules->isOpenTo($access, $room)) {
            throw new PublicApiProblem(403, 'booking_not_allowed', 'Vous ne pouvez pas réserver cette ressource.');
        }
        $input = new BookingInput(
            roomIds: [$room->id()],
            title: trim(Input::text($body, 'name')),
            description: Input::text($body, 'description'),
            type: $this->type($body['type'] ?? null, $area, $access),
            beneficiary: $this->beneficiary($body['beneficiary'] ?? null),
            externalName: null,
            externalEmail: '',
            start: MomentInput::at($start),
            end: MomentInput::at($end),
            duration: null,
            isAllDay: false,
            customFields: $this->customFields($body['extra_fields'] ?? [], $area),
            confirmBefore: null,
            isConfirmed: true,
            maxParticipants: $room->acceptsParticipants() ? $room->defaultMaxParticipants() : 0,
            isKeyGiven: null,
            isMailReceived: null,
            isBorrowed: null,
            notifiesBeneficiary: (bool) ($body['notify'] ?? true),
            conflictPolicy: ConflictPolicy::Refuse,
            repetition: null,
            changesSeries: false,
        );
        try {
            return $this->editor->save($input, null, $user, $access)[0];
        } catch (ApiProblem $problem) {
            throw 'sched_conflict' === $problem->getMessage() ? $this->conflict($room, $start, $end) : Refusals::of($problem);
        }
    }

    /**
     * Vérifie la forme des données, sans regarder les règles de GRR. Toutes les erreurs sont annoncées ensemble.
     *
     * @param array<array-key, mixed> $body
     *
     * @return array{\DateTimeImmutable, \DateTimeImmutable} début et fin
     */
    private function verifyForm(array $body): array
    {
        $timezone = $this->settings->timezone();
        $start = Input::moment($body['start'] ?? null, $timezone);
        $end = Input::moment($body['end'] ?? null, $timezone);
        $name = trim(Input::text($body, 'name'));
        $type = $body['type'] ?? null;
        $beneficiary = $body['beneficiary'] ?? null;
        $roomId = $body['room_id'] ?? null;
        $errors = array_filter([
            'room_id' => \is_int($roomId) || \is_string($roomId) && ctype_digit($roomId) ? null : 'Identifiant de ressource entier requis.',
            'start' => $start ? null : 'Date ISO 8601 attendue.',
            'end' => match (true) {
                null === $end => 'Date ISO 8601 attendue.',
                null !== $start && $end <= $start => 'La fin doit être postérieure au début.',
                default => null,
            },
            'name' => match (true) {
                '' === $name => 'Brève description requise.',
                mb_strlen($name) > self::TITLE_LENGTH => self::TITLE_LENGTH.' caractères maximum.',
                default => null,
            },
            'description' => \is_string($body['description'] ?? '') ? null : 'Texte attendu.',
            'type' => null === $type || \is_string($type) && preg_match('/^[A-Za-z0-9]{1,2}$/', $type) ? null : 'Lettre du type de réservation attendue (1 ou 2 caractères).',
            'beneficiary' => null === $beneficiary || \is_string($beneficiary) && '' !== trim($beneficiary) ? null : 'Identifiant GRR du bénéficiaire attendu.',
            'extra_fields' => \is_array($body['extra_fields'] ?? []) ? null : 'Objet { "identifiant du champ": valeur } attendu.',
            'notify' => \is_bool($body['notify'] ?? true) ? null : 'Booléen attendu.',
        ]);
        if ([] !== $errors || null === $start || null === $end) {
            throw PublicApiProblem::invalid('Données de réservation invalides.', $errors ?: ['start' => 'Date ISO 8601 attendue.']);
        }

        return [$start, $end];
    }

    /** Sans type demandé, celui proposé d'office dans le domaine, ou le seul possible. */
    private function type(mixed $requested, Area $area, UserAccess $access): string
    {
        $types = $this->catalogView->types($area, $access);
        if ([] === $types) {
            throw new PublicApiProblem(422, 'no_booking_type', "Aucun type de réservation n'est disponible dans ce domaine.");
        }
        $letters = array_map(static fn (array $type): string => (string) $type['letter'], $types);
        if (null === $requested) {
            $default = array_search(true, array_column($types, 'default'), true);
            $chosen = false === $default ? (1 === \count($letters) ? $letters[0] : null) : $letters[$default];
        } else {
            $found = array_search(strtoupper((string) $requested), array_map(strtoupper(...), $letters), true);
            $chosen = false === $found ? null : $letters[$found];
        }

        return $chosen ?? throw PublicApiProblem::invalid('Type de réservation requis ou non disponible.', ['type' => 'Choisir parmi : '.implode(', ', $letters)]);
    }

    private function beneficiary(mixed $login): ?string
    {
        if (null === $login) {
            return null;
        }
        $beneficiary = $this->users->find(strtoupper(trim((string) $login)));

        return $beneficiary?->isActive() ? $beneficiary->getUserIdentifier() : throw PublicApiProblem::invalid('Bénéficiaire inconnu.', ['beneficiary' => 'Utilisateur GRR inconnu ou désactivé.']);
    }

    /**
     * @param array<array-key, mixed> $values par identifiant de champ ; une liste pour des cases à cocher
     *
     * @return array<int, string>
     */
    private function customFields(array $values, Area $area): array
    {
        $texts = [];
        $errors = [];
        foreach ($this->entityManager->getRepository(CustomField::class)->findBy(['areaId' => $area->id()]) as $field) {
            $chosen = self::texts($values[$field->id()] ?? '');
            unset($values[$field->id()]);
            $error = self::refusal($field, $chosen);
            if (null !== $error) {
                $errors[$field->id()] = $error;
            }
            $texts[$field->id()] = implode('|', $chosen ?? []);
        }
        $errors += array_map(static fn (): string => 'Champ additionnel inconnu dans ce domaine.', $values);
        if ([] !== $errors) {
            throw PublicApiProblem::invalid('Champs additionnels invalides.', ['extra_fields' => (object) $errors]);
        }

        return $texts;
    }

    /** @param list<string>|null $chosen */
    private static function refusal(CustomField $field, ?array $chosen): ?string
    {
        $name = $field->name();

        return match (true) {
            null === $chosen => "Valeur invalide pour « $name ».",
            [] === $chosen => $field->isRequired() ? "« $name » est obligatoire." : null,
            CustomFieldType::Number === $field->type() && (1 !== \count($chosen) || !preg_match('/^\d*\.?\d*$/', $chosen[0])) => "« $name » doit être un nombre.",
            [] !== $field->choices() && [] !== array_diff($chosen, $field->choices()) => "Valeur non proposée pour « $name ».",
            \count($chosen) > 1 && CustomFieldType::Checkboxes !== $field->type() => "Une seule valeur attendue pour « $name ».",
            default => null,
        };
    }

    /** @return list<string>|null null si ce n'est ni une valeur simple, ni une liste de valeurs simples */
    private static function texts(mixed $value): ?array
    {
        $values = \is_array($value) ? array_values($value) : [$value];
        foreach ($values as $item) {
            if (null !== $item && !\is_scalar($item)) {
                return null;
            }
        }
        $texts = array_map(static fn (mixed $item): string => \is_bool($item) ? (string) (int) $item : (string) $item, $values);

        return array_values(array_filter($texts, static fn (string $text): bool => '' !== $text));
    }

    private function conflict(Room $room, \DateTimeImmutable $start, \DateTimeImmutable $end): PublicApiProblem
    {
        $conflicts = $this->bookings->between([$room], $start->getTimestamp(), $end->getTimestamp());

        return new PublicApiProblem(409, 'slot_unavailable', 'Le créneau est déjà réservé.', ['conflicts' => array_map(fn (Booking $booking): array => [
            'id' => $booking->id(),
            'start' => $this->bookingView->moment($booking->start()),
            'end' => $this->bookingView->moment($booking->end()),
        ], $conflicts)]);
    }
}
