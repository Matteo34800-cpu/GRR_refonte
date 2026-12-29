<?php

declare(strict_types=1);

namespace App\Booking\Api;

use App\Booking\Booking;
use App\Booking\BookingRepository;
use App\Shared\Api\ApiProblem;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Controller\ValueResolverInterface;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;

/**
 * Donne à un contrôleur la réservation que désigne l'adresse, en disant si elle a été supprimée.
 *
 * Passe avant le résolveur de Doctrine, qui ne connaît pas les réservations supprimées.
 */
#[AsTaggedItem(priority: 150)]
final readonly class BookingValueResolver implements ValueResolverInterface
{
    public function __construct(private BookingRepository $bookings)
    {
    }

    /** @return list<Booking> */
    public function resolve(Request $request, ArgumentMetadata $argument): array
    {
        $id = $request->attributes->get($argument->getName());
        if (Booking::class !== $argument->getType() || !is_numeric($id)) {
            return [];
        }
        $booking = $this->bookings->find((int) $id) ?? throw new ApiProblem(404, 'invalid_entry_id');

        return $booking->isDeleted() ? throw new ApiProblem(410, 'Réservation supprimée') : [$booking];
    }
}
