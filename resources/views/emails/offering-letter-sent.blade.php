<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="color-scheme" content="light only">
    <meta name="supported-color-schemes" content="light">
    <title>Offering Letter - {{ $offeringLetter->position_title }}</title>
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
            border-left: 4px solid #059669;
            background-color: #ecfdf5;
            border-top: 1px solid #d1fae5;
            border-right: 1px solid #d1fae5;
            border-bottom: 1px solid #d1fae5;
        }
        .notice-title {
            font-size: 14px;
            font-weight: 700;
            color: #065f46;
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
            width: 38%;
            color: #64748b;
            font-weight: 500;
        }
        .details-val {
            width: 62%;
            color: #0f172a;
            font-weight: 600;
        }
        .memo-box {
            margin: 16px 0;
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
            line-height: 1.6;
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
        $application = $offeringLetter->jobApplication;
        $job = $application?->job;
        $company = $job?->company;
        $applicantProfile = $application?->applicantProfile;
        $candidateName = $applicantProfile?->full_name ?? $application?->user?->name ?? 'Kandidat';
        $companyName = $company?->name ?? config('app.name', 'MIKA CAREER');
        $joinDateText = $offeringLetter->join_date
            ? $offeringLetter->join_date->copy()->locale('id')->translatedFormat('l, d F Y')
            : '-';
        $contractEndText = ($offeringLetter->effective_employee_type !== 'permanent' && $offeringLetter->contract_end_date)
            ? $offeringLetter->contract_end_date->copy()->locale('id')->translatedFormat('d F Y')
                . ($offeringLetter->contract_duration_label ? ' (' . $offeringLetter->contract_duration_label . ')' : '')
            : null;
        $expiredAtText = $offeringLetter->expired_at
            ? $offeringLetter->expired_at->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y, H:i') . ' WIB'
            : '-';
        $salaryText = 'Rp ' . number_format((int) $offeringLetter->salary_amount, 0, ',', '.') . ' / bulan';

        $offerUrl = route('applicant.offering_letter.show', $offeringLetter->id);
        $portalUrl = route('profile', ['tab' => 'riwayat']);

        $logoPath = public_path('images/mikaaaa.png');
        $hasLogo = file_exists($logoPath);
        $logoSrc = (isset($message) && method_exists($message, 'embed') && $hasLogo)
            ? $message->embed($logoPath)
            : ($hasLogo ? asset('images/mikaaaa.png') : null);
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
                            Penawaran Kerja Resmi
                        </td>
                    </tr>
                </table>
            </div>

            <div class="content">
                <div class="salutation">Yth. Sdr/i. {{ $candidateName }},</div>

                <p class="paragraph">
                    Terima kasih telah mengikuti seluruh rangkaian proses seleksi di <strong>{{ $companyName }}</strong>. Berdasarkan hasil evaluasi tim rekrutmen dan wawancara, kami dengan senang hati menyampaikan penawaran kerja resmi (<strong>Offering Letter</strong>) kepada Anda.
                </p>

                <div class="notice-card">
                    <h3 class="notice-title">Selamat! Anda Lolos Seleksi &amp; Menerima Offering Letter</h3>
                    <p class="notice-desc">
                        Silakan tinjau rincian penawaran kerja di bawah ini, lalu lakukan konfirmasi persetujuan dan tanda tangan digital sebelum batas waktu berakhir.
                    </p>
                </div>

                <table class="details-table">
                    <tr>
                        <td class="details-label">Nomor Surat</td>
                        <td class="details-val">: {{ $offeringLetter->letter_number }}</td>
                    </tr>
                    <tr>
                        <td class="details-label">Perusahaan</td>
                        <td class="details-val">: {{ $companyName }}</td>
                    </tr>
                    <tr>
                        <td class="details-label">Posisi / Jabatan</td>
                        <td class="details-val">: {{ $offeringLetter->position_title }}</td>
                    </tr>
                    <tr>
                        <td class="details-label">Status Kerja</td>
                        <td class="details-val">: {{ $offeringLetter->employee_type_label }}</td>
                    </tr>
                    @if ($offeringLetter->department)
                        <tr>
                            <td class="details-label">Departemen</td>
                            <td class="details-val">: {{ $offeringLetter->department }}</td>
                        </tr>
                    @endif
                    @if ($offeringLetter->work_location)
                        <tr>
                            <td class="details-label">Lokasi Kerja</td>
                            <td class="details-val">: {{ $offeringLetter->work_location }}</td>
                        </tr>
                    @endif
                    <tr>
                        <td class="details-label">Gaji Pokok</td>
                        <td class="details-val" style="color: #059669;">: {{ $salaryText }}</td>
                    </tr>
                    <tr>
                        <td class="details-label">Tanggal Mulai Kerja</td>
                        <td class="details-val">: {{ $joinDateText }}</td>
                    </tr>
                    @if ($contractEndText)
                        <tr>
                            <td class="details-label">Berakhir Kontrak / Periode</td>
                            <td class="details-val">: {{ $contractEndText }}</td>
                        </tr>
                    @endif
                    <tr>
                        <td class="details-label">Batas Waktu Konfirmasi</td>
                        <td class="details-val" style="color: #be123c;">: {{ $expiredAtText }}</td>
                    </tr>
                </table>

                @if (! empty(trim((string) $offeringLetter->benefits)))
                    <div class="memo-box">
                        <div class="memo-label">Tunjangan &amp; Benefit</div>
                        <div class="memo-text">{!! nl2br(e($offeringLetter->benefits)) !!}</div>
                    </div>
                @endif

                @if (! empty(trim((string) $offeringLetter->notes)))
                    <div class="memo-box">
                        <div class="memo-label">Catatan Tambahan dari HR</div>
                        <div class="memo-text">{!! nl2br(e($offeringLetter->notes)) !!}</div>
                    </div>
                @endif

                <div class="confirm-box">
                    <p class="confirm-heading">Tindak Lanjut Diperlukan</p>
                    <p class="confirm-sub">
                        Klik tombol di bawah ini untuk masuk ke halaman Offering Letter, mencentang poin persetujuan, dan membubuhkan tanda tangan digital Anda sebelum <strong>{{ $expiredAtText }}</strong>.
                    </p>

                    <table border="0" cellspacing="0" cellpadding="0" role="presentation" style="border-collapse: separate;">
                        <tr>
                            <td align="center" bgcolor="#059669" class="btn-action-cell" style="background-color: #059669; border-radius: 8px; border: 1px solid #047857;">
                                <a href="{{ $offerUrl }}" target="_blank" style="display: inline-block; background-color: #059669; color: #ffffff !important; -webkit-text-fill-color: #ffffff !important; text-decoration: none; font-size: 13px; font-weight: 700; padding: 12px 22px; border-radius: 8px;">
                                    <span class="btn-action-text" style="color: #ffffff !important;">Lihat &amp; Tanda Tangani Offering Letter</span>
                                </a>
                            </td>
                        </tr>
                    </table>

                    <p style="font-size: 11px; color: #64748b; margin: 14px 0 0 0;">
                        Atau buka melalui menu <a href="{{ $portalUrl }}" target="_blank" style="color: #059669; font-weight: 600;">Riwayat Lamaran</a> pada portal pelamar.
                    </p>
                </div>

                <div class="sign-off">
                    Hormat kami,<br>
                    <strong>Tim Rekrutmen &amp; Pengembangan Talenta</strong><br>
                    {{ $companyName }}
                </div>
            </div>

            <div class="footer">
                <strong>Pemberitahuan:</strong> Seluruh proses rekrutmen di <strong>{{ $companyName }}</strong> tidak dipungut biaya apapun (Gratis). Jika ada pertanyaan mengenai penawaran ini, silakan hubungi tim HR kami.<br>
                &copy; {{ date('Y') }} {{ $companyName }}.
            </div>
        </div>
    </div>
</body>
</html>
