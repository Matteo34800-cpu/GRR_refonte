<?php

declare(strict_types=1);

namespace App\Booking;

use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;

/** Ce que l'administrateur règle sur un champ additionnel. */
final readonly class CustomFieldDetails
{
    /** @param string $choices séparés par « | » ; un « & » devant marque ceux qui sont proposés d'office */
    public function __construct(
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

    public static function fromPayload(Payload $payload): self
    {
        $type = CustomFieldType::tryFrom($payload->string('type')) ?? throw new ApiProblem(400, 'invalid_parameters');
        $isConfidential = $payload->bool('isConfidential');
        if ('' === $payload->string('name')) {
            throw new ApiProblem(422, 'admin_overload_nom_obligatoire');
        }

        return new self(
            name: $payload->string('name'),
            type: $type,
            choices: \in_array($type, [CustomFieldType::Choice, CustomFieldType::Checkboxes], true) ? $payload->string('choices') : '',
            isRequired: $payload->bool('isRequired'),
            // Un champ confidentiel n'apparaît ni dans les plannings ni dans les mails
            isShownInPlanning: !$isConfidential && $payload->bool('isShownInPlanning'),
            isShownInMails: !$isConfidential && $payload->bool('isShownInMails'),
            isConfidential: $isConfidential,
            notifiedEmails: $payload->string('notifiedEmails'),
        );
    }
}
