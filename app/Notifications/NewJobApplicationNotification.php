<?php

namespace App\Notifications;

use App\Models\JobApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewJobApplicationNotification extends Notification
{
    use Queueable;

    public function __construct(
        public JobApplication $application,
        public bool $isReapply = false
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $this->application->loadMissing(['applicantProfile.user', 'job']);

        $applicantName = $this->application->applicantProfile?->full_name
            ?: $this->application->applicantProfile?->user?->name
            ?: 'Pelamar Baru';
        $jobTitle = $this->application->job?->title ?? 'Lowongan Kerja';

        return [
            'type' => 'new_application',
            'application_id' => $this->application->id,
            'job_id' => $this->application->job_id,
            'applicant_name' => $applicantName,
            'job_title' => $jobTitle,
            'is_reapply' => $this->isReapply,
            'message' => $this->isReapply
                ? "{$applicantName} mengajukan ulang lamaran posisi {$jobTitle}"
                : "{$applicantName} melamar posisi {$jobTitle}",
        ];
    }
}
