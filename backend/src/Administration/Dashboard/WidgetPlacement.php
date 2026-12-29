<?php

declare(strict_types=1);

namespace App\Administration\Dashboard;

final readonly class WidgetPlacement
{
    public function __construct(
        public Widget $id,
        public int $width,
    ) {
    }
}
