<?php

declare(strict_types=1);

namespace FarazSms\Laravel\Exceptions;

class InvalidPatternException extends FarazSmsException
{
    public static function notFound(string $patternId): self
    {
        return new self("Pattern ID [{$patternId}] is not defined in config/faraz_sms.php.");
    }

    public static function missingCode(string $patternId): self
    {
        return new self("Pattern ID [{$patternId}] does not have a valid FarazSMS pattern code.");
    }
}
