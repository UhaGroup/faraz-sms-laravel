<?php

declare(strict_types=1);

namespace FarazSms\Laravel\Exceptions;

use Throwable;

class ApiRequestException extends FarazSmsException
{
    /**
     * @param  array<string, mixed>  $responseBody
     */
    public function __construct(
        string $message,
        public readonly int $statusCode = 0,
        public readonly array $responseBody = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $statusCode, $previous);
    }
}
