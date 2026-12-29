<?php

declare(strict_types=1);

namespace App\Report;

use App\Access\UserAccess;
use App\Booking\Booking;
use App\Booking\BookingType;
use App\Booking\BookingTypeRepository;
use App\Booking\CustomField;
use App\Resource\Room;
use App\Resource\RoomRepository;
use App\Shared\Text\StoredText;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;

/** Trouve les réservations qui répondent aux critères, dans les ressources que la personne peut voir. */
final readonly class ReportSearch
{
    private const COLUMNS = [
        ReportField::Site->value => 'site.name',
        ReportField::Area->value => 'area.name',
        ReportField::Room->value => 'room.name',
        ReportField::Title->value => 'booking.title',
        ReportField::Description->value => 'booking.description',
    ];

    public function __construct(private EntityManagerInterface $entityManager, private RoomRepository $rooms, private BookingTypeRepository $types)
    {
    }

    /** @return list<Booking> par domaine, ressource, type, puis début */
    public function find(ReportCriteria $criteria, UserAccess $access): array
    {
        $types = $this->types->byLetter();
        $visible = array_filter($this->rooms->findAll(), static fn (Room $room): bool => $access->canSeeArea($room->area()) && $access->canSeeRoom($room));
        $query = $this->entityManager->createQueryBuilder()
            ->select('booking', 'room', 'area')->from(Booking::class, 'booking')
            ->join('booking.room', 'room')->join('room.area', 'area')->leftJoin('area.sites', 'site')
            ->where('booking.deleted = false AND booking.start < :end AND booking.end > :start AND room IN (:visible)')
            ->setParameter('start', $criteria->start->getTimestamp())
            ->setParameter('end', $criteria->end->getTimestamp())
            ->setParameter('visible', $visible);
        $clauses = [];
        foreach ($criteria->conditions as $index => $condition) {
            $clauses[] = $this->clause($query, $condition, "condition$index", $types);
        }
        if ([] !== $clauses) {
            $query->andWhere($criteria->matchesAll ? $query->expr()->andX(...$clauses) : $query->expr()->orX(...$clauses));
        }
        /** @var list<Booking> $bookings */
        $bookings = $query->getQuery()->getResult();
        $rank = static fn (Booking $booking): array => [
            $booking->room()->area()->name(), $booking->room()->position(), $booking->room()->name(), ($types[$booking->typeLetter()] ?? null)?->name() ?? '', $booking->start(),
        ];
        usort($bookings, static fn (Booking $a, Booking $b): int => $rank($a) <=> $rank($b));

        return $bookings;
    }

    /** @param array<string, BookingType> $types */
    private function clause(QueryBuilder $query, ReportCondition $condition, string $name, array $types): string
    {
        $not = $condition->contains ? '' : 'NOT ';
        if (ReportField::Type === $condition->field) {
            $letters = array_keys(array_filter($types, static fn (BookingType $type): bool => false !== mb_stripos($type->name(), $condition->text)));
            $query->setParameter($name, $letters);

            return "booking.typeLetter {$not}IN (:$name)";
        }
        // Les valeurs des champs additionnels sont enregistrées ainsi : « @12@valeur encodée@/12@ »
        $query->setParameter($name, $condition->field instanceof CustomField
            ? \sprintf('%%@%1$d@%%%2$s%%@/%1$d@%%', $condition->field->id(), self::escape(urlencode($condition->text)))
            : '%'.self::escape(StoredText::encode($condition->text)).'%');
        if ($condition->field instanceof CustomField) {
            return "COALESCE(booking.customFieldValues, '') {$not}LIKE :$name";
        }
        if (ReportField::Beneficiary === $condition->field) {
            return "$not(booking.beneficiary LIKE :$name OR booking.externalBeneficiary LIKE :$name)";
        }

        return \sprintf("COALESCE(%s, '') %sLIKE :%s", self::COLUMNS[$condition->field->value], $not, $name);
    }

    private static function escape(string $text): string
    {
        return addcslashes($text, '\\%_');
    }
}
