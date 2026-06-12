<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('airtable_syncs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('airtable_base_id');
            $table->string('airtable_token');
            $table->string('table_name');
            $table->string('airtable_table_id');
            $table->enum('status', ['pending', 'running', 'completed', 'failed'])->default('pending');
            $table->integer('records_synced')->default(0);
            $table->text('error_message')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
        });

        Schema::create('airtable_schema_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('table_name');
            $table->string('field_name');
            $table->enum('change_type', ['added', 'removed', 'type_changed']);
            $table->json('old_definition')->nullable();
            $table->json('new_definition')->nullable();
            $table->boolean('requires_attention')->default(false);
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('airtable_schema_changes');
        Schema::dropIfExists('airtable_syncs');
    }
};
