<?php

declare(strict_types=1);

namespace App\Shared\Api;

use Symfony\Component\Serializer\Normalizer\DenormalizerAwareInterface;
use Symfony\Component\Serializer\Normalizer\DenormalizerAwareTrait;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

/** Retire les espaces au bord des textes reçus, comme le font les formulaires de Symfony. Un mot de passe, marqué #[\SensitiveParameter], reste tel que saisi. */
final class TrimmingDenormalizer implements DenormalizerInterface, DenormalizerAwareInterface
{
    use DenormalizerAwareTrait;

    private const IS_TRIMMED = 'app_is_trimmed';

    public function supportsDenormalization(mixed $data, string $type, ?string $format = null, array $context = []): bool
    {
        return \is_array($data) && class_exists($type) && !isset($context[self::IS_TRIMMED]);
    }

    public function denormalize(mixed $data, string $type, ?string $format = null, array $context = []): mixed
    {
        \assert(\is_array($data) && class_exists($type));

        return $this->denormalizer->denormalize($this->trim($data, self::sensitiveNames($type)), $type, $format, [...$context, self::IS_TRIMMED => true]);
    }

    public function getSupportedTypes(?string $format): array
    {
        return ['object' => false];
    }

    /**
     * @param array<array-key, mixed> $data
     * @param list<string>            $sensitiveNames
     *
     * @return array<array-key, mixed>
     */
    private function trim(array $data, array $sensitiveNames = []): array
    {
        foreach ($data as $name => $value) {
            $data[$name] = match (true) {
                \in_array($name, $sensitiveNames, true) => $value,
                \is_string($value) => trim($value),
                \is_array($value) => $this->trim($value, $sensitiveNames),
                default => $value,
            };
        }

        return $data;
    }

    /**
     * @param class-string $type
     *
     * @return list<string>
     */
    private static function sensitiveNames(string $type): array
    {
        $parameters = (new \ReflectionClass($type))->getConstructor()?->getParameters() ?? [];

        return array_values(array_map(
            static fn (\ReflectionParameter $parameter): string => $parameter->getName(),
            array_filter($parameters, static fn (\ReflectionParameter $parameter): bool => [] !== $parameter->getAttributes(\SensitiveParameter::class)),
        ));
    }
}
