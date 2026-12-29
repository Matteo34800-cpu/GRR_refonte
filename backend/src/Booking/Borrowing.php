<?php

declare(strict_types=1);

namespace App\Booking;

/** Où en est la ressource prêtée pour une réservation, avec les valeurs de l'ancienne version. */
enum Borrowing: string
{
    case Returned = '-';
    case Borrowed = 'y';
    /** Empruntée, avec un rappel envoyé chaque jour après la fin de la réservation. */
    case BorrowedWithReminder = 'e';

    public function key(): string
    {
        return lcfirst($this->name);
    }

    public static function fromKey(string $key): ?self
    {
        foreach (self::cases() as $case) {
            if ($case->key() === $key) {
                return $case;
            }
        }

        return null;
    }
}
