<?php

declare(strict_types=1);

namespace App\Booking\Api;

use App\Booking\Attachment;
use App\Booking\Attachments;
use App\Booking\Booking;
use App\Booking\BookingOpener;
use App\Booking\BookingRules;
use App\Shared\Api\ApiProblem;
use App\User\User;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/bookings/{id}/attachments', requirements: ['id' => '\d+', 'attachmentId' => '\d+'])]
final readonly class AttachmentController
{
    public function __construct(private BookingOpener $opener, private BookingRules $rules, private Attachments $attachments)
    {
    }

    /** Formulaire multipart, champ « file ». */
    #[Route(methods: ['POST'])]
    public function add(int $id, Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        [$booking, $access] = $this->opener->open($id, $user);
        if (!$this->rules->canAttach($user, $access, $booking)) {
            throw new ApiProblem(403, 'norights');
        }
        $file = $request->files->get('file');
        if (!$file instanceof UploadedFile) {
            throw new ApiProblem(400, 'Erreur, aucun fichier transmis');
        }

        return new JsonResponse(['id' => $this->attachments->add($booking, $file)->id()], 201);
    }

    #[Route('/{attachmentId}', methods: ['GET'])]
    public function download(int $id, int $attachmentId, #[CurrentUser] ?User $user): BinaryFileResponse
    {
        [$booking, $access] = $this->opener->open($id, $user);
        if (!$this->rules->canSeeAttachments($access, $booking->room())) {
            throw new ApiProblem(403, 'norights');
        }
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
    public function delete(int $id, int $attachmentId, #[CurrentUser] ?User $user): JsonResponse
    {
        [$booking, $access] = $this->opener->open($id, $user);
        if (!$this->rules->canDeleteAttachments($user, $access, $booking)) {
            throw new ApiProblem(403, 'norights');
        }
        $this->attachments->remove($this->find($booking, $attachmentId));

        return new JsonResponse(null, 204);
    }

    private function find(Booking $booking, int $attachmentId): Attachment
    {
        return $this->attachments->find($booking, $attachmentId) ?? throw new ApiProblem(404, "Le fichier n'existe pas.");
    }
}
