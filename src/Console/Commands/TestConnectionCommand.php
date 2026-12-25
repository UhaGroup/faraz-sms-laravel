<?php

declare(strict_types=1);

namespace FarazSms\Laravel\Console\Commands;

use FarazSms\Laravel\Facades\SMS;
use Illuminate\Console\Command;

class TestConnectionCommand extends Command
{
    protected $signature = 'faraz-sms:test';

    protected $description = 'Test connection to FarazSMS API and display account balance';

    public function handle(): int
    {
        $result = SMS::test();

        if (! $result->ok) {
            $this->components->error('Connection failed: '.($result->error ?? 'Unknown error'));

            return self::FAILURE;
        }

        $balance = SMS::charge();

        $this->components->info('FarazSMS connection successful.');
        $this->components->twoColumnDetail('Account', $result->displayName ?? '-');
        $this->components->twoColumnDetail('Mobile', $result->mobile ?? '-');
        $this->components->twoColumnDetail('Verified', $result->verified ? 'Yes' : 'No');
        $this->components->twoColumnDetail('Balance (Toman)', number_format($balance->balanceAmount));
        $this->components->twoColumnDetail('Balance (SMS Count)', number_format($balance->balanceCount, 2));

        return self::SUCCESS;
    }
}
