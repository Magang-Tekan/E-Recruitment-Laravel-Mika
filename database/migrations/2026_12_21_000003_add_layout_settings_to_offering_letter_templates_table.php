<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('offering_letter_templates', function (Blueprint $table) {
            $table->longText('header_html')->nullable()->after('content');
            $table->longText('footer_html')->nullable()->after('header_html');
            $table->json('settings')->nullable()->after('footer_html');
        });
    }

    public function down(): void
    {
        Schema::table('offering_letter_templates', function (Blueprint $table) {
            $table->dropColumn(['header_html', 'footer_html', 'settings']);
        });
    }
};
