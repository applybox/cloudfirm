<?php
namespace App\Services;

use App\Models\Tenant;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AirtableWebhookService
{
    private string $token;
    private string $baseId;
    private Tenant $tenant;
    private string $apiUrl = 'https://api.airtable.com/v0/bases';

    public function __construct(Tenant $tenant)
    {
        $this->tenant = $tenant;
        $this->token  = $tenant->settings['airtable_token'] ?? '';
        $this->baseId = $tenant->settings['airtable_base_id'] ?? '';
    }

    public function register(string $notificationUrl): array
    {
        $response = Http::withToken($this->token)
            ->post("{$this->apiUrl}/{$this->baseId}/webhooks", [
                'notificationUrl' => $notificationUrl,
                'specification'   => [
                    'options' => [
                        'filters' => [
                            'fromSources' => ['client', 'publicApi', 'automation'],
                            'dataTypes'   => ['tableData', 'tableFields', 'tableMetadata'],
                        ],
                    ],
                ],
            ]);

        if ($response->failed()) {
            Log::error('AirtableWebhook: registration failed', [
                'tenant' => $this->tenant->slug,
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);
            throw new \Exception('Failed to register Airtable webhook: ' . $response->body());
        }

        $data = $response->json();

        $settings = $this->tenant->settings ?? [];
        $settings['airtable_webhook_id']     = $data['id'];
        $settings['airtable_webhook_secret']  = $data['macSecretBase64'] ?? null;
        $this->tenant->update(['settings' => $settings]);

        Log::info('AirtableWebhook: registered', [
            'tenant'     => $this->tenant->slug,
            'webhook_id' => $data['id'],
        ]);

        return $data;
    }

    public function list(): array
    {
        $response = Http::withToken($this->token)
            ->get("{$this->apiUrl}/{$this->baseId}/webhooks");

        return $response->json()['webhooks'] ?? [];
    }

    public function delete(string $webhookId): bool
    {
        $response = Http::withToken($this->token)
            ->delete("{$this->apiUrl}/{$this->baseId}/webhooks/{$webhookId}");

        return $response->successful();
    }

    public function fetchPayloads(string $webhookId, ?string $cursor = null): array
    {
        $params   = $cursor ? ['cursor' => $cursor] : [];
        $response = Http::withToken($this->token)
            ->get("{$this->apiUrl}/{$this->baseId}/webhooks/{$webhookId}/payloads", $params);

        return $response->json();
    }

    public function verifySignature(string $rawBody, string $signature, string $secret): bool
    {
        $expected = base64_encode(hash_hmac('sha256', $rawBody, base64_decode($secret), true));
        return hash_equals($expected, $signature);
    }

    public function refreshExpiry(string $webhookId): bool
    {
        $response = Http::withToken($this->token)
            ->post("{$this->apiUrl}/{$this->baseId}/webhooks/{$webhookId}/refresh");

        return $response->successful();
    }
}
