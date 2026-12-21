<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('offering_letters', function (Blueprint $table) {
            $table->foreignId('offering_letter_template_id')
                ->nullable()
                ->after('created_by')
                ->constrained('offering_letter_templates')
                ->nullOnDelete();
            $table->longText('rendered_content')->nullable()->after('notes');
        });
    }

    public function down(): void
    {
        Schema::table('offering_letters', function (Blueprint $table) {
            $table->dropConstrainedForeignId('offering_letter_template_id');
            $table->dropColumn('rendered_content');
        });
    }
};
