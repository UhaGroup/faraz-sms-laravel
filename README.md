# FarazSMS Laravel 13 Package (PHP 8.4)

پکیج کامل لاراول ۱۳ و PHP 8.4 برای اتصال به وب‌سرویس پیامک فراز اس‌ام‌اس (`https://api.iranpayamak.com`).

## پیش‌نیازها

- PHP `^8.4`
- Laravel `^13.0`
- کلاس کست `App\Casts\EncryptedWithHash` و تریت `App\Traits\HasEncryptedSearch` در پروژه (قابل تغییر در کانفیگ)

---

## نصب و راه‌اندازی

### ۱. تعریف مخزن محلی در `composer.json`

پوشه `faraz-sms-laravel` را در مسیر `packages/faraz-sms-laravel` قرار دهید و بخش زیر را به `composer.json` پروژه اضافه کنید:

```json
"repositories": [
    {
        "type": "path",
        "url": "packages/faraz-sms-laravel"
    }
]
```

### ۲. نصب پکیج، انتشار کانفیگ و اجرای مایگریشن

```bash
composer require faraz-sms/laravel:*
php artisan vendor:publish --tag=faraz-sms-config
php artisan migrate
```

در صورت نیاز به شخصی‌سازی مایگریشن:

```bash
php artisan vendor:publish --tag=faraz-sms-migrations
```

---

## تنظیمات `.env` و `config/faraz_sms.php`

### متغیرهای محیطی (`.env`)

```env
FARAZ_SMS_BASE_URL=https://api.iranpayamak.com
FARAZ_SMS_API_KEY=your-api-key
FARAZ_SMS_BEARER_TOKEN=
FARAZ_SMS_LINE_NUMBER=90008361
FARAZ_SMS_NUMBER_FORMAT=english
FARAZ_SMS_TIMEOUT=15
FARAZ_SMS_RETRY_TIMES=2
FARAZ_SMS_RETRY_SLEEP_MS=300

# Pattern Codes
FARAZ_SMS_DEFAULT_PATTERN=default
FARAZ_SMS_PATTERN_DEFAULT=SJ3FgPrE0C
FARAZ_SMS_PATTERN_LOGIN_OTP=AbC123XyZ0
FARAZ_SMS_PATTERN_ORDER_CONFIRM=OrD987KlM1

# Queue
FARAZ_SMS_QUEUE_ENABLED=false
FARAZ_SMS_QUEUE_CONNECTION=redis
FARAZ_SMS_QUEUE_NAME=sms
FARAZ_SMS_QUEUE_TRIES=3

# Database
FARAZ_SMS_DB_ENABLED=true
FARAZ_SMS_DB_TABLE=sms
FARAZ_SMS_USERS_TABLE=users
```

### تعریف پترن‌ها در `config/faraz_sms.php`

هر کلید در آرایه `patterns` به‌عنوان `pattern_id` عمل می‌کند:

```php
'patterns' => [
    'default' => [
        'code' => env('FARAZ_SMS_PATTERN_DEFAULT', ''),
        'otp_variable' => 'code',
        'line_number' => null,      // استفاده از خط پیش‌فرض
        'number_format' => null,    // استفاده از فرمت پیش‌فرض
    ],
    'login_otp' => [
        'code' => env('FARAZ_SMS_PATTERN_LOGIN_OTP', ''),
        'otp_variable' => 'verification-code',
        'line_number' => '3000505',
        'number_format' => 'english',
    ],
    'order_confirm' => [
        'code' => env('FARAZ_SMS_PATTERN_ORDER_CONFIRM', ''),
        'otp_variable' => 'code',
        'line_number' => '90008361',
        'number_format' => 'persian',
    ],
    // تعریف کوتاه (فقط کد پترن؛ نام متغیر OTP به‌صورت پیش‌فرض code خواهد بود)
    'simple_verify' => 'Xy98Pq76Rs',
],
```

---

## تست اتصال و استعلام موجودی کیف پول

### تست اتصال (`SMS::test()`)

```php
use FarazSms\Laravel\Facades\SMS;

$result = SMS::test();

if ($result->ok) {
    $name = $result->displayName;
    $mobile = $result->mobile;
    $verified = $result->verified;
    $blocked = $result->blocked;
    $plan = $result->plan; // ['id' => ..., 'title' => ..., 'expiryDate' => ...]
} else {
    logger()->error('FarazSMS connection failed', ['error' => $result->error]);
}
```

### استعلام موجودی کیف پول (`SMS::charge()` / `SMS::balance()`)

```php
use FarazSms\Laravel\Facades\SMS;

$wallet = SMS::charge(); // یا SMS::balance()

$amountToman = $wallet->balanceAmount; // موجودی به تومان
$smsCount = $wallet->balanceCount;     // تعداد پیامک قابل ارسال
$details = $wallet->details;           // جزئیات تعرفه‌ها: [['count' => 25, 'rate' => 200, 'amount' => 5000]]
```

---

## ارسال پیامک OTP و پترن

### ارسال سریع OTP با `SMS::otp()`

```php
use FarazSms\Laravel\Facades\SMS;

// استفاده از پترن پیش‌فرض (default)
$response = SMS::otp('09120000000', 48291);

// مشخص کردن pattern_id از config/faraz_sms.php
$response = SMS::otp('09120000000', 48291, pattern_id: 'login_otp');

// ارسال OTP همراه با متغیرهای اضافی و خط اختصاصی
$response = SMS::otp(
    phone: '+989120000000', // به‌صورت خودکار به 09120000000 نرمال‌سازی می‌شود
    code: '94012',
    pattern_id: 'login_otp',
    extraAttributes: ['app_name' => 'فروشگاه ما'],
    lineNumber: '3000505',
);
```

### ارسال پترن با متغیرهای دلخواه (`SMS::pattern()`)

```php
use FarazSms\Laravel\Facades\SMS;

$response = SMS::pattern(
    phone: '09120000000',
    attributes: [
        'name' => 'علی رضایی',
        'order_id' => '10452',
        'amount' => '250000',
    ],
    pattern_id: 'order_confirm',
);

// بررسی نتیجه و هشدارهای احتمالی خط خدماتی
if ($response->success) {
    $sendRequestId = $response->sendRequestId;
    $smsModel = $response->record;

    if ($response->warnings !== []) {
        logger()->warning('FarazSMS pattern warnings', $response->warnings);
    }
}
```

---

## صف (Queue) و Job

تمامی درخواست‌های ارسال به‌صورت خودکار دارای هدر یکتای `Idempotency-Key` (UUID) هستند؛ بنابراین در صورت retry شدن Job، پیامک تکراری ارسال و هزینه مجدد کسر نمی‌شود.

```php
use FarazSms\Laravel\Facades\SMS;

// ارسال در صف پیش‌فرض کانفیگ
SMS::queue()->otp('09120000000', 12345, pattern_id: 'default');

// تعیین صف، کانکشن و تاخیر
SMS::queue()
    ->onConnection('redis')
    ->onQueue('high-priority-sms')
    ->delay(now()->addSeconds(15))
    ->pattern('09120000000', ['name' => 'علی'], pattern_id: 'order_confirm');

// حالت فشرده
SMS::queue(queue: 'sms', connection: 'redis', delay: 30)
    ->simple('09120000000', 'پیامک با تاخیر ۳۰ ثانیه‌ای');

// ارسال همگام (فوری) حتی زمانی که FARAZ_SMS_QUEUE_ENABLED=true باشد
SMS::sync()->otp('09120000000', 98765);
```

---

## ثبت `user_id` و `user_target_id`

- ستون `user_id` به‌صورت خودکار از `Auth::id()` در لحظه فراخوانی (قبل از ورود به صف) ثبت می‌شود.
- ستون `user_target_id` اختیاری (`nullable`) است و کاربر هدف پیامک را مشخص می‌کند.

```php
use App\Models\User;
use FarazSms\Laravel\Facades\SMS;

$target = User::findOrFail(42);
$admin = User::findOrFail(1);

// تعیین کاربر هدف به‌صورت زنجیره‌ای (user_id از Auth::id() پر می‌شود)
SMS::targetUser($target)->otp($target->phone, 54321);

// تعیین همزمان کاربر ارسال‌کننده و کاربر هدف + ارسال در صف
SMS::queue('sms')
    ->byUser($admin)
    ->targetUser($target)
    ->pattern($target->phone, ['order_id' => '9001'], pattern_id: 'order_confirm');

// ارسال شناسه عددی به‌صورت پارامتر مستقیم
SMS::simple(
    recipients: $target->phone,
    text: 'حساب کاربری شما تایید شد.',
    userTargetId: $target->id,
    userId: $admin->id,
);
```

---

## سایر روش‌های ارسال پیامک

### پیامک ساده (`SMS::simple()`)

```php
use FarazSms\Laravel\Enums\NumberFormat;
use FarazSms\Laravel\Facades\SMS;

// به یک شماره
SMS::simple('09120000000', 'سلام، سفارش شما ثبت شد.');

// به چند شماره همراه با زمان‌بندی و اعداد فارسی
SMS::simple(
    recipients: ['09120000000', '09120000001'],
    text: 'کد تخفیف 20 درصدی تا پایان هفته فعال است.',
    lineNumber: '90008361',
    schedule: '2026-12-30 10:00:00',
    numberFormat: NumberFormat::Persian,
);
```

### ارسال به دفترچه تلفن (`SMS::simpleToPhonebooks()`)

```php
SMS::simpleToPhonebooks(
    selectedPhoneBooks: [
        ['id' => 123],
        ['id' => 456, 'offset' => 0, 'limit' => 500],
    ],
    text: 'اطلاعیه جدید برای اعضای باشگاه مشتریان',
);
```

### ارسال از فایل اکسل/CSV (`SMS::simpleFromFile()`)

```php
SMS::simpleFromFile(
    filePath: storage_path('app/imports/recipients.xlsx'),
    text: 'متن پیامک گروهی',
);
```

### ارسال پیامک متغیر‌دار (`SMS::keywords()`)

```php
SMS::keywords(
    text: 'سلام %name%، مبلغ فاکتور شما %amount% تومان است.',
    recipients: [
        ['mobile' => '09120000000', 'name' => 'علی', 'amount' => '150000'],
        ['mobile' => '09120000001', 'name' => 'سارا', 'amount' => '320000'],
    ],
);
```

### ارسال نظیربه‌نظیر (`SMS::peerToPeer()` و `SMS::peerToPeerFromFile()`)

```php
SMS::peerToPeer([
    [
        'text' => 'سلام علی، جلسه ساعت ۱۰ برگزار می‌شود.',
        'recipients' => ['09120000000'],
    ],
    [
        'text' => 'سلام رضا، گزارش آماده است.',
        'recipients' => ['09120000002'],
    ],
]);

// از طریق فایل اکسل
SMS::peerToPeerFromFile(storage_path('app/imports/peers.xlsx'));
```

### ارسال پیامک نمونه به شماره صاحب حساب (`SMS::sample()`)

```php
SMS::sample('متن آزمایشی برای بررسی روی خط تست');
```

### کد تایید صوتی (`SMS::voiceOtp()`)

```php
// با کد مشخص
$response = SMS::voiceOtp('09120000000', code: '7391');

// تولید کد توسط سرور با طول ۵ رقم
$response = SMS::voiceOtp('09120000000', length: 5);
$generatedCode = $response->raw['data']['code'] ?? null;

// استعلام وضعیت تماس صوتی
$status = SMS::voice()->otpStatus(123456);
```

### محاسبه هزینه ارسال

```php
// محاسبه هزینه پیامک ساده/پترن
$cost = SMS::calculateCost('متن نمونه پیامک', receiverCount: 250);

// محاسبه هزینه پیامک نظیربه‌نظیر
$p2pCost = SMS::calculatePeerToPeerCost([
    ['text' => 'متن اول', 'receiver_count' => 10],
    ['text' => 'متن دوم', 'receiver_count' => 5],
]);
```

---

## سرویس‌های تکمیلی وب‌سرویس

### حساب کاربری، کارت بانکی و شارژ کیف پول (`SMS::account()`)

```php
// پروفایل و خطوط در دسترس
$profile = SMS::account()->profile();
$lines = SMS::account()->accessibleLines(search: '9000', isDedicated: true);

// مدیریت کارت‌های بانکی
$cards = SMS::account()->bankCards();
$newCard = SMS::account()->registerBankCard('6037991234567890');

// ساخت لینک پرداخت شارژ کیف پول (حداقل ۵۰٬۰۰۰ تومان)
$payment = SMS::account()->createWalletChargeLink(
    amount: 100000,
    bankCardId: 12,
    redirectUrl: route('payment.faraz.callback'),
);
$paymentUrl = $payment['data']['url'];

// استعلام قطعی وضعیت شارژ پس از بازگشت از درگاه
$chargeStatus = SMS::account()->walletChargeStatus($request->string('key')->toString());
if (($chargeStatus['data']['paid'] ?? false) === true) {
    // شارژ موفق
}
```

### مدیریت پترن‌ها (`SMS::patterns()`)

```php
$allPatterns = SMS::patterns()->list();
$pattern = SMS::patterns()->find('SJ3FgPrE0C');

// ایجاد پترن جدید (category: 1=otp, 2=club, 3=order, 255=others)
SMS::patterns()->create(
    text: 'کد تایید شما: %code%',
    website: 'example.com',
    vars: [
        ['var' => 'code', 'length' => 6, 'type' => 'int'],
    ],
    category: 1,
    share: 1,
    description: 'پترن ورود کاربران',
);

// حذف پترن
SMS::patterns()->delete('SJ3FgPrE0C');
```

### دفترچه تلفن و مخاطبین (`SMS::phonebooks()`)

```php
$books = SMS::phonebooks()->list(page: 1, limit: 20);
$created = SMS::phonebooks()->create('مشتریان VIP', attributes: [2]);
SMS::phonebooks()->update(44, 'مشتریان طلایی', attributes: [1, 3]);

// مخاطبین
$contacts = SMS::phonebooks()->contacts(phoneBookId: 33, search: '0912');
SMS::phonebooks()->addContact([
    'phone_book_id' => 33,
    'prefix' => 'man',
    'mobile' => '09123456781',
    'name' => 'علی رضایی',
]);

// افزودن گروهی (حداکثر ۵۰۰ مخاطب در هر درخواست)
SMS::phonebooks()->bulkUpsertContacts(33, [
    ['prefix' => 'man', 'mobile' => '09120000001', 'name' => 'کاربر ۱'],
    ['prefix' => 'woman', 'mobile' => '09120000002', 'name' => 'کاربر ۲'],
]);

// ایمپورت با اکسل و حذف مخاطب
SMS::phonebooks()->excelUpsertContacts(33, storage_path('app/contacts.xlsx'));
SMS::phonebooks()->deleteContact(991);

// ویژگی‌های دفترچه تلفن
$attrs = SMS::phonebooks()->attributes(type: 'string');
SMS::phonebooks()->createAttribute('کد ملی', type: 'number');
```

### گزارش ارسال‌ها و پیامک‌های دریافتی (`SMS::reports()`)

```php
$requests = SMS::reports()->sendRequests(status: 'sent', page: 1, limit: 20);
$details = SMS::reports()->sendRequestDetails(407328);
$items = SMS::reports()->sendRequestItems(407328, status: 'delivered');
$inbox = SMS::reports()->inbox(page: 1, limit: 20);
```

### ارسال منطقه‌ای / انبوه (`SMS::bulk()`)

```php
$provinces = SMS::bulk()->provinces();
$counties = SMS::bulk()->counties(provinceId: 8);
$cities = SMS::bulk()->cities(countyId: 343);

$count = SMS::bulk()->receiverCount([
    'province_id' => 8,
    'gender_id' => '1',
    'operator' => '1',
]);

SMS::bulk()->send([
    'filters' => [
        ['province_id' => 8, 'row_from' => 0, 'row_count' => 1000],
    ],
    'text' => 'پیامک تبلیغاتی منطقه‌ای',
    'line_number' => '90008361',
    'number_format' => 'english',
]);
```

### بانک شماره، پیام صوتی و تیکت (`numberBank`, `voice`, `tickets`)

```php
// بانک شماره
$banks = SMS::numberBank()->list(provinceId: 8, cityId: 1, includePublicBanks: true);
$bank = SMS::numberBank()->find(5);

// پیام صوتی
$voiceCost = SMS::voice()->calculateCost(fileId: 123, receiverCount: 500);
$audioBinary = SMS::voice()->downloadFile(123);

// تیکت پشتیبانی
$tickets = SMS::tickets()->list(status: 'answered');
$ticket = SMS::tickets()->show(105);
SMS::tickets()->create(
    departmentId: '1',
    title: 'فعالسازی خط خدماتی',
    importance: 'important',
    question: 'درخواست فعالسازی خط 90008361',
);
SMS::tickets()->reply(105, 'مدارک ارسال شد.');
SMS::tickets()->close(105);
```

---

## کار با مدل `Sms` و جستجوی رمزنگاری‌شده

ستون `phone` با `EncryptedWithHash::class . ':phone_hash'` و ستون `recipients` با `encrypted:array` رمزنگاری می‌شوند و تریت `HasEncryptedSearch` روی مدل فعال است.

```php
use FarazSms\Laravel\Enums\SmsStatus;
use FarazSms\Laravel\Models\Sms;

// جستجو روی شماره رمزنگاری‌شده از طریق phone_hash
$logs = Sms::query()
    ->whereEncrypted('phone', '09120000000')
    ->with(['user', 'targetUser'])
    ->latest()
    ->get();

// فیلتر پیامک‌های ناموفق یک کاربر هدف
$failed = Sms::query()
    ->where('user_target_id', $user->id)
    ->where('status', SmsStatus::Failed)
    ->get();
```

---

## استفاده در Laravel Notifications

```php
namespace App\Notifications;

use FarazSms\Laravel\Notifications\Channels\FarazSmsChannel;
use Illuminate\Notifications\Notification;

class OrderPaidNotification extends Notification
{
    public function __construct(public readonly string $orderCode) {}

    public function via(object $notifiable): array
    {
        return [FarazSmsChannel::class];
    }

    public function toFarazSms(object $notifiable): array
    {
        return [
            'pattern_id' => 'order_confirm',
            'attributes' => ['code' => $this->orderCode],
            'queue' => true,
            // phone و user_target_id به‌صورت خودکار از $notifiable خوانده می‌شوند
        ];
    }
}
```

برای ارسال پیامک ساده در نوتیفیکیشن، به‌جای `pattern_id` کلید `text` را برگردانید:

```php
public function toFarazSms(object $notifiable): array
{
    return [
        'text' => "سفارش {$this->orderCode} با موفقیت پرداخت شد.",
        'queue' => true,
    ];
}
```

---

## دستورات Artisan و زمان‌بندی همگام‌سازی وضعیت

```bash
# تست اتصال و نمایش موجودی کیف پول
php artisan faraz-sms:test

# همگام‌سازی وضعیت تحویل پیامک‌های ارسال‌شده با وب‌سرویس
php artisan faraz-sms:sync-status --limit=100
```

زمان‌بندی خودکار در `routes/console.php`:

```php
use Illuminate\Support\Facades\Schedule;

Schedule::command('faraz-sms:sync-status --limit=200')->everyFiveMinutes();
```

---

## مدیریت خطاها

```php
use FarazSms\Laravel\Exceptions\ApiRequestException;
use FarazSms\Laravel\Exceptions\InvalidPatternException;
use FarazSms\Laravel\Facades\SMS;

try {
    SMS::otp('09120000000', 12345, pattern_id: 'unknown_pattern');
} catch (InvalidPatternException $e) {
    // پترن در config/faraz_sms.php تعریف نشده یا کد ندارد
} catch (ApiRequestException $e) {
    $httpStatus = $e->statusCode;
    $apiResponse = $e->responseBody;
}
```
