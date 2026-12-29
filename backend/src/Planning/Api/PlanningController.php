<?php

declare(strict_types=1);

namespace App\Planning\Api;

use App\Planning\BookingListPlanning;
use App\Planning\DayPlanning;
use App\Planning\Period;
use App\Planning\PlanningNavigation;
use App\Planning\PlanningSelection;
use App\Planning\PlanningSelector;
use App\Planning\RoomWeekPlanning;
use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use App\User\User;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/planning', methods: ['GET'])]
final readonly class PlanningController
{
    /** Limite du nombre de mois affichés d'un coup, pour ne pas charger toute la base. */
    private const MAX_MONTHS = 24;

    public function __construct(private PlanningSelector $selector, private Settings $settings, private ClockInterface $clock)
    {
    }

    #[Route('/home')]
    public function home(Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        return new JsonResponse($this->selector->home($request, $user));
    }

    #[Route('/navigation')]
    public function navigation(Request $request, #[CurrentUser] ?User $user, PlanningNavigation $navigation): JsonResponse
    {
        return new JsonResponse($navigation->build($this->selector->select($request, $user)));
    }

    #[Route('/day')]
    public function day(Request $request, #[CurrentUser] ?User $user, DayPlanning $planning): JsonResponse
    {
        return new JsonResponse($planning->build($this->selector->select($request, $user), $this->requestedDay($request)));
    }

    /** Grille horaire d'une ressource sur une semaine. */
    #[Route('/room-week')]
    public function roomWeek(Request $request, #[CurrentUser] ?User $user, RoomWeekPlanning $planning): JsonResponse
    {
        $selection = $this->selector->select($request, $user);

        return new JsonResponse($planning->build($selection, $this->requestedDay($request, fn (\DateTimeImmutable $day): Period => Period::weekOf($day, $selection->area->weekStart()))));
    }

    #[Route('/week')]
    public function week(Request $request, #[CurrentUser] ?User $user, BookingListPlanning $planning): JsonResponse
    {
        $selection = $this->selector->selectArea($request, $user);
        $periodOf = static fn (\DateTimeImmutable $day): Period => Period::weekOf($day, $selection->area->weekStart());
        $date = $this->requestedDay($request, $periodOf);

        return $this->list($planning, $selection, $date, $periodOf($date), '7 days');
    }

    /** Pour une ressource, ou pour toutes celles de son domaine (« scope=area »). */
    #[Route('/month')]
    public function month(Request $request, #[CurrentUser] ?User $user, BookingListPlanning $planning): JsonResponse
    {
        $selection = 'area' === $request->query->getString('scope') ? $this->selector->selectArea($request, $user) : $this->selector->select($request, $user);
        $periodOf = static fn (\DateTimeImmutable $day): Period => Period::months($day, $day);
        $date = $this->requestedDay($request, $periodOf);

        return $this->list($planning, $selection, $date, $periodOf($date), '1 month');
    }

    /** Un ou plusieurs mois, pour un domaine ou pour tous ceux d'un site (« scope=site »). */
    #[Route('/months')]
    public function months(Request $request, #[CurrentUser] ?User $user, BookingListPlanning $planning): JsonResponse
    {
        $isWholeSite = 'site' === $request->query->getString('scope');
        $selections = $isWholeSite ? $this->selector->selectSite($request, $user) : [$this->selector->selectArea($request, $user)];
        $from = $this->requestedMonth($request, 'from') ?? $this->today();
        $to = $this->requestedMonth($request, 'to') ?? $from;
        $period = Period::months($from, min($to, $from->modify(\sprintf('+%d months', self::MAX_MONTHS - 1))));
        $openings = [$this->settings->int('begin_bookings'), $this->settings->int('end_bookings')];

        return new JsonResponse([
            'from' => $period->first->format('Y-m'),
            'to' => $period->last->format('Y-m'),
            'years' => array_map(static fn (int $timestamp): int => (int) $from->setTimestamp($timestamp)->format('Y'), $openings),
            'site' => $isWholeSite ? ($selections[0] ?? null)?->site()?->name() : null,
            'areas' => array_map(static fn (PlanningSelection $selection): array => $planning->build($selection, $period), $selections),
        ]);
    }

    private function list(BookingListPlanning $planning, PlanningSelection $selection, \DateTimeImmutable $date, Period $period, string $step): JsonResponse
    {
        return new JsonResponse([
            'date' => $date->format('Y-m-d'),
            'firstDay' => $period->first->format('Y-m-d'),
            'lastDay' => $period->last->format('Y-m-d'),
            'previous' => $period->first->modify('-'.$step)->format('Y-m-d'),
            'next' => $period->first->modify('+'.$step)->format('Y-m-d'),
            'room' => $selection->room?->id(),
            ...$planning->build($selection, $period),
        ]);
    }

    /**
     * Jour demandé dans l'adresse. Le planning est refusé s'il est entièrement hors des dates ouvertes aux réservations.
     *
     * @param (callable(\DateTimeImmutable): Period)|null $periodOf jours montrés avec celui-ci
     */
    private function requestedDay(Request $request, ?callable $periodOf = null): \DateTimeImmutable
    {
        $date = $request->query->getString('date');
        if ('' === $date) {
            return $this->today();
        }
        $day = $this->parse('Y-m-d', $date);
        $period = $periodOf ? $periodOf($day) : null;
        $from = $this->settings->int('begin_bookings');
        $to = $this->settings->int('end_bookings', \PHP_INT_MAX);
        if (($period ? $period->end() - 1 : $day->getTimestamp()) < $from || ($period?->start() ?? $day->getTimestamp()) > $to) {
            throw new ApiProblem(422, 'nobookings', ['from' => $day->setTimestamp($from)->format('d/m/Y'), 'to' => $day->setTimestamp($to)->format('d/m/Y')]);
        }

        return $day;
    }

    /** Un mois hors des dates ouvertes est ramené au mois ouvert le plus proche. */
    private function requestedMonth(Request $request, string $name): ?\DateTimeImmutable
    {
        $month = $request->query->getString($name);

        return '' === $month ? null : $this->withinOpenDates($this->parse('Y-m', $month));
    }

    /** Aujourd'hui, ou le jour réservable le plus proche. */
    private function today(): \DateTimeImmutable
    {
        return $this->withinOpenDates($this->clock->now()->setTimezone($this->settings->timezone()))->setTime(0, 0);
    }

    private function withinOpenDates(\DateTimeImmutable $date): \DateTimeImmutable
    {
        $from = $this->settings->int('begin_bookings');
        $to = $this->settings->int('end_bookings', \PHP_INT_MAX);

        return $date->setTimestamp(max($from, min($to, $date->getTimestamp())));
    }

    private function parse(string $format, string $value): \DateTimeImmutable
    {
        $date = \DateTimeImmutable::createFromFormat('!'.$format, $value, $this->settings->timezone());
        if (!$date || $date->format($format) !== $value) {
            throw new ApiProblem(400, 'Date invalide.');
        }

        return $date;
    }
}
