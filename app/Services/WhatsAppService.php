<?php

namespace App\Services;

use App\Models\InterviewSchedule;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class WhatsAppService
{
    public function normalizePhone(?string $phone): ?string
    {
        if (empty($phone)) {
            return null;
        }

        $clean = preg_replace('/[^0-9]/', '', (string) $phone);
        if (empty($clean)) {
            return null;
        }

        if (Str::startsWith($clean, '0')) {
            return '62' . substr($clean, 1);
        }

        if (Str::startsWith($clean, '8')) {
            return '62' . $clean;
        }

        return $clean;
    }

    public function driver(): string
    {
        return strtolower((string) config('services.whatsapp.driver', 'log'));
    }

    public function isGatewayConfigured(): bool
    {
        return in_array($this->driver(), ['fonnte', 'wablas'], true)
            && ! empty(config('services.whatsapp.token'));
    }

    public function getHrdWhatsappNumber(): string
    {
        $raw = Setting::get('hrd_whatsapp_number', config('services.whatsapp.hrd_number', '6281770555554'));

        return $this->normalizePhone((string) $raw) ?? '6281770555554';
    }

    public function buildManualWaUrl(?string $phone, string $message): ?string
    {
        $normalized = $this->normalizePhone($phone);
        if (empty($normalized)) {
            return null;
        }

        return 'https://wa.me/' . $normalized . '?text=' . rawurlencode($message);
    }

    public function buildApplicantReplyToHrdWaMessage(
        InterviewSchedule $schedule,
        ?string $decision = null,
        ?string $notes = null
    ): string {
        $schedule->loadMissing([
            'jobApplication.applicantProfile.user',
            'jobApplication.job.company',
        ]);

        $application = $schedule->jobApplication;
        $profile = $application?->applicantProfile;
        $candidateName = $profile?->full_name ?? $profile?->user?->name ?? 'Pelamar';
        $jobTitle = $application?->job?->title ?? 'Posisi Pekerjaan';
        $companyName = $application?->job?->company?->name ?? config('app.name', 'MIKA CAREER');
        $dateText = $schedule->interview_date
            ? $schedule->interview_date->copy()->timezone('Asia/Jakarta')->translatedFormat('l, d F Y \p\u\k\u\l H:i') . ' WIB'
            : '-';

        $isMissed = $schedule->isMissed() && $decision !== 'confirmed';
        $effectiveDecision = $decision ?? ($isMissed && in_array($schedule->confirmation_status, [null, '', 'pending', 'confirmed'], true)
            ? 'missed_clarification'
            : ($schedule->confirmation_status ?: 'confirmed'));
        $effectiveNotes = $notes ?? $schedule->confirmation_notes;

        $introLine = $isMissed
            ? "Saya *{$candidateName}* ingin menyampaikan klarifikasi terkait jadwal wawancara yang telah terlewat:"
            : "Saya *{$candidateName}* ingin mengonfirmasi kehadiran wawancara:";

        $statusLabel = match ($effectiveDecision) {
            'confirmed'            => 'HADIR',
            'reschedule_requested' => $isMissed ? 'KLARIFIKASI TERLEWAT & MOHON JADWAL ULANG' : 'MOHON JADWAL ULANG (RESCHEDULE)',
            'declined'             => $isMissed ? 'KLARIFIKASI TERLEWAT (TIDAK DAPAT HADIR)' : 'TIDAK DAPAT HADIR',
            'missed_clarification' => 'KLARIFIKASI JADWAL TERLEWAT',
            default                => $isMissed ? 'KLARIFIKASI JADWAL TERLEWAT' : 'KONFIRMASI KEHADIRAN',
        };

        $notesLine = ! empty(trim((string) $effectiveNotes))
            ? "\nKeterangan/Alasan: {$effectiveNotes}"
            : '';

        return <<<TEXT
Halo Tim HRD {$companyName},

{$introLine}
- Posisi: {$jobTitle}
- Jadwal: {$dateText}
- Status Kehadiran: *{$statusLabel}*{$notesLine}

Terima kasih.
TEXT;
    }

    public function buildApplicantReplyToHrdWaUrl(
        InterviewSchedule $schedule,
        ?string $decision = null,
        ?string $notes = null,
        ?string $hrdPhone = null
    ): string {
        $resolvedPhone = $this->normalizePhone($hrdPhone) ?: $this->getHrdWhatsappNumber();
        $message = $this->buildApplicantReplyToHrdWaMessage($schedule, $decision, $notes);

        return 'https://wa.me/' . $resolvedPhone . '?text=' . rawurlencode($message);
    }

    public function buildInterviewInvitationMessage(
        InterviewSchedule $schedule,
        bool $isReschedule = false,
        bool $isReminder = false
    ): string {
        $schedule->loadMissing([
            'jobApplication.applicantProfile.user',
            'jobApplication.job.company',
            'user',
        ]);

        $application = $schedule->jobApplication;
        $profile = $application?->applicantProfile;
        $candidateName = $profile?->full_name ?? $profile?->user?->name ?? 'Kandidat';
        $jobTitle = $application?->job?->title ?? 'Posisi Pekerjaan';
        $companyName = $application?->job?->company?->name ?? config('app.name', 'MIKA CAREER');
        $interviewerName = $schedule->user?->name ?? 'Tim Rekrutmen';
        $dateText = $schedule->interview_date
            ? $schedule->interview_date->copy()->timezone('Asia/Jakarta')->translatedFormat('l, d F Y \p\u\k\u\l H:i') . ' WIB'
            : '-';

        $confirmUrl = $schedule->getConfirmationUrl('whatsapp');
        $hrdWaNumber = $this->getHrdWhatsappNumber();
        $hrdReplyUrl = $this->buildApplicantReplyToHrdWaUrl($schedule, 'confirmed');

        $header = match (true) {
            $isReminder   => "*[PENGINGAT KONFIRMASI WAWANCARA H-1]*",
            $isReschedule => "*[PEMBARUAN JADWAL WAWANCARA]*",
            default       => "*[UNDANGAN WAWANCARA KERJA]*",
        };

        $intro = match (true) {
            $isReminder   => "Mengingatkan kembali jadwal wawancara Anda besok bersama *{$companyName}* yang hingga saat ini belum dikonfirmasi kehadirannya.",
            $isReschedule => "Terdapat pembaruan jadwal wawancara Anda untuk posisi *{$jobTitle}* di *{$companyName}*.",
            default       => "Anda diundang untuk mengikuti tahap wawancara kerja posisi *{$jobTitle}* di *{$companyName}*.",
        };

        $methodLines = $schedule->is_online
            ? "Metode: Online (Video Conference)\nLink Meeting: " . ($schedule->meeting_link ?: 'Akan diinformasikan lebih lanjut')
            : "Metode: Tatap Muka (Offline)\nLokasi: {$schedule->location}"
                . ($schedule->google_maps_url ? "\nGoogle Maps: {$schedule->google_maps_url}" : '');

        $notesLine = ! empty(trim((string) $schedule->notes))
            ? "\nCatatan: {$schedule->notes}"
            : '';

        return <<<TEXT
{$header}

Yth. Sdr/i. {$candidateName},
{$intro}

Detail Jadwal:
Posisi: {$jobTitle}
Perusahaan: {$companyName}
Waktu: {$dateText}
Pewawancara: {$interviewerName}
{$methodLines}{$notesLine}

*WAJIB KONFIRMASI KEHADIRAN:*
Silakan konfirmasi kehadiran Anda (Hadir / Berhalangan / Minta Jadwal Ulang) melalui tautan resmi berikut:
{$confirmUrl}

Atau kirim konfirmasi langsung ke WhatsApp HRD (+{$hrdWaNumber}):
{$hrdReplyUrl}

Terima kasih,
Tim Rekrutmen {$companyName}
TEXT;
    }

    /**
     * Send WhatsApp interview notification via configured gateway, or return manual wa.me fallback.
     *
     * @return array{sent: bool, driver: string, wa_url: ?string, error: ?string}
     */
    public function sendInterviewNotification(
        InterviewSchedule $schedule,
        bool $isReschedule = false,
        bool $isReminder = false
    ): array {
        $schedule->loadMissing(['jobApplication.applicantProfile.user', 'jobApplication.job.company', 'user']);
        $phone = $schedule->jobApplication?->applicantProfile?->phone;
        $normalized = $this->normalizePhone($phone);
        $message = $this->buildInterviewInvitationMessage($schedule, $isReschedule, $isReminder);
        $waUrl = $this->buildManualWaUrl($phone, $message);

        if (empty($normalized)) {
            return [
                'sent'   => false,
                'driver' => $this->driver(),
                'wa_url' => null,
                'error'  => 'Nomor WhatsApp kandidat belum tersedia pada profil pelamar.',
            ];
        }

        if (! $this->isGatewayConfigured()) {
            Log::info('WhatsApp gateway belum dikonfigurasi; menggunakan fallback wa.me.', [
                'schedule_id' => $schedule->id,
                'phone'       => $normalized,
            ]);

            return [
                'sent'   => false,
                'driver' => 'manual_wa_me',
                'wa_url' => $waUrl,
                'error'  => null,
            ];
        }

        $driver = $this->driver();
        $token = (string) config('services.whatsapp.token');

        try {
            if ($driver === 'fonnte') {
                $endpoint = config('services.whatsapp.url') ?: 'https://api.fonnte.com/send';
                $response = Http::withHeaders(['Authorization' => $token])
                    ->asForm()
                    ->timeout(10)
                    ->post($endpoint, [
                        'target'      => $normalized,
                        'message'     => $message,
                        'countryCode' => '62',
                    ]);

                $json = $response->json();
                $ok = $response->successful() && (($json['status'] ?? true) !== false);

                if ($ok) {
                    return ['sent' => true, 'driver' => 'fonnte', 'wa_url' => $waUrl, 'error' => null];
                }

                $errorMsg = is_array($json) ? ($json['reason'] ?? $response->body()) : $response->body();
                Log::warning('Fonnte WhatsApp API gagal: ' . $errorMsg, ['schedule_id' => $schedule->id]);

                return ['sent' => false, 'driver' => 'fonnte', 'wa_url' => $waUrl, 'error' => (string) $errorMsg];
            }

            if ($driver === 'wablas') {
                $endpoint = config('services.whatsapp.url') ?: 'https://pati.wablas.com/api/send-message';
                $response = Http::withHeaders(['Authorization' => $token])
                    ->timeout(10)
                    ->post($endpoint, [
                        'phone'   => $normalized,
                        'message' => $message,
                    ]);

                $json = $response->json();
                $ok = $response->successful() && (($json['status'] ?? false) === true);

                if ($ok) {
                    return ['sent' => true, 'driver' => 'wablas', 'wa_url' => $waUrl, 'error' => null];
                }

                $errorMsg = is_array($json) ? ($json['message'] ?? $response->body()) : $response->body();
                Log::warning('Wablas WhatsApp API gagal: ' . $errorMsg, ['schedule_id' => $schedule->id]);

                return ['sent' => false, 'driver' => 'wablas', 'wa_url' => $waUrl, 'error' => (string) $errorMsg];
            }
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim WhatsApp interview: ' . $e->getMessage(), [
                'schedule_id' => $schedule->id,
                'driver'      => $driver,
            ]);

            return [
                'sent'   => false,
                'driver' => $driver,
                'wa_url' => $waUrl,
                'error'  => $e->getMessage(),
            ];
        }

        return [
            'sent'   => false,
            'driver' => $driver,
            'wa_url' => $waUrl,
            'error'  => 'Driver WhatsApp tidak dikenali.',
        ];
    }
}
