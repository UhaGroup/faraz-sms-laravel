<?php

declare(strict_types=1);

namespace FarazSms\Laravel\Data;

readonly class TestConnectionResult
{
    /**
     * @param  array<string, mixed>|null  $plan
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public bool $ok,
        public ?string $displayName = null,
        public ?string $mobile = null,
        public ?bool $verified = null,
        public ?bool $blocked = null,
        public ?array $plan = null,
        public ?string $error = null,
        public array $raw = [],
    ) {}
}
