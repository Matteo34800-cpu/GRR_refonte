<?php

declare(strict_types=1);

namespace App\Booking\Api;

use App\Booking\BookingOpener;
use App\Booking\ConfirmationLetter;
use App\Shared\Api\ApiProblem;
use App\User\User;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final readonly class ConfirmationLetterController
{
    /** Reçoit un formulaire ordinaire, et non du JSON, pour que le navigateur affiche lui-même le PDF. */
    #[Route('/api/bookings/{id}/confirmation-letter', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function __invoke(int $id, Request $request, #[CurrentUser] ?User $user, BookingOpener $opener, ConfirmationLetter $letter): Response
    {
        [$booking, $access] = $opener->open($id, $user);
        if (!$letter->canWrite($access, $booking)) {
            throw new ApiProblem(403, 'norights');
        }
        $field = static fn (string $name): string => trim($request->request->getString($name));
        $content = $letter->write($booking, [$field('name'), $field('address'), $field('address2'), trim($field('postcode').' '.$field('city'))]);

        return new Response($content, headers: [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => \sprintf('inline; filename="reservation%d.pdf"', $id),
        ]);
    }
}
