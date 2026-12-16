@php
    $application = $schedule->jobApplication;
    $job = $application?->job;
    $company = $job?->company;
    $applicantProfile = $application?->applicantProfile;
    $candidateName = $applicantProfile?->full_name ?? ($applicantProfile?->user?->name ?? 'Pelamar');
    $jobTitle = $job?->title ?? 'Posisi Pekerjaan';
    $companyName = $company?->name ?? config('app.name', 'MIKA CAREER');
    $interviewerName = $schedule->user?->name ?? 'Tim Rekrutmen';
    $dateText = $schedule->interview_date
        ? $schedule->interview_date->copy()->timezone('Asia/Jakarta')->translatedFormat('l, d F Y \p\u\k\u\l H:i') . ' WIB'
        : '-';
    $confirmUrl = $schedule->getConfirmationUrl('email');
    $waService = app(\App\Services\WhatsAppService::class);
    $hrdWaNumber = $waService->getHrdWhatsappNumber();
    $hrdWaConfirmUrl = $waService->buildApplicantReplyToHrdWaUrl($schedule, 'confirmed');
@endphp
Yth. Sdr/i. {!! $candidateName !!},

@if ($isReminder)
PENGINGAT WAJIB KONFIRMASI KEHADIRAN WAWANCARA (H-1)
Jadwal wawancara Anda akan berlangsung dalam kurang dari 24 jam dan status konfirmasi kehadiran Anda masih menunggu tanggapan.
@elseif ($isReschedule)
PEMBARUAN JADWAL WAWANCARA KERJA
Terdapat pembaruan pada jadwal wawancara Anda. Mohon lakukan konfirmasi kehadiran kembali.
@else
UNDANGAN & KONFIRMASI KEHADIRAN WAWANCARA KERJA
Anda diundang untuk mengikuti tahapan wawancara kerja bersama tim rekrutmen kami.
@endif

DETAIL WAWANCARA:
- Posisi: {!! $jobTitle !!}
- Perusahaan: {!! $companyName !!}
- Waktu: {!! $dateText !!}
- Pewawancara: {!! $interviewerName !!}
- Metode: {!! $schedule->is_online ? 'Online (Video Conference)' : 'Tatap Muka (Offline)' !!}
- Lokasi / Media: {!! $schedule->location !!}
@if ($schedule->is_online && $schedule->meeting_link)
- Link Meeting: {!! $schedule->meeting_link !!}
@elseif (! $schedule->is_online && $schedule->google_maps_url)
- Google Maps: {!! $schedule->google_maps_url !!}
@endif
@if (! empty(trim((string) $schedule->notes)))
- Catatan: {!! $schedule->notes !!}
@endif

WAJIB KONFIRMASI KEHADIRAN:
Silakan konfirmasi kehadiran Anda (Hadir / Berhalangan / Minta Jadwal Ulang) melalui tautan berikut:
{!! $confirmUrl !!}

Atau konfirmasi langsung ke WhatsApp HRD (+{!! $hrdWaNumber !!}):
{!! $hrdWaConfirmUrl !!}

Atau buka portal Riwayat Lamaran:
{!! route('profile', ['tab' => 'riwayat']) !!}

Hormat kami,
Tim Rekrutmen & Pengembangan Talenta
{!! $companyName !!}
