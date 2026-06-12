<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->string('reference')->unique(); // CF-001, FR-001
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('vehicle_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('warehouse_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('job_type', ['collection', 'delivery', 'collection_delivery'])->default('delivery');
            $table->enum('status', [
                'requested', 'proposed', 'confirmed',
                'collected', 'in_transit', 'delivered', 'failed', 'cancelled'
            ])->default('requested');
            $table->enum('sub_status', ['with_client', 'with_courier', 'with_consumer'])->nullable();
            // Collection details
            $table->date('collection_date')->nullable();
            $table->text('collection_address')->nullable();
            $table->string('collection_city')->nullable();
            $table->string('collection_postcode')->nullable();
            $table->string('collection_driver_id')->nullable();
            // Delivery details
            $table->date('delivery_date')->nullable();
            $table->text('delivery_address')->nullable();
            $table->string('delivery_city')->nullable();
            $table->string('delivery_postcode')->nullable();
            $table->string('delivery_driver_id')->nullable();
            // Consumer details
            $table->string('consumer_name')->nullable();
            $table->string('consumer_email')->nullable();
            $table->string('consumer_phone')->nullable();
            // Pricing
            $table->string('price_zone')->nullable();
            $table->decimal('price', 10, 2)->nullable();
            $table->string('invoice_number')->nullable();
            $table->date('invoice_date')->nullable();
            // Tracking
            $table->string('tracking_token')->unique()->nullable(); // public tracking link
            $table->string('client_reference')->nullable(); // client's own reference
            $table->string('airtable_id')->nullable();
            $table->text('notes')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'client_id']);
            $table->index('tracking_token');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
