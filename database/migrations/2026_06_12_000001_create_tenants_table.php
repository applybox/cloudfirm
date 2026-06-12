<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->string('name');
            $table->string('slug')->unique(); // cyclinglogistics
            $table->string('subdomain')->unique()->nullable(); // cyclinglogistics.cloudfirm.co.uk
            $table->string('custom_domain')->unique()->nullable(); // logistics.theirdomain.com
            $table->string('domain_verified_at')->nullable();
            $table->string('domain_verification_token')->nullable();
            $table->string('logo')->nullable();
            $table->string('primary_color')->default('#3B82F6');
            $table->string('secondary_color')->default('#1E40AF');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->text('address')->nullable();
            $table->string('country')->default('GB');
            $table->string('timezone')->default('Europe/London');
            $table->string('currency')->default('GBP');
            $table->enum('plan', ['trial', 'starter', 'growth', 'enterprise'])->default('trial');
            $table->enum('status', ['active', 'suspended', 'cancelled'])->default('active');
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('plan_expires_at')->nullable();
            $table->json('settings')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};
