<?php

namespace Pterodactyl\Policies;

use Pterodactyl\Models\User;
use Pterodactyl\Billing\Models\BillingInvoice;

class BillingInvoicePolicy
{
    public function view(User $user, BillingInvoice $invoice): bool
    {
        return $user->root_admin || (int) $invoice->user_id === (int) $user->id;
    }

    public function pay(User $user, BillingInvoice $invoice): bool
    {
        return (int) $invoice->user_id === (int) $user->id;
    }
}