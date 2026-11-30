<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_applications', function (Blueprint $table) {
            $table->timestamp('test_expired_failed_at')->nullable()->after('test_deadline_extended_count')
                ->comment('Waktu lamaran otomatis dinyatakan gagal karena melewati batas pengerjaan tes');
            $table->string('test_reopen_status', 20)->default('none')->after('test_expired_failed_at')
                ->comment('Status pengajuan ulang tes oleh pelamar: none, pending, approved, rejected');
            $table->text('test_reopen_reason')->nullable()->after('test_reopen_status');
            $table->timestamp('test_reopen_requested_at')->nullable()->after('test_reopen_reason');
            $table->timestamp('test_reopen_reviewed_at')->nullable()->after('test_reopen_requested_at');
            $table->foreignId('test_reopen_reviewed_by')->nullable()->after('test_reopen_reviewed_at')
                ->constrained('users')->nullOnDelete();
            $table->text('test_reopen_admin_note')->nullable()->after('test_reopen_reviewed_by');
        });
    }

    public function down(): void
    {
        Schema::table('job_applications', function (Blueprint $table) {
            $table->dropForeign(['test_reopen_reviewed_by']);
            $table->dropColumn([
                'test_expired_failed_at',
                'test_reopen_status',
                'test_reopen_reason',
                'test_reopen_requested_at',
                'test_reopen_reviewed_at',
                'test_reopen_reviewed_by',
                'test_reopen_admin_note',
            ]);
        });
    }
};
