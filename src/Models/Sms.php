<?php

declare(strict_types=1);

namespace FarazSms\Laravel\Models;

use FarazSms\Laravel\Enums\SmsStatus;
use FarazSms\Laravel\Enums\SmsType;
use Illuminate\Database\Eloquent\Model;

class Sms extends Model
{
    protected $guarded = ['id'];

    public function getTable(): string
    {
        return (string) config('faraz_sms.database.table', 'sms');
    }

    public function getConnectionName(): ?string
    {
        return config('faraz_sms.database.connection') ?: parent::getConnectionName();
    }

    protected function casts(): array
    {
        return [
            'type' => SmsType::class,
            'status' => SmsStatus::class,
            'recipients' => 'array',
            'attributes' => 'array',
            'warnings' => 'array',
            'response' => 'array',
            'scheduled_at' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }
}
