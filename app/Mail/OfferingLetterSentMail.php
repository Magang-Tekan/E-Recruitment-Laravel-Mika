<?php

namespace App\Mail;

use App\Models\OfferingLetter;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OfferingLetterSentMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public OfferingLetter $offeringLetter)
    {
        $this->offeringLetter = $offeringLetter->loadMissing([
            'jobApplication.job.company',
            'jobApplication.job.department',
            'jobApplication.applicantProfile.user',
            'jobApplication.user',
        ]);
    }

    public function envelope(): Envelope
    {
        $companyName = $this->offeringLetter->jobApplication?->job?->company?->name ?? config('app.name', 'MIKA CAREER');

        return new Envelope(
            subject: 'Offering Letter: ' . $this->offeringLetter->position_title . ' - ' . $companyName . ' (' . $this->offeringLetter->letter_number . ')',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.offering-letter-sent',
            text: 'emails.offering-letter-sent-plain',
        );
    }
}
