<?php
namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\AirtableSyncService;
use Illuminate\Console\Command;

class AirtableSyncCommand extends Command
{
    protected $signature   = 'airtable:sync {--tenant= : Tenant slug to sync (all if not specified)}';
    protected $description = 'Sync data from Airtable for all active tenants or a specific tenant';

    public function handle(): int
    {
        $slug    = $this->option('tenant');
        $tenants = $slug
            ? Tenant::where('slug', $slug)->where('status', 'active')->get()
            : Tenant::where('status', 'active')
                ->whereNotNull('settings->airtable_base_id')
                ->get();

        if ($tenants->isEmpty()) {
            $this->error('No tenants found.');
            return self::FAILURE;
        }

        foreach ($tenants as $tenant) {
            $this->info("Syncing: {$tenant->name} ({$tenant->slug})");

            try {
                $service = new AirtableSyncService($tenant);
                $result  = $service->syncAll();

                $this->info("  Customers: {$result['customers']}");
                $this->info("  Jobs:      {$result['jobs']}");
            } catch (\Exception $e) {
                $this->error("  Failed: {$e->getMessage()}");
            }
        }

        $this->info('Sync complete.');
        return self::SUCCESS;
    }
}
