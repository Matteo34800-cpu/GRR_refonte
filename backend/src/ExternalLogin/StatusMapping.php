<?php

declare(strict_types=1);

namespace App\ExternalLogin;

use App\User\UserStatus;
use Symfony\Component\Validator\Constraints as Assert;

/** Statut GRR donné pour une fonction du serveur CAS. */
final readonly class StatusMapping
{
    public const CODE_LENGTH = 30;
    public const LABEL_LENGTH = 200;

    public function __construct(
        #[Assert\NotBlank(message: 'champs_non_remplis')]
        #[Assert\Length(max: self::CODE_LENGTH, maxMessage: 'admin_corresp_statut_trop_long')]
        public string $code,
        #[Assert\NotBlank(message: 'champs_non_remplis')]
        #[Assert\Length(max: self::LABEL_LENGTH, maxMessage: 'admin_corresp_statut_trop_long')]
        public string $label,
        public UserStatus $status,
    ) {
    }
}
