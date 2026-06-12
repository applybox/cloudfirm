<?php
namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Client;
use App\Models\Tenant;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AirtableSyncService
{
    private string $token;
    private string $baseId;
    private Tenant $tenant;
    private string $apiUrl = 'https://api.airtable.com/v0';

    public function __construct(Tenant $tenant)
    {
        $this->tenant = $tenant;
        $this->token  = $tenant->settings['airtable_token'] ?? '';
        $this->baseId = $tenant->settings['airtable_base_id'] ?? '';
    }

    public function syncAll(): array
    {
        $started = now();
        $results = ['customers' => 0, 'jobs' => 0, 'errors' => []];

        try {
            $results['customers'] = $this->syncCustomers();
        } catch (\Throwable $e) {
            $results['errors'][] = 'Customers: ' . $e->getMessage();
            ActivityLog::record($this->tenant->id, 'sync_error', 'Sync error — Customers', $e->getMessage(), [], 'error');
        }

        try {
            $results['jobs'] = $this->syncJobs();
        } catch (\Throwable $e) {
            $results['errors'][] = 'Jobs: ' . $e->getMessage();
            ActivityLog::record($this->tenant->id, 'sync_error', 'Sync error — Jobs', $e->getMessage(), [], 'error');
        }

        if (empty($results['errors'])) {
            $duration = round(now()->diffInSeconds($started));
            $detail   = number_format($results['jobs']) . ' jobs · ' . number_format($results['customers']) . ' customers · ' . $duration . 's';
            ActivityLog::record(
                $this->tenant->id,
                'sync_complete',
                'Airtable sync completed',
                $detail,
                ['jobs' => $results['jobs'], 'customers' => $results['customers'], 'duration_s' => $duration]
            );
        }

        return $results;
    }

    public function syncCustomers(): int
    {
        $records = $this->fetchAll('Customer');
        $count = 0;

        foreach ($records as $record) {
            $f = $record['fields'] ?? [];

            Client::updateOrCreate(
                ['tenant_id' => $this->tenant->id, 'airtable_id' => $record['id']],
                [
                    'public_id'        => Str::uuid(),
                    'company_name'     => $f['Customer Name'] ?? 'Unknown',
                    'email'            => $f['Email'] ?? null,
                    'billing_email'    => $f['Billing Email'] ?? null,
                    'phone'            => $f['Customer Phone No'] ?? null,
                    'billing_address'  => $f['Billing Address'] ?? null,
                    'vat_number'       => $f['VAT No'] ?? null,
                    'company_number'   => $f['Company No'] ?? null,
                    'rate_type'        => $this->mapRateType($f['Delivery Rates'] ?? ''),
                    'status'           => $this->mapClientStatus($f['Status'] ?? ''),
                    'email_automation' => !empty($f['Email Automation Enabled']),
                    'settings'         => [
                        'airtable_customer_id' => $f['CustomerID'] ?? null,
                        'invoice_terms'        => $f['Invoice Terms'] ?? null,
                        'direct_debit_live'    => $f['Direct Debit Live'] ?? false,
                    ],
                ]
            );
            $count++;
        }

        Log::info("AirtableSync: synced {$count} customers for tenant [{$this->tenant->slug}]");
        return $count;
    }

    public function syncJobs(): int
    {
        $records = $this->fetchAll('Jobs');
        $count   = 0;
        $prefix  = $this->tenant->settings['booking_prefix'] ?? 'JB';

        foreach ($records as $record) {
            $f = $record['fields'] ?? [];

            $client = null;
            if (!empty($f['Customer Name'])) {
                $client = Client::where('tenant_id', $this->tenant->id)
                    ->where('company_name', $f['Customer Name'])
                    ->first();
            }

            $booking = Booking::updateOrCreate(
                ['tenant_id' => $this->tenant->id, 'airtable_id' => $record['id']],
                [
                    'public_id'           => Str::uuid(),
                    'reference'           => $prefix . '-' . str_pad($f['FR Job Number'] ?? 0, 4, '0', STR_PAD_LEFT),
                    'tenant_id'           => $this->tenant->id,
                    'client_id'           => $client?->id,
                    'job_type'            => $this->mapJobType($f['Job Type'] ?? ''),
                    'status'              => $this->mapStatus($f['Status'] ?? ''),
                    'sub_status'          => $this->mapSubStatus($f['Sub-Status'] ?? ''),
                    'consumer_name'       => $f['Consumer Name'] ?? null,
                    'consumer_email'      => $f['Consumer Email'] ?? null,
                    'consumer_phone'      => $f['Consumer Phone'] ?? null,
                    'collection_date'     => $this->parseDate($f['Collection Date'] ?? null),
                    'collection_address'  => $f['Collection Address'] ?? null,
                    'collection_city'     => $f['Collection Town'] ?? null,
                    'collection_postcode' => $f['Collection Postcode'] ?? null,
                    'delivery_date'       => $this->parseDate($f['Drop Off Date'] ?? null),
                    'delivery_address'    => $f['Drop Off Address'] ?? null,
                    'delivery_city'       => $f['Drop Off Town'] ?? null,
                    'delivery_postcode'   => $f['Drop Off Postcode'] ?? null,
                    'price_zone'          => $f['Price Zone'] ?? null,
                    'price'               => $f['Price'] ?? null,
                    'invoice_number'      => $f['InvoiceNo'] ?? null,
                    'client_reference'    => $f['Customer Reference'] ?? null,
                    'notes'               => $f['Notes'] ?? null,
                    'tracking_token'      => Str::random(32),
                    'requested_at'        => $record['createdTime'] ?? null,
                    'meta'                => [
                        'van'           => $f['Van'] ?? null,
                        'service_level' => $f['ServiceLevel'] ?? null,
                        'basic_price'   => $f['BasicPrice'] ?? false,
                        'staff_hours'   => $f['Staff Hours'] ?? null,
                    ],
                ]
            );

            $this->syncBikeItems($booking, $f);
            $count++;
        }

        Log::info("AirtableSync: synced {$count} jobs for tenant [{$this->tenant->slug}]");
        return $count;
    }

    private function syncBikeItems(Booking $booking, array $fields): void
    {
        $booking->items()->delete();
        $quantity = (int) ($fields['Quantity of Bikes'] ?? 0);

        for ($i = 1; $i <= min($quantity, 6); $i++) {
            $desc = $fields["Bike-Description-{$i}"] ?? null;
            if (!$desc) continue;
            $booking->items()->create([
                'public_id'   => Str::uuid(),
                'position'    => $i,
                'description' => $desc,
                'is_ebike'    => !empty($fields["Ebike-{$i}"]),
                'is_cargo'    => !empty($fields["CargoBike-{$i}"]),
            ]);
        }
    }

    private function fetchAll(string $table): array
    {
        $records = [];
        $offset  = null;

        do {
            $params   = ['pageSize' => 100];
            if ($offset) $params['offset'] = $offset;

            $response = Http::withToken($this->token)
                ->get("{$this->apiUrl}/{$this->baseId}/{$table}", $params);

            if ($response->failed()) {
                Log::error("AirtableSync: failed to fetch {$table}", ['status' => $response->status()]);
                break;
            }

            $data    = $response->json();
            $records = array_merge($records, $data['records'] ?? []);
            $offset  = $data['offset'] ?? null;

        } while ($offset);

        return $records;
    }

    private function mapJobType(string $type): string
    {
        return match(strtolower($type)) {
            'collection' => 'collection',
            'drop off'   => 'delivery',
            default      => 'delivery',
        };
    }

    private function mapStatus(string $status): string
    {
        return match(strtolower($status)) {
            'requested' => 'requested',
            'proposed'  => 'proposed',
            'confirmed' => 'confirmed',
            'collected' => 'collected',
            'delivered' => 'delivered',
            'cancelled' => 'cancelled',
            default     => 'requested',
        };
    }

    private function mapSubStatus(string $status): ?string
    {
        return match($status) {
            'With-Customer'     => 'with_client',
            'With-Flamme Rouge' => 'with_courier',
            'With-Consumer'     => 'with_consumer',
            default             => null,
        };
    }

    private function mapRateType(string $rate): string
    {
        return match(strtolower($rate)) {
            'trade'   => 'trade',
            'partner' => 'partner',
            'founder' => 'enterprise',
            default   => 'standard',
        };
    }

    private function mapClientStatus(string $status): string
    {
        return match(strtolower($status)) {
            'on hold' => 'on_hold',
            'closed'  => 'closed',
            default   => 'active',
        };
    }

    private function parseDate(?string $date): ?string
    {
        if (!$date) return null;
        try { return \Carbon\Carbon::parse($date)->toDateString(); }
        catch (\Exception) { return null; }
    }
}
