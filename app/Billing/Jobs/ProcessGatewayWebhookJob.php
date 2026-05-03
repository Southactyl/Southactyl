<?php

namespace Pterodactyl\Billing\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Pterodactyl\Billing\Services\WebhookEventService;

class ProcessGatewayWebhookJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(private string $gateway, private array $headers, private string $rawPayload)
    {
    }

    public function handle(WebhookEventService $service): void
    {
        $service->process($this->gateway, $this->headers, $this->rawPayload);
    }
}
