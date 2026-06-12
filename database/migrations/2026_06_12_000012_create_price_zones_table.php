<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('price_zones', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name'); // Standard, Long Distance, M25 Supplement
            $table->text('description')->nullable();
            $table->json('postcodes')->nullable(); // array of postcode prefixes
            $table->decimal('base_price', 10, 2)->default(0);
            $table->decimal('pickup_price', 10, 2)->default(0);
            $table->decimal('ebike_supplement', 10, 2)->default(0);
            $table->decimal('cargo_supplement', 10, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_zones');
    }
};
