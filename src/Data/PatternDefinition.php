<?php

declare(strict_types=1);

namespace FarazSms\Laravel\Data;

use FarazSms\Laravel\Enums\NumberFormat;

readonly class PatternDefinition
{
    public function __construct(
        public string $id,
        public string $code,
        public string $otpVariable = 'code',
        public ?string $lineNumber = null,
        public ?NumberFormat $numberFormat = null,
    ) {}
}
