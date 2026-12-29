<?php

declare(strict_types=1);

namespace App\Shared\Api;

use App\Settings\Settings;
use Symfony\Component\Serializer\Exception\NotNormalizableValueException;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

/**
 * Lit un jour « AAAA-MM-JJ », à minuit dans le fuseau horaire du site.
 * Un champ de date laissé vide vaut null : la donnée doit donc être facultative, avec une contrainte NotNull si le jour est obligatoire.
 */
final readonly class SiteDayDenormalizer implements DenormalizerInterface
{
    public function __construct(private Settings $settings)
    {
    }

    public function supportsDenormalization(mixed $data, string $type, ?string $format = null, array $context = []): bool
    {
        return \DateTimeImmutable::class === $type;
    }

    public function denormalize(mixed $data, string $type, ?string $format = null, array $context = []): ?\DateTimeImmutable
    {
        if ('' === $data) {
            return null;
        }
        $day = \is_string($data) ? \DateTimeImmutable::createFromFormat('!Y-m-d', $data, $this->settings->timezone()) : false;
        if (false === $day || $day->format('Y-m-d') !== $data) {
            $path = $context['deserialization_path'] ?? null;
            throw NotNormalizableValueException::createForUnexpectedDataType('Jour « AAAA-MM-JJ » attendu.', $data, ['string'], \is_string($path) ? $path : null, true);
        }

        return $day;
    }

    public function getSupportedTypes(?string $format): array
    {
        return [\DateTimeImmutable::class => true];
    }
}
