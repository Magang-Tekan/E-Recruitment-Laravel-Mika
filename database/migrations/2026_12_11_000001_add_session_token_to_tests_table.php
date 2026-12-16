<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('tests', function (Blueprint $table) {
            $table->boolean('require_session_token')->default(false)->after('is_active');
            $table->string('session_token', 12)->nullable()->after('require_session_token');
            $table->unsignedSmallInteger('session_token_ttl_minutes')->default(15)->after('session_token');
            $table->timestamp('session_token_expires_at')->nullable()->after('session_token_ttl_minutes');
        });
    }

    public function down(): void
    {
        Schema::table('tests', function (Blueprint $table) {
            $table->dropColumn([
                'require_session_token',
                'session_token',
                'session_token_ttl_minutes',
                'session_token_expires_at',
            ]);
        });
    }
};
