<?php

declare(strict_types=1);

use KaririCode\Validator\Attribute\Validate;

final readonly class Line
{
    public function __construct(
        #[Validate(['range', ['min'=>1, 'max'=>100]])]
        public int $quantity,
        #[Validate(['range', ['min'=>1, 'max'=>12]])]
        public int $months,
        #[Validate(['range', ['min'=>0, 'max'=>3]])]
        public int $zone,
    ) {}
}
