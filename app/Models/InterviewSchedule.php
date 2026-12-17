<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class InterviewSchedule extends Model
{
    protected $table = 'interview_schedule';
    public $timestamps = false;

    protected $fillable = [
        'job_applications_id',
        'users_id',
        'interview_date',
        'location',
        'meeting_link',
        'status',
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

    protected $casts = [
        'interview_date'              => 'datetime',
        'confirmed_at'                => 'datetime',
        'email_invitation_sent_at'    => 'datetime',
        'whatsapp_invitation_sent_at' => 'datetime',
        'reminder_sent_at'            => 'datetime',
    ];

    public function jobApplication()
    {
        return $this->belongsTo(JobApplication::class, 'job_applications_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'users_id');
    }

    /**
     * Check if the interview is scheduled online
     */
    public function getIsOnlineAttribute(): bool
    {
        return !empty($this->meeting_link) || str_contains(strtolower($this->location ?? ''), 'online');
    }

    /**
     * Get Google Maps URL for offline interview location
     */
    public function getGoogleMapsUrlAttribute(): ?string
    {
        if ($this->is_online) {
            return null;
        }

        $loc = trim($this->location ?? '');

        // 1. If location in interview_schedule contains an explicit URL (e.g. https://maps.app.goo.gl/...)
        if (preg_match('/(https?:\/\/[^\s\)]+)/i', $loc, $urlMatches)) {
            return $urlMatches[1];
        }

        // 2. Retrieve related company info
        $company = $this->jobApplication?->job?->company;
        $rawCompanyAddress = trim($company?->address ?? '');

        // If company address itself contains an explicit Google Maps URL
        if (preg_match('/(https?:\/\/[^\s\)]+)/i', $rawCompanyAddress, $addrUrlMatches)) {
            return $addrUrlMatches[1];
        }

        $companyFormattedAddress = trim($company?->formatted_address ?: $rawCompanyAddress);
        $companyCity = trim($company?->city ?? '');
        $companyProvince = trim($company?->province ?? '');

        // 3. Determine the best search query for Google Maps
        // PENTING: Jangan menyertakan nama brand perusahaan yang BELUM terdaftar di Google Maps (seperti "PT Sapujagat Tekna").
        // Jika nama brand belum terdaftar di Google Maps, Google Maps akan melakukan fuzzy-match nama tersebut ke tempat lain
        // yang memiliki nama mirip di kota/pulau lain, sehingga pin lokasi menjadi SALAH TITIK.
        // Alamat fisik (Jalan, Nomor, Kelurahan/Kecamatan, Kota, Provinsi) 100% akurat dipetakan oleh Google Maps geocoding.

        $hasStreetInLocation = preg_match('/(jl\.|jalan|ruko|komplek|gedung\s+[a-z0-9]+|blvd|boulevard)/i', $loc);

        if (!empty($companyFormattedAddress)) {
            // Gunakan alamat fisik lengkap perusahaan
            $query = $companyFormattedAddress;
        } elseif ($hasStreetInLocation) {
            // Jika lokasi diisi alamat jalan tertentu
            $query = $loc . ($companyCity ? ', ' . $companyCity : '');
        } else {
            // Fallback
            $queryParts = array_filter([$loc, $companyCity, $companyProvince]);
            $query = !empty($queryParts) ? implode(', ', $queryParts) : 'Semarang, Jawa Tengah';
        }

        return 'https://www.google.com/maps/search/?api=1&query=' . urlencode($query);
    }

    public function ensureConfirmationToken(): string
    {
        if (empty($this->confirmation_token)) {
            $this->confirmation_token = Str::random(48);
            $this->save();
        }

        return $this->confirmation_token;
    }

    public function getConfirmationUrl(string $channel = 'portal', ?string $intent = null): string
    {
        $token = $this->ensureConfirmationToken();
        $params = ['token' => $token, 'channel' => $channel];
        if ($intent) {
            $params['intent'] = $intent;
        }

        return route('interview.confirm.show', $params);
    }

    public function getConfirmationStatusLabelAttribute(): string
    {
        return match ($this->confirmation_status ?? 'pending') {
            'confirmed'            => 'Hadir',
            'declined'             => 'Tidak Dapat Hadir',
            'reschedule_requested' => 'Minta Jadwal Ulang',
            default                => 'Menunggu Konfirmasi',
        };
    }

    public function getConfirmationChannelLabelAttribute(): ?string
    {
        return match ($this->confirmation_channel) {
            'email'    => 'Email',
            'whatsapp' => 'WhatsApp',
            'portal'   => 'Portal Pelamar',
            default    => null,
        };
    }

    public function canConfirmAttendance(): bool
    {
        if (! in_array($this->status, ['Scheduled', 'Rescheduled'], true)) {
            return false;
        }

        if ($this->interview_date && $this->interview_date->copy()->addHours(4)->isPast()) {
            return false;
        }

        return true;
    }

    public function isMissed(): bool
    {
        return in_array($this->status, ['Scheduled', 'Rescheduled'], true)
            && $this->interview_date !== null
            && $this->interview_date->copy()->addHours(4)->isPast();
    }

    public function canSubmitMissedClarification(): bool
    {
        if (! $this->isMissed()) {
            return false;
        }

        $appStatus = strtolower((string) ($this->jobApplication?->status ?? ''));
        if (in_array($appStatus, ['accepted', 'rejected', 'withdrawn', 'dibatalkan'], true)) {
            return false;
        }

        return true;
    }

    /**
     * Record candidate attendance confirmation and append an audit trail entry.
     */
    public function recordAttendanceConfirmation(
        string $decision,
        string $channel = 'portal',
        ?string $notes = null,
        ?int $actorId = null
    ): void {
        $cleanNotes = $notes !== null ? trim($notes) : null;
        if ($cleanNotes === '') {
            $cleanNotes = null;
        }

        $isMissedClarification = $this->isMissed() && $decision !== 'confirmed';

        $updates = [
            'confirmation_status'  => $decision,
            'confirmation_channel' => $channel,
            'confirmation_notes'   => $decision === 'confirmed' ? null : $cleanNotes,
            'confirmed_at'         => now(),
        ];

        if ($channel === 'whatsapp' && ! $this->whatsapp_invitation_sent_at) {
            $updates['whatsapp_invitation_sent_at'] = now();
        }

        $this->update($updates);

        if ($this->jobApplication) {
            $channelText = $this->confirmation_channel_label ?? ucfirst($channel);
            $statusText = match ($decision) {
                'confirmed'            => 'Kandidat mengonfirmasi HADIR wawancara',
                'declined'             => $isMissedClarification
                    ? 'Kandidat mengirim KLARIFIKASI JADWAL TERLEWAT (tidak dapat hadir)'
                    : 'Kandidat menyatakan TIDAK DAPAT HADIR wawancara',
                'reschedule_requested' => $isMissedClarification
                    ? 'Kandidat mengirim KLARIFIKASI JADWAL TERLEWAT & mengajukan JADWAL ULANG wawancara'
                    : 'Kandidat mengajukan JADWAL ULANG wawancara',
                default                => 'Konfirmasi kehadiran diperbarui',
            };

            $historyNote = "[Konfirmasi Wawancara via {$channelText}] {$statusText}."
                . ($cleanNotes ? " Alasan/Catatan: {$cleanNotes}" : '');

            $changedBy = $actorId
                ?? $this->jobApplication->applicantProfile?->user_id
                ?? $this->users_id;

            if ($changedBy) {
                ApplicationStatusHistory::create([
                    'job_applications_id' => $this->jobApplication->id,
                    'status'              => $this->jobApplication->status,
                    'notes'               => $historyNote,
                    'changed_by'          => $changedBy,
                    'changed_at'          => now(),
                ]);
            }
        }
    }
}
