<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('employee_test_accesses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('test_id')->constrained('tests')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('attendance_status', 20)->default('pending');
            $table->boolean('is_blocked')->default(false);
            $table->string('block_reason', 255)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['test_id', 'user_id'], 'uq_employee_test_access_test_user');
            $table->index(['test_id', 'is_blocked'], 'idx_employee_test_access_blocked');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_test_accesses');
    }
};
