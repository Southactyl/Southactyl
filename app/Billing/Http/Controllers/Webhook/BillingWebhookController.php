<?php

namespace Pterodactyl\Billing\Http\Controllers\Webhook;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Billing\Jobs\ProcessGatewayWebhookJob;

class BillingWebhookController extends Controller
{
    public function handle(Request $request, string $gateway): JsonResponse
    {
        ProcessGatewayWebhookJob::dispatch($gateway, $request->headers->all(), $request->getContent());

        return new JsonResponse(['data' => ['status' => 'accepted']], 202);
    }
}
