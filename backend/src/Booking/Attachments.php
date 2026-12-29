<?php

declare(strict_types=1);

namespace App\Booking;

use App\Shared\Api\ApiProblem;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/** Fichiers joints aux réservations, rangés dans le même dossier que ceux de l'ancienne version. */
final readonly class Attachments
{
    private const TYPES = [
        'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp', 'pdf' => 'application/pdf',
    ];

    public function __construct(private EntityManagerInterface $entityManager, private string $directory, private int $maxBytes)
    {
    }

    /** @return list<Attachment> */
    public function of(Booking $booking): array
    {
        return $this->entityManager->getRepository(Attachment::class)->findBy(['bookingId' => $booking->id()], ['id' => 'ASC']);
    }

    public function find(Booking $booking, int $id): ?Attachment
    {
        return $this->entityManager->getRepository(Attachment::class)->findOneBy(['id' => $id, 'bookingId' => $booking->id()]);
    }

    public function maxBytes(): int
    {
        return (int) min($this->maxBytes, UploadedFile::getMaxFilesize());
    }

    /** @throws ApiProblem si le fichier est refusé */
    public function add(Booking $booking, UploadedFile $file): Attachment
    {
        $extension = strtolower($file->getClientOriginalExtension());
        if (\in_array($file->getError(), [\UPLOAD_ERR_INI_SIZE, \UPLOAD_ERR_FORM_SIZE], true) || $file->isValid() && $file->getSize() > $this->maxBytes()) {
            throw new ApiProblem(422, "Erreur, fichier trop volumineux (max : {$this->maxBytes()} octets)");
        }
        if (!$file->isValid()) {
            throw new ApiProblem(422, "Le fichier n'a pas pu être envoyé.");
        }
        if ((self::TYPES[$extension] ?? null) !== (new \finfo(\FILEINFO_MIME_TYPE))->file($file->getPathname())) {
            throw new ApiProblem(422, "Type de fichier \"$extension\" non autorisé. Autorisés : jpg, jpeg, png, gif, webp, pdf");
        }
        $attachment = new Attachment($booking, $file->getClientOriginalName(), $extension);
        $file->move($this->directory, $attachment->storedName());
        $this->entityManager->persist($attachment);
        $this->entityManager->flush();

        return $attachment;
    }

    public function remove(Attachment $attachment): void
    {
        $path = $this->path($attachment);
        if (is_file($path)) {
            unlink($path);
        }
        $this->entityManager->remove($attachment);
        $this->entityManager->flush();
    }

    /** @param list<int> $bookingIds */
    public function removeOf(array $bookingIds): void
    {
        array_map($this->remove(...), $this->entityManager->getRepository(Attachment::class)->findBy(['bookingId' => $bookingIds]));
    }

    /** @param list<int> $roomIds */
    public function removeAllOf(array $roomIds): void
    {
        /** @var list<Attachment> $attachments */
        $attachments = $this->entityManager->createQueryBuilder()
            ->select('attachment')->from(Attachment::class, 'attachment')
            ->join(Booking::class, 'booking', 'WITH', 'booking.id = attachment.bookingId')
            ->where('booking.room IN (:rooms)')->setParameter('rooms', $roomIds)
            ->getQuery()->getResult();
        array_walk($attachments, $this->remove(...));
    }

    public function path(Attachment $attachment): string
    {
        return $this->directory.'/'.$attachment->storedName();
    }

    public function type(Attachment $attachment): string
    {
        return self::TYPES[$attachment->extension()] ?? 'application/octet-stream';
    }
}
