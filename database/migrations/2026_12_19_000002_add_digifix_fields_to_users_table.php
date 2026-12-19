<?php

use App\Enums\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('employee_code', 30)->unique()->after('id');
            $table->string('role', 20)->default(Role::Pelapor->value)->after('password');
            $table->foreignId('division_id')
                ->nullable()
                ->after('role')
                ->constrained('divisions')
                ->nullOnDelete();
            $table->string('specialization')->nullable()->after('division_id');
            $table->boolean('is_active')->default(true)->after('specialization');

            $table->index(['role', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role', 'is_active']);
            $table->dropConstrainedForeignId('division_id');
            $table->dropColumn(['employee_code', 'role', 'specialization', 'is_active']);
        });
    }
};
