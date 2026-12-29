<?php

declare(strict_types=1);

namespace App\Booking\Api;

use App\Booking\Attachment;
use App\Booking\Attachments;
use App\Booking\Booking;
use App\Booking\BookingVoter;
use App\Shared\Api\ApiProblem;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapUploadedFile;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/bookings/{id:booking}/attachments', requirements: ['id' => Requirement::DIGITS, 'attachmentId' => Requirement::DIGITS])]
#[IsGranted(BookingVoter::OPEN, 'booking')]
final readonly class AttachmentController
{
    public function __construct(private Attachments $attachments)
    {
    }

    /** Formulaire multipart, champ « file ». */
    #[Route(methods: ['POST'])]
    #[IsGranted(BookingVoter::ATTACH, 'booking')]
    public function add(Booking $booking, #[MapUploadedFile] UploadedFile $file): JsonResponse
    {
        return new JsonResponse(['id' => $this->attachments->add($booking, $file)->id()], 201);
    }

    #[Route('/{attachmentId}', methods: ['GET'])]
    #[IsGranted(BookingVoter::SEE_ATTACHMENTS, 'booking')]
    public function download(Booking $booking, int $attachmentId): BinaryFileResponse
    {
        $attachment = $this->find($booking, $attachmentId);
        $path = $this->attachments->path($attachment);
        if (!is_file($path)) {
            throw new ApiProblem(404, "Le fichier n'existe pas.");
        }

        return new BinaryFileResponse($path, 200, [
            'Content-Type' => $this->attachments->type($attachment),
            'X-Content-Type-Options' => 'nosniff',
            'Content-Disposition' => HeaderUtils::makeDisposition('attachment', strtr($attachment->name(), '/\\', '--'), 'fichier.'.$attachment->extension()),
        ], false);
    }

    #[Route('/{attachmentId}', methods: ['DELETE'])]
    #[IsGranted(BookingVoter::DELETE_ATTACHMENTS, 'booking')]
    public function delete(Booking $booking, int $attachmentId): JsonResponse
    {
        $this->attachments->remove($this->find($booking, $attachmentId));

        return new JsonResponse(null, 204);
    }

    private function find(Booking $booking, int $attachmentId): Attachment
    {
        return $this->attachments->find($booking, $attachmentId) ?? throw new ApiProblem(404, "Le fichier n'existe pas.");
    }
}
