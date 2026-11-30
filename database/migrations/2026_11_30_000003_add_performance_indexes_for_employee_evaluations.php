<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('test_attempts', function (Blueprint $table) {
            $table->index(['attempt_type', 'user_id'], 'idx_test_attempts_type_user');
            $table->index(['attempt_type', 'status'], 'idx_test_attempts_type_status');
        });

        Schema::table('employee_profiles', function (Blueprint $table) {
            $table->index('user_id', 'idx_emp_profiles_user_id');
            $table->index('company_id', 'idx_emp_profiles_company_id');
            $table->index('department_id', 'idx_emp_profiles_department_id');
            $table->index('position_id', 'idx_emp_profiles_position_id');
            $table->index('employee_type', 'idx_emp_profiles_employee_type');
            $table->index('full_name', 'idx_emp_profiles_full_name');
        });

        Schema::table('tests', function (Blueprint $table) {
            $table->index('test_type', 'idx_tests_test_type');
            $table->index('department_id', 'idx_tests_department_id');
        });

        Schema::table('disc_test_results', function (Blueprint $table) {
            $table->index('test_attempt_id', 'idx_disc_results_attempt_id');
        });

        Schema::table('papi_test_results', function (Blueprint $table) {
            $table->index('test_attempt_id', 'idx_papi_results_attempt_id');
        });
    }

    public function down(): void
    {
        Schema::table('test_attempts', function (Blueprint $table) {
            $table->dropIndex('idx_test_attempts_type_user');
            $table->dropIndex('idx_test_attempts_type_status');
        });

        Schema::table('employee_profiles', function (Blueprint $table) {
            $table->dropIndex('idx_emp_profiles_user_id');
            $table->dropIndex('idx_emp_profiles_company_id');
            $table->dropIndex('idx_emp_profiles_department_id');
            $table->dropIndex('idx_emp_profiles_position_id');
            $table->dropIndex('idx_emp_profiles_employee_type');
            $table->dropIndex('idx_emp_profiles_full_name');
        });

        Schema::table('tests', function (Blueprint $table) {
            $table->dropIndex('idx_tests_test_type');
            $table->dropIndex('idx_tests_department_id');
        });

        Schema::table('disc_test_results', function (Blueprint $table) {
            $table->dropIndex('idx_disc_results_attempt_id');
        });

        Schema::table('papi_test_results', function (Blueprint $table) {
            $table->dropIndex('idx_papi_results_attempt_id');
        });
    }
};
