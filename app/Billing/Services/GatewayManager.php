<?php

namespace Pterodactyl\Billing\Services;

use InvalidArgumentException;
use Pterodactyl\Billing\Gateways\ManualGateway;
use Pterodactyl\Billing\Gateways\PaymentGatewayInterface;
use Pterodactyl\Billing\Gateways\StripeGateway;

class GatewayManager
{
    /** @var array<string, PaymentGatewayInterface> */
    private array $gateways;

    public function __construct()
    {
        $manual = new ManualGateway();
        $stripe = new StripeGateway();
        $this->gateways = [
            $manual->driver() => $manual,
            $stripe->driver() => $stripe,
        ];
    }

    public function driver(string $driver): PaymentGatewayInterface
    {
        if (!isset($this->gateways[$driver])) {
            throw new InvalidArgumentException("Unsupported gateway [{$driver}].");
        }

        return $this->gateways[$driver];
    }
}
