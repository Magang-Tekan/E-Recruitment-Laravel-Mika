<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('interview_schedule', function (Blueprint $table) {
            if (! Schema::hasColumn('interview_schedule', 'notes')) {
                $table->text('notes')->nullable()->after('status');
            }
            if (! Schema::hasColumn('interview_schedule', 'confirmation_token')) {
                $table->string('confirmation_token', 64)->nullable()->unique()->after('notes');
            }
            if (! Schema::hasColumn('interview_schedule', 'confirmation_status')) {
                $table->string('confirmation_status', 30)->default('pending')->after('confirmation_token');
            }
            if (! Schema::hasColumn('interview_schedule', 'confirmation_channel')) {
                $table->string('confirmation_channel', 30)->nullable()->after('confirmation_status');
            }
            if (! Schema::hasColumn('interview_schedule', 'confirmation_notes')) {
                $table->text('confirmation_notes')->nullable()->after('confirmation_channel');
            }
            if (! Schema::hasColumn('interview_schedule', 'confirmed_at')) {
                $table->timestamp('confirmed_at')->nullable()->after('confirmation_notes');
            }
            if (! Schema::hasColumn('interview_schedule', 'email_invitation_sent_at')) {
                $table->timestamp('email_invitation_sent_at')->nullable()->after('confirmed_at');
            }
            if (! Schema::hasColumn('interview_schedule', 'whatsapp_invitation_sent_at')) {
                $table->timestamp('whatsapp_invitation_sent_at')->nullable()->after('email_invitation_sent_at');
            }
            if (! Schema::hasColumn('interview_schedule', 'reminder_sent_at')) {
                $table->timestamp('reminder_sent_at')->nullable()->after('whatsapp_invitation_sent_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('interview_schedule', function (Blueprint $table) {
            $columns = [
                'notes',
                'confirmation_token',
                'confirmation_status',
                'confirmation_channel',
                'confirmation_notes',
                'confirmed_at',
                'email_invitation_sent_at',
                'whatsapp_invitation_sent_at',
                'reminder_sent_at',
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('interview_schedule', $column)) {
                    if ($column === 'confirmation_token') {
                        $table->dropUnique(['confirmation_token']);
                    }
                    $table->dropColumn($column);
                }
            }
        });
    }
};
