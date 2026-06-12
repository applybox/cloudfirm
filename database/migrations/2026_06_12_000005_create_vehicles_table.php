<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('warehouse_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name'); // Van 1, Bike Truck 2
            $table->string('registration')->nullable();
            $table->string('type')->default('van'); // van, truck, cargo_bike
            $table->integer('capacity')->default(6); // number of bikes
            $table->boolean('ebike_capable')->default(true);
            $table->boolean('is_active')->default(true);
            $table->date('mot_due')->nullable();
            $table->date('insurance_due')->nullable();
            $table->json('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
