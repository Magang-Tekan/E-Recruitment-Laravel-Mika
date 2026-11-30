<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('job_applications', function (Blueprint $table) {
            $table->index('profile_id', 'idx_job_apps_profile_id');
            $table->index('job_id', 'idx_job_apps_job_id');
            $table->index('status', 'idx_job_apps_status');
            $table->index('test_deadline_at', 'idx_job_apps_test_deadline');
            $table->index('test_expired_failed_at', 'idx_job_apps_expired_failed');
        });

        Schema::table('test_attempts', function (Blueprint $table) {
            $table->index(['job_application_id', 'attempt_type', 'status'], 'idx_test_attempts_app_type_status');
            $table->index(['test_id', 'attempt_type'], 'idx_test_attempts_test_type');
            $table->index('started_at', 'idx_test_attempts_started_at');
        });

        Schema::table('test_answers', function (Blueprint $table) {
            $table->index(['attempt_id', 'reviewed_by'], 'idx_test_answers_attempt_reviewed');
            $table->index('question_id', 'idx_test_answers_question_id');
        });

        Schema::table('jobs', function (Blueprint $table) {
            $table->index('company_id', 'idx_jobs_company_id');
            $table->index('department_id', 'idx_jobs_department_id');
            $table->index('reviewer_id', 'idx_jobs_reviewer_id');
            $table->index('position_id', 'idx_jobs_position_id');
        });

        Schema::table('applicant_profile', function (Blueprint $table) {
            $table->index('full_name', 'idx_applicant_profile_full_name');
            $table->index('nik', 'idx_applicant_profile_nik');
        });
    }

    public function down(): void
    {
        Schema::table('job_applications', function (Blueprint $table) {
            $table->dropIndex('idx_job_apps_profile_id');
            $table->dropIndex('idx_job_apps_job_id');
            $table->dropIndex('idx_job_apps_status');
            $table->dropIndex('idx_job_apps_test_deadline');
            $table->dropIndex('idx_job_apps_expired_failed');
        });

        Schema::table('test_attempts', function (Blueprint $table) {
            $table->dropIndex('idx_test_attempts_app_type_status');
            $table->dropIndex('idx_test_attempts_test_type');
            $table->dropIndex('idx_test_attempts_started_at');
        });

        Schema::table('test_answers', function (Blueprint $table) {
            $table->dropIndex('idx_test_answers_attempt_reviewed');
            $table->dropIndex('idx_test_answers_question_id');
        });

        Schema::table('jobs', function (Blueprint $table) {
            $table->dropIndex('idx_jobs_company_id');
            $table->dropIndex('idx_jobs_department_id');
            $table->dropIndex('idx_jobs_reviewer_id');
            $table->dropIndex('idx_jobs_position_id');
        });

        Schema::table('applicant_profile', function (Blueprint $table) {
            $table->dropIndex('idx_applicant_profile_full_name');
            $table->dropIndex('idx_applicant_profile_nik');
        });
    }
};
