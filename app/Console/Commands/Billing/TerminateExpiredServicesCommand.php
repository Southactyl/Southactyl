<?php

namespace Pterodactyl\Console\Commands\Billing;

use Illuminate\Console\Command;
use Pterodactyl\Billing\Services\TerminationService;

class TerminateExpiredServicesCommand extends Command
{
    protected $signature = 'billing:terminate-expired';

    protected $description = 'Terminate expired services according to billing policy.';

    public function __construct(private TerminationService $termination)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $count = $this->termination->terminateExpired();

        $this->info("Terminated {$count} services.");

        return self::SUCCESS;
    }
}
