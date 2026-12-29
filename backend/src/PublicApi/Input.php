<?php

declare(strict_types=1);

namespace App\PublicApi;

use Symfony\Component\HttpFoundation\Request;

/** Lit ce qu'une application envoie : corps JSON (ou formulaire), dates et périodes. */
final class Input
{
    private const MAX_DAYS = 366;
    /** Les dates sont des entiers de 32 bits dans la base : 19 janvier 2038. */
    private const LAST_TIMESTAMP = 2147483647;
    private const DATE_FORMATS = [\DateTimeInterface::ATOM, 'Y-m-d\TH:i:s.uP', 'Y-m-d\TH:i:s', 'Y-m-d\TH:i', 'Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d'];

    /** @return array<array-key, mixed> */
    public static function body(Request $request): array
    {
        $content = trim($request->getContent());
        if ('' === $content) {
            return $request->request->all();
        }
        $data = json_decode($content, true, 32);
        if (null === $data && 'null' !== $content) {
            throw new PublicApiProblem(400, 'invalid_json', "Le corps de la requête n'est pas un JSON valide.");
        }
        if (!\is_array($data) || [] !== $data && array_is_list($data)) {
            throw new PublicApiProblem(400, 'invalid_json', 'Le corps de la requête doit être un objet JSON.');
        }

        return $data;
    }

    /**
     * Textes obligatoires.
     *
     * @param array<array-key, mixed> $body
     *
     * @return list<string> dans l'ordre demandé
     */
    public static function required(array $body, string $message, string ...$names): array
    {
        $values = array_map(static fn (string $name): string => self::text($body, $name), $names);
        $missing = array_filter(array_combine($names, $values), static fn (string $value): bool => '' === $value);
        if ([] !== $missing) {
            throw PublicApiProblem::invalid($message, array_map(static fn (): string => 'Requis.', $missing));
        }

        return array_values($values);
    }

    /** @param array<array-key, mixed> $body */
    public static function text(array $body, string $name): string
    {
        $value = $body[$name] ?? '';

        return \is_string($value) ? $value : '';
    }

    /** Date ISO 8601, à l'heure de GRR si elle ne dit pas son fuseau, ou nombre de secondes depuis 1970. */
    public static function moment(mixed $value, \DateTimeZone $timezone): ?\DateTimeImmutable
    {
        if (\is_int($value) || \is_string($value) && ctype_digit($value)) {
            // Un nombre trop grand donnerait une date que ni PHP ni la base ne savent représenter
            return (int) $value >= 0 && (int) $value <= self::LAST_TIMESTAMP && \strlen((string) $value) <= \strlen((string) self::LAST_TIMESTAMP)
                ? (new \DateTimeImmutable())->setTimestamp((int) $value)->setTimezone($timezone)
                : null;
        }
        if (!\is_string($value)) {
            return null;
        }
        foreach (self::DATE_FORMATS as $format) {
            $moment = \DateTimeImmutable::createFromFormat('!'.$format, trim($value), $timezone);
            // Un avertissement signale une date qui n'existe pas, comme le 30 février
            if (false !== $moment && false === \DateTimeImmutable::getLastErrors()) {
                return $moment->setTimezone($timezone);
            }
        }

        return null;
    }

    /** @return array{\DateTimeImmutable, \DateTimeImmutable} paramètres « from » et « to » */
    public static function period(Request $request, \DateTimeImmutable $defaultStart, int $defaultDays): array
    {
        $start = self::queryMoment($request, 'from', $defaultStart->getTimezone()) ?? $defaultStart;
        $end = self::queryMoment($request, 'to', $defaultStart->getTimezone()) ?? $start->modify("+$defaultDays days");
        if ($end <= $start) {
            throw new PublicApiProblem(422, 'invalid_period', '« to » doit être postérieur à « from ».');
        }
        if ($end > $start->modify('+'.self::MAX_DAYS.' days')) {
            throw new PublicApiProblem(422, 'invalid_period', 'Période limitée à '.self::MAX_DAYS.' jours.');
        }

        return [$start, $end];
    }

    public static function optionalId(Request $request, string $name): ?int
    {
        $value = $request->query->getString($name);
        if ('' !== $value && !ctype_digit($value)) {
            throw new PublicApiProblem(400, 'invalid_parameter', "« $name » doit être un entier.");
        }

        return '' === $value ? null : (int) $value;
    }

    private static function queryMoment(Request $request, string $name, \DateTimeZone $timezone): ?\DateTimeImmutable
    {
        return $request->query->has($name)
            ? self::moment($request->query->getString($name), $timezone) ?? throw new PublicApiProblem(422, 'invalid_field', "Le champ « $name » doit être une date ISO 8601.", ['field' => $name]) : null;
    }
}
