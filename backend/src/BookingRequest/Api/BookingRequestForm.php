<?php

declare(strict_types=1);

namespace App\BookingRequest\Api;

use App\Booking\Editing\TimeRange;
use App\BookingRequest\Requester;
use App\Shared\Api\ApiProblem;
use Symfony\Component\Validator\Constraints as Assert;

/** Demande de réservation faite sans droit de réserver. */
final readonly class BookingRequestForm
{
    public function __construct(
        #[Assert\NotBlank(message: 'champ_obligatoire')]
        public string $lastName,
        #[Assert\NotBlank(message: 'champ_obligatoire')]
        public string $firstName,
        #[Assert\NotBlank(message: 'admin_import_err_email')]
        #[Assert\Email(message: 'admin_import_err_email')]
        #[Assert\Length(max: 255, maxMessage: 'admin_import_err_email')]
        public string $email,
        #[Assert\NotBlank(message: 'champ_obligatoire')]
        public string $subject,
        public int $roomId,
        #[Assert\NotNull(message: 'demande_resa_creneau_invalide')]
        public ?\DateTimeImmutable $date,
        #[Assert\Range(min: 0, max: 23, notInRangeMessage: 'demande_resa_creneau_invalide')]
        public int $hour,
        #[Assert\Range(min: 0, max: 59, notInRangeMessage: 'demande_resa_creneau_invalide')]
        public int $minute,
        #[Assert\Positive(message: 'demande_resa_creneau_invalide')]
        public int $durationMinutes,
        public string $phone = '',
        public string $captcha = '',
        public string $locale = '',
    ) {
    }

    public function requester(): Requester
    {
        return new Requester($this->lastName, $this->firstName, $this->email, $this->phone);
    }

    public function range(): TimeRange
    {
        $start = ($this->date ?? throw new ApiProblem(422, 'demande_resa_creneau_invalide'))->setTime($this->hour, $this->minute);

        return new TimeRange($start, $start->setTimestamp($start->getTimestamp() + $this->durationMinutes * 60));
    }
}
