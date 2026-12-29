<?php

declare(strict_types=1);

namespace App\Booking;

use Symfony\Component\Validator\Constraints as Assert;

/** Ce que l'administrateur règle sur un champ additionnel. */
final readonly class CustomFieldDetails
{
    /** @param string $choices séparés par « | » ; un « & » devant marque ceux qui sont proposés d'office */
    public function __construct(
        #[Assert\NotBlank(message: 'admin_overload_nom_obligatoire')]
        public string $name,
        public CustomFieldType $type = CustomFieldType::Text,
        public string $choices = '',
        public bool $isRequired = false,
        public bool $isShownInPlanning = false,
        public bool $isShownInMails = false,
        public bool $isConfidential = false,
        public string $notifiedEmails = '',
    ) {
    }

    /** Un champ confidentiel n'apparaît ni dans les plannings ni dans les mails. */
    public function coherent(): self
    {
        return new self(...[
            ...get_object_vars($this),
            'choices' => \in_array($this->type, [CustomFieldType::Choice, CustomFieldType::Checkboxes], true) ? $this->choices : '',
            'isShownInPlanning' => !$this->isConfidential && $this->isShownInPlanning,
            'isShownInMails' => !$this->isConfidential && $this->isShownInMails,
        ]);
    }
}
