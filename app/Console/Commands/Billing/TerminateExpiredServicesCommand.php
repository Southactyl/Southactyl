<?php

namespace Pterodactyl\Console\Commands\Billing;

use Illuminate\Console\Command;
use Pterodactyl\Billing\Models\BillingService;

class TerminateExpiredServicesCommand extends Command
{
    protected $signature = 'billing:terminate-expired-services';

    protected $description = 'Terminate expired services according to billing policy.';

    public function handle(): int
    {
        $count = BillingService::query()
            ->where('status', 'suspended')
            ->where('updated_at', '<=', now()->subDays(30))
            ->update([
                'status' => 'terminated',
                'terminated_at' => now(),
            ]);

        $this->info("Terminated {$count} services.");

        return self::SUCCESS;
    }
}