<?php

namespace Pterodactyl\Tests\Integration\Billing;

use Pterodactyl\Models\User;
use Pterodactyl\Billing\Services\WalletService;
use Pterodactyl\Tests\Integration\IntegrationTestCase;

class WalletServiceTest extends IntegrationTestCase
{
    public function test_it_creates_wallet_ledger_entries_for_credit_and_debit(): void
    {
        $user = User::factory()->create();
        $service = app()->make(WalletService::class);

        $wallet = $service->credit($user, 1500, 'test_credit', 'credit');
        $this->assertSame(1500, (int) $wallet->balance);

        $wallet = $service->debit($user, 500, 'test_debit', 'debit');
        $this->assertSame(1000, (int) $wallet->balance);

        $this->assertDatabaseCount('billing_wallet_ledger', 2);
        $this->assertDatabaseHas('billing_wallet_ledger', ['type' => 'test_credit', 'amount' => 1500]);
        $this->assertDatabaseHas('billing_wallet_ledger', ['type' => 'test_debit', 'amount' => -500]);
    }
}