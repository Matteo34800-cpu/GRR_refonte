<?php

declare(strict_types=1);

namespace App\Booking\Api;

use App\Booking\Booking;
use App\Booking\BookingVoter;
use App\Booking\ConfirmationLetter;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted(BookingVoter::OPEN, 'booking')]
#[IsGranted(BookingVoter::WRITE_CONFIRMATION, 'booking')]
final readonly class ConfirmationLetterController
{
    /** Reçoit un formulaire ordinaire, et non du JSON, pour que le navigateur affiche lui-même le PDF. */
    #[Route('/api/bookings/{id:booking}/confirmation-letter', requirements: ['id' => Requirement::DIGITS], methods: ['POST'])]
    public function __invoke(Booking $booking, Request $request, ConfirmationLetter $letter): Response
    {
        $field = static fn (string $name): string => trim($request->request->getString($name));
        $content = $letter->write($booking, [$field('name'), $field('address'), $field('address2'), trim($field('postcode').' '.$field('city'))]);

        return new Response($content, headers: [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => \sprintf('inline; filename="reservation%d.pdf"', $booking->id()),
        ]);
    }
}
