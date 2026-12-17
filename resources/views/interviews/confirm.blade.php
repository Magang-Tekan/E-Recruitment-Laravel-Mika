<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" id="confirm-html-root">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Konfirmasi Kehadiran Wawancara - {{ config('app.name', 'MIKA CAREER') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/mika-favicon.png') }}?v=2">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script>
        (function () {
            var root = document.getElementById('confirm-html-root');
            if (localStorage.getItem('mika-theme') === 'dark') {
                root.classList.add('dark');
            }
        })();
    </script>
</head>
<body class="min-h-screen bg-slate-50 dark:bg-[#070D19] text-slate-900 dark:text-slate-100 antialiased py-8 px-4 sm:py-12">
    @php
        $application = $schedule->jobApplication;
        $job = $application?->job;
        $company = $job?->company;
        $profile = $application?->applicantProfile;
        $candidateName = $profile?->full_name ?? ($profile?->user?->name ?? 'Kandidat');
        $companyName = $company?->name ?? config('app.name', 'MIKA CAREER');
        $jobTitle = $job?->title ?? 'Posisi Pekerjaan';
        $dateText = $schedule->interview_date
            ? $schedule->interview_date->copy()->timezone('Asia/Jakarta')->translatedFormat('l, d F Y, H:i') . ' WIB'
            : '-';
        $canConfirm = $schedule->canConfirmAttendance();
        $isMissedClarification = $schedule->canSubmitMissedClarification();
        $currentStatus = $schedule->confirmation_status ?? 'pending';
        $selectedDecision = old('decision', $intent);
    @endphp

    <div class="max-w-xl mx-auto space-y-5">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                @if (file_exists(public_path('images/mikaaaa.png')))
                    <img src="{{ asset('images/mikaaaa.png') }}" alt="{{ $companyName }}" class="h-8 w-auto object-contain">
                @else
                    <span class="text-base font-bold tracking-tight text-slate-900 dark:text-white">{{ $companyName }}</span>
                @endif
            </div>
            <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold bg-slate-200/80 dark:bg-slate-800 text-slate-700 dark:text-slate-300">
                Konfirmasi Wawancara
            </span>
        </div>

        @if (session('success'))
            <div role="status" class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-sm space-y-3">
                <p class="font-medium">{{ session('success') }}</p>
                @if (session('wa_hrd_confirm_url'))
                    <a href="{{ session('wa_hrd_direct_url') ?? session('wa_hrd_confirm_url') }}"
                       data-track-url="{{ session('wa_hrd_confirm_url') }}"
                       onclick="if (this.dataset.trackUrl) { fetch(this.dataset.trackUrl, { keepalive: true }).catch(function () {}); }"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="w-full sm:w-auto min-h-[44px] inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition">
                        Lanjutkan Kirim Konfirmasi ke WhatsApp HRD (+{{ $hrdWaNumber }})
                    </a>
                @endif
            </div>
        @endif

        @if (session('error'))
            <div role="alert" class="p-4 rounded-xl bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-sm font-medium">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="p-4 rounded-xl bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-sm space-y-1">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <div class="bg-white dark:bg-[#0D1527] rounded-2xl border border-slate-200 dark:border-[#1D2E54] shadow-sm overflow-hidden">
            <div class="p-5 sm:p-6 border-b border-slate-100 dark:border-[#1D2E54]">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    Undangan Wawancara Kerja
                </p>
                <h1 class="text-lg sm:text-xl font-bold text-slate-900 dark:text-white mt-1">
                    {{ $jobTitle }}
                </h1>
                <p class="text-sm text-slate-600 dark:text-slate-300 mt-0.5">
                    {{ $companyName }} &bull; Kandidat: <span class="font-semibold">{{ $candidateName }}</span>
                </p>

                <div class="mt-4 flex flex-wrap items-center gap-2">
                    @if ($currentStatus === 'confirmed')
                        <span class="inline-flex items-center px-3 py-1 rounded-md text-xs font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                            Status: Hadir ({{ $schedule->confirmation_channel_label ?? 'Tercatat' }})
                        </span>
                    @elseif ($currentStatus === 'reschedule_requested')
                        <span class="inline-flex items-center px-3 py-1 rounded-md text-xs font-bold bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300 border border-amber-200 dark:border-amber-800">
                            Status: Permintaan Jadwal Ulang
                        </span>
                    @elseif ($currentStatus === 'declined')
                        <span class="inline-flex items-center px-3 py-1 rounded-md text-xs font-bold bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300 border border-rose-200 dark:border-rose-800">
                            Status: Tidak Dapat Hadir
                        </span>
                    @else
                        <span class="inline-flex items-center px-3 py-1 rounded-md text-xs font-bold bg-blue-100 text-blue-800 dark:bg-blue-950/60 dark:text-blue-300 border border-blue-200 dark:border-blue-800">
                            Status: Menunggu Konfirmasi Kehadiran
                        </span>
                    @endif

                    @if ($schedule->confirmed_at)
                        <span class="text-xs text-slate-500 dark:text-slate-400">
                            Diperbarui {{ $schedule->confirmed_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB
                        </span>
                    @endif
                </div>
            </div>

            <div class="p-5 sm:p-6 space-y-4">
                <dl class="grid grid-cols-1 gap-3 text-sm bg-slate-50 dark:bg-[#14203A] p-4 rounded-xl border border-slate-200/80 dark:border-[#1D2E54]">
                    <div>
                        <dt class="text-xs font-medium text-slate-500 dark:text-slate-400">Waktu Pelaksanaan</dt>
                        <dd class="font-semibold text-slate-900 dark:text-white mt-0.5">{{ $dateText }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500 dark:text-slate-400">Pewawancara</dt>
                        <dd class="font-semibold text-slate-900 dark:text-white mt-0.5">{{ $schedule->user?->name ?? 'Tim Rekrutmen' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500 dark:text-slate-400">
                            {{ $schedule->is_online ? 'Metode & Tautan Meeting' : 'Lokasi Tatap Muka' }}
                        </dt>
                        <dd class="font-semibold text-slate-900 dark:text-white mt-0.5 break-words">
                            {{ $schedule->location }}
                            @if ($schedule->is_online && $schedule->meeting_link)
                                <div class="mt-1">
                                    <a href="{{ $schedule->meeting_link }}" target="_blank" rel="noopener noreferrer" class="text-xs font-semibold text-blue-600 dark:text-[#93F514] underline break-all">
                                        {{ $schedule->meeting_link }}
                                    </a>
                                </div>
                            @elseif (! $schedule->is_online && $schedule->google_maps_url)
                                <div class="mt-1">
                                    <a href="{{ $schedule->google_maps_url }}" target="_blank" rel="noopener noreferrer" class="text-xs font-semibold text-blue-600 dark:text-[#93F514] underline">
                                        Buka Lokasi di Google Maps
                                    </a>
                                </div>
                            @endif
                        </dd>
                    </div>
                    @if (! empty(trim((string) $schedule->notes)))
                        <div>
                            <dt class="text-xs font-medium text-slate-500 dark:text-slate-400">Catatan Rekruter</dt>
                            <dd class="text-slate-700 dark:text-slate-200 mt-0.5">{{ $schedule->notes }}</dd>
                        </div>
                    @endif
                </dl>

                @if ($canConfirm || $isMissedClarification)
                    @if ($isMissedClarification)
                        <div class="p-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-xs text-rose-800 dark:text-rose-200 leading-relaxed">
                            <strong class="block font-bold mb-0.5">Jadwal Wawancara Telah Terlewat</strong>
                            Waktu wawancara di atas sudah terlewat. Anda tetap dapat mengirim klarifikasi atau mengajukan jadwal ulang melalui formulir di bawah ini, atau menghubungi WhatsApp HRD.
                        </div>
                    @endif
                    <form method="POST" action="{{ route('interview.confirm.submit', ['token' => $schedule->confirmation_token]) }}" class="space-y-4" x-data="{ decision: @js($selectedDecision) }">
                        @csrf
                        <input type="hidden" name="channel" value="{{ $channel }}">

                        <fieldset class="space-y-2.5">
                            <legend class="text-sm font-bold text-slate-900 dark:text-white mb-2">
                                {{ $isMissedClarification ? 'Kirim Klarifikasi Wawancara Terlewat' : 'Pilih Konfirmasi Kehadiran Anda' }}
                            </legend>

                            @if ($canConfirm)
                                <label class="flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer transition min-h-[44px]"
                                       :class="decision === 'confirmed' ? 'border-emerald-600 bg-emerald-50/70 dark:bg-emerald-950/30 dark:border-emerald-500' : 'border-slate-200 dark:border-[#1D2E54] hover:border-slate-300'">
                                    <input type="radio" name="decision" value="confirmed" x-model="decision" class="mt-1 text-emerald-600 focus:ring-emerald-500">
                                    <div>
                                        <span class="block text-sm font-bold text-slate-900 dark:text-white">Saya Konfirmasi Hadir</span>
                                        <span class="block text-xs text-slate-600 dark:text-slate-300 mt-0.5">Saya bersedia mengikuti wawancara sesuai jadwal di atas.</span>
                                    </div>
                                </label>
                            @endif

                            <label class="flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer transition min-h-[44px]"
                                   :class="decision === 'reschedule_requested' ? 'border-amber-600 bg-amber-50/70 dark:bg-amber-950/30 dark:border-amber-500' : 'border-slate-200 dark:border-[#1D2E54] hover:border-slate-300'">
                                <input type="radio" name="decision" value="reschedule_requested" x-model="decision" class="mt-1 text-amber-600 focus:ring-amber-500">
                                <div>
                                    <span class="block text-sm font-bold text-slate-900 dark:text-white">
                                        {{ $isMissedClarification ? 'Klarifikasi & Minta Jadwal Ulang (Reschedule)' : 'Minta Jadwal Ulang (Reschedule)' }}
                                    </span>
                                    <span class="block text-xs text-slate-600 dark:text-slate-300 mt-0.5">
                                        {{ $isMissedClarification ? 'Saya terlewat mengikuti wawancara dan memohon kesempatan jadwal ulang.' : 'Saya berminat hadir namun berhalangan pada waktu yang ditentukan.' }}
                                    </span>
                                </div>
                            </label>

                            <label class="flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer transition min-h-[44px]"
                                   :class="decision === 'declined' ? 'border-rose-600 bg-rose-50/70 dark:bg-rose-950/30 dark:border-rose-500' : 'border-slate-200 dark:border-[#1D2E54] hover:border-slate-300'">
                                <input type="radio" name="decision" value="declined" x-model="decision" class="mt-1 text-rose-600 focus:ring-rose-500">
                                <div>
                                    <span class="block text-sm font-bold text-slate-900 dark:text-white">
                                        {{ $isMissedClarification ? 'Klarifikasi Tidak Dapat Hadir' : 'Tidak Dapat Hadir' }}
                                    </span>
                                    <span class="block text-xs text-slate-600 dark:text-slate-300 mt-0.5">
                                        {{ $isMissedClarification ? 'Saya menyampaikan klarifikasi bahwa saya tidak dapat mengikuti sesi wawancara ini.' : 'Saya tidak dapat mengikuti sesi wawancara ini.' }}
                                    </span>
                                </div>
                            </label>
                        </fieldset>

                        <div x-show="decision !== 'confirmed'" x-cloak>
                            <label for="confirmation_notes" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                {{ $isMissedClarification ? 'Alasan Terlewat / Usulan Waktu Pengganti' : 'Alasan / Usulan Waktu Pengganti' }} <span class="text-rose-600">*</span>
                            </label>
                            <textarea id="confirmation_notes" name="confirmation_notes" rows="3"
                                      :required="decision !== 'confirmed'"
                                      placeholder="Tuliskan alasan singkat dan/atau waktu luang Anda jika mengajukan jadwal ulang..."
                                      class="w-full rounded-xl border border-slate-300 dark:border-[#1D2E54] bg-white dark:bg-[#14203A] px-3.5 py-2.5 text-sm text-slate-900 dark:text-white focus:ring-2 focus:ring-emerald-600 focus:outline-none">{{ old('confirmation_notes', $schedule->confirmation_notes) }}</textarea>
                        </div>

                        <button type="submit"
                                class="w-full min-h-[44px] px-5 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm transition focus:outline-none focus:ring-2 focus:ring-emerald-600 focus:ring-offset-2 cursor-pointer">
                            {{ $isMissedClarification ? 'Kirim Klarifikasi Wawancara' : ($currentStatus === 'pending' ? 'Kirim Konfirmasi Kehadiran' : 'Perbarui Konfirmasi Kehadiran') }}
                        </button>
                    </form>
                @else
                    <div class="p-4 rounded-xl bg-slate-100 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 text-sm text-slate-700 dark:text-slate-300">
                        Jadwal wawancara ini berstatus <strong>{{ $schedule->status }}</strong> atau sudah melewati waktu pelaksanaan, sehingga konfirmasi tidak dapat diubah lagi.
                    </div>
                @endif

                <div class="pt-3 border-t border-slate-100 dark:border-[#1D2E54] flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                    <div class="flex flex-wrap items-center gap-3">
                        <a href="{{ $directWaHrdUrl ?? $waHrdReplyUrl }}"
                           data-track-url="{{ $waHrdReplyUrl }}"
                           onclick="if (this.dataset.trackUrl) { fetch(this.dataset.trackUrl, { keepalive: true }).catch(function () {}); }"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="font-bold text-emerald-700 dark:text-emerald-300 hover:underline">
                            Chat WhatsApp HRD (+{{ $hrdWaNumber }})
                        </a>
                        <span class="text-slate-300 dark:text-slate-700">|</span>
                        <a href="{{ route('profile', ['tab' => 'riwayat']) }}" class="font-semibold text-blue-600 dark:text-[#93F514] hover:underline">
                            Buka Riwayat Lamaran Saya
                        </a>
                    </div>
                    <span class="text-slate-500 dark:text-slate-400">Saluran: {{ ucfirst($channel) }}</span>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
