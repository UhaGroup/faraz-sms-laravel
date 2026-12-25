<?php

declare(strict_types=1);

namespace FarazSms\Laravel\Notifications\Channels;

use FarazSms\Laravel\Facades\SMS;
use Illuminate\Notifications\Notification;

class FarazSmsChannel
{
    public function send(object $notifiable, Notification $notification): void
    {
        if (! method_exists($notification, 'toFarazSms')) {
            return;
        }

        $payload = $notification->toFarazSms($notifiable);

        if (! is_array($payload)) {
            return;
        }

        $mobile = $payload['mobile']
            ?? (method_exists($notifiable, 'routeNotificationFor') ? $notifiable->routeNotificationFor('faraz_sms', $notification) : null)
            ?? ($notifiable->mobile ?? null);

        if (! is_string($mobile) || $mobile === '') {
            return;
        }

        $dispatcher = ($payload['queue'] ?? false) ? SMS::queue() : SMS::getFacadeRoot();

        if (isset($payload['pattern_id'])) {
            $dispatcher->pattern(
                phone: $mobile,
                attributes: $payload['attributes'] ?? [],
                pattern_id: (string) $payload['pattern_id'],
                lineNumber: $payload['line_number'] ?? null,
            );

            return;
        }

        if (isset($payload['text'])) {
            $dispatcher->simple(
                recipients: $mobile,
                text: (string) $payload['text'],
                lineNumber: $payload['line_number'] ?? null,
            );
        }
    }
}
