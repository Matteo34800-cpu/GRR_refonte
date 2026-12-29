<?php

declare(strict_types=1);

namespace App\Report\Api;

use App\Access\AccessLevel;
use App\Access\UserAccess;
use App\Access\UserAccessLoader;
use App\Booking\Booking;
use App\Booking\BookingRules;
use App\Booking\BookingTime;
use App\Booking\BookingTypeRepository;
use App\Booking\CustomField;
use App\Booking\ModerationState;
use App\Report\ReportCondition;
use App\Report\ReportCriteria;
use App\Report\ReportField;
use App\Report\ReportSearch;
use App\Report\ReportStatistics;
use App\Resource\AreaRepository;
use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;
use App\User\User;
use App\User\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/report')]
final readonly class ReportController
{
    public function __construct(
        private UserAccessLoader $accessLoader,
        private EntityManagerInterface $entityManager,
        private Settings $settings,
        private ClockInterface $clock,
    ) {
    }

    /** Ce que propose le formulaire : période par défaut et champs où chercher. */
    #[Route('/form', methods: ['GET'])]
    public function form(#[CurrentUser] ?User $user, AreaRepository $areas): JsonResponse
    {
        $access = $this->access($user);
        $today = $this->clock->now()->setTimezone($this->settings->timezone());
        $areaNames = [];
        foreach ($areas->findAll() as $area) {
            $areaNames[$area->id()] = $area->name();
        }

        return new JsonResponse([
            'start' => $today->format('Y-m-d'),
            'end' => $today->modify(\sprintf('+%d days', $this->settings->int('default_report_days')))->format('Y-m-d'),
            'hasSites' => $this->settings->bool('module_multisite'),
            'customFields' => array_map(static fn (CustomField $field): array => [
                'id' => $field->id(),
                'name' => $field->name().' ('.($areaNames[$field->areaId()] ?? '').')',
            ], $this->customFields($access)),
        ]);
    }

    /** Une recherche ne change rien ; elle passe en POST pour que les critères gardent leur structure. */
    #[Route(methods: ['POST'])]
    public function search(
        Request $request,
        #[CurrentUser] ?User $user,
        ReportSearch $search,
        ReportStatistics $statistics,
        BookingRules $rules,
        BookingTime $time,
        BookingTypeRepository $types,
        UserRepository $users,
    ): JsonResponse {
        $access = $this->access($user);
        $payload = Payload::of($request);
        $fields = $this->customFields($access);
        $criteria = $this->criteria($payload, $fields);
        $bookings = $search->find($criteria, $access);
        $names = $users->fullNames(array_values(array_unique(array_map(static fn (Booking $booking): string => $booking->beneficiaryLogin(), $bookings))));
        $entry = static function (Booking $booking) use ($rules, $user, $access, $time, $types, $names, $fields): array {
            $room = $booking->room();
            $area = $room->area();

            return [
                'id' => $booking->id(),
                'site' => $area->site()?->name() ?? '',
                'area' => $area->name(),
                'room' => $room->name(),
                'roomDescription' => $room->description(),
                'usesPeriods' => $area->usesPeriods(),
                'start' => $time->start($booking->start(), $area),
                'end' => $time->end($booking->end(), $area),
                'duration' => $time->duration($booking->start(), $booking->end(), $area),
                'type' => ($types->byLetter()[$booking->typeLetter()] ?? null)?->name() ?? '',
                'updated' => $time->clock($booking->updatedAt()->getTimestamp(), $area),
                // Pour trier : les dates affichées ne s'y prêtent pas
                'startsAt' => $booking->start(),
                'endsAt' => $booking->end(),
                'updatedAt' => $booking->updatedAt()->getTimestamp(),
                'moderation' => ModerationState::None === $booking->moderation() ? null : lcfirst($booking->moderation()->name),
                'customFields' => array_map(static fn (CustomField $field): string => $booking->customFieldValue($field->id()), $fields),
                // Null dans une ressource confidentielle
                'details' => !$rules->canSeeDetails($user, $access, $booking) ? null : [
                    'title' => $booking->title(),
                    'description' => $booking->description(),
                    'beneficiary' => '' === $booking->beneficiaryLogin()
                        ? $booking->externalBeneficiaryName()
                        : $names[$booking->beneficiaryLogin()] ?? $booking->beneficiaryLogin(),
                ],
            ];
        };

        return new JsonResponse([
            'count' => \count($bookings),
            'entries' => $payload->bool('listsEntries', true) ? array_map($entry, $bookings) : [],
            'summaries' => $statistics->summarize($bookings, $criteria),
        ]);
    }

    private function access(?User $user): UserAccess
    {
        $access = $this->accessLoader->load($user);
        if (!$access->highestLevel()->atLeast($this->settings->int('allow_search_level'))) {
            throw new ApiProblem(403, 'norights');
        }

        return $access;
    }

    /** @return list<CustomField> champs que cette personne peut voir */
    private function customFields(UserAccess $access): array
    {
        $fields = $this->entityManager->getRepository(CustomField::class)->findBy([], ['areaId' => 'ASC', 'name' => 'ASC']);

        return array_values(array_filter(
            $fields,
            static fn (CustomField $field): bool => $field->isShownInPlanning() || AccessLevel::Administrator === $access->highestLevel(),
        ));
    }

    /** @param list<CustomField> $customFields */
    private function criteria(Payload $payload, array $customFields): ReportCriteria
    {
        $timezone = $this->settings->timezone();
        $start = $payload->date('start', $timezone) ?? throw new ApiProblem(400, 'invalid_parameters');
        $end = $payload->date('end', $timezone) ?? throw new ApiProblem(400, 'invalid_parameters');
        $field = static function (string $name) use ($customFields): ReportField|CustomField {
            foreach ($customFields as $customField) {
                if ($name === "custom{$customField->id()}") {
                    return $customField;
                }
            }

            return ReportField::tryFrom($name) ?? throw new ApiProblem(400, 'invalid_parameters');
        };
        $conditions = array_map(
            static fn (Payload $condition): ReportCondition => new ReportCondition($field($condition->string('field')), $condition->bool('contains', true), $condition->string('text')),
            $payload->children('conditions'),
        );
        $groupBy = $payload->optionalString('groupBy');

        return new ReportCriteria($start, $end->modify('+1 day'), $conditions, $payload->bool('matchesAll', true), null === $groupBy ? null : $field($groupBy));
    }
}
