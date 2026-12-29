<?php

declare(strict_types=1);

namespace App\Calendar\Api\Administration;

use App\Administration\AdminPage;
use App\Administration\Settings\CycleSettings;
use App\Calendar\BookingPeriod;
use App\Calendar\Calendars;
use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Cycle de jours : « jour 1, jour 2… », indépendant des semaines. */
#[Route('/api/admin/cycle-days')]
#[IsGranted(AdminPage::CycleDays->value)]
final readonly class CycleDayController
{
    public function __construct(private Calendars $calendars, private BookingPeriod $period, private Settings $settings)
    {
    }

    #[Route(methods: ['GET'])]
    public function list(): JsonResponse
    {
        return new JsonResponse([
            ...$this->period->toArray(),
            'length' => $this->length(),
            'firstNumber' => $this->firstNumber(),
            'days' => (object) $this->calendars->cycleDays(),
        ]);
    }

    /** Recrée le cycle avec ces jours. Les changements faits à la main sont perdus. */
    #[Route(methods: ['PUT'])]
    public function generate(#[MapRequestPayload] CycleDays $chosen): JsonResponse
    {
        $days = $this->period->keepOpen($chosen->days);
        $this->calendars->numberCycle($days, $this->length(), $this->firstNumber());

        return new JsonResponse(null, 204);
    }

    /** « name » est un numéro du cycle, un titre, ou null pour retirer ce jour du cycle. */
    #[Route('/{date}', methods: ['PUT'])]
    public function name(string $date, #[MapRequestPayload] CycleDayName $chosen): JsonResponse
    {
        $day = $this->period->keepOpen([$date])[0] ?? throw new ApiProblem(422, 'invalid_parameters');
        if (ctype_digit($chosen->name ?? '') && ((int) $chosen->name < 1 || (int) $chosen->name > $this->length())) {
            throw new ApiProblem(422, 'invalid_parameters');
        }
        $this->calendars->nameCycleDay($day, $chosen->name);

        return new JsonResponse(null, 204);
    }

    private function length(): int
    {
        return max(1, $this->settings->int(CycleSettings::LENGTH));
    }

    private function firstNumber(): int
    {
        $number = $this->settings->int(CycleSettings::FIRST_NUMBER);

        return $number >= 1 && $number <= $this->length() ? $number : 1;
    }
}
