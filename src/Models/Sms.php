<?php

declare(strict_types=1);

namespace FarazSms\Laravel\Models;

use App\Casts\EncryptedWithHash;
use App\Traits\HasEncryptedSearch;
use FarazSms\Laravel\Enums\SmsStatus;
use FarazSms\Laravel\Enums\SmsType;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Hidden(['phone_hash'])]
class Sms extends Model
{
    use HasEncryptedSearch;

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
        $phoneCast = (string) config('faraz_sms.database.phone_cast', EncryptedWithHash::class);

        return [
            'phone' => $phoneCast.':phone_hash',
            'recipients' => 'encrypted:array',
            'type' => SmsType::class,
            'status' => SmsStatus::class,
            'attributes' => 'array',
            'warnings' => 'array',
            'response' => 'array',
            'scheduled_at' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function encryptedSearchColumns(): array
    {
        return [
            'phone' => 'phone_hash',
        ];
    }

    public function user(): BelongsTo
    {
        $userModel = (string) config('faraz_sms.database.user_model', \App\Models\User::class);

        return $this->belongsTo($userModel, 'user_id');
    }

    public function targetUser(): BelongsTo
    {
        $userModel = (string) config('faraz_sms.database.user_model', \App\Models\User::class);

        return $this->belongsTo($userModel, 'user_target_id');
    }
}
