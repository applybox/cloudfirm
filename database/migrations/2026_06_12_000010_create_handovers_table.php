<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('handovers', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('delivery_completed')->default(false);
            $table->string('recipient_name')->nullable();
            $table->enum('recipient_relation', ['owner','partner','sibling','housemate','other'])->nullable();
            $table->boolean('new_owner_present')->default(false);
            // Checklist
            $table->boolean('brakes_explained')->nullable();
            $table->boolean('gears_explained')->nullable();
            $table->boolean('tyres_explained')->nullable();
            $table->boolean('saddle_height_set')->nullable();
            $table->boolean('bar_position_ok')->nullable();
            $table->boolean('test_ride_completed')->nullable();
            $table->boolean('warranty_explained')->nullable();
            // eBike specific
            $table->boolean('is_ebike')->default(false);
            $table->boolean('charging_explained')->nullable();
            $table->boolean('battery_removal_explained')->nullable();
            $table->boolean('control_unit_explained')->nullable();
            // Suspension
            $table->boolean('has_front_suspension')->nullable();
            $table->boolean('front_sag_set')->nullable();
            $table->boolean('has_rear_suspension')->nullable();
            $table->boolean('rear_sag_set')->nullable();
            // Proof
            $table->string('customer_signature')->nullable(); // base64 or file path
            $table->json('photos')->nullable();
            $table->boolean('documents_handed_over')->nullable();
            $table->boolean('photo_social_permission')->default(false);
            $table->string('failure_reason')->nullable();
            $table->text('notes')->nullable();
            $table->string('ip_address')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('handovers');
    }
};
