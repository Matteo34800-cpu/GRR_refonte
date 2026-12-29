<?php

declare(strict_types=1);

namespace App\Administration\Dashboard;

use Symfony\Component\Validator\Constraints as Assert;

/** Blocs montrés, dans cet ordre. */
final readonly class Layout
{
    public function __construct(
        /** @var list<WidgetPlacement> */
        #[Assert\Valid]
        public array $widgets = [],
    ) {
    }

    /** @return array<string, int> largeur par bloc */
    public function widths(): array
    {
        $widths = [];
        foreach ($this->widgets as $placement) {
            $widths[$placement->id->value] = Widget::closestWidth($placement->width);
        }

        return $widths;
    }
}
