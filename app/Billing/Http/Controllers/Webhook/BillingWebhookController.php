<?php

namespace Pterodactyl\Billing\Http\Controllers\Webhook;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Billing\Services\WebhookEventService;

class BillingWebhookController extends Controller
{
    public function __construct(private WebhookEventService $webhooks)
    {
    }

    public function handle(Request $request, string $gateway): JsonResponse
    {
        $event = $this->webhooks->process($gateway, $request->headers->all(), $request->all());

        return new JsonResponse(['data' => ['id' => $event->id, 'status' => $event->status]]);
    }
}