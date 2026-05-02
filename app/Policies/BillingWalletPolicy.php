<?php

namespace Pterodactyl\Policies;

use Pterodactyl\Models\User;
use Pterodactyl\Billing\Models\BillingWallet;

class BillingWalletPolicy
{
    public function view(User $user, BillingWallet $wallet): bool
    {
        return $user->root_admin || (int) $wallet->user_id === (int) $user->id;
    }
}