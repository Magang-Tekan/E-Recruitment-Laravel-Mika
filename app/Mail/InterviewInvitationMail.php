<?php

namespace App\Mail;

use App\Models\InterviewSchedule;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InterviewInvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    public InterviewSchedule $schedule;
    public bool $isReschedule;
    public bool $isReminder;

    public function __construct(
        InterviewSchedule $schedule,
        bool $isReschedule = false,
        bool $isReminder = false
    ) {
        $this->schedule = $schedule->loadMissing([
            'jobApplication.job.company',
            'jobApplication.job.department',
            'jobApplication.applicantProfile.user',
            'user',
        ]);
        $this->isReschedule = $isReschedule;
        $this->isReminder = $isReminder;
    }

    public function envelope(): Envelope
    {
        $jobTitle = $this->schedule->jobApplication?->job?->title ?? 'Wawancara Kerja';
        $companyName = $this->schedule->jobApplication?->job?->company?->name ?? config('app.name', 'MIKA CAREER');

        $prefix = match (true) {
            $this->isReminder   => 'Pengingat Konfirmasi Wawancara (H-1)',
            $this->isReschedule => 'Pembaruan Jadwal Wawancara Kerja',
            default             => 'Undangan & Konfirmasi Kehadiran Wawancara',
        };

        return new Envelope(
            subject: "{$prefix}: {$jobTitle} - {$companyName}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.interview_invitation',
            text: 'emails.interview_invitation_plain',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
