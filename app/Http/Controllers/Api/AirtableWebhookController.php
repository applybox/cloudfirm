<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessAirtableWebhook;
use App\Models\Tenant;
use App\Models\TenantDomain;
use App\Services\AirtableSyncService;
use App\Services\AirtableWebhookService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AirtableWebhookController extends Controller
{
    // POST /api/v1/airtable/webhook/{tenantSlug}
    // This is the public endpoint Airtable calls when data changes
    public function receive(Request $request, string $tenantSlug)
    {
        $tenant = Tenant::where('slug', $tenantSlug)->where('status', 'active')->first();

        if (!$tenant) {
            return response()->json(['error' => 'Tenant not found'], 404);
        }

        $secret = $tenant->settings['airtable_webhook_secret'] ?? null;

        // Verify Airtable signature if secret is set
        if ($secret) {
            $signature = $request->header('X-Airtable-Content-MAC');
            $service   = new AirtableWebhookService($tenant);

            if (!$signature || !$service->verifySignature($request->getContent(), $signature, $secret)) {
                Log::warning('AirtableWebhook: invalid signature', ['tenant' => $tenantSlug]);
                return response()->json(['error' => 'Invalid signature'], 401);
            }
        }

        // Airtable just sends a ping — we fetch the actual changes via payloads API
        // Dispatch a background job to process the sync
        ProcessAirtableWebhook::dispatch($tenant->id);

        Log::info('AirtableWebhook: received ping', ['tenant' => $tenantSlug]);

        return response()->json(['received' => true]);
    }

    // POST /api/v1/airtable/register — admin registers webhook for a tenant
    public function register(Request $request)
    {
        $tenant  = app('tenant');
        $service = new AirtableWebhookService($tenant);

        $notificationUrl = url("/api/v1/airtable/webhook/{$tenant->slug}");

        try {
            $result = $service->register($notificationUrl);
            return response()->json([
                'message'        => 'Webhook registered successfully',
                'webhook_id'     => $result['id'],
                'notification_url' => $notificationUrl,
                'expires_at'     => $result['expirationTime'] ?? null,
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    // GET /api/v1/airtable/webhooks — list registered webhooks
    public function index(Request $request)
    {
        $tenant  = app('tenant');
        $service = new AirtableWebhookService($tenant);
        return response()->json($service->list());
    }

    // DELETE /api/v1/airtable/webhooks/{webhookId}
    public function destroy(Request $request, string $webhookId)
    {
        $tenant  = app('tenant');
        $service = new AirtableWebhookService($tenant);
        $service->delete($webhookId);
        return response()->json(['message' => 'Webhook deleted']);
    }

    // POST /api/v1/airtable/sync — manual sync trigger
    public function manualSync(Request $request)
    {
        $tenant  = app('tenant');
        $service = new AirtableSyncService($tenant);
        $result  = $service->syncAll();

        return response()->json([
            'message'   => 'Sync completed',
            'customers' => $result['customers'],
            'jobs'      => $result['jobs'],
        ]);
    }
}
