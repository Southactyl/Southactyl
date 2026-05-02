<?php

namespace Pterodactyl\Http\Requests\Api\Application\Billing;

use Pterodactyl\Services\Acl\Api\AdminAcl;
use Pterodactyl\Http\Requests\Api\Application\ApplicationApiRequest;

abstract class BillingApiRequest extends ApplicationApiRequest
{
    protected ?string $resource = AdminAcl::RESOURCE_BILLING;
}