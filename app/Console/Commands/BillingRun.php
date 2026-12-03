<?php

namespace App\Console\Commands;

use App\Services\BillingService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('billing:run')]
#[Description('Membuat invoice tagihan bulanan yang jatuh tempo')]
class BillingRun extends Command
{
    public function handle(BillingService $billing): int
    {
        $summary = $billing->runDaily();

        $this->info('Invoice dibuat: '.$summary['generated']);

        return self::SUCCESS;
    }
}
