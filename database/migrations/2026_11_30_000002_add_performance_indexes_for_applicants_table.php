<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('job_applications', function (Blueprint $table) {
            $table->index('applied_at', 'idx_job_apps_applied_at');
            $table->index('test_reopen_status', 'idx_job_apps_test_reopen_status');
        });

        Schema::table('applicant_profile', function (Blueprint $table) {
            $table->index('city', 'idx_applicant_profile_city');
        });

        Schema::table('educations', function (Blueprint $table) {
            $table->index('profile_id', 'idx_educations_profile_id');
            $table->index('degree_id', 'idx_educations_degree_id');
            $table->index('school_name', 'idx_educations_school_name');
            $table->index('degree', 'idx_educations_degree');
        });
    }

    public function down(): void
    {
        Schema::table('job_applications', function (Blueprint $table) {
            $table->dropIndex('idx_job_apps_applied_at');
            $table->dropIndex('idx_job_apps_test_reopen_status');
        });

        Schema::table('applicant_profile', function (Blueprint $table) {
            $table->dropIndex('idx_applicant_profile_city');
        });

        Schema::table('educations', function (Blueprint $table) {
            $table->dropIndex('idx_educations_profile_id');
            $table->dropIndex('idx_educations_degree_id');
            $table->dropIndex('idx_educations_school_name');
            $table->dropIndex('idx_educations_degree');
        });
    }
};
