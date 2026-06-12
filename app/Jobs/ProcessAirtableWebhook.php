<?php
namespace App\Jobs;

use App\Models\Tenant;
use App\Services\AirtableSyncService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessAirtableWebhook implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 3;
    public int $timeout = 300;

    public function __construct(public int $tenantId) {}

    public function handle(): void
    {
        $tenant = Tenant::find($this->tenantId);

        if (!$tenant || !$tenant->isActive()) {
            Log::warning('ProcessAirtableWebhook: tenant not found or inactive', ['tenant_id' => $this->tenantId]);
            return;
        }

        Log::info('ProcessAirtableWebhook: starting sync', ['tenant' => $tenant->slug]);

        $service = new AirtableSyncService($tenant);
        $result  = $service->syncAll();

        Log::info('ProcessAirtableWebhook: sync complete', [
            'tenant'    => $tenant->slug,
            'customers' => $result['customers'],
            'jobs'      => $result['jobs'],
        ]);
    }

    public function failed(\Throwable $e): void
    {
        Log::error('ProcessAirtableWebhook: job failed', [
            'tenant_id' => $this->tenantId,
            'error'     => $e->getMessage(),
        ]);
    }
}
