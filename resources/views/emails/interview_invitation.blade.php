<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="color-scheme" content="light only">
    <meta name="supported-color-schemes" content="light">
    <title>Undangan & Konfirmasi Kehadiran Wawancara</title>
    <style>
        :root {
            color-scheme: light only;
            supported-color-schemes: light;
        }
        body {
            margin: 0;
            padding: 0;
            background-color: #f8fafc;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            color: #1e293b;
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
        }
        .wrapper {
            width: 100%;
            table-layout: fixed;
            background-color: #f8fafc;
            padding: 40px 16px;
        }
        .main-card {
            max-width: 580px;
            margin: 0 auto;
            background-color: #ffffff;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
        }
        .header {
            padding: 28px 32px 20px 32px;
            border-bottom: 1px solid #f1f5f9;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-logo {
            max-height: 40px;
            max-width: 160px;
            height: auto;
            display: block;
        }
        .header-category {
            text-align: right;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #64748b;
        }
        .content {
            padding: 32px;
        }
        .salutation {
            font-size: 15px;
            font-weight: 600;
            color: #0f172a;
            margin-bottom: 16px;
        }
        .paragraph {
            font-size: 14px;
            color: #334155;
            line-height: 1.65;
            margin: 0 0 16px 0;
        }
        .notice-card {
            margin: 22px 0;
            padding: 18px 20px;
            border-radius: 8px;
            border-left: 4px solid #4f46e5;
            background-color: #eef2ff;
            border-top: 1px solid #e0e7ff;
            border-right: 1px solid #e0e7ff;
            border-bottom: 1px solid #e0e7ff;
        }
        .notice-title {
            font-size: 14px;
            font-weight: 700;
            color: #3730a3;
            margin: 0 0 6px 0;
        }
        .notice-desc {
            font-size: 13px;
            color: #334155;
            line-height: 1.65;
            margin: 0;
        }
        .details-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            font-size: 13px;
        }
        .details-table td {
            padding: 9px 0;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: top;
        }
        .details-label {
            width: 36%;
            color: #64748b;
            font-weight: 500;
        }
        .details-val {
            width: 64%;
            color: #0f172a;
            font-weight: 600;
        }
        .memo-box {
            margin: 18px 0;
            padding: 14px 18px;
            background-color: #f8fafc;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
        }
        .memo-label {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #475569;
            margin-bottom: 4px;
        }
        .memo-text {
            font-size: 13px;
            color: #1e293b;
            line-height: 1.6;
        }
        .confirm-box {
            margin: 24px 0 18px 0;
            padding: 20px;
            border-radius: 10px;
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
        }
        .confirm-heading {
            font-size: 13px;
            font-weight: 700;
            color: #0f172a;
            margin: 0 0 6px 0;
        }
        .confirm-sub {
            font-size: 12px;
            color: #475569;
            margin: 0 0 16px 0;
        }
        .btn-action-cell {
            background-color: #059669 !important;
        }
        .btn-action-text {
            color: #ffffff !important;
            -webkit-text-fill-color: #ffffff !important;
        }
        .sign-off {
            margin-top: 26px;
            font-size: 13px;
            color: #334155;
            line-height: 1.6;
        }
        .sign-off strong {
            color: #0f172a;
        }
        .footer {
            padding: 24px 32px;
            background-color: #fafbfc;
            border-top: 1px solid #f1f5f9;
            font-size: 11px;
            color: #64748b;
            line-height: 1.6;
        }
    </style>
</head>
<body class="email-body">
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

        $confirmPresentUrl = $schedule->getConfirmationUrl('email', 'confirmed');
        $confirmRescheduleUrl = $schedule->getConfirmationUrl('email', 'reschedule_requested');
        $waService = app(\App\Services\WhatsAppService::class);
        $hrdWaNumber = $waService->getHrdWhatsappNumber();
        $hrdWaConfirmUrl = $waService->buildApplicantReplyToHrdWaUrl($schedule, 'confirmed');
        $portalUrl = route('profile', ['tab' => 'riwayat']);

        $logoPath = public_path('images/mikaaaa.png');
        $hasLogo = file_exists($logoPath);
        $logoSrc = (isset($message) && method_exists($message, 'embed') && $hasLogo)
            ? $message->embed($logoPath)
            : ($hasLogo ? asset('images/mikaaaa.png') : null);

        $noticeTitle = match (true) {
            $isReminder   => 'Pengingat: Wajib Konfirmasi Kehadiran Wawancara (H-1)',
            $isReschedule => 'Pembaruan Jadwal Wawancara & Konfirmasi Ulang',
            default       => 'Undangan Wawancara Kerja & Konfirmasi Kehadiran',
        };

        $noticeDesc = match (true) {
            $isReminder   => 'Jadwal wawancara Anda akan segera berlangsung dalam kurang dari 24 jam dan hingga saat ini status konfirmasi kehadiran Anda masih menunggu tanggapan. Mohon segera konfirmasi kehadiran melalui tombol di bawah ini.',
            $isReschedule => 'Terdapat perubahan pada agenda wawancara kerja Anda. Mohon tinjau detail jadwal terbaru berikut dan lakukan konfirmasi kehadiran kembali.',
            default       => 'Anda diundang untuk mengikuti tahapan Wawancara Kerja bersama tim rekrutmen kami. Mohon pastikan Anda melakukan konfirmasi kehadiran sebelum sesi berlangsung.',
        };
    @endphp

    <div class="wrapper">
        <div class="main-card">
            <div class="header">
                <table class="header-table">
                    <tr>
                        <td align="left" style="vertical-align: middle;">
                            @if ($logoSrc)
                                <img src="{{ $logoSrc }}" alt="{{ $companyName }}" class="header-logo">
                            @else
                                <span style="font-size: 16px; font-weight: 700; color: #0f172a;">{{ $companyName }}</span>
                            @endif
                        </td>
                        <td align="right" class="header-category" style="vertical-align: middle;">
                            Konfirmasi Wawancara
                        </td>
                    </tr>
                </table>
            </div>

            <div class="content">
                <div class="salutation">Yth. Sdr/i. {{ $candidateName }},</div>

                <p class="paragraph">
                    Sehubungan dengan proses seleksi lamaran Anda di <strong>{{ $companyName }}</strong> untuk posisi <strong>{{ $jobTitle }}</strong>, berikut kami sampaikan informasi agenda wawancara Anda.
                </p>

                <div class="notice-card" style="{{ $isReminder ? 'border-left-color: #d97706; background-color: #fffbeb; border-color: #fde68a;' : '' }}">
                    <h3 class="notice-title" style="{{ $isReminder ? 'color: #b45309;' : '' }}">{{ $noticeTitle }}</h3>
                    <p class="notice-desc">{{ $noticeDesc }}</p>
                </div>

                <table class="details-table">
                    <tr>
                        <td class="details-label">Posisi</td>
                        <td class="details-val">: {{ $jobTitle }}</td>
                    </tr>
                    <tr>
                        <td class="details-label">Perusahaan</td>
                        <td class="details-val">: {{ $companyName }}</td>
                    </tr>
                    <tr>
                        <td class="details-label">Waktu Pelaksanaan</td>
                        <td class="details-val">: {{ $dateText }}</td>
                    </tr>
                    <tr>
                        <td class="details-label">Pewawancara</td>
                        <td class="details-val">: {{ $interviewerName }}</td>
                    </tr>
                    <tr>
                        <td class="details-label">Metode</td>
                        <td class="details-val">: {{ $schedule->is_online ? 'Online (Video Conference)' : 'Tatap Muka (Offline)' }}</td>
                    </tr>
                    <tr>
                        <td class="details-label">{{ $schedule->is_online ? 'Media / Link Meeting' : 'Lokasi' }}</td>
                        <td class="details-val">
                            : {{ $schedule->location }}
                            @if ($schedule->is_online && $schedule->meeting_link)
                                <br><a href="{{ $schedule->meeting_link }}" target="_blank" style="color: #2563eb; text-decoration: underline;">{{ $schedule->meeting_link }}</a>
                            @elseif (! $schedule->is_online && $schedule->google_maps_url)
                                <br><a href="{{ $schedule->google_maps_url }}" target="_blank" style="color: #2563eb; text-decoration: underline;">Buka Lokasi di Google Maps</a>
                            @endif
                        </td>
                    </tr>
                </table>

                @if (! empty(trim((string) $schedule->notes)))
                    <div class="memo-box">
                        <div class="memo-label">Catatan untuk Kandidat:</div>
                        <div class="memo-text">{{ $schedule->notes }}</div>
                    </div>
                @endif

                <div class="confirm-box">
                    <p class="confirm-heading">Wajib Konfirmasi Kehadiran</p>
                    <p class="confirm-sub">
                        Klik salah satu tombol di bawah ini untuk mengonfirmasi kehadiran Anda atau mengajukan penjadwalan ulang:
                    </p>

                    <table border="0" cellspacing="0" cellpadding="0" role="presentation" style="border-collapse: separate;">
                        <tr>
                            <td align="center" bgcolor="#059669" class="btn-action-cell" style="background-color: #059669; border-radius: 8px; border: 1px solid #047857;">
                                <a href="{{ $confirmPresentUrl }}" target="_blank" style="display: inline-block; background-color: #059669; color: #ffffff !important; -webkit-text-fill-color: #ffffff !important; text-decoration: none; font-size: 13px; font-weight: 700; padding: 11px 22px; border-radius: 8px;">
                                    <span class="btn-action-text" style="color: #ffffff !important;">Konfirmasi Hadir</span>
                                </a>
                            </td>
                            <td width="10">&nbsp;</td>
                            <td align="center" bgcolor="#ffffff" style="background-color: #ffffff; border-radius: 8px; border: 1px solid #cbd5e1;">
                                <a href="{{ $confirmRescheduleUrl }}" target="_blank" style="display: inline-block; color: #334155 !important; text-decoration: none; font-size: 12px; font-weight: 600; padding: 11px 16px; border-radius: 8px;">
                                    Berhalangan / Minta Jadwal Ulang
                                </a>
                            </td>
                        </tr>
                    </table>

                    <p style="font-size: 11px; color: #64748b; margin: 14px 0 0 0;">
                        Atau kirim konfirmasi langsung ke <strong>WhatsApp HRD (+{{ $hrdWaNumber }})</strong>:
                        <a href="{{ $hrdWaConfirmUrl }}" target="_blank" style="color: #059669; font-weight: 700; text-decoration: underline;">Konfirmasi via WhatsApp HRD</a>
                        &bull; atau buka <a href="{{ $portalUrl }}" target="_blank" style="color: #2563eb;">Riwayat Lamaran</a>.
                    </p>
                </div>

                <div class="sign-off">
                    Hormat kami,<br>
                    <strong>Tim Rekrutmen & Pengembangan Talenta</strong><br>
                    {{ $companyName }}
                </div>
            </div>

            <div class="footer">
                <strong>Pemberitahuan:</strong> Seluruh proses seleksi karyawan di <strong>{{ $companyName }}</strong> tidak dipungut biaya apapun (Gratis).<br>
                &copy; {{ date('Y') }} {{ $companyName }}.
            </div>
        </div>
    </div>
</body>
</html>
