<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->index('role_id', 'idx_users_role_id');
        });

        Schema::table('applicant_profile', function (Blueprint $table) {
            $table->index('province', 'idx_applicant_profile_province');
            $table->index('phone', 'idx_applicant_profile_phone');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('idx_users_role_id');
        });

        Schema::table('applicant_profile', function (Blueprint $table) {
            $table->dropIndex('idx_applicant_profile_province');
            $table->dropIndex('idx_applicant_profile_phone');
        });
    }
};
