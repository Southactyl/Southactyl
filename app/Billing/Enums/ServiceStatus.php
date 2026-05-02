<?php

namespace Pterodactyl\Billing\Enums;

enum ServiceStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Trialing = 'trialing';
    case PastDue = 'past_due';
    case Suspended = 'suspended';
    case Cancelled = 'cancelled';
    case Terminated = 'terminated';
    case Failed = 'failed';
    case ProvisioningFailed = 'provisioning_failed';
}