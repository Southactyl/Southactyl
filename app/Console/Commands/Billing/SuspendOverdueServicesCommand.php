<?php

namespace Pterodactyl\Console\Commands\Billing;

use Illuminate\Console\Command;
use Pterodactyl\Billing\Services\SuspensionService;

class SuspendOverdueServicesCommand extends Command
{
    protected $signature = 'billing:suspend-overdue';

    protected $description = 'Suspend overdue services after grace period rules.';

    public function __construct(private SuspensionService $suspension)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $count = $this->suspension->suspendOverdue();

        $this->info("Suspended {$count} overdue services.");

        return self::SUCCESS;
    }
}
