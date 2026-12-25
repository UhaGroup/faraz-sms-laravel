<?php

declare(strict_types=1);

namespace FarazSms\Laravel\Console\Commands;

use FarazSms\Laravel\Enums\SmsStatus;
use FarazSms\Laravel\Facades\SMS;
use FarazSms\Laravel\Models\Sms as SmsModel;
use Illuminate\Console\Command;
use Throwable;

class SyncSmsStatusCommand extends Command
{
    protected $signature = 'faraz-sms:sync-status {--limit=100 : Maximum records to check}';

    protected $description = 'Sync delivery status of sent SMS records from FarazSMS API';

    public function handle(): int
    {
        $limit = (int) $this->option('limit');

        $records = SmsModel::query()
            ->whereNotNull('send_request_id')
            ->whereIn('status', [SmsStatus::Sent->value, SmsStatus::Pending->value])
            ->latest('id')
            ->limit($limit)
            ->get();

        $updated = 0;

        foreach ($records as $record) {
            try {
                $response = SMS::reports()->sendRequestItems($record->send_request_id, limit: 1);
                $item = $response['data']['data'][0] ?? null;

                if (! is_array($item)) {
                    continue;
                }

                $remoteStatus = (string) ($item['status'] ?? '');
                $mappedStatus = match ($remoteStatus) {
                    'delivered' => SmsStatus::Delivered,
                    'blacklist' => SmsStatus::Blacklist,
                    'delivery-failure', 'send-failure', 'system-error' => SmsStatus::DeliveryFailure,
                    'delivery-undetermined' => SmsStatus::DeliveryUndetermined,
                    default => $record->status,
                };

                $record->update([
                    'status' => $mappedStatus,
                    'delivery_status' => $remoteStatus ?: null,
                    'delivery_check_reason' => $item['delivery_check_reason'] ?? null,
                ]);
                $updated++;
            } catch (Throwable $e) {
                $this->components->warn("Record #{$record->id}: {$e->getMessage()}");
            }
        }

        $this->components->info("Synced {$updated} SMS record(s).");

        return self::SUCCESS;
    }
}
