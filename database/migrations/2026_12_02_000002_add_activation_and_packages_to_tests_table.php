<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('tests', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('is_random');
            $table->json('enabled_packages')->nullable()->after('is_active');
            $table->index('is_active', 'idx_tests_is_active');
        });
    }

    public function down(): void
    {
        Schema::table('tests', function (Blueprint $table) {
            $table->dropIndex('idx_tests_is_active');
            $table->dropColumn(['is_active', 'enabled_packages']);
        });
    }
};
