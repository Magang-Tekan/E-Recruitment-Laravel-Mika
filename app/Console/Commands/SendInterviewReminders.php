<?php

namespace App\Console\Commands;

use App\Mail\InterviewInvitationMail;
use App\Models\InterviewSchedule;
use App\Services\WhatsAppService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendInterviewReminders extends Command
{
    protected $signature = 'app:send-interview-reminders {--dry-run : Simulasi tanpa mengirim pesan atau mengubah database}';

    protected $description = 'Mengirim pengingat otomatis H-1 via Email & WhatsApp untuk jadwal wawancara yang belum dikonfirmasi kehadirannya';

    public function handle(WhatsAppService $whatsAppService): int
    {
        $isDryRun = (bool) $this->option('dry-run');
        $now = now();
        $windowEnd = $now->copy()->addHours(24);

        $schedules = InterviewSchedule::with([
            'jobApplication.job.company',
            'jobApplication.job.department',
            'jobApplication.applicantProfile.user',
            'user',
        ])
            ->whereIn('status', ['Scheduled', 'Rescheduled'])
            ->where(function ($q) {
                $q->where('confirmation_status', 'pending')
                    ->orWhereNull('confirmation_status');
            })
            ->whereNull('reminder_sent_at')
            ->whereBetween('interview_date', [$now, $windowEnd])
            ->get();

        if ($schedules->isEmpty()) {
            $this->info('Tidak ada jadwal wawancara H-1 yang memerlukan pengingat konfirmasi.');
            return self::SUCCESS;
        }

        $this->info("Ditemukan {$schedules->count()} jadwal wawancara H-1 yang belum dikonfirmasi:");

        $sentCount = 0;
        foreach ($schedules as $schedule) {
            $name = $schedule->jobApplication?->applicantProfile?->full_name ?? ('Jadwal #' . $schedule->id);
            $jobTitle = $schedule->jobApplication?->job?->title ?? '-';
            $dateText = $schedule->interview_date?->copy()->timezone('Asia/Jakarta')->format('d M Y H:i') . ' WIB';
            $this->line(" - [ID: {$schedule->id}] {$name} | {$jobTitle} ({$dateText})");

            if ($isDryRun) {
                continue;
            }

            $schedule->ensureConfirmationToken();
            $emailSent = false;
            $email = $schedule->jobApplication?->applicantProfile?->user?->email;

            if ($email) {
                try {
                    Mail::to($email)->send(new InterviewInvitationMail($schedule, isReminder: true));
                    $emailSent = true;
                } catch (\Throwable $e) {
                    Log::warning('Gagal mengirim reminder email wawancara: ' . $e->getMessage(), [
                        'schedule_id' => $schedule->id,
                    ]);
                }
            }

            $waResult = $whatsAppService->sendInterviewNotification($schedule, isReminder: true);

            $updates = [];
            if ($emailSent) {
                $updates['email_invitation_sent_at'] = now();
            }
            if ($waResult['sent']) {
                $updates['whatsapp_invitation_sent_at'] = now();
            }
            if ($emailSent || $waResult['sent']) {
                $updates['reminder_sent_at'] = now();
                $sentCount++;
            }

            if (! empty($updates)) {
                $schedule->update($updates);
            }
        }

        if ($isDryRun) {
            $this->info('[DRY RUN] Tidak ada pesan dikirim atau data yang diubah.');
            return self::SUCCESS;
        }

        $this->info("Berhasil mengirim pengingat untuk {$sentCount} jadwal wawancara.");
        return self::SUCCESS;
    }
}
