<?php

declare(strict_types=1);

namespace App\Calendar\Api\Administration;

use App\Administration\AdminGuard;
use App\Administration\AdminPage;
use App\Calendar\BookingPeriod;
use App\Calendar\Calendars;
use App\Calendar\ClosedDays;
use App\Calendar\DayCalendar;
use App\Calendar\FrenchHolidays;
use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;
use App\User\User;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/** Journées fermées, jours fériés et vacances, année par année. */
#[Route('/api/admin/calendars/{calendar}')]
final readonly class DayCalendarController
{
    public function __construct(private AdminGuard $guard, private Calendars $calendars, private BookingPeriod $period)
    {
    }

    #[Route(methods: ['GET'])]
    public function show(DayCalendar $calendar, #[CurrentUser] ?User $user, Settings $settings, ClockInterface $clock, #[MapQueryParameter] ?int $year = null): JsonResponse
    {
        $this->open($calendar, $user);
        $years = $this->years();
        $year ??= (int) $clock->now()->setTimezone($settings->timezone())->format('Y');
        $year = max($years[0], min($years[array_key_last($years)], $year));
        [$first, $last] = $this->range($year);
        $ofYear = static fn (array $days): array => array_values(array_filter($days, static fn (string $day): bool => str_starts_with($day, "$year-")));

        return new JsonResponse([
            'year' => $year,
            'years' => $years,
            'firstDay' => $first->format('Y-m-d'),
            'lastDay' => $last->format('Y-m-d'),
            'days' => $ofYear($this->calendars->daysOf($calendar)),
            'frenchHolidays' => FrenchHolidays::of($year),
            // Null quand les plannings ne les montrent pas
            'publicHolidays' => $settings->bool('show_feries') ? $ofYear($this->calendars->daysOf(DayCalendar::PublicHolidays)) : null,
            'schoolHolidays' => $settings->bool('show_holidays') ? $ofYear($this->calendars->daysOf(DayCalendar::SchoolHolidays)) : null,
        ]);
    }

    /** Remplace les jours cochés d'une année. */
    #[Route(methods: ['PUT'])]
    public function change(DayCalendar $calendar, Request $request, #[CurrentUser] ?User $user, ClosedDays $closedDays): JsonResponse
    {
        $this->open($calendar, $user);
        $payload = Payload::of($request);
        $year = $payload->int('year');
        if (!\in_array($year, $this->years(), true)) {
            throw new ApiProblem(422, 'invalid_parameters');
        }
        $days = $this->period->keepOpen($payload->strings('days'), $year);
        [$first, $last] = $this->range($year);
        if (DayCalendar::Closed === $calendar) {
            $closedDays->replace($first, $last, $days, $user ?? throw new ApiProblem(403, 'norights'));
        } else {
            $this->calendars->replace($calendar, $first, $last, $days);
        }

        return new JsonResponse(null, 204);
    }

    private function open(DayCalendar $calendar, ?User $user): void
    {
        $this->guard->open(match ($calendar) {
            DayCalendar::Closed => AdminPage::ClosedDays,
            DayCalendar::PublicHolidays => AdminPage::PublicHolidays,
            DayCalendar::SchoolHolidays => AdminPage::SchoolHolidays,
        }, $user);
    }

    /** @return non-empty-list<int> */
    private function years(): array
    {
        return range((int) $this->period->firstDay()->format('Y'), (int) $this->period->lastDay()->format('Y'));
    }

    /** @return array{\DateTimeImmutable, \DateTimeImmutable} partie de l'année ouverte aux réservations */
    private function range(int $year): array
    {
        [$first, $last] = [$this->period->firstDay(), $this->period->lastDay()];

        return [max($first, $first->setDate($year, 1, 1)), min($last, $last->setDate($year, 12, 31))];
    }
}
