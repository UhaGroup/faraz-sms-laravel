<?php

declare(strict_types=1);

namespace FarazSms\Laravel\Data;

use FarazSms\Laravel\Models\Sms;

readonly class SmsResponse
{
    /**
     * @param  array<string, mixed>  $raw
     * @param  array<int, array<string, mixed>>  $warnings
     */
    public function __construct(
        public bool $success,
        public ?int $sendRequestId = null,
        public ?string $status = null,
        public ?string $message = null,
        public array $warnings = [],
        public array $raw = [],
        public ?Sms $record = null,
        public bool $queued = false,
    ) {}
}
