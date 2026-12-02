<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('test_attempts', function (Blueprint $table) {
            $table->foreignId('reset_by')->nullable()->after('violation_logs')->constrained('users')->nullOnDelete();
            $table->timestamp('reset_at')->nullable()->after('reset_by');
            $table->text('reset_reason')->nullable()->after('reset_at');
            $table->softDeletes();
            $table->index('deleted_at', 'idx_test_attempts_deleted_at');
        });
    }

    public function down(): void
    {
        Schema::table('test_attempts', function (Blueprint $table) {
            $table->dropIndex('idx_test_attempts_deleted_at');
            $table->dropSoftDeletes();
            $table->dropConstrainedForeignId('reset_by');
            $table->dropColumn(['reset_at', 'reset_reason']);
        });
    }
};
