<?php

declare(strict_types=1);

namespace App\Planning\Api;

use App\Planning\DayPlanning;
use App\Planning\PlanningNavigation;
use App\Planning\PlanningSelector;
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

    private function requestedDay(Request $request): \DateTimeImmutable
    {
        $timezone = $this->settings->timezone();
        $from = $this->settings->int('begin_bookings');
        $to = $this->settings->int('end_bookings', \PHP_INT_MAX);
        $date = $request->query->getString('date');
        if ('' === $date) {
            // Sans date : aujourd'hui, ou le jour réservable le plus proche
            $now = $this->clock->now()->getTimestamp();

            return $this->clock->now()->setTimezone($timezone)->setTimestamp(max($from, min($to, $now)))->setTime(0, 0);
        }

        $day = \DateTimeImmutable::createFromFormat('!Y-m-d', $date, $timezone);
        if (!$day || $day->format('Y-m-d') !== $date) {
            throw new ApiProblem(400, 'Date invalide.');
        }
        if ($day->getTimestamp() < $from || $day->getTimestamp() > $to) {
            throw new ApiProblem(422, 'nobookings', ['from' => $day->setTimestamp($from)->format('d/m/Y'), 'to' => $day->setTimestamp($to)->format('d/m/Y')]);
        }

        return $day;
    }
}
