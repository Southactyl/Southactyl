<?php

namespace Pterodactyl\Console\Commands\Billing;

use Illuminate\Console\Command;
use Pterodactyl\Billing\Models\BillingService;

class RenewServicesCommand extends Command
{
    protected $signature = 'billing:renew-services';

    protected $description = 'Generate renewal actions for due billing services.';

    public function handle(): int
    {
        $count = BillingService::query()
            ->where('status', 'active')
            ->whereNotNull('next_due_at')
            ->where('next_due_at', '<=', now())
            ->count();

        $this->info("Found {$count} services due for renewal.");

        return self::SUCCESS;
    }
}