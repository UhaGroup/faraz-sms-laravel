<?php

declare(strict_types=1);

namespace FarazSms\Laravel\Notifications\Channels;

use FarazSms\Laravel\Facades\SMS;
use Illuminate\Database\Eloquent\Model;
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

        $phone = $payload['phone']
            ?? $payload['mobile']
            ?? (method_exists($notifiable, 'routeNotificationFor') ? $notifiable->routeNotificationFor('faraz_sms', $notification) : null)
            ?? ($notifiable->phone ?? $notifiable->mobile ?? null);

        if (! is_string($phone) || $phone === '') {
            return;
        }

        $targetUserId = $payload['user_target_id'] ?? ($notifiable instanceof Model ? $notifiable : null);
        $userId = $payload['user_id'] ?? null;

        $dispatcher = ($payload['queue'] ?? false) ? SMS::queue() : SMS::getFacadeRoot();

        if (isset($payload['pattern_id'])) {
            $dispatcher->pattern(
                phone: $phone,
                attributes: $payload['attributes'] ?? [],
                pattern_id: (string) $payload['pattern_id'],
                lineNumber: $payload['line_number'] ?? null,
                userTargetId: $targetUserId,
                userId: $userId,
            );

            return;
        }

        if (isset($payload['text'])) {
            $dispatcher->simple(
                recipients: $phone,
                text: (string) $payload['text'],
                lineNumber: $payload['line_number'] ?? null,
                userTargetId: $targetUserId,
                userId: $userId,
            );
        }
    }
}
