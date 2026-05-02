<?php

namespace Pterodactyl\Billing\Services;

use RuntimeException;
use Throwable;
use Pterodactyl\Models\Server;
use Pterodactyl\Billing\Enums\ServiceStatus;
use Pterodactyl\Billing\Models\BillingService;
use Pterodactyl\Billing\Models\BillingProductServerTemplate;
use Pterodactyl\Services\Servers\ServerCreationService;

class BillingProvisioningService
{
    public function __construct(private ServerCreationService $serverCreationService)
    {
    }

    public function provision(BillingService $service): BillingService
    {
        if ($service->server_id) {
            return $service;
        }

        $template = BillingProductServerTemplate::query()->where('product_id', $service->product_id)->first();
        if (!$template) {
            return $service;
        }

        $data = (array) $template->template;
        if (($data['mode'] ?? 'auto') === 'attach_existing') {
            $existingServerId = (int) ($data['existing_server_id'] ?? 0);
            if ($existingServerId > 0) {
                $service->server_id = $existingServerId;
                $service->status = ServiceStatus::Active->value;
                $service->save();
            }

            return $service->fresh();
        }

        $required = ['name', 'allocation_id', 'egg_id', 'memory', 'disk', 'cpu'];
        foreach ($required as $field) {
            if (!array_key_exists($field, $data)) {
                $this->markProvisioningFailed($service, "Missing provisioning field [{$field}].");

                return $service->fresh();
            }
        }

        try {
            /** @var Server $server */
            $server = $this->serverCreationService->handle([
                'name' => (string) $data['name'],
                'description' => (string) ($data['description'] ?? 'Provisioned via billing'),
                'owner_id' => $service->user_id,
                'allocation_id' => (int) $data['allocation_id'],
                'egg_id' => (int) $data['egg_id'],
                'nest_id' => isset($data['nest_id']) ? (int) $data['nest_id'] : null,
                'memory' => (int) $data['memory'],
                'swap' => (int) ($data['swap'] ?? 0),
                'disk' => (int) $data['disk'],
                'io' => (int) ($data['io'] ?? 500),
                'cpu' => (int) $data['cpu'],
                'threads' => $data['threads'] ?? null,
                'oom_disabled' => (bool) ($data['oom_disabled'] ?? false),
                'startup' => (string) ($data['startup'] ?? ''),
                'image' => (string) ($data['image'] ?? ''),
                'database_limit' => (int) ($data['database_limit'] ?? 0),
                'allocation_limit' => (int) ($data['allocation_limit'] ?? 0),
                'backup_limit' => (int) ($data['backup_limit'] ?? 0),
                'subdomain_limit' => isset($data['subdomain_limit']) ? (int) $data['subdomain_limit'] : null,
                'environment' => (array) ($data['environment'] ?? []),
                'skip_scripts' => (bool) ($data['skip_scripts'] ?? false),
                'start_on_completion' => (bool) ($data['start_on_completion'] ?? false),
            ]);

            $service->server_id = $server->id;
            $service->status = ServiceStatus::Active->value;
            $service->meta = array_merge((array) ($service->meta ?? []), ['provisioned_at' => now()->toIso8601String()]);
            $service->save();
        } catch (Throwable $ex) {
            $this->markProvisioningFailed($service, $ex->getMessage());
        }

        return $service->fresh();
    }

    private function markProvisioningFailed(BillingService $service, string $message): void
    {
        $meta = (array) ($service->meta ?? []);
        $meta['provisioning_error'] = $message;
        $meta['provisioning_failed_at'] = now()->toIso8601String();

        $service->status = ServiceStatus::Failed->value;
        $service->meta = $meta;
        $service->save();
    }
}
