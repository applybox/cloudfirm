<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('booking_items', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->integer('position')->default(1); // item order
            $table->string('description');
            $table->string('serial_number')->nullable();
            $table->boolean('is_ebike')->default(false);
            $table->boolean('is_cargo')->default(false);
            $table->decimal('weight_kg', 8, 2)->nullable();
            $table->string('condition')->nullable();
            $table->json('photos')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_items');
    }
};
