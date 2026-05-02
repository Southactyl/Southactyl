<?php

namespace Pterodactyl\Billing\Services;

use Carbon\CarbonImmutable;
use Pterodactyl\Billing\Models\BillingSetting;

class BillingSettingsService
{
    public function get(string $key, mixed $default = null): mixed
    {
        return BillingSetting::query()->where('key', $key)->value('value') ?? $default;
    }

    public function put(string $key, mixed $value): BillingSetting
    {
        return BillingSetting::query()->updateOrCreate(['key' => $key], [
            'value' => $value,
            'updated_at' => CarbonImmutable::now(),
        ]);
    }

    public function patch(array $settings): void
    {
        foreach ($settings as $key => $value) {
            $this->put($key, $value);
        }
    }
}