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
@endphp
Yth. Sdr/i. {{ $candidateName }},

Selamat! Berdasarkan hasil rangkaian proses seleksi dan wawancara di {{ $companyName }}, kami dengan senang hati menyampaikan penawaran kerja resmi (Offering Letter) kepada Anda.

RINCIAN OFFERING LETTER
-----------------------
Nomor Surat           : {{ $offeringLetter->letter_number }}
Perusahaan            : {{ $companyName }}
Posisi / Jabatan      : {{ $offeringLetter->position_title }}
Status Kerja          : {{ $offeringLetter->employee_type_label }}
@if ($offeringLetter->department)
Departemen            : {{ $offeringLetter->department }}
@endif
@if ($offeringLetter->work_location)
Lokasi Kerja          : {{ $offeringLetter->work_location }}
@endif
Gaji Pokok            : {{ $salaryText }}
Tanggal Mulai Kerja   : {{ $joinDateText }}
@if ($contractEndText)
Berakhir Kontrak      : {{ $contractEndText }}
@endif
Batas Waktu Konfirmasi: {{ $expiredAtText }}

@if (! empty(trim((string) $offeringLetter->benefits)))
Tunjangan & Benefit:
{{ $offeringLetter->benefits }}

@endif
@if (! empty(trim((string) $offeringLetter->notes)))
Catatan Tambahan HR:
{{ $offeringLetter->notes }}

@endif
Silakan tinjau detail penawaran, centang poin persetujuan, dan bubuhkan tanda tangan digital Anda melalui tautan berikut sebelum {{ $expiredAtText }}:
{{ route('applicant.offering_letter.show', $offeringLetter->id) }}

Hormat kami,
Tim Rekrutmen & Pengembangan Talenta
{{ $companyName }}
