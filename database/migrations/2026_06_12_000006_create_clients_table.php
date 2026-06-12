<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('company_name');
            $table->string('contact_name')->nullable();
            $table->string('email');
            $table->string('phone')->nullable();
            $table->string('billing_email')->nullable();
            $table->text('billing_address')->nullable();
            $table->string('billing_city')->nullable();
            $table->string('billing_postcode')->nullable();
            $table->string('vat_number')->nullable();
            $table->string('company_number')->nullable();
            $table->enum('rate_type', ['standard', 'trade', 'partner', 'enterprise'])->default('standard');
            $table->enum('status', ['active', 'on_hold', 'closed'])->default('active');
            $table->string('api_key')->unique()->nullable(); // for client API access
            $table->string('api_secret')->nullable();
            $table->string('webhook_url')->nullable(); // client's webhook endpoint
            $table->boolean('webhook_enabled')->default(false);
            $table->boolean('email_automation')->default(false);
            $table->string('airtable_id')->nullable(); // link to airtable record
            $table->json('settings')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
