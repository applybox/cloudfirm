<?php
namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@cloudfirm.co.uk'],
            [
                'public_id' => Str::uuid(),
                'tenant_id' => null,
                'name' => 'CloudFirm Super Admin',
                'email' => 'admin@cloudfirm.co.uk',
                'password' => Hash::make('CloudFirm@SuperAdmin2024!'),
                'role' => 'super_admin',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $this->command->info('Super admin created: admin@cloudfirm.co.uk');
    }
}
