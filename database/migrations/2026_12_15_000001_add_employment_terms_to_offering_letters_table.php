<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('offering_letters', function (Blueprint $table) {
            $table->string('employee_type')->nullable()->after('position_title');
            $table->date('contract_end_date')->nullable()->after('join_date');
        });
    }

    public function down(): void
    {
        Schema::table('offering_letters', function (Blueprint $table) {
            $table->dropColumn(['employee_type', 'contract_end_date']);
        });
    }
};
