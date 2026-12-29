<?php

declare(strict_types=1);

namespace App\Authentication;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

final class AcceptablePasswordValidator extends ConstraintValidator
{
    public function __construct(private readonly PasswordPolicy $policy)
    {
    }

    public function validate(#[\SensitiveParameter] mixed $value, Constraint $constraint): void
    {
        if (!\is_string($value) || !$this->policy->accepts($value)) {
            $this->context->addViolation(PasswordPolicy::REFUSAL);
        }
    }
}
