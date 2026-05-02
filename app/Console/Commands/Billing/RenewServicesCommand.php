<?php

namespace Pterodactyl\Console\Commands\Billing;

use Illuminate\Console\Command;
use Pterodactyl\Billing\Services\RenewalService;

class RenewServicesCommand extends Command
{
    protected $signature = 'billing:renew-services';

    protected $description = 'Generate renewal actions for due billing services.';

    public function __construct(private RenewalService $renewal)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $count = $this->renewal->processDueServices();

        $this->info("Found {$count} services due for renewal.");

        return self::SUCCESS;
    }
}
