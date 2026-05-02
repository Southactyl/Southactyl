<?php

namespace Pterodactyl\Http\Requests\Api\Application\Billing;

use Pterodactyl\Services\Acl\Api\AdminAcl;

class WriteBillingRequest extends BillingApiRequest
{
    protected int $permission = AdminAcl::WRITE;
}