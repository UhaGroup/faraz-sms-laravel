<?php

declare(strict_types=1);

namespace FarazSms\Laravel\Enums;

enum SmsStatus: string
{
    case Pending = 'pending';
    case Queued = 'queued';
    case Sent = 'sent';
    case Delivered = 'delivered';
    case Failed = 'failed';
    case Blacklist = 'blacklist';
    case DeliveryFailure = 'delivery-failure';
    case DeliveryUndetermined = 'delivery-undetermined';
    case Cancelled = 'cancelled';
}
