<?php

namespace Pterodactyl\Billing\Enums;

enum InvoiceStatus: string
{
    case Draft = 'draft';
    case Open = 'open';
    case PendingPayment = 'pending_payment';
    case Paid = 'paid';
    case PartiallyPaid = 'partially_paid';
    case Failed = 'failed';
    case Void = 'void';
    case Refunded = 'refunded';
    case Uncollectible = 'uncollectible';

    public function isPayable(): bool
    {
        return in_array($this, [self::Open, self::PendingPayment, self::PartiallyPaid], true);
    }
}