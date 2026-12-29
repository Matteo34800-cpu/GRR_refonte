<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Booking\Booking;
use App\Module\BookingChange;
use App\Module\HasSettings;
use App\Module\ModuleDescription;
use App\Module\ModuleField;
use App\Module\ModuleSettings;
use App\Module\ObservesBookings;
use App\Module\Place;
use App\Module\ShowsContent;
use App\Task\DailyTask;
use App\User\User;

/** Module qui se sert de tout ce que GRR propose aux modules. */
final class GreetingModule implements ShowsContent, ObservesBookings, HasSettings, DailyTask
{
    /** @var list<array{string, int}> */
    public array $changes = [];
    public int $runs = 0;

    public function __construct(private readonly ModuleSettings $settings)
    {
    }

    public function id(): string
    {
        return 'bonjour';
    }

    public function description(): ModuleDescription
    {
        return new ModuleDescription('Bonjour', 'Salue les visiteurs', '1.0');
    }

    public function settings(): array
    {
        return ['text' => ModuleField::text('Texte', default: 'Bonjour'), 'key' => ModuleField::secret('Clé'), 'loud' => ModuleField::toggle('Fort')];
    }

    public function contentAt(Place $place, ?User $user, ?int $roomId): string
    {
        return match ($place) {
            Place::Header => htmlspecialchars($this->settings->get($this, 'text').' '.$user?->firstName().$this->settings->get($this, 'key')),
            Place::RoomForm => "Ressource $roomId",
            Place::Planning => throw new \RuntimeException('En panne'),
            default => '',
        };
    }

    public function onBookingChange(Booking $booking, BookingChange $change): void
    {
        $this->changes[] = [$change->name, $booking->id()];
        throw new \RuntimeException('En panne');
    }

    public function run(\DateTimeImmutable $now): ?string
    {
        ++$this->runs;

        return null;
    }
}
