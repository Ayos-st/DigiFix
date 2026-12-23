<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('ticket_ai_analyses');

        Schema::table('tickets', function (Blueprint $table) {
            $table->dropColumn(['ai_priority', 'priority_override_reason']);
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->string('ai_priority', 20)->nullable()->after('safety_risk');
            $table->text('priority_override_reason')->nullable()->after('final_priority');
        });

        Schema::create('ticket_ai_analyses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('tickets')->cascadeOnDelete();
            $table->string('provider', 50)->nullable();
            $table->string('model_name', 100)->nullable();
            $table->string('recommended_priority', 20)->nullable();
            $table->text('rationale')->nullable();
            $table->string('processing_status', 20);
            $table->unsignedInteger('duration_ms')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }
};
