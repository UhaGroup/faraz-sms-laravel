<?php

declare(strict_types=1);

namespace FarazSms\Laravel\Facades;

use DateInterval;
use DateTimeInterface;
use FarazSms\Laravel\Data\BalanceData;
use FarazSms\Laravel\Data\PatternDefinition;
use FarazSms\Laravel\Data\SmsResponse;
use FarazSms\Laravel\Data\TestConnectionResult;
use FarazSms\Laravel\Enums\NumberFormat;
use FarazSms\Laravel\FarazSmsManager;
use FarazSms\Laravel\PendingSmsDispatch;
use FarazSms\Laravel\Services\AccountService;
use FarazSms\Laravel\Services\BulkService;
use FarazSms\Laravel\Services\NumberBankService;
use FarazSms\Laravel\Services\PatternService;
use FarazSms\Laravel\Services\PhonebookService;
use FarazSms\Laravel\Services\ReportService;
use FarazSms\Laravel\Services\TicketService;
use FarazSms\Laravel\Services\VoiceService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Facade;

/**
 * @method static PendingSmsDispatch queue(?string $queue = null, ?string $connection = null, DateTimeInterface|DateInterval|int|null $delay = null)
 * @method static PendingSmsDispatch sync()
 * @method static PendingSmsDispatch targetUser(int|Model|null $user)
 * @method static PendingSmsDispatch byUser(int|Model|null $user)
 * @method static SmsResponse otp(string $phone, string|int $code, string $pattern_id = 'default', array $extraAttributes = [], ?string $lineNumber = null, int|Model|null $userTargetId = null, int|Model|null $userId = null)
 * @method static SmsResponse pattern(string $phone, array $attributes, string $pattern_id = 'default', ?string $lineNumber = null, ?string $schedule = null, int|Model|null $userTargetId = null, int|Model|null $userId = null)
 * @method static SmsResponse simple(string|array $recipients, string $text, ?string $lineNumber = null, ?string $schedule = null, ?NumberFormat $numberFormat = null, int|Model|null $userTargetId = null, int|Model|null $userId = null)
 * @method static SmsResponse simpleToPhonebooks(array $selectedPhoneBooks, string $text, ?string $lineNumber = null, ?string $schedule = null, ?NumberFormat $numberFormat = null, int|Model|null $userTargetId = null, int|Model|null $userId = null)
 * @method static SmsResponse simpleFromFile(string $filePath, string $text, ?string $lineNumber = null, ?string $schedule = null, ?NumberFormat $numberFormat = null, int|Model|null $userTargetId = null, int|Model|null $userId = null)
 * @method static SmsResponse keywords(string $text, array $recipients, ?string $lineNumber = null, ?string $schedule = null, ?NumberFormat $numberFormat = null, int|Model|null $userTargetId = null, int|Model|null $userId = null)
 * @method static SmsResponse peerToPeer(array $peers, ?string $lineNumber = null, ?string $schedule = null, ?NumberFormat $numberFormat = null, int|Model|null $userTargetId = null, int|Model|null $userId = null)
 * @method static SmsResponse peerToPeerFromFile(string $filePath, ?string $lineNumber = null, ?string $schedule = null, ?NumberFormat $numberFormat = null, int|Model|null $userTargetId = null, int|Model|null $userId = null)
 * @method static SmsResponse sample(string $text, ?string $lineNumber = null, ?string $schedule = null, ?NumberFormat $numberFormat = null, int|Model|null $userTargetId = null, int|Model|null $userId = null)
 * @method static SmsResponse voiceOtp(string $recipient, ?string $code = null, int $length = 5, int|Model|null $userTargetId = null, int|Model|null $userId = null)
 * @method static array calculateCost(string $text, int $receiverCount, ?string $lineNumber = null, ?NumberFormat $numberFormat = null)
 * @method static array calculatePeerToPeerCost(array $peers, ?string $lineNumber = null, ?NumberFormat $numberFormat = null)
 * @method static TestConnectionResult test()
 * @method static BalanceData charge()
 * @method static BalanceData balance()
 * @method static PatternDefinition resolvePattern(string $patternId)
 * @method static AccountService account()
 * @method static PatternService patterns()
 * @method static PhonebookService phonebooks()
 * @method static ReportService reports()
 * @method static BulkService bulk()
 * @method static NumberBankService numberBank()
 * @method static VoiceService voice()
 * @method static TicketService tickets()
 *
 * @see FarazSmsManager
 */
class SMS extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return FarazSmsManager::class;
    }
}
