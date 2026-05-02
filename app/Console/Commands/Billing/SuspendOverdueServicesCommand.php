<?php

namespace Pterodactyl\Console\Commands\Billing;

use Illuminate\Console\Command;
use Pterodactyl\Billing\Models\BillingService;

class SuspendOverdueServicesCommand extends Command
{
    protected $signature = 'billing:suspend-overdue-services';

    protected $description = 'Suspend overdue services after grace period rules.';

    public function handle(): int
    {
        $count = BillingService::query()->where('status', 'past_due')->update([
            'status' => 'suspended',
            'suspended_at' => now(),
        ]);

        $this->info("Suspended {$count} overdue services.");

        return self::SUCCESS;
    }
}