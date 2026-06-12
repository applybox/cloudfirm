<?php
namespace Database\Seeders;

use App\Models\Tenant;
use App\Models\TenantDomain;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\PriceZone;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CyclingLogisticsSeeder extends Seeder
{
    public function run(): void
    {
        // Create Tenant
        $tenant = Tenant::updateOrCreate(
            ['slug' => 'cyclinglogistics'],
            [
                'public_id'       => Str::uuid(),
                'name'            => 'CyclingLogistics',
                'slug'            => 'cyclinglogistics',
                'email'           => 'admin@cyclinglogistics.cc',
                'phone'           => '',
                'country'         => 'GB',
                'timezone'        => 'Europe/London',
                'currency'        => 'GBP',
                'plan'            => 'growth',
                'status'          => 'active',
                'primary_color'   => '#E63946',
                'secondary_color' => '#1D3557',
                'settings'        => [
                    'airtable_base_id' => 'appfUyoOI0LcCwhdL',
                    'airtable_token'   => env('CYCLINGLOGISTICS_AIRTABLE_TOKEN', ''),
                    'booking_prefix'   => 'FR',
                ],
            ]
        );

        // CloudFirm subdomain
        TenantDomain::updateOrCreate(
            ['domain' => 'cyclinglogistics.cloudfirm.co.uk'],
            [
                'public_id'   => Str::uuid(),
                'tenant_id'   => $tenant->id,
                'domain'      => 'cyclinglogistics.cloudfirm.co.uk',
                'type'        => 'subdomain',
                'is_primary'  => false,
                'is_verified' => true,
                'verified_at' => now(),
            ]
        );

        // Their own branded domain
        TenantDomain::updateOrCreate(
            ['domain' => 'cyclinglogistics.cc'],
            [
                'public_id'   => Str::uuid(),
                'tenant_id'   => $tenant->id,
                'domain'      => 'cyclinglogistics.cc',
                'type'        => 'custom',
                'is_primary'  => true,
                'is_verified' => true,
                'verified_at' => now(),
            ]
        );

        // Tenant Admin
        User::updateOrCreate(
            ['email' => 'admin@cyclinglogistics.cc', 'tenant_id' => $tenant->id],
            [
                'public_id'          => Str::uuid(),
                'tenant_id'          => $tenant->id,
                'name'               => 'CyclingLogistics Admin',
                'email'              => 'admin@cyclinglogistics.cc',
                'password'           => Hash::make('CyclingLogistics@2024!'),
                'role'               => 'tenant_admin',
                'is_active'          => true,
                'email_verified_at'  => now(),
            ]
        );

        // Warehouses (from Airtable data)
        $depots = [
            ['name' => 'London Depot',     'city' => 'London',     'postcode' => 'E1 6RF'],
            ['name' => 'Birmingham Depot', 'city' => 'Birmingham', 'postcode' => 'B1 1BB'],
        ];

        foreach ($depots as $depot) {
            Warehouse::updateOrCreate(
                ['tenant_id' => $tenant->id, 'name' => $depot['name']],
                [
                    'public_id' => Str::uuid(),
                    'tenant_id' => $tenant->id,
                    'name'      => $depot['name'],
                    'address'   => $depot['name'],
                    'city'      => $depot['city'],
                    'postcode'  => $depot['postcode'],
                    'country'   => 'GB',
                    'is_active' => true,
                ]
            );
        }

        // Price Zones (from Airtable Prices table)
        $zones = [
            [
                'name'              => 'Standard',
                'postcodes'         => [],
                'base_price'        => 49.00,
                'pickup_price'      => 29.00,
                'ebike_supplement'  => 15.00,
                'cargo_supplement'  => 25.00,
            ],
            [
                'name'              => 'Long Distance Supplement',
                'postcodes'         => [],
                'base_price'        => 79.00,
                'pickup_price'      => 39.00,
                'ebike_supplement'  => 15.00,
                'cargo_supplement'  => 25.00,
            ],
            [
                'name'              => 'M25 Supplement',
                'postcodes'         => [],
                'base_price'        => 59.00,
                'pickup_price'      => 34.00,
                'ebike_supplement'  => 15.00,
                'cargo_supplement'  => 25.00,
            ],
            [
                'name'              => 'Out Of Area',
                'postcodes'         => [],
                'base_price'        => 99.00,
                'pickup_price'      => 49.00,
                'ebike_supplement'  => 15.00,
                'cargo_supplement'  => 25.00,
            ],
            [
                'name'              => 'Extra Long Distance',
                'postcodes'         => [],
                'base_price'        => 119.00,
                'pickup_price'      => 59.00,
                'ebike_supplement'  => 15.00,
                'cargo_supplement'  => 25.00,
            ],
        ];

        foreach ($zones as $zone) {
            PriceZone::updateOrCreate(
                ['tenant_id' => $tenant->id, 'name' => $zone['name']],
                [
                    'public_id' => Str::uuid(),
                    'tenant_id' => $tenant->id,
                    'is_active' => true,
                    ...$zone,
                ]
            );
        }

        $this->command->info('CyclingLogistics tenant created successfully.');
        $this->command->info('  Subdomain: cyclinglogistics.cloudfirm.co.uk');
        $this->command->info('  Custom domain: cyclinglogistics.cc');
        $this->command->info('  Admin login: admin@cyclinglogistics.cc');
    }
}
