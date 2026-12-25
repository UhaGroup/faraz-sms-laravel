# FarazSMS Laravel 13 Package (PHP 8.4)

پکیج کامل لاراول ۱۳ و PHP 8.4 برای وب‌سرویس پیامک فراز اس‌ام‌اس (`https://api.iranpayamak.com`).

## نصب (Local Path Repository)

در `composer.json` پروژه:

```json
"repositories": [
    {
        "type": "path",
        "url": "packages/faraz-sms-laravel"
    }
]
```

سپس:

```bash
composer require faraz-sms/laravel:*
php artisan vendor:publish --tag=faraz-sms-config
php artisan migrate
```

## تنظیمات `.env`

```env
FARAZ_SMS_API_KEY=your-api-key
FARAZ_SMS_LINE_NUMBER=90008361
FARAZ_SMS_NUMBER_FORMAT=english
FARAZ_SMS_PATTERN_DEFAULT=SJ3FgPrE0C
FARAZ_SMS_QUEUE_ENABLED=false
FARAZ_SMS_DB_ENABLED=true
```

## نمونه استفاده

```php
use FarazSms\Laravel\Facades\SMS;

// ارسال سریع OTP با pattern_id از config/faraz_sms.php
SMS::otp('09120000000', 48291, pattern_id: 'default');

// ارسال پترن با متغیرهای دلخواه
SMS::pattern('09120000000', ['name' => 'علی', 'order_id' => '1042'], pattern_id: 'order_confirm');

// ارسال در صف (Queue / Job) با Idempotency-Key یکتا
SMS::queue('sms')->delay(now()->addSeconds(30))->otp('09120000000', 48291, pattern_id: 'default');

// ارسال همگام حتی وقتی صف در کانفیگ فعال است
SMS::sync()->otp('09120000000', 48291);

// تست اتصال
$status = SMS::test(); // TestConnectionResult (ok, displayName, mobile, verified, blocked, plan)

// استعلام موجودی کیف پول
$wallet = SMS::charge(); // BalanceData (balanceAmount, balanceCount, details)

// ارسال پیامک ساده، متغیر‌دار، نظیربه‌نظیر و OTP صوتی
SMS::simple('09120000000', 'متن پیامک');
SMS::keywords('سلام %name% کد: %code%', [['mobile' => '09120000000', 'name' => 'علی', 'code' => '1234']]);
SMS::peerToPeer([['text' => 'پیام ۱', 'recipients' => ['09120000000']]]);
SMS::voiceOtp('09120000000', '7391');

// سرویس‌های تکمیلی API
SMS::account()->createWalletChargeLink(100000, 12, 'https://example.com/callback');
SMS::patterns()->list();
SMS::phonebooks()->list();
SMS::reports()->sendRequestItems(407328);
SMS::reports()->inbox();
SMS::bulk()->provinces();
SMS::numberBank()->list(provinceId: 8, cityId: 1);
SMS::tickets()->list();
```

## دستورات Artisan

```bash
php artisan faraz-sms:test
php artisan faraz-sms:sync-status --limit=100
```
