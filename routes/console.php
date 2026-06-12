<?php

use Illuminate\Support\Facades\Schedule;

// Refresh Airtable webhooks every 6 days (they expire after 7 days)
Schedule::command('airtable:sync')->everyThirtyMinutes()->withoutOverlapping();

// Fallback: full sync every 30 mins in case webhook missed anything
Schedule::call(function () {
    $tenants = \App\Models\Tenant::where('status', 'active')
        ->whereNotNull('settings->airtable_webhook_id')
        ->get();

    foreach ($tenants as $tenant) {
        $settings = $tenant->settings ?? [];
        $webhookId = $settings['airtable_webhook_id'] ?? null;
        if ($webhookId) {
            $service = new \App\Services\AirtableWebhookService($tenant);
            $service->refreshExpiry($webhookId);
        }
    }
})->weekly()->name('refresh-airtable-webhooks');

// Prune activity logs older than 3 days — runs daily at midnight
Schedule::call(function () {
    \App\Models\ActivityLog::pruneOlderThan(3);
})->daily()->name('prune-activity-logs');
