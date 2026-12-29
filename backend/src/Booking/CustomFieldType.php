<?php

declare(strict_types=1);

namespace App\Booking;

enum CustomFieldType: string
{
    case Text = 'text';
    case LongText = 'textarea';
    case Number = 'numeric';
    /** Un seul choix. */
    case Choice = 'list';
    /** Plusieurs choix, enregistrés séparés par « | ». */
    case Checkboxes = 'checkbox';

    public function key(): string
    {
        return lcfirst($this->name);
    }
}
