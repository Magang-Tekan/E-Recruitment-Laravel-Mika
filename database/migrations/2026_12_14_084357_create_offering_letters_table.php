<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offering_letters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_application_id')->constrained('job_applications')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('letter_number')->unique();
            $table->string('position_title');
            $table->string('department')->nullable();
            $table->unsignedBigInteger('salary_amount');
            $table->text('benefits')->nullable();
            $table->date('join_date');
            $table->string('work_location')->nullable();
            $table->dateTime('expired_at');
            $table->text('notes')->nullable();
            $table->json('checklist_items');
            $table->string('status')->default('draft'); // draft, sent, accepted, rejected, expired
            $table->string('signature_path')->nullable();
            $table->timestamp('signed_at')->nullable();
            $table->string('signed_ip')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->string('pdf_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offering_letters');
    }
};
