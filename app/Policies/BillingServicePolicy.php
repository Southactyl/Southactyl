<?php

namespace Pterodactyl\Policies;

use Pterodactyl\Models\User;
use Pterodactyl\Billing\Models\BillingService;

class BillingServicePolicy
{
    public function view(User $user, BillingService $service): bool
    {
        return $user->root_admin || (int) $service->user_id === (int) $user->id;
    }
}