<?php

use App\Enums\TicketStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_number', 30)->unique();
            $table->foreignId('reported_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('category_id')->constrained('ticket_categories')->restrictOnDelete();
            $table->foreignId('location_id')->constrained('locations')->restrictOnDelete();
            $table->string('asset_name')->nullable();
            $table->string('title');
            $table->text('description');
            $table->string('impact', 20);
            $table->boolean('safety_risk')->default(false);
            $table->string('ai_priority', 20)->nullable();
            $table->string('final_priority', 20)->nullable();
            $table->text('priority_override_reason')->nullable();
            $table->timestamp('priority_set_at')->nullable();
            $table->string('status', 30)->default(TicketStatus::MenungguPenugasan->value)->index();
            $table->timestamp('submitted_at')->useCurrent();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
