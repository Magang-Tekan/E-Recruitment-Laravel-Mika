<div class="space-y-6" x-data="{
    showResponseClientModal: false,
    isSubmittingResponse: false,
    responseClient: { id: null, jobTitle: '', decision: 'reschedule_requested', notes: '', isMissed: false },
    confirmingIds: {},
    confirmedIds: {},
    openResponseClientModal(id, jobTitle, decision = 'reschedule_requested', isMissed = false) {
        this.responseClient = {
            id: id,
            jobTitle: jobTitle || '',
            decision: decision || 'reschedule_requested',
            notes: '',
            isMissed: Boolean(isMissed)
        };
        this.isSubmittingResponse = false;
        this.showResponseClientModal = true;
    },
    async submitResponseClientModal() {
        if (this.isSubmittingResponse || !this.responseClient.id) return;
        this.isSubmittingResponse = true;
        try {
            const ok = await $wire.submitInterviewResponseDirect(
                this.responseClient.id,
                this.responseClient.decision,
                this.responseClient.notes
            );
            if (ok) {
                this.showResponseClientModal = false;
                this.responseClient.notes = '';
            }
        } finally {
            this.isSubmittingResponse = false;
        }
    },
    async confirmAttendanceFast(id) {
        if (this.confirmingIds[id] || this.confirmedIds[id]) return;
        this.confirmingIds[id] = true;
        try {
            await $wire.confirmInterviewAttendance(id);
            this.confirmedIds[id] = true;
        } finally {
            this.confirmingIds[id] = false;
        }
    }
}">
    <!-- Header Card -->
    <div
        class="relative overflow-hidden bg-white dark:bg-[#0D1527] rounded-2xl shadow-sm border border-slate-200/80 dark:border-[#1D2E54] border-l-4 border-l-emerald-600 dark:border-l-[#93F514] p-6 md:p-7 transition-colors">
        <div class="relative z-10 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div>
                <h2 class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-white tracking-tight">{{ __('Riwayat Lamaran Kerja') }}</h2>
                <p class="text-xs text-slate-500 dark:text-[#93A5C9] mt-1 font-medium">{{ __('* Pantau status progress seleksi, riwayat perubahan tahapan, dan jadwal wawancara dari lowongan yang telah Anda lamar.') }}</p>
            </div>
            <div>
                <a href="{{ url('/lowongan') }}"
                    class="inline-flex items-center gap-2 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white dark:bg-[#93F514] dark:hover:bg-[#82dc12] dark:text-black font-bold text-xs rounded-xl shadow-md shadow-emerald-600/20 dark:shadow-[#93F514]/20 transition active:scale-95 shrink-0">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <span>{{ __('Cari Lowongan Lain') }}</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Alert Notifikasi Flash Message -->
    @if (session('withdraw_success') || session('reopen_success') || session('interview_confirm_success'))
        <div wire:key="applicant-flash-{{ hrtime(true) }}"
            x-data="{ show: true }"
            x-init="setTimeout(() => show = false, 6000)"
            x-show="show"
            x-transition.opacity.duration.300ms
            class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-[#93F514] flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-xs">
            <div class="flex items-center gap-3">
                <svg class="w-5 h-5 text-emerald-600 dark:text-[#93F514] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
                <span class="text-xs font-semibold">{{ session('withdraw_success') ?? session('reopen_success') ?? session('interview_confirm_success') }}</span>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                @if (session('interview_wa_hrd_url'))
                    <a href="{{ session('interview_wa_hrd_direct_url') ?? session('interview_wa_hrd_url') }}"
                       data-track-url="{{ session('interview_wa_hrd_url') }}"
                       onclick="if (this.dataset.trackUrl) { fetch(this.dataset.trackUrl, { keepalive: true }).catch(function () {}); }"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition">
                        <span>{{ __('Kirim ke WhatsApp HRD') }} (+{{ $hrdWaNumber }})</span>
                    </a>
                @endif
                <button type="button" @click="show = false" class="text-emerald-500 hover:text-emerald-700 dark:hover:text-emerald-300 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    @endif

    @if (session('error'))
        <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900 text-rose-800 dark:text-rose-300 flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-3">
                <svg class="w-5 h-5 text-rose-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                <span class="text-xs font-semibold">{{ session('error') }}</span>
            </div>
            <button @click="$el.parentElement.remove()" class="text-rose-500 hover:text-rose-700">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    @endif

    <!-- Peringatan & Notifikasi Jadwal Wawancara Aktif -->
    @if ($upcomingInterviews && $upcomingInterviews->isNotEmpty())
        <div class="space-y-3">
            @foreach ($upcomingInterviews as $interview)
                @php
                    $job = $interview->jobApplication->job ?? null;
                    $company = $job->company ?? null;
                    $dateObj = \Carbon\Carbon::parse($interview->interview_date);
                    $isToday = $dateObj->isToday();
                    $isTomorrow = $dateObj->isTomorrow();
                    $diffText = $isToday ? __('Hari Ini') : ($isTomorrow ? __('Besok') : $dateObj->translatedFormat('d M Y'));
                    $isOnline = !empty($interview->meeting_link) || str_contains(strtolower($interview->location ?? ''), 'online');
                    $statusFormatted = match($interview->status) {
                        'Scheduled' => __('Terjadwal'),
                        'Rescheduled' => __('Jadwal Ulang'),
                        'Completed' => __('Selesai'),
                        'Cancelled' => __('Dibatalkan'),
                        default => $interview->status,
                    };
                @endphp
                <div wire:key="upcoming-interview-{{ $interview->id }}" class="rounded-2xl bg-white dark:bg-[#0D1527] text-slate-900 dark:text-white border border-slate-200/80 dark:border-[#1D2E54] border-l-4 border-l-emerald-600 dark:border-l-[#93F514] p-4 sm:p-5 md:p-6 shadow-md transition">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 sm:gap-5">
                        <div class="flex items-start gap-3 sm:gap-4 min-w-0 flex-1">
                            <!-- Calendar / Interview Icon -->
                            <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-emerald-50 dark:bg-[#14203A] border border-emerald-200/60 dark:border-[#1D2E54] text-emerald-600 dark:text-[#93F514] flex items-center justify-center shrink-0 shadow-xs mt-0.5">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                            </div>

                            <div class="space-y-2 min-w-0 flex-1">
                                <!-- Status Badges -->
                                <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] sm:text-xs font-semibold {{ $isToday ? 'bg-amber-500/20 text-amber-700 dark:text-amber-300 border border-amber-500/30' : 'bg-blue-50 dark:bg-[#14203A] text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-[#1D2E54]' }}">
                                        {{ __('Jadwal Wawancara') }} {{ $diffText }}
                                    </span>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] sm:text-xs font-medium bg-slate-100 dark:bg-[#14203A] text-slate-600 dark:text-[#93A5C9] border border-slate-200 dark:border-[#1D2E54]">
                                        {{ __('Status:') }} {{ $statusFormatted }}
                                    </span>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] sm:text-xs font-semibold {{ $isOnline ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-[#93F514] border border-emerald-200 dark:border-emerald-800' : 'bg-slate-100 dark:bg-[#14203A] text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-[#1D2E54]' }}">
                                        {{ $isOnline ? __('Online Video') : __('Tatap Muka') }}
                                    </span>
                                </div>

                                <!-- Job Title & Company -->
                                <div>
                                    <h3 class="text-sm sm:text-base md:text-lg font-bold text-slate-900 dark:text-white leading-tight break-words">
                                        {{ __('Wawancara:') }} {{ $job->title ?? __('Posisi Pekerjaan') }}
                                    </h3>
                                    <p class="text-xs text-slate-500 dark:text-[#93A5C9] mt-0.5 break-words">
                                        {{ $company->name ?? __('Perusahaan') }} • {{ __('Pewawancara:') }} <strong class="text-slate-800 dark:text-white">{{ $interview->user->name ?? __('Tim HR / Rekruter') }}</strong>
                                    </p>
                                </div>

                                <!-- Details (Waktu & Lokasi) -->
                                <div class="space-y-2 pt-1 text-xs">
                                    <!-- Waktu Wawancara -->
                                    <div class="flex items-center gap-2.5 p-2 sm:p-2.5 rounded-xl bg-slate-50 dark:bg-[#14203A] border border-slate-200/70 dark:border-[#1D2E54] text-slate-700 dark:text-slate-300 min-w-0">
                                        <svg class="w-4 h-4 text-blue-600 dark:text-[#93F514] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                        </svg>
                                        <div class="min-w-0 flex-1 leading-snug">
                                            <span class="font-semibold text-slate-800 dark:text-slate-200 break-words">
                                                {{ $dateObj->translatedFormat('l, d F Y • H:i') }} WIB
                                            </span>
                                        </div>
                                    </div>

                                    <!-- Lokasi Wawancara (Text Memanjang & Tombol Maps Full di Bawah) -->
                                    <div class="p-2.5 sm:p-3 rounded-xl bg-slate-50 dark:bg-[#14203A] border border-slate-200/70 dark:border-[#1D2E54] text-slate-700 dark:text-slate-300 space-y-2.5 min-w-0">
                                        <div class="flex items-start gap-2.5 min-w-0">
                                            @if ($isOnline)
                                                <svg class="w-4 h-4 text-emerald-600 dark:text-[#93F514] shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                                </svg>
                                                <div class="min-w-0 flex-1 leading-snug">
                                                    <span class="font-semibold text-slate-800 dark:text-slate-200 break-words">{{ __('Online Video Meeting') }}</span>
                                                </div>
                                            @else
                                                <svg class="w-4 h-4 text-blue-600 dark:text-[#93F514] shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                                </svg>
                                                <div class="min-w-0 flex-1 leading-snug">
                                                    <span class="font-semibold text-slate-800 dark:text-slate-200 break-words">{{ $interview->location }}</span>
                                                    @if ($company && ($company->address || $company->city))
                                                        <p class="text-[11px] text-slate-500 dark:text-[#93A5C9] mt-0.5 leading-tight">
                                                            {{ $company->formatted_address ?: ($company->address . ($company->city ? ', ' . $company->city : '')) }}
                                                        </p>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>

                                        @if (!$isOnline && $interview->google_maps_url)
                                            <div class="pt-1 border-t border-slate-200/60 dark:border-[#1D2E54]">
                                                <a href="{{ $interview->google_maps_url }}" 
                                                   target="_blank" 
                                                   rel="noopener noreferrer" 
                                                   class="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-lg bg-blue-100/70 hover:bg-blue-200 active:bg-blue-300 dark:bg-[#1D2E54] dark:hover:bg-[#253B6D] text-xs font-bold text-blue-700 dark:text-[#93F514] border border-blue-200/80 dark:border-blue-900/60 transition shadow-2xs active:scale-[0.99] text-center" 
                                                   title="{{ __('Buka di Google Maps') }}">
                                                    <svg class="w-4 h-4 shrink-0 text-blue-600 dark:text-[#93F514]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                                    </svg>
                                                    <span>{{ __('Buka di Google Maps') }}</span>
                                                    <svg class="w-3.5 h-3.5 shrink-0 opacity-70" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                                    </svg>
                                                </a>
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                @if ($interview->notes)
                                    <div class="flex items-start gap-2 p-2.5 rounded-xl bg-amber-50/70 dark:bg-amber-950/30 border border-amber-200/60 dark:border-amber-800/40 text-amber-800 dark:text-amber-200 text-xs">
                                        <svg class="w-4 h-4 text-amber-600 dark:text-amber-400 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        <div class="min-w-0 flex-1">
                                            <strong class="font-semibold">{{ __('Catatan Rekruter:') }}</strong>
                                            <span class="break-words">{{ $interview->notes }}</span>
                                        </div>
                                    </div>
                                @endif

                                @php
                                    $upConfStatus = $interview->confirmation_status ?? 'pending';
                                    $upConfClass = match ($upConfStatus) {
                                        'confirmed'            => 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200',
                                        'reschedule_requested' => 'bg-orange-50 dark:bg-orange-950/40 border-orange-200 dark:border-orange-800 text-orange-800 dark:text-orange-200',
                                        'declined'             => 'bg-rose-50 dark:bg-rose-950/40 border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200',
                                        default                => 'bg-blue-50 dark:bg-blue-950/40 border-blue-200 dark:border-blue-800 text-blue-800 dark:text-blue-200',
                                    };
                                @endphp
                                <div class="p-2.5 rounded-xl border text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-2 {{ $upConfClass }}">
                                    <div>
                                        <span class="font-bold">{{ __('Konfirmasi Kehadiran:') }} {{ $interview->confirmation_status_label }}</span>
                                        @if ($interview->confirmation_channel_label)
                                            <span class="opacity-80">({{ __('via') }} {{ $interview->confirmation_channel_label }})</span>
                                        @endif
                                        @if ($upConfStatus === 'pending')
                                            <span class="block text-[11px] opacity-90 mt-0.5">{{ __('Mohon konfirmasi kehadiran Anda sebelum sesi wawancara berlangsung.') }}</span>
                                        @elseif ($interview->confirmation_notes)
                                            <span class="block text-[11px] opacity-90 mt-0.5">{{ __('Catatan Anda:') }} "{{ $interview->confirmation_notes }}"</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Action Buttons (Full-Width Thumb-Friendly on Mobile, Stacked/Sleek on Desktop) -->
                        <div class="flex flex-col sm:flex-row md:flex-col items-stretch gap-2 shrink-0 w-full md:w-52 pt-3 md:pt-0 border-t border-slate-100 dark:border-[#1D2E54]/70 md:border-0">
                            @if ($interview->canConfirmAttendance())
                                @if ($upConfStatus !== 'confirmed')
                                    <button type="button"
                                        @click="confirmAttendanceFast({{ $interview->id }})"
                                        :disabled="confirmingIds[{{ $interview->id }}] || confirmedIds[{{ $interview->id }}]"
                                        class="w-full min-h-[40px] inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 disabled:opacity-70 text-white font-bold text-xs shadow-xs transition cursor-pointer">
                                        <span x-text="confirmingIds[{{ $interview->id }}] ? @js(__('Menyimpan...')) : (confirmedIds[{{ $interview->id }}] ? @js(__('Terkonfirmasi Hadir')) : @js(__('Konfirmasi Hadir')))">{{ __('Konfirmasi Hadir') }}</span>
                                    </button>
                                @endif
                                <button type="button"
                                    @click="openResponseClientModal({{ $interview->id }}, @js($job->title ?? ''), 'reschedule_requested')"
                                    class="w-full min-h-[40px] inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-amber-50 hover:bg-amber-100 dark:bg-amber-950/40 dark:hover:bg-amber-950/70 text-amber-800 dark:text-amber-200 font-semibold text-xs border border-amber-200 dark:border-amber-800 transition cursor-pointer">
                                    <span>{{ __('Berhalangan / Reschedule') }}</span>
                                </button>
                                @if (! empty($interviewHrdWaUrls[$interview->id]))
                                    <a href="{{ $interviewDirectWaUrls[$interview->id] ?? $interviewHrdWaUrls[$interview->id] }}"
                                       data-track-url="{{ $interviewHrdWaUrls[$interview->id] }}"
                                       onclick="if (this.dataset.trackUrl) { fetch(this.dataset.trackUrl, { keepalive: true }).catch(function () {}); }"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       class="w-full min-h-[40px] inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 dark:bg-emerald-950/40 dark:hover:bg-emerald-950/70 text-emerald-800 dark:text-emerald-200 font-semibold text-xs border border-emerald-200 dark:border-emerald-800 transition text-center">
                                        <span>{{ __('Konfirmasi via WA HRD') }}</span>
                                    </a>
                                @endif
                            @endif

                            @if ($isOnline && $interview->meeting_link)
                                <a href="{{ $interview->meeting_link }}" target="_blank" class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 active:bg-emerald-700 text-white dark:bg-[#93F514] dark:hover:bg-[#82dc12] dark:text-black font-bold text-xs shadow-xs transition text-center active:scale-[0.99]">
                                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                    </svg>
                                    <span>{{ __('Buka Link Meeting') }}</span>
                                </a>
                            @endif

                            <button type="button" wire:click="openDetail({{ $interview->job_applications_id }})" class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-[#14203A] dark:hover:bg-[#1A2A4C] text-slate-700 dark:text-slate-300 font-semibold text-xs border border-slate-200/80 dark:border-[#1D2E54] transition text-center shadow-2xs active:scale-[0.99]">
                                <svg class="w-3.5 h-3.5 text-slate-500 dark:text-[#93A5C9] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                <span>{{ __('Lihat Rincian') }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <!-- Peringatan Jadwal Wawancara Terlewat (Belum Diberi Klarifikasi) -->
    @if ($missedInterviews && $missedInterviews->isNotEmpty())
        <div class="space-y-3">
            @foreach ($missedInterviews as $missedInterview)
                @php
                    $missedJob = $missedInterview->jobApplication->job ?? null;
                    $missedCompany = $missedJob->company ?? null;
                    $missedDateObj = \Carbon\Carbon::parse($missedInterview->interview_date);
                    $missedIsOnline = !empty($missedInterview->meeting_link) || str_contains(strtolower($missedInterview->location ?? ''), 'online');
                @endphp
                <div wire:key="missed-interview-{{ $missedInterview->id }}" class="rounded-2xl bg-rose-50/60 dark:bg-[#0D1527] text-slate-900 dark:text-white border border-rose-200 dark:border-rose-900/60 border-l-4 border-l-rose-600 p-4 sm:p-5 md:p-6 shadow-md transition">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 sm:gap-5">
                        <div class="flex items-start gap-3 sm:gap-4 min-w-0 flex-1">
                            <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-rose-100 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0 shadow-xs mt-0.5">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>

                            <div class="space-y-2 min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] sm:text-xs font-bold bg-rose-600 text-white">
                                        {{ __('Jadwal Wawancara Terlewat') }}
                                    </span>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] sm:text-xs font-semibold {{ $missedIsOnline ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-[#93F514] border border-emerald-200 dark:border-emerald-800' : 'bg-white dark:bg-[#14203A] text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-[#1D2E54]' }}">
                                        {{ $missedIsOnline ? __('Online Video') : __('Tatap Muka') }}
                                    </span>
                                </div>

                                <div>
                                    <h3 class="text-sm sm:text-base md:text-lg font-bold text-slate-900 dark:text-white leading-tight break-words">
                                        {{ __('Wawancara:') }} {{ $missedJob->title ?? __('Posisi Pekerjaan') }}
                                    </h3>
                                    <p class="text-xs text-slate-600 dark:text-[#93A5C9] mt-0.5 break-words">
                                        {{ $missedCompany->name ?? __('Perusahaan') }} • {{ __('Pewawancara:') }} <strong class="text-slate-800 dark:text-white">{{ $missedInterview->user->name ?? __('Tim HR / Rekruter') }}</strong>
                                    </p>
                                </div>

                                <div class="p-2.5 rounded-xl bg-white/80 dark:bg-[#14203A] border border-rose-200/80 dark:border-rose-900/50 text-xs text-slate-700 dark:text-slate-300 space-y-1">
                                    <p class="font-semibold text-slate-900 dark:text-white">
                                        {{ __('Jadwal Semula:') }} {{ $missedDateObj->timezone('Asia/Jakarta')->translatedFormat('l, d F Y • H:i') }} WIB
                                    </p>
                                    <p class="text-[11px] text-rose-700 dark:text-rose-300 leading-relaxed">
                                        {{ __('Waktu pelaksanaan wawancara ini sudah terlewat. Jika Anda terlewat informasi jadwal atau berhalangan hadir, silakan kirim klarifikasi melalui sistem atau hubungi WhatsApp HRD.') }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-col sm:flex-row md:flex-col items-stretch gap-2 shrink-0 w-full md:w-56 pt-3 md:pt-0 border-t border-rose-200/70 dark:border-rose-900/50 md:border-0">
                            <button type="button"
                                @click="openResponseClientModal({{ $missedInterview->id }}, @js($missedJob->title ?? ''), 'reschedule_requested', true)"
                                class="w-full min-h-[40px] inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-500 text-white font-bold text-xs shadow-xs transition cursor-pointer text-center">
                                <span>{{ __('Kirim Klarifikasi / Reschedule') }}</span>
                            </button>
                            @if (! empty($interviewHrdWaUrls[$missedInterview->id]))
                                <a href="{{ $interviewDirectWaUrls[$missedInterview->id] ?? $interviewHrdWaUrls[$missedInterview->id] }}"
                                   data-track-url="{{ $interviewHrdWaUrls[$missedInterview->id] }}"
                                   onclick="if (this.dataset.trackUrl) { fetch(this.dataset.trackUrl, { keepalive: true }).catch(function () {}); }"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="w-full min-h-[40px] inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-semibold text-xs transition text-center">
                                    <span>{{ __('Klarifikasi via WA HRD') }} (+{{ $hrdWaNumber }})</span>
                                </a>
                            @endif
                            <button type="button" wire:click="openDetail({{ $missedInterview->job_applications_id }})" class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-white hover:bg-slate-100 dark:bg-[#14203A] dark:hover:bg-[#1A2A4C] text-slate-700 dark:text-slate-300 font-semibold text-xs border border-slate-200/80 dark:border-[#1D2E54] transition text-center">
                                <span>{{ __('Lihat Rincian') }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <!-- Quick Stats Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <!-- Total Lamaran -->
        <div wire:click="$set('statusFilter', 'all')"
            class="cursor-pointer p-4 rounded-2xl border transition-all duration-200 {{ $statusFilter === 'all' ? 'bg-blue-50/70 dark:bg-[#14203A] border-blue-300 dark:border-blue-700 shadow-sm ring-2 ring-blue-500/20' : 'bg-white dark:bg-[#0D1527] border-slate-200/80 dark:border-[#1D2E54] hover:border-slate-300 dark:hover:border-slate-600 shadow-xs' }}">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 dark:text-[#93A5C9] uppercase tracking-wider">{{ __('Total Lamaran') }}</span>
                <span class="p-2 rounded-xl bg-blue-50 dark:bg-[#14203A] text-blue-600 dark:text-blue-400 border border-transparent dark:border-[#1D2E54]">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </span>
            </div>
            <p class="text-2xl font-extrabold text-slate-900 dark:text-white mt-2">{{ $stats['total'] }}</p>
            <span class="text-[11px] text-slate-400 dark:text-[#93A5C9]">{{ __('Semua berkas terkirim') }}</span>
        </div>

        <!-- Dalam Proses -->
        <div wire:click="$set('statusFilter', 'process')"
            class="cursor-pointer p-4 rounded-2xl border transition-all duration-200 {{ $statusFilter === 'process' ? 'bg-amber-50/70 dark:bg-[#14203A] border-amber-300 dark:border-amber-700 shadow-sm ring-2 ring-amber-500/20' : 'bg-white dark:bg-[#0D1527] border-slate-200/80 dark:border-[#1D2E54] hover:border-amber-200 dark:hover:border-slate-600 shadow-xs' }}">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-amber-600 dark:text-amber-400 uppercase tracking-wider">{{ __('Dalam Proses') }}</span>
                <span class="p-2 rounded-xl bg-amber-50 dark:bg-[#14203A] text-amber-600 dark:text-amber-400 border border-transparent dark:border-[#1D2E54]">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </span>
            </div>
            <p class="text-2xl font-extrabold text-amber-600 dark:text-amber-400 mt-2">{{ $stats['process'] }}</p>
            <span class="text-[11px] text-slate-400 dark:text-[#93A5C9]">{{ __('Sedang ditinjau / seleksi') }}</span>
        </div>

        <!-- Diterima -->
        <div wire:click="$set('statusFilter', 'Accepted')"
            class="cursor-pointer p-4 rounded-2xl border transition-all duration-200 {{ $statusFilter === 'Accepted' ? 'bg-emerald-50/70 dark:bg-[#14203A] border-emerald-300 dark:border-emerald-700 shadow-sm ring-2 ring-emerald-500/20' : 'bg-white dark:bg-[#0D1527] border-slate-200/80 dark:border-[#1D2E54] hover:border-emerald-200 dark:hover:border-slate-600 shadow-xs' }}">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-emerald-600 dark:text-[#93F514] uppercase tracking-wider">{{ __('Diterima') }}</span>
                <span class="p-2 rounded-xl bg-emerald-50 dark:bg-[#14203A] text-emerald-600 dark:text-[#93F514] border border-transparent dark:border-[#1D2E54]">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </span>
            </div>
            <p class="text-2xl font-extrabold text-emerald-600 dark:text-[#93F514] mt-2">{{ $stats['accepted'] }}</p>
            <span class="text-[11px] text-slate-400 dark:text-[#93A5C9]">{{ __('Lolos tahap akhir') }}</span>
        </div>

        <!-- Tidak Lolos -->
        <div wire:click="$set('statusFilter', 'Rejected')"
            class="cursor-pointer p-4 rounded-2xl border transition-all duration-200 {{ $statusFilter === 'Rejected' ? 'bg-rose-50/70 dark:bg-[#14203A] border-rose-300 dark:border-rose-700 shadow-sm ring-2 ring-rose-500/20' : 'bg-white dark:bg-[#0D1527] border-slate-200/80 dark:border-[#1D2E54] hover:border-rose-200 dark:hover:border-slate-600 shadow-xs' }}">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-rose-600 dark:text-rose-400 uppercase tracking-wider">{{ __('Tidak Lolos') }}</span>
                <span class="p-2 rounded-xl bg-rose-50 dark:bg-[#14203A] text-rose-600 dark:text-rose-400 border border-transparent dark:border-[#1D2E54]">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </span>
            </div>
            <p class="text-2xl font-extrabold text-rose-600 dark:text-rose-400 mt-2">{{ $stats['rejected'] }}</p>
            <span class="text-[11px] text-slate-400 dark:text-[#93A5C9]">{{ __('Belum berhasil') }}</span>
        </div>
    </div>

    <!-- Filter Pills Status (Clean Horizontal Scrollbar) -->
    <div class="bg-white dark:bg-[#0D1527] p-3 rounded-2xl border border-slate-200/80 dark:border-[#1D2E54] shadow-xs">
        <div class="flex items-center gap-2 overflow-x-auto pb-1 custom-scrollbar scroll-smooth">
            <button type="button" wire:click="$set('statusFilter', 'all')"
                class="px-4 py-2 rounded-xl text-xs font-semibold whitespace-nowrap transition-all duration-150 shrink-0 {{ $statusFilter === 'all' ? 'bg-blue-600 text-white shadow-sm shadow-blue-500/20' : 'bg-slate-100 dark:bg-[#14203A] text-slate-600 dark:text-[#93A5C9] hover:bg-slate-200 dark:hover:bg-[#1A2A4C]' }}">
                {{ __('Semua Status') }}
            </button>
            <button type="button" wire:click="$set('statusFilter', 'Submitted')"
                class="px-4 py-2 rounded-xl text-xs font-semibold whitespace-nowrap transition-all duration-150 shrink-0 {{ $statusFilter === 'Submitted' ? 'bg-blue-600 text-white shadow-sm shadow-blue-500/20' : 'bg-slate-100 dark:bg-[#14203A] text-slate-600 dark:text-[#93A5C9] hover:bg-slate-200 dark:hover:bg-[#1A2A4C]' }}">
                {{ __('Diajukan') }}
            </button>
            <button type="button" wire:click="$set('statusFilter', 'Reviewed')"
                class="px-4 py-2 rounded-xl text-xs font-semibold whitespace-nowrap transition-all duration-150 shrink-0 {{ $statusFilter === 'Reviewed' ? 'bg-amber-600 text-white shadow-sm shadow-amber-500/20' : 'bg-slate-100 dark:bg-[#14203A] text-slate-600 dark:text-[#93A5C9] hover:bg-slate-200 dark:hover:bg-[#1A2A4C]' }}">
                {{ __('Lolos Berkas') }}
            </button>
            <button type="button" wire:click="$set('statusFilter', 'Shortlisted')"
                class="px-4 py-2 rounded-xl text-xs font-semibold whitespace-nowrap transition-all duration-150 shrink-0 {{ $statusFilter === 'Shortlisted' ? 'bg-purple-600 text-white shadow-sm shadow-purple-500/20' : 'bg-slate-100 dark:bg-[#14203A] text-slate-600 dark:text-[#93A5C9] hover:bg-slate-200 dark:hover:bg-[#1A2A4C]' }}">
                {{ __('Lolos Ujian') }}
            </button>
            <button type="button" wire:click="$set('statusFilter', 'Interview')"
                class="px-4 py-2 rounded-xl text-xs font-semibold whitespace-nowrap transition-all duration-150 shrink-0 {{ $statusFilter === 'Interview' ? 'bg-blue-600 text-white shadow-sm shadow-blue-500/20' : 'bg-slate-100 dark:bg-[#14203A] text-slate-600 dark:text-[#93A5C9] hover:bg-slate-200 dark:hover:bg-[#1A2A4C]' }}">
                {{ __('Wawancara') }}
            </button>
            <button type="button" wire:click="$set('statusFilter', 'Accepted')"
                class="px-4 py-2 rounded-xl text-xs font-semibold whitespace-nowrap transition-all duration-150 shrink-0 {{ $statusFilter === 'Accepted' ? 'bg-emerald-600 text-white shadow-sm shadow-emerald-500/20' : 'bg-slate-100 dark:bg-[#14203A] text-slate-600 dark:text-[#93A5C9] hover:bg-slate-200 dark:hover:bg-[#1A2A4C]' }}">
                {{ __('Diterima') }}
            </button>
            <button type="button" wire:click="$set('statusFilter', 'Rejected')"
                class="px-4 py-2 rounded-xl text-xs font-semibold whitespace-nowrap transition-all duration-150 shrink-0 {{ $statusFilter === 'Rejected' ? 'bg-rose-600 text-white shadow-sm shadow-rose-500/20' : 'bg-slate-100 dark:bg-[#14203A] text-slate-600 dark:text-[#93A5C9] hover:bg-slate-200 dark:hover:bg-[#1A2A4C]' }}">
                {{ __('Ditolak') }}
            </button>
        </div>
    </div>

    <!-- Application List -->
    <div class="space-y-4">
        @forelse ($applications as $app)
            @php
                $status = $app->status;
                $statusClass = match($status) {
                    'Accepted', 'accepted' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-[#93F514] border-emerald-200 dark:border-emerald-800/60',
                    'Rejected', 'rejected' => 'bg-rose-50 text-rose-700 dark:bg-rose-950/40 dark:text-rose-400 border-rose-200 dark:border-rose-900/60',
                    'Withdrawn', 'withdrawn', 'dibatalkan' => 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300 border-slate-300 dark:border-slate-700',
                    'Interview', 'interview' => 'bg-blue-50 text-blue-700 dark:bg-blue-950/40 dark:text-blue-300 border-blue-200 dark:border-blue-800/60',
                    'Shortlisted', 'shortlisted' => 'bg-purple-50 text-purple-700 dark:bg-purple-950/40 dark:text-purple-300 border-purple-200 dark:border-purple-800/60',
                    'Partial Approved', 'partial approved' => 'bg-sky-50 text-sky-700 dark:bg-sky-950/40 dark:text-sky-300 border-sky-200 dark:border-sky-800/60',
                    'Reviewed', 'reviewed' => 'bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-300 border-amber-200 dark:border-amber-800/60',
                    default => 'bg-slate-100 text-slate-700 dark:bg-[#14203A] dark:text-[#93A5C9] border-slate-200 dark:border-[#1D2E54]',
                };
                
                $statusLabel = match($status) {
                    'Accepted', 'accepted' => __('Diterima'),
                    'Rejected', 'rejected' => __('Ditolak'),
                    'Withdrawn', 'withdrawn', 'dibatalkan' => __('Dibatalkan'),
                    'Interview', 'interview' => __('Wawancara'),
                    'Shortlisted', 'shortlisted' => __('Lolos Ujian'),
                    'Partial Approved', 'partial approved' => __('Partial Approved'),
                    'Reviewed', 'reviewed' => __('Lolos Berkas'),
                    default => __('Diajukan'),
                };

                // Determine step stage index
                // 1: Submitted, 2: Lolos Berkas (Reviewed), 3: Tes Online (Reviewed = ikut tes),
                // 4: Shortlisted / Lolos Tes / Siap Wawancara, 5: Interview, 6: Keputusan Akhir
                $stepStage = 1;

                if (in_array(strtolower($status), ['reviewed'])) {
                    $stepStage = 2;
                } elseif (in_array(strtolower($status), ['shortlisted'])) {
                    $stepStage = 4; // Tes sudah selesai, kini menunggu wawancara
                } elseif (in_array(strtolower($status), ['interview'])) {
                    $stepStage = 4;
                } elseif (in_array(strtolower($status), ['accepted', 'rejected'])) {
                    $stepStage = 5;
                }
            @endphp

            <div class="bg-white dark:bg-[#0D1527] rounded-2xl border border-slate-200/80 dark:border-[#1D2E54] shadow-xs hover:border-slate-300 dark:hover:border-slate-600 transition-all duration-200 p-4 sm:p-5 md:p-6 space-y-4">
                <!-- Top Row: Company & Job Information -->
                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3 sm:gap-4">
                    <div class="flex items-start gap-3 sm:gap-3.5 min-w-0 flex-1">
                        <!-- Company Logo / Initials -->
                        @if ($app->job && $app->job->company && $app->job->company->logo)
                            <img src="{{ \Illuminate\Support\Str::startsWith($app->job->company->logo, ['http://', 'https://']) ? $app->job->company->logo : asset('storage/' . $app->job->company->logo) }}" alt="{{ $app->job->company->name }}"
                                class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl object-contain bg-white border border-slate-200 dark:border-slate-700 p-1 shrink-0 shadow-xs">
                        @else
                            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl bg-white border border-slate-200 dark:border-slate-700 flex items-center justify-center text-blue-600 dark:text-blue-600 font-bold text-sm sm:text-base shadow-xs shrink-0">
                                {{ strtoupper(substr($app->job->company->name ?? ($app->job->title ?? 'J'), 0, 2)) }}
                            </div>
                        @endif

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                                <h3 class="text-sm sm:text-base font-bold text-slate-900 dark:text-white leading-tight break-words">
                                    {{ $app->job->title ?? __('Lowongan Pekerjaan') }}
                                </h3>
                                @if ($app->job && $app->job->employment_type)
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 dark:bg-[#14203A] text-slate-600 dark:text-[#93A5C9] border border-slate-200/80 dark:border-[#1D2E54] shrink-0">
                                        {{ $app->job->employment_type }}
                                    </span>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-y-1 gap-x-2 text-xs text-slate-500 dark:text-[#93A5C9] mt-1">
                                <span class="font-semibold text-blue-600 dark:text-[#93F514] truncate max-w-[140px] sm:max-w-none">
                                    {{ $app->job->company->name ?? __('Perusahaan') }}
                                </span>
                                @if ($app->job && $app->job->department)
                                    <span>•</span>
                                    <span class="truncate max-w-[120px] sm:max-w-none">{{ $app->job->department->name }}</span>
                                @endif
                                @if ($app->job && $app->job->location)
                                    <span>•</span>
                                    <span class="inline-flex items-center gap-1 truncate max-w-[140px] sm:max-w-none">
                                        <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                        {{ $app->job->location }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Status Badge -->
                    <div class="flex sm:flex-col items-center sm:items-end justify-between sm:justify-start gap-1 shrink-0 pt-1 sm:pt-0 border-t border-slate-100 dark:border-[#1D2E54]/60 sm:border-0">
                        <span class="inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-1 rounded-full text-xs font-bold border {{ $statusClass }}">
                            @if (in_array(strtolower($status), ['accepted']))
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                </svg>
                            @elseif (in_array(strtolower($status), ['rejected']))
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            @endif
                            <span>{{ $statusLabel }}</span>
                        </span>
                        <span class="text-[10px] sm:text-[11px] text-slate-400 dark:text-[#93A5C9]">
                            {{ __('Dilamar:') }} {{ \Carbon\Carbon::parse($app->applied_at)->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB
                        </span>
                    </div>
                </div>

                <!-- Middle Row: Visual Timeline Progress Bar or Withdrawn Notice -->
                @if (in_array(strtolower($status), ['withdrawn', 'dibatalkan']))
                    <div class="bg-rose-50/70 dark:bg-rose-950/20 p-3.5 sm:p-4 rounded-2xl border border-rose-200/80 dark:border-rose-900/40 flex items-center gap-3">
                        <div class="w-8 h-8 rounded-full bg-rose-100 dark:bg-rose-900/40 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </div>
                        <div class="text-xs">
                            <p class="font-bold text-rose-800 dark:text-rose-300">{{ __('Lamaran ini telah dibatalkan.') }}</p>
                            <p class="text-slate-500 dark:text-[#93A5C9] mt-0.5">{{ __('Anda dapat melamar kembali lowongan ini jika kuota dan periode pendaftaran masih dibuka.') }}</p>
                        </div>
                    </div>
                @else
                <div class="bg-slate-50 dark:bg-[#14203A]/70 p-3 sm:p-4 rounded-2xl border border-slate-100 dark:border-[#1D2E54]">
                    @php
                        $progressWidths = [1 => '0%', 2 => '25%', 3 => '50%', 4 => '75%', 5 => '100%'];
                        $activeWidth = $progressWidths[$stepStage] ?? '0%';
                    @endphp
                    <div class="relative flex items-start justify-between">
                        <!-- Connecting Background Line (Runs exactly between step 1 and step 5 circle centers) -->
                        <div class="absolute left-[10%] right-[10%] top-4 -translate-y-1/2 h-1 bg-slate-200 dark:bg-[#1D2E54] rounded-full overflow-hidden">
                            <!-- Active Progress Line -->
                            <div class="h-full bg-gradient-to-r from-blue-600 via-emerald-500 to-[#93F514] rounded-full transition-all duration-500" style="width: {{ $activeWidth }};"></div>
                        </div>

                        <!-- Step 1: Terkirim -->
                        <div class="relative z-10 w-1/5 flex flex-col items-center">
                            <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold transition-all shadow-sm {{ $stepStage >= 1 ? 'bg-emerald-600 dark:bg-[#93F514] text-white dark:text-black ring-4 ring-emerald-100 dark:ring-[#93F514]/25' : 'bg-white dark:bg-[#0D1527] border-2 border-slate-300 dark:border-[#1D2E54] text-slate-400 dark:text-[#93A5C9]' }}">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                </svg>
                            </div>
                            <span class="text-[10px] sm:text-xs font-bold mt-2 text-center leading-tight break-words px-0.5 {{ $stepStage >= 1 ? 'text-emerald-600 dark:text-[#93F514]' : 'text-slate-400 dark:text-[#93A5C9]' }}">
                                {{ __('Terkirim') }}
                            </span>
                        </div>

                        <!-- Step 2: Seleksi Berkas -->
                        <div class="relative z-10 w-1/5 flex flex-col items-center">
                            <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold transition-all shadow-sm {{ $stepStage >= 2 ? 'bg-emerald-600 dark:bg-[#93F514] text-white dark:text-black ring-4 ring-emerald-100 dark:ring-[#93F514]/25' : 'bg-white dark:bg-[#0D1527] border-2 border-slate-300 dark:border-[#1D2E54] text-slate-400 dark:text-[#93A5C9]' }}">
                                @if ($stepStage > 2)
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                    </svg>
                                @else
                                    2
                                @endif
                            </div>
                            <span class="text-[10px] sm:text-xs font-bold mt-2 text-center leading-tight break-words px-0.5 {{ $stepStage >= 2 ? 'text-emerald-600 dark:text-[#93F514]' : 'text-slate-400 dark:text-[#93A5C9]' }}">
                                {{ __('Seleksi Berkas') }}
                            </span>
                        </div>

                        <!-- Step 3: Tes Online -->
                        <div class="relative z-10 w-1/5 flex flex-col items-center">
                            <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold transition-all shadow-sm {{ $stepStage >= 3 ? 'bg-emerald-600 dark:bg-[#93F514] text-white dark:text-black ring-4 ring-emerald-100 dark:ring-[#93F514]/25' : 'bg-white dark:bg-[#0D1527] border-2 border-slate-300 dark:border-[#1D2E54] text-slate-400 dark:text-[#93A5C9]' }}">
                                @if ($stepStage > 3)
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                    </svg>
                                @else
                                    3
                                @endif
                            </div>
                            <span class="text-[10px] sm:text-xs font-bold mt-2 text-center leading-tight break-words px-0.5 {{ $stepStage >= 3 ? 'text-emerald-600 dark:text-[#93F514]' : 'text-slate-400 dark:text-[#93A5C9]' }}">
                                {{ __('Tes Online') }}
                            </span>
                        </div>

                        <!-- Step 4: Wawancara -->
                        <div class="relative z-10 w-1/5 flex flex-col items-center">
                            <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold transition-all shadow-sm {{ $stepStage >= 4 ? 'bg-emerald-600 dark:bg-[#93F514] text-white dark:text-black ring-4 ring-emerald-100 dark:ring-[#93F514]/25' . ($stepStage === 4 ? ' animate-pulse' : '') : 'bg-white dark:bg-[#0D1527] border-2 border-slate-300 dark:border-[#1D2E54] text-slate-400 dark:text-[#93A5C9]' }}">
                                @if ($stepStage > 4)
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                    </svg>
                                @else
                                    4
                                @endif
                            </div>
                            <span class="text-[10px] sm:text-xs font-bold mt-2 text-center leading-tight break-words px-0.5 {{ $stepStage >= 4 ? 'text-emerald-600 dark:text-[#93F514]' : 'text-slate-400 dark:text-[#93A5C9]' }}">
                                {{ __('Wawancara') }}
                            </span>
                        </div>

                        <!-- Step 5: Hasil Akhir -->
                        <div class="relative z-10 w-1/5 flex flex-col items-center">
                            <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold transition-all shadow-sm {{ $stepStage >= 5 ? (strtolower($status) === 'accepted' ? 'bg-emerald-600 dark:bg-[#93F514] text-white dark:text-black ring-4 ring-emerald-100 dark:ring-[#93F514]/25' : 'bg-rose-600 text-white ring-4 ring-rose-100 dark:ring-rose-950/60') : 'bg-white dark:bg-[#0D1527] border-2 border-slate-300 dark:border-[#1D2E54] text-slate-400 dark:text-[#93A5C9]' }}">
                                @if ($stepStage >= 5)
                                    @if (strtolower($status) === 'accepted')
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                        </svg>
                                    @else
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                    @endif
                                @else
                                    5
                                @endif
                            </div>
                            <span class="text-[10px] sm:text-xs font-bold mt-2 text-center leading-tight break-words px-0.5 {{ $stepStage >= 5 ? (strtolower($status) === 'accepted' ? 'text-emerald-600 dark:text-[#93F514]' : 'text-rose-600 dark:text-rose-400') : 'text-slate-400 dark:text-[#93A5C9]' }}">
                                {{ strtolower($status) === 'accepted' ? __('Diterima') : (strtolower($status) === 'rejected' ? __('Ditolak') : __('Hasil Akhir')) }}
                            </span>
                        </div>
                    </div>
                </div>
                @endif

                <!-- Active Interview Alert Box (jika ada jadwal wawancara untuk lowongan ini) -->
                @php
                    $appActiveInterview = $app->interviewSchedules ? $app->interviewSchedules->whereIn('status', ['Scheduled', 'Rescheduled'])->last() : null;
                @endphp
                @if ($appActiveInterview)
                    @php
                        $intDate = \Carbon\Carbon::parse($appActiveInterview->interview_date);
                        $isTodayApp = $intDate->isToday();
                        $isTomorrowApp = $intDate->isTomorrow();
                        $diffAppText = $isTodayApp ? __('Hari Ini') : ($isTomorrowApp ? __('Besok') : null);
                        $isOnlineInt = !empty($appActiveInterview->meeting_link) || str_contains(strtolower($appActiveInterview->location ?? ''), 'online');
                        $isMissedApp = $appActiveInterview->canSubmitMissedClarification();
                        $appStatusText = match($appActiveInterview->status) {
                            'Scheduled' => __('Terjadwal'),
                            'Rescheduled' => __('Jadwal Ulang'),
                            default => $appActiveInterview->status,
                        };
                    @endphp
                    <div class="rounded-2xl p-3.5 sm:p-4 {{ $isMissedApp ? 'bg-gradient-to-br from-rose-50/80 via-amber-50/40 to-white dark:from-[#1E1320] dark:via-[#14192B] dark:to-[#0D1527] border border-rose-200/90 dark:border-rose-900/50 border-l-4 border-l-rose-600' : 'bg-gradient-to-br from-emerald-50/80 via-slate-50/60 to-white dark:from-[#14203A] dark:via-[#111B32] dark:to-[#0D1527] border border-emerald-200/80 dark:border-[#1D2E54] border-l-4 border-l-emerald-600 dark:border-l-[#93F514]' }} shadow-xs space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="flex items-start gap-3 min-w-0 flex-1">
                                <div class="w-9 h-9 rounded-xl {{ $isMissedApp ? 'bg-rose-600 text-white' : 'bg-emerald-600 dark:bg-[#93F514] text-white dark:text-black' }} flex items-center justify-center shrink-0 shadow-xs mt-0.5">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        @if ($isMissedApp)
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        @else
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                        @endif
                                    </svg>
                                </div>
                                <div class="space-y-1 min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="text-xs font-bold text-slate-900 dark:text-white">
                                            {{ __('Jadwal Wawancara') }}
                                        </span>
                                        @if ($isMissedApp)
                                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-rose-600 text-white">
                                                {{ __('Jadwal Terlewat') }}
                                            </span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-blue-100/80 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800">
                                                {{ $appStatusText }}
                                            </span>
                                        @endif
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold {{ $isOnlineInt ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-[#93F514] border border-emerald-200 dark:border-emerald-800' : 'bg-slate-100 dark:bg-[#1D2E54] text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700' }}">
                                            {{ $isOnlineInt ? __('Online Video') : __('Tatap Muka') }}
                                        </span>
                                        @if (!$isMissedApp && $diffAppText)
                                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-500/20 text-amber-700 dark:text-amber-300 border border-amber-500/30 animate-pulse">
                                                {{ $diffAppText }}
                                            </span>
                                        @endif
                                    </div>
                                    <p class="text-xs font-semibold text-slate-800 dark:text-slate-200 flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 text-blue-600 dark:text-[#93F514] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        <span>{{ $intDate->translatedFormat('l, d F Y • H:i') }} WIB</span>
                                    </p>
                                    <div class="flex flex-wrap items-center gap-y-1 gap-x-3 text-[11px] text-slate-500 dark:text-[#93A5C9] pt-0.5">
                                        <span class="inline-flex items-center gap-1 min-w-0">
                                            @if ($isOnlineInt)
                                                <svg class="w-3.5 h-3.5 text-emerald-600 dark:text-[#93F514] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                                </svg>
                                                <span class="truncate">{{ __('Tautan video meeting telah tersedia') }}</span>
                                            @else
                                                <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                                </svg>
                                                <span class="break-words font-medium text-slate-700 dark:text-slate-200">{{ $appActiveInterview->location }}</span>
                                            @endif
                                        </span>
                                        @if ($appActiveInterview->user)
                                            <span class="inline-flex items-center gap-1 shrink-0">
                                                <span>•</span>
                                                <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                                </svg>
                                                <span>{{ $appActiveInterview->user->name }}</span>
                                            </span>
                                        @endif
                                    </div>
                                    @if ($appActiveInterview->notes)
                                        <p class="text-[11px] text-amber-700 dark:text-amber-300 italic pt-1 border-t border-blue-100/60 dark:border-[#1D2E54]/60 break-words">
                                            <strong>{{ __('Catatan:') }}</strong> {{ $appActiveInterview->notes }}
                                        </p>
                                    @endif

                                    @php
                                        $cardConfStatus = $appActiveInterview->confirmation_status ?? 'pending';
                                        $hasSubmittedMissedClarification = $isMissedApp && in_array($cardConfStatus, ['reschedule_requested', 'declined'], true);
                                    @endphp
                                    @if ($isMissedApp)
                                        <p class="text-[11px] {{ $hasSubmittedMissedClarification ? 'text-amber-800 dark:text-amber-200' : 'text-rose-700 dark:text-rose-300 font-medium' }} pt-0.5">
                                            @if ($hasSubmittedMissedClarification)
                                                {{ __('Klarifikasi jadwal terlewat telah dikirim (:status).', ['status' => $appActiveInterview->confirmation_status_label]) }}
                                                @if ($appActiveInterview->confirmation_notes)
                                                    <span class="italic">"{{ $appActiveInterview->confirmation_notes }}"</span>
                                                @endif
                                            @else
                                                {{ __('Jadwal wawancara telah terlewat. Silakan kirim klarifikasi melalui sistem atau hubungi WA HRD.') }}
                                            @endif
                                        </p>
                                    @endif
                                    <div class="flex flex-wrap items-center gap-2 pt-1.5">
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold border {{ $cardConfStatus === 'confirmed' ? 'bg-emerald-100 text-emerald-800 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800' : ($cardConfStatus === 'pending' ? 'bg-amber-100 text-amber-800 border-amber-200 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-800' : 'bg-rose-100 text-rose-800 border-rose-200 dark:bg-rose-950/60 dark:text-rose-300 dark:border-rose-800') }}">
                                            {{ __('Konfirmasi:') }} {{ $appActiveInterview->confirmation_status_label }}
                                        </span>
                                        @if ($appActiveInterview->canConfirmAttendance() && $cardConfStatus !== 'confirmed')
                                            <button type="button"
                                                @click="confirmAttendanceFast({{ $appActiveInterview->id }})"
                                                :disabled="confirmingIds[{{ $appActiveInterview->id }}] || confirmedIds[{{ $appActiveInterview->id }}]"
                                                class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-500 disabled:opacity-70 text-white text-[11px] font-bold transition cursor-pointer">
                                                <span x-text="confirmingIds[{{ $appActiveInterview->id }}] ? @js(__('Menyimpan...')) : (confirmedIds[{{ $appActiveInterview->id }}] ? @js(__('Terkonfirmasi Hadir')) : @js(__('Konfirmasi Hadir')))">{{ __('Konfirmasi Hadir') }}</span>
                                            </button>
                                        @endif
                                        @if ($appActiveInterview->canConfirmAttendance())
                                            <button type="button"
                                                @click="openResponseClientModal({{ $appActiveInterview->id }}, @js($app->job->title ?? ''), 'reschedule_requested', false)"
                                                class="px-2.5 py-1 rounded-lg bg-white dark:bg-[#14203A] border border-slate-200 dark:border-[#1D2E54] text-slate-700 dark:text-slate-200 hover:bg-slate-100 text-[11px] font-semibold transition cursor-pointer">
                                                {{ __('Berhalangan / Reschedule') }}
                                            </button>
                                        @elseif ($isMissedApp && !$hasSubmittedMissedClarification)
                                            <button type="button"
                                                @click="openResponseClientModal({{ $appActiveInterview->id }}, @js($app->job->title ?? ''), 'reschedule_requested', true)"
                                                class="px-2.5 py-1 rounded-lg bg-amber-600 hover:bg-amber-500 text-white text-[11px] font-bold transition cursor-pointer">
                                                {{ __('Kirim Klarifikasi / Reschedule') }}
                                            </button>
                                        @endif
                                        @if (($appActiveInterview->canConfirmAttendance() || $isMissedApp) && ! empty($interviewHrdWaUrls[$appActiveInterview->id]))
                                            <a href="{{ $interviewDirectWaUrls[$appActiveInterview->id] ?? $interviewHrdWaUrls[$appActiveInterview->id] }}"
                                               data-track-url="{{ $interviewHrdWaUrls[$appActiveInterview->id] }}"
                                               onclick="if (this.dataset.trackUrl) { fetch(this.dataset.trackUrl, { keepalive: true }).catch(function () {}); }"
                                               target="_blank"
                                               rel="noopener noreferrer"
                                               class="px-2.5 py-1 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 hover:bg-emerald-100 text-[11px] font-semibold transition">
                                                {{ $isMissedApp ? __('Klarifikasi via WA HRD') : __('WA HRD') }}
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            @if (!$isMissedApp && $isOnlineInt && $appActiveInterview->meeting_link)
                                <div class="pt-1 sm:pt-0 shrink-0 w-full sm:w-auto">
                                    <a href="{{ $appActiveInterview->meeting_link }}" target="_blank" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white dark:bg-[#93F514] dark:hover:bg-[#82dc12] dark:text-black text-xs font-bold rounded-xl shadow-xs transition active:scale-[0.99] text-center">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                        </svg>
                                        <span>{{ __('Buka Link Meeting') }}</span>
                                    </a>
                                </div>
                            @elseif (!$isOnlineInt && $appActiveInterview->google_maps_url)
                                <div class="pt-1 sm:pt-0 shrink-0 w-full sm:w-auto">
                                    <a href="{{ $appActiveInterview->google_maps_url }}" target="_blank" rel="noopener noreferrer" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-blue-600 hover:bg-blue-500 text-white dark:bg-[#1D2E54] dark:hover:bg-[#253B6D] dark:text-[#93F514] text-xs font-bold rounded-xl shadow-xs transition active:scale-[0.99] text-center border border-blue-500 dark:border-blue-900">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                        <span>{{ __('Buka di Google Maps') }}</span>
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif

                @php
                    $appTestProgress = $testProgressMap[$app->id] ?? null;
                    $activeTests     = $app->activeJobTests();
                    $singleTest      = $activeTests->first();
                    $latestSingleAttempt = $singleTest
                        ? ($app->testAttempts ? $app->testAttempts->where('test_id', $singleTest->id)->sortByDesc('id')->first() : null)
                        : null;
                    $canTakeTest = in_array(strtolower($status), ['reviewed', 'shortlisted', 'interview', 'accepted']);
                    $isTestExpired = $app->isTestExpired();
                    $testDeadlineWib = $app->test_deadline_at ? $app->test_deadline_at->copy()->timezone('Asia/Jakarta') : null;
                    $hasAnyTest = $activeTests->isNotEmpty();
                    $allTestsCompleted = $app->hasCompletedAllTests();
                @endphp

                <!-- Dedicated Online Test & Deadline Panel -->
                @if ($hasAnyTest && !in_array(strtolower($status), ['rejected', 'withdrawn', 'dibatalkan']))
                    @php
                        $testPanelBorder = $allTestsCompleted
                            ? 'border-emerald-200/80 dark:border-emerald-800/50 border-l-4 border-l-emerald-600 dark:border-l-[#93F514] bg-emerald-50/30 dark:bg-emerald-950/15'
                            : ($canTakeTest && $isTestExpired
                                ? 'border-rose-200/80 dark:border-rose-900/50 border-l-4 border-l-rose-500 bg-rose-50/40 dark:bg-rose-950/15'
                                : ($canTakeTest
                                    ? 'border-emerald-200/80 dark:border-[#1D2E54] border-l-4 border-l-emerald-600 dark:border-l-[#93F514] bg-slate-50/70 dark:bg-[#14203A]/55'
                                    : 'border-slate-200/80 dark:border-[#1D2E54] bg-slate-50/70 dark:bg-[#14203A]/45'));
                    @endphp
                    <div class="rounded-2xl p-3.5 sm:p-4 border {{ $testPanelBorder }} space-y-3">
                        <!-- Panel Header: Title & Deadline Pill -->
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="w-8 h-8 rounded-xl flex items-center justify-center shrink-0 {{ $canTakeTest && !$isTestExpired ? 'bg-emerald-600 dark:bg-[#93F514] text-white dark:text-black' : ($canTakeTest && $isTestExpired ? 'bg-rose-100 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400' : 'bg-amber-100 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400') }}">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                                    </svg>
                                </div>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="text-xs font-bold text-slate-900 dark:text-white">
                                            {{ __('Tes Online Seleksi') }}
                                        </span>
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-white dark:bg-[#0D1527] text-slate-600 dark:text-[#93A5C9] border border-slate-200/80 dark:border-[#1D2E54] whitespace-nowrap">
                                            {{ $activeTests->count() }} {{ __('Tahap') }}
                                        </span>
                                    </div>
                                    <p class="text-[11px] text-slate-500 dark:text-[#93A5C9] mt-0.5">
                                        @if (!$canTakeTest)
                                            {{ __('Ujian akan terbuka setelah berkas lolos verifikasi & ACC Admin.') }}
                                        @elseif ($allTestsCompleted)
                                            {{ __('Seluruh rangkaian tes online telah Anda selesaikan.') }}
                                        @elseif ($appTestProgress && count($appTestProgress) > 1)
                                            {{ __('Kerjakan tes secara berurutan sebelum batas waktu berakhir.') }}
                                        @else
                                            {{ $singleTest?->title ?? __('Ujian Seleksi Online') }}
                                        @endif
                                    </p>
                                </div>
                            </div>

                            @if ($canTakeTest && !$allTestsCompleted && $testDeadlineWib)
                                <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-[11px] font-semibold border whitespace-nowrap self-start sm:self-center shrink-0 {{ $isTestExpired ? 'bg-rose-50 dark:bg-rose-950/40 border-rose-200 dark:border-rose-800/60 text-rose-700 dark:text-rose-300' : 'bg-amber-50 dark:bg-amber-950/40 border-amber-200 dark:border-amber-800/60 text-amber-800 dark:text-amber-300' }}">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span>{{ $isTestExpired ? __('Batas tes berakhir:') : __('Batas tes:') }} {{ $testDeadlineWib->translatedFormat('d M Y, H:i') }} WIB</span>
                                </div>
                            @endif
                        </div>

                        <!-- Panel Body: Multi-Test Stepper or Single Test Action -->
                        @if ($appTestProgress && count($appTestProgress) > 1)
                            <div class="flex flex-wrap items-center gap-2 pt-1">
                                @foreach ($appTestProgress as $idx => $step)
                                    @php
                                        $testLabel = $step['test']->title;
                                    @endphp

                                    @if ($idx > 0)
                                        <svg class="w-3.5 h-3.5 text-slate-300 dark:text-slate-600 shrink-0 hidden sm:block" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7" />
                                        </svg>
                                    @endif

                                    @if ($step['status'] === 'completed')
                                        <a href="{{ route('applicant.test', ['applicationId' => $app->id, 'testId' => $step['test']->id]) }}"
                                            title="{{ $testLabel }} — {{ __('Selesai') }}"
                                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-emerald-700 dark:text-[#93F514] text-xs font-semibold whitespace-nowrap transition hover:bg-emerald-100 dark:hover:bg-emerald-900/50">
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                            </svg>
                                            <span>{{ $idx + 1 }}. {{ $testLabel }}</span>
                                        </a>
                                    @elseif ($step['status'] === 'in_progress')
                                        <a href="{{ route('applicant.test', ['applicationId' => $app->id, 'testId' => $step['test']->id]) }}"
                                            title="{{ $testLabel }} — {{ __('Sedang dikerjakan') }}"
                                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 border border-blue-700 text-white text-xs font-bold whitespace-nowrap transition shadow-xs animate-pulse">
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                            <span>{{ $idx + 1 }}. {{ $testLabel }} ({{ __('Lanjutkan') }})</span>
                                        </a>
                                    @elseif ($step['status'] === 'unlocked' && $canTakeTest && $isTestExpired)
                                        <div title="{{ $testLabel }} — {{ __('Batas waktu pengerjaan tes telah berakhir') }}"
                                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 text-rose-600 dark:text-rose-300 text-xs font-semibold whitespace-nowrap cursor-not-allowed">
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                            <span>{{ $idx + 1 }}. {{ $testLabel }} ({{ __('Habis') }})</span>
                                        </div>
                                    @elseif ($step['status'] === 'unlocked' && $canTakeTest)
                                        <a href="{{ route('applicant.test', ['applicationId' => $app->id, 'testId' => $step['test']->id]) }}"
                                            title="{{ $testLabel }} — {{ __('Kerjakan sekarang') }}"
                                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 dark:bg-[#93F514] dark:hover:bg-[#82dc12] text-white dark:text-black text-xs font-bold whitespace-nowrap transition shadow-xs active:scale-[0.99]">
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                            <span>{{ $idx + 1 }}. {{ $testLabel }}</span>
                                        </a>
                                    @elseif ($step['status'] === 'unlocked' && !$canTakeTest)
                                        <div title="{{ $testLabel }} — {{ __('Menunggu seleksi berkas') }}"
                                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 text-amber-700 dark:text-amber-300 text-xs font-semibold whitespace-nowrap">
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                            <span>{{ $idx + 1 }}. {{ $testLabel }}</span>
                                        </div>
                                    @else
                                        <div title="{{ $testLabel }} — {{ __('Selesaikan tes sebelumnya terlebih dahulu') }}"
                                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white dark:bg-[#0D1527] border border-slate-200 dark:border-[#1D2E54] text-slate-400 dark:text-[#93A5C9] text-xs font-semibold whitespace-nowrap cursor-not-allowed opacity-75">
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                            </svg>
                                            <span>{{ $idx + 1 }}. {{ $testLabel }}</span>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        @elseif ($singleTest)
                            <div class="flex flex-wrap items-center gap-2 pt-1">
                                @if ($latestSingleAttempt && $latestSingleAttempt->status !== 'in_progress')
                                    @php $isTestDisc = str_contains(strtolower($singleTest->category?->name ?? ''), 'disc'); @endphp
                                    <a href="{{ route('applicant.test', ['applicationId' => $app->id, 'testId' => $singleTest->id]) }}"
                                        class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-emerald-700 dark:text-[#93F514] text-xs font-semibold rounded-xl whitespace-nowrap transition hover:bg-emerald-100">
                                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        <span>{{ $isTestDisc ? __('Lihat Status Tes') : __('Lihat Hasil Tes') }}</span>
                                    </a>
                                @elseif ($latestSingleAttempt && $latestSingleAttempt->status === 'in_progress')
                                    <a href="{{ route('applicant.test', ['applicationId' => $app->id, 'testId' => $singleTest->id]) }}"
                                        class="inline-flex items-center justify-center gap-1.5 px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white dark:bg-[#93F514] dark:hover:bg-[#82dc12] dark:text-black font-bold text-xs rounded-xl shadow-xs whitespace-nowrap transition">
                                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                        <span>{{ __('Lanjutkan Ujian') }}</span>
                                    </a>
                                @elseif ($canTakeTest && $isTestExpired)
                                    <div class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 text-rose-700 dark:text-rose-300 text-xs font-semibold rounded-xl whitespace-nowrap cursor-not-allowed"
                                        title="{{ __('Batas waktu pengerjaan tes online telah berakhir. Hubungi tim HR bila perlu perpanjangan.') }}">
                                        <svg class="w-3.5 h-3.5 text-rose-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                        </svg>
                                        <span>{{ __('Waktu Tes Berakhir') }}</span>
                                    </div>
                                @elseif ($canTakeTest)
                                    <a href="{{ route('applicant.test', ['applicationId' => $app->id, 'testId' => $singleTest->id]) }}"
                                        class="inline-flex items-center justify-center gap-1.5 px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white dark:bg-[#93F514] dark:hover:bg-[#82dc12] dark:text-black font-bold text-xs rounded-xl shadow-xs whitespace-nowrap transition">
                                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                        <span>{{ __('Mulai Ujian Online') }}</span>
                                    </a>
                                @else
                                    <div class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 text-amber-700 dark:text-amber-300 text-xs font-medium rounded-xl whitespace-nowrap" title="{{ __('Ujian online akan terbuka setelah berkas lamaran Anda selesai diverifikasi & disetujui tim HR.') }}">
                                        <svg class="w-3.5 h-3.5 text-amber-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                        </svg>
                                        <span>{{ __('Ujian: Menunggu Berkas') }}</span>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>
                @elseif ($app->isExpiredFailed())
                    @php
                        $reopenStatus = $app->test_reopen_status ?? 'none';
                        $failedWib = $app->test_deadline_at ? $app->test_deadline_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB' : null;
                    @endphp
                    <div class="rounded-2xl p-3.5 sm:p-4 border border-rose-200/90 dark:border-rose-900/60 border-l-4 border-l-rose-500 bg-rose-50/50 dark:bg-rose-950/20 space-y-2.5">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                            <div class="space-y-0.5 min-w-0">
                                <p class="text-xs font-bold text-rose-800 dark:text-rose-300">
                                    {{ __('Gugur Otomatis: Batas Waktu Tes Online Terlewat') }}
                                </p>
                                <p class="text-[11px] text-slate-600 dark:text-slate-300">
                                    @if ($failedWib)
                                        {{ __('Tenggat pengerjaan berakhir pada :deadline.', ['deadline' => $failedWib]) }}
                                    @else
                                        {{ __('Lamaran gugur karena belum menyelesaikan tes sebelum batas waktu berakhir.') }}
                                    @endif
                                </p>
                            </div>

                            @if ($app->canRequestTestReopen())
                                <button type="button" wire:click="openReopenModal({{ $app->id }})"
                                    class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-amber-600 hover:bg-amber-500 text-white text-xs font-bold shadow-xs transition active:scale-95 shrink-0 cursor-pointer">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                    </svg>
                                    <span>{{ __('Ajukan Ulang Tes') }}</span>
                                </button>
                            @elseif ($reopenStatus === 'pending')
                                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 text-amber-800 dark:text-amber-300 text-[11px] font-bold shrink-0">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span>{{ __('Menunggu Persetujuan HR/Admin') }}</span>
                                </span>
                            @elseif ($reopenStatus === 'rejected')
                                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-rose-100 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800/60 text-rose-700 dark:text-rose-300 text-[11px] font-bold shrink-0">
                                    {{ __('Pengajuan Ulang Ditolak') }}
                                </span>
                            @endif
                        </div>

                        @if ($reopenStatus === 'pending' && $app->test_reopen_reason)
                            <div class="text-[11px] text-amber-800 dark:text-amber-200 bg-amber-50/80 dark:bg-amber-950/30 border border-amber-200/70 dark:border-amber-900/40 rounded-xl px-3 py-2">
                                <strong>{{ __('Alasan Anda:') }}</strong> {{ $app->test_reopen_reason }}
                            </div>
                        @elseif ($reopenStatus === 'rejected' && $app->test_reopen_admin_note)
                            <div class="text-[11px] text-rose-700 dark:text-rose-300 bg-rose-100/70 dark:bg-rose-950/40 border border-rose-200/70 dark:border-rose-900/40 rounded-xl px-3 py-2">
                                <strong>{{ __('Catatan HR/Admin:') }}</strong> {{ $app->test_reopen_admin_note }}
                            </div>
                        @elseif ($reopenStatus === 'approved')
                            <p class="text-[11px] text-rose-600 dark:text-rose-400 font-medium">
                                {{ __('Kesempatan tes ulang yang telah disetujui juga telah melewati batas waktu (maksimal pengajuan 1 kali telah digunakan).') }}
                            </p>
                        @elseif ($reopenStatus === 'none' && !$app->canRequestTestReopen())
                            <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                {{ __('Opsi pengajuan tes ulang tidak tersedia (batas waktu pengajuan berakhir atau lowongan sudah ditutup).') }}
                            </p>
                        @endif
                    </div>
                @endif

                @if ($app->offeringLetter && in_array($app->offeringLetter->status, ['sent', 'accepted', 'rejected', 'expired']))
                    @php
                        $ol = $app->offeringLetter;
                        $isOlAccepted = $ol->status === 'accepted';
                        $isOlRejected = $ol->status === 'rejected';
                        $isOlExpired = $ol->isExpired() || $ol->status === 'expired';
                    @endphp
                    <div class="rounded-2xl p-3.5 sm:p-4 border {{ $isOlAccepted ? 'border-emerald-200/90 dark:border-emerald-800/60 border-l-4 border-l-emerald-500 dark:border-l-[#93F514] bg-emerald-50/40 dark:bg-emerald-950/20' : ($isOlRejected ? 'border-rose-200/90 dark:border-rose-900/60 border-l-4 border-l-rose-500 bg-rose-50/40 dark:bg-rose-950/20' : 'border-amber-200/90 dark:border-amber-800/60 border-l-4 border-l-amber-500 bg-amber-50/50 dark:bg-amber-950/20') }} flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-start gap-3 min-w-0">
                            <div class="w-9 h-9 rounded-xl shrink-0 flex items-center justify-center {{ $isOlAccepted ? 'bg-emerald-100 text-emerald-600 dark:bg-emerald-900/50 dark:text-[#93F514]' : ($isOlRejected ? 'bg-rose-100 text-rose-600 dark:bg-rose-900/50 dark:text-rose-400' : 'bg-amber-100 text-amber-600 dark:bg-amber-900/50 dark:text-amber-300') }}">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h4 class="text-xs sm:text-sm font-bold text-slate-900 dark:text-white">Offering Letter</h4>
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-mono font-semibold bg-white dark:bg-[#0D1527] text-slate-600 dark:text-[#93A5C9] border border-slate-200 dark:border-[#1D2E54]">
                                        {{ $ol->letter_number }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $isOlAccepted ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/50 dark:text-[#93F514]' : ($isOlRejected ? 'bg-rose-100 text-rose-700 dark:bg-rose-900/50 dark:text-rose-300' : 'bg-amber-100 text-amber-700 dark:bg-amber-900/50 dark:text-amber-300') }}">
                                        {{ $ol->status_label }}
                                    </span>
                                </div>
                                <p class="text-[11px] sm:text-xs text-slate-600 dark:text-[#93A5C9] mt-0.5">
                                    @if ($isOlAccepted)
                                        {{ __('Offering Letter telah Anda tandatangani pada :date.', ['date' => $ol->signed_at?->translatedFormat('d M Y, H:i')]) }}
                                    @elseif ($isOlRejected)
                                        {{ __('Anda telah menolak penawaran kerja ini.') }}
                                    @elseif ($isOlExpired)
                                        {{ __('Batas waktu konfirmasi Offering Letter telah berakhir.') }}
                                    @else
                                        {{ __('Silakan tinjau penawaran kerja dan bubuhkan tanda tangan digital sebelum :date.', ['date' => $ol->expired_at->translatedFormat('d M Y, H:i')]) }}
                                    @endif
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <a href="{{ route('applicant.offering_letter.show', $ol->id) }}"
                               class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 text-xs font-bold rounded-xl transition {{ $ol->status === 'sent' && !$isOlExpired ? 'bg-emerald-600 hover:bg-emerald-500 text-white dark:bg-[#93F514] dark:hover:bg-[#82dc12] dark:text-black shadow-xs' : 'bg-white dark:bg-[#0D1527] text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-[#1D2E54] hover:bg-slate-50 dark:hover:bg-[#14203A]' }}">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                </svg>
                                <span>{{ $ol->status === 'sent' && !$isOlExpired ? __('Lihat & Tanda Tangani') : __('Lihat Detail') }}</span>
                            </a>
                            @if ($isOlAccepted)
                                <a href="{{ route('offering_letter.download', ['id' => $ol->id, 'download' => 1]) }}" target="_blank"
                                   class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 text-xs font-bold rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white dark:bg-[#93F514] dark:hover:bg-[#82dc12] dark:text-black shadow-xs transition">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    <span>{{ __('Download PDF') }}</span>
                                </a>
                            @endif
                        </div>
                    </div>
                @endif

                <!-- Bottom Row: Notes & Detail Button -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-2 border-t border-slate-100 dark:border-[#1D2E54]">
                    <div class="min-w-0 flex-1">
                        @if ($app->notes)
                            <p class="text-xs text-slate-600 dark:text-slate-300 break-words line-clamp-2">
                                <strong class="text-slate-800 dark:text-white">{{ __('Catatan:') }}</strong> {{ $app->notes }}
                            </p>
                        @elseif ($appActiveInterview)
                            <p class="text-xs text-emerald-600 dark:text-[#93F514] font-medium flex items-center gap-1.5 truncate">
                                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>{{ __('Harap hadir tepat waktu sesuai jadwal wawancara di atas.') }}</span>
                            </p>
                        @elseif ($app->interviewSchedules && $app->interviewSchedules->isNotEmpty())
                            @php $latestInterview = $app->interviewSchedules->last(); @endphp
                            <p class="text-xs text-blue-600 dark:text-[#93F514] font-semibold flex items-center gap-1.5 truncate">
                                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                                <span>{{ __('Riwayat Wawancara:') }} {{ \Carbon\Carbon::parse($latestInterview->interview_date)->translatedFormat('d M Y, H:i') }} ({{ $latestInterview->status }})</span>
                            </p>
                        @elseif (in_array(strtolower($status), ['submitted', 'pending', 'applied']))
                            <p class="text-xs text-blue-600 dark:text-[#93A5C9] font-medium truncate" title="{{ __('Menunggu berkas dilihat & disetujui (ACC) Admin. Jika lolos administrasi, tes online akan terbuka di menu Riwayat ini.') }}">
                                {{ __('Menunggu peninjauan berkas & ACC Admin. Pantau progress & tes online di sini.') }}
                            </p>
                        @else
                            <p class="text-xs text-slate-400 dark:text-[#93A5C9] truncate">
                                {{ __('Belum ada catatan tambahan dari tim rekruter.') }}
                            </p>
                        @endif
                    </div>

                    <div class="flex items-center justify-end gap-2 shrink-0 w-full sm:w-auto">
                        <button wire:click="openDetail({{ $app->id }})"
                            class="flex-1 sm:flex-initial inline-flex items-center justify-center gap-1.5 px-4 py-2 border border-slate-200/80 dark:border-[#1D2E54] text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-[#14203A] text-xs font-semibold rounded-xl transition shadow-2xs whitespace-nowrap text-center active:scale-95">
                            <svg class="w-4 h-4 shrink-0 text-slate-500 dark:text-[#93A5C9]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            <span>{{ __('Lihat Detail') }}</span>
                        </button>

                        @if (in_array(strtolower($status), ['submitted', 'pending', 'applied']))
                            <button type="button" wire:click="openWithdrawModal({{ $app->id }})"
                                class="flex-1 sm:flex-initial inline-flex items-center justify-center gap-1.5 px-3.5 py-2 border border-rose-200 dark:border-rose-900/60 text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 text-xs font-semibold rounded-xl transition shadow-2xs whitespace-nowrap text-center active:scale-95"
                                title="{{ __('Batalkan lamaran ini jika terjadi kesalahan') }}">
                                <svg class="w-4 h-4 shrink-0 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                                <span>{{ __('Batalkan') }}</span>
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <!-- Empty State matching project design standard -->
            <div class="col-span-full bg-white dark:bg-[#0D1527] p-8 md:p-10 rounded-2xl border border-slate-200/80 dark:border-[#1D2E54] text-center flex flex-col items-center justify-center space-y-4">
                <svg class="w-10 h-10 text-slate-300 dark:text-[#1D2E54]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3.75 9.776c.112-.017.227-.026.344-.026h15.816c.117 0 .232.009.344.026m-16.5 0a2.25 2.25 0 0 0-1.883 2.542l.857 6A2.25 2.25 0 0 0 4.727 20.25h14.546a2.25 2.25 0 0 0 2.224-1.932l.857-6a2.25 2.25 0 0 0-1.883-2.542m-16.5 0V6A2.25 2.25 0 0 1 6 3.75h3.879a1.5 1.5 0 0 1 1.06.44l2.122 2.12a1.5 1.5 0 0 0 1.06.44H18A2.25 2.25 0 0 1 20.25 9v.776" />
                </svg>
                <p class="text-sm font-medium text-slate-500 dark:text-[#93A5C9]">
                    {{ !empty($search) || $statusFilter !== 'all' ? __('Tidak ada lamaran yang sesuai dengan filter pencarian.') : __('Belum ada data untuk ditampilkan') }}
                </p>
                <a href="{{ url('/lowongan') }}"
                    class="inline-flex items-center gap-2 px-5 py-2.5 border-2 border-emerald-600 dark:border-[#93F514] text-emerald-700 dark:text-[#93F514] hover:bg-emerald-50 dark:hover:bg-[#93F514]/10 text-sm font-bold rounded-2xl transition shadow-2xs">
                    <svg class="w-5 h-5 text-emerald-600 dark:text-[#93F514]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <span>{{ __('Jelajahi Lowongan Kerja') }}</span>
                </a>
            </div>
        @endforelse
    </div>

    <!-- Modal Detail Lamaran -->
    @if ($showDetailModal && $selectedApplication)
        <div class="fixed inset-0 z-50 overflow-y-auto" x-cloak>
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <!-- Backdrop -->
                <div class="fixed inset-0 transition-opacity bg-slate-950/75 backdrop-blur-sm" wire:click="closeDetail"></div>

                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <!-- Modal Content -->
                <div class="inline-block overflow-hidden text-left align-bottom transition-all transform bg-white dark:bg-[#0D1527] rounded-2xl shadow-2xl sm:my-8 sm:align-middle sm:max-w-2xl sm:w-full border border-slate-200 dark:border-[#1D2E54]">
                    <!-- Modal Header -->
                    <div class="px-4 py-4 sm:px-6 sm:py-5 border-b border-slate-200/80 dark:border-[#1D2E54] flex items-center justify-between bg-slate-50/50 dark:bg-[#14203A]/50">
                        <div class="flex items-center gap-3 min-w-0 flex-1 pr-2">
                            @if ($selectedApplication->job && $selectedApplication->job->company && $selectedApplication->job->company->logo)
                                <img src="{{ \Illuminate\Support\Str::startsWith($selectedApplication->job->company->logo, ['http://', 'https://']) ? $selectedApplication->job->company->logo : asset('storage/' . $selectedApplication->job->company->logo) }}" alt="{{ $selectedApplication->job->company->name }}"
                                    class="w-10 h-10 rounded-xl object-contain bg-white border border-slate-200 dark:border-slate-700 p-1 shrink-0 shadow-xs">
                            @else
                                <div class="w-10 h-10 rounded-xl bg-white border border-slate-200 dark:border-slate-700 text-blue-600 font-bold text-sm flex items-center justify-center shrink-0 shadow-xs">
                                    {{ strtoupper(substr($selectedApplication->job->company->name ?? 'J', 0, 2)) }}
                                </div>
                            @endif
                            <div class="min-w-0 flex-1">
                                <h3 class="text-sm sm:text-base font-bold text-slate-900 dark:text-white truncate">
                                    {{ $selectedApplication->job->title ?? __('Detail Lamaran') }}
                                </h3>
                                <p class="text-xs text-slate-500 dark:text-[#93A5C9] truncate">
                                    {{ $selectedApplication->job->company->name ?? '-' }} • {{ $selectedApplication->job->department->name ?? '-' }}
                                </p>
                            </div>
                        </div>
                        <button type="button" wire:click="closeDetail" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 p-1.5 rounded-lg shrink-0">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <!-- Modal Body -->
                    <div class="p-4 sm:p-6 space-y-5 sm:space-y-6 max-h-[75vh] overflow-y-auto">
                        <!-- Summary Info Grid -->
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                            <div class="p-3 bg-slate-50 dark:bg-[#14203A] rounded-xl border border-slate-100 dark:border-[#1D2E54]">
                                <span class="block text-[10px] font-bold text-slate-400 dark:text-[#93A5C9] uppercase">{{ __('Status Terkini') }}</span>
                                <span class="block text-xs font-bold text-blue-600 dark:text-[#93F514] mt-0.5">
                                    {{ $selectedApplication->status_label ?? $selectedApplication->status }}
                                </span>
                            </div>
                            <div class="p-3 bg-slate-50 dark:bg-[#14203A] rounded-xl border border-slate-100 dark:border-[#1D2E54]">
                                <span class="block text-[10px] font-bold text-slate-400 dark:text-[#93A5C9] uppercase">{{ __('Tanggal Melamar') }}</span>
                                <span class="block text-xs font-bold text-slate-800 dark:text-slate-200 mt-0.5">
                                    {{ \Carbon\Carbon::parse($selectedApplication->applied_at)->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB
                                </span>
                            </div>
                            <div class="p-3 bg-slate-50 dark:bg-[#14203A] rounded-xl border border-slate-100 dark:border-[#1D2E54] col-span-2 sm:col-span-1">
                                <span class="block text-[10px] font-bold text-slate-400 dark:text-[#93A5C9] uppercase">{{ __('Lokasi Penempatan') }}</span>
                                <span class="block text-xs font-bold text-slate-800 dark:text-slate-200 mt-0.5">
                                    {{ $selectedApplication->job->location ?? __('Tidak ditentukan') }}
                                </span>
                            </div>
                        </div>

                        <!-- Section: Riwayat Perubahan Status (Horizontal Timeline Tracker) -->
                        <div>
                            <h4 class="text-xs font-bold text-slate-900 dark:text-white uppercase tracking-wider mb-3 flex items-center gap-2">
                                <svg class="w-4 h-4 text-blue-600 dark:text-[#93F514]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>{{ __('Riwayat Perubahan Status Seleksi') }}</span>
                            </h4>

                            @if ($selectedApplication->statusHistories && $selectedApplication->statusHistories->isNotEmpty())
                                <div class="overflow-x-auto pb-3 pt-1 scrollbar-thin">
                                    <div class="flex items-start gap-4 min-w-max">
                                        @foreach ($selectedApplication->statusHistories->sortBy('changed_at') as $index => $hist)
                                            <div class="flex items-start gap-3">
                                                <div class="w-64 p-3.5 bg-slate-50 dark:bg-[#14203A] rounded-2xl border border-slate-100 dark:border-[#1D2E54] space-y-1.5 shadow-2xs relative">
                                                    <div class="flex items-center justify-between">
                                                        <span class="px-2 py-0.5 rounded-lg text-[10px] font-extrabold bg-blue-50 dark:bg-[#0D1527] text-blue-700 dark:text-[#93F514] border border-blue-200 dark:border-[#1D2E54]">
                                                            {{ $hist->status_label ?? $hist->status }}
                                                        </span>
                                                        <span class="text-[10px] text-slate-400 dark:text-[#93A5C9] font-mono">
                                                            {{ \Carbon\Carbon::parse($hist->changed_at)->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB
                                                        </span>
                                                    </div>
                                                    @if ($hist->notes)
                                                        <p class="text-xs text-slate-600 dark:text-slate-300 line-clamp-3 leading-snug">
                                                            {{ $hist->notes }}
                                                        </p>
                                                    @else
                                                        <p class="text-[11px] text-slate-400 dark:text-[#93A5C9] italic">
                                                            {{ __('Status diperbarui.') }}
                                                        </p>
                                                    @endif
                                                </div>

                                                @if (!$loop->last)
                                                    <div class="pt-6 text-slate-300 dark:text-slate-600">
                                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7" />
                                                        </svg>
                                                    </div>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @else
                                <div class="p-3.5 bg-slate-50 dark:bg-[#14203A] rounded-xl text-xs text-slate-400 dark:text-[#93A5C9] text-center border border-slate-100 dark:border-[#1D2E54]">
                                    {{ __('Belum ada log riwayat perubahan status tercatat.') }}
                                </div>
                            @endif
                        </div>

                        <!-- Section: Jadwal Wawancara -->
                        @if ($selectedApplication->interviewSchedules && $selectedApplication->interviewSchedules->isNotEmpty())
                            <div>
                                <h4 class="text-xs font-bold text-slate-900 dark:text-white uppercase tracking-wider mb-3 flex items-center gap-2">
                                    <svg class="w-4 h-4 text-emerald-600 dark:text-[#93F514]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                    <span>{{ __('Jadwal & Agenda Wawancara') }}</span>
                                </h4>
                                <div class="space-y-3">
                                    @foreach ($selectedApplication->interviewSchedules as $interview)
                                        @php
                                            $isModalOnline = !empty($interview->meeting_link) || str_contains(strtolower($interview->location ?? ''), 'online');
                                            $isModalActive = in_array($interview->status, ['Scheduled', 'Rescheduled']);
                                            $isModalMissed = $interview->canSubmitMissedClarification();
                                            $modalConfStatus = $interview->confirmation_status ?? 'pending';
                                            $hasModalClarified = $isModalMissed && in_array($modalConfStatus, ['reschedule_requested', 'declined'], true);
                                            $intModalDate = \Carbon\Carbon::parse($interview->interview_date);
                                            $modalStatusLabel = match($interview->status) {
                                                'Scheduled' => __('Terjadwal'),
                                                'Rescheduled' => __('Jadwal Ulang'),
                                                'Completed' => __('Selesai'),
                                                'Cancelled' => __('Dibatalkan'),
                                                default => $interview->status,
                                            };
                                        @endphp
                                        <div wire:key="modal-interview-{{ $interview->id }}" class="p-3.5 sm:p-4 rounded-2xl border {{ $isModalMissed ? 'bg-rose-50/50 dark:bg-[#191426] border-rose-200 dark:border-rose-900/50' : ($isModalActive ? 'bg-gradient-to-br from-blue-50/70 via-slate-50/50 to-white dark:from-[#14203A] dark:via-[#111B32] dark:to-[#0D1527] border-blue-200 dark:border-[#1D2E54] ring-2 ring-blue-500/10' : 'bg-slate-50 dark:bg-[#14203A] border-slate-100 dark:border-[#1D2E54]') }} space-y-3">
                                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1.5 sm:gap-2">
                                                <span class="text-xs font-bold text-slate-900 dark:text-white flex items-center gap-1.5">
                                                    <svg class="w-4 h-4 {{ $isModalMissed ? 'text-rose-600' : 'text-blue-600 dark:text-[#93F514]' }} shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                    </svg>
                                                    <span>{{ $intModalDate->translatedFormat('l, d F Y • H:i') }} WIB</span>
                                                </span>
                                                <div class="flex items-center gap-1.5 shrink-0">
                                                    <span class="px-2 py-0.5 text-[10px] font-semibold rounded-md {{ $isModalOnline ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-[#93F514] border border-emerald-200 dark:border-emerald-800' : 'bg-slate-100 dark:bg-[#1D2E54] text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700' }}">
                                                        {{ $isModalOnline ? __('Online Video') : __('Tatap Muka') }}
                                                    </span>
                                                    @if ($isModalMissed)
                                                        <span class="px-2.5 py-0.5 text-[10px] font-extrabold rounded-full bg-rose-600 text-white">
                                                            {{ __('Terlewat') }}
                                                        </span>
                                                    @else
                                                        <span class="px-2.5 py-0.5 text-[10px] font-extrabold rounded-full {{ $interview->status === 'Completed' ? 'bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-[#93F514]' : ($isModalActive ? 'bg-blue-600 text-white dark:bg-[#93F514] dark:text-black' : 'bg-slate-200 dark:bg-[#0D1527] text-slate-700 dark:text-slate-300') }}">
                                                            {{ $modalStatusLabel }}
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>

                                            <div class="text-xs text-slate-700 dark:text-slate-300 space-y-2 bg-white/70 dark:bg-[#0D1527]/70 p-3 rounded-xl border border-slate-100 dark:border-[#1D2E54]">
                                                <div class="flex items-start gap-2">
                                                    <span class="text-slate-400 dark:text-[#93A5C9] shrink-0 font-medium min-w-[70px] sm:min-w-[80px]">{{ __('Lokasi') }}:</span>
                                                    <div class="min-w-0 flex-1">
                                                        <span class="font-semibold text-slate-800 dark:text-white break-words">{{ $isModalOnline ? __('Online Video Meeting') : $interview->location }}</span>
                                                        @if (!$isModalOnline)
                                                            @php $modalCompany = $selectedApplication->job->company ?? null; @endphp
                                                            @if ($modalCompany && ($modalCompany->address || $modalCompany->city))
                                                                <p class="text-[11px] text-slate-500 dark:text-[#93A5C9] mt-0.5 leading-tight">
                                                                    {{ $modalCompany->formatted_address ?: ($modalCompany->address . ($modalCompany->city ? ', ' . $modalCompany->city : '')) }}
                                                                </p>
                                                            @endif
                                                        @endif
                                                    </div>
                                                </div>
                                                <div class="flex items-start gap-2">
                                                    <span class="text-slate-400 dark:text-[#93A5C9] shrink-0 font-medium min-w-[70px] sm:min-w-[80px]">{{ __('Pewawancara') }}:</span>
                                                    <span class="font-semibold text-slate-800 dark:text-white flex-1">{{ $interview->user->name ?? __('Tim HR / Rekruter') }}</span>
                                                </div>
                                                @if ($interview->notes)
                                                    <div class="flex items-start gap-2 pt-2 border-t border-slate-100 dark:border-[#1D2E54]">
                                                        <span class="text-slate-400 dark:text-[#93A5C9] shrink-0 font-medium min-w-[70px] sm:min-w-[80px]">{{ __('Catatan') }}:</span>
                                                        <span class="text-slate-600 dark:text-slate-300 italic break-words flex-1">{{ $interview->notes }}</span>
                                                    </div>
                                                @endif
                                                <div class="flex items-start gap-2 pt-2 border-t border-slate-100 dark:border-[#1D2E54]">
                                                    <span class="text-slate-400 dark:text-[#93A5C9] shrink-0 font-medium min-w-[70px] sm:min-w-[80px]">{{ __('Konfirmasi') }}:</span>
                                                    <div class="flex-1 space-y-1">
                                                        <span class="font-bold text-slate-800 dark:text-white">
                                                            {{ $interview->confirmation_status_label }}
                                                            @if ($interview->confirmation_channel_label)
                                                                ({{ __('via') }} {{ $interview->confirmation_channel_label }})
                                                            @endif
                                                        </span>
                                                        @if ($interview->confirmation_notes)
                                                            <p class="text-[11px] text-slate-500 dark:text-slate-400">"{{ $interview->confirmation_notes }}"</p>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>

                                            @if ($interview->canConfirmAttendance())
                                                <div class="flex flex-wrap items-center gap-2">
                                                    @if (($interview->confirmation_status ?? 'pending') !== 'confirmed')
                                                        <button type="button"
                                                            @click="confirmAttendanceFast({{ $interview->id }})"
                                                            :disabled="confirmingIds[{{ $interview->id }}] || confirmedIds[{{ $interview->id }}]"
                                                            class="px-3 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 disabled:opacity-70 text-white text-xs font-bold transition cursor-pointer">
                                                            <span x-text="confirmingIds[{{ $interview->id }}] ? @js(__('Menyimpan...')) : (confirmedIds[{{ $interview->id }}] ? @js(__('Terkonfirmasi Hadir')) : @js(__('Konfirmasi Hadir')))">{{ __('Konfirmasi Hadir') }}</span>
                                                        </button>
                                                    @endif
                                                    <button type="button"
                                                        @click="openResponseClientModal({{ $interview->id }}, @js($selectedApplication->job->title ?? ''), 'reschedule_requested', false)"
                                                        class="px-3 py-2 rounded-xl bg-amber-50 hover:bg-amber-100 dark:bg-amber-950/40 text-amber-800 dark:text-amber-200 border border-amber-200 dark:border-amber-800 text-xs font-semibold transition cursor-pointer">
                                                        {{ __('Berhalangan / Reschedule') }}
                                                    </button>
                                                    @if (! empty($interviewHrdWaUrls[$interview->id]))
                                                        <a href="{{ $interviewDirectWaUrls[$interview->id] ?? $interviewHrdWaUrls[$interview->id] }}"
                                                           data-track-url="{{ $interviewHrdWaUrls[$interview->id] }}"
                                                           onclick="if (this.dataset.trackUrl) { fetch(this.dataset.trackUrl, { keepalive: true }).catch(function () {}); }"
                                                           target="_blank"
                                                           rel="noopener noreferrer"
                                                           class="px-3 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 dark:bg-emerald-950/40 text-emerald-800 dark:text-emerald-200 border border-emerald-200 dark:border-emerald-800 text-xs font-semibold transition">
                                                            {{ __('WA HRD') }} (+{{ $hrdWaNumber }})
                                                        </a>
                                                    @endif
                                                </div>
                                            @elseif ($isModalMissed)
                                                <div class="space-y-2">
                                                    @if (!$hasModalClarified)
                                                        <p class="text-[11px] text-rose-700 dark:text-rose-300 font-medium">
                                                            {{ __('Jadwal wawancara telah terlewat. Kirim klarifikasi melalui sistem atau hubungi WhatsApp HRD bila ingin mengajukan jadwal ulang.') }}
                                                        </p>
                                                    @endif
                                                    <div class="flex flex-wrap items-center gap-2">
                                                        @if (!$hasModalClarified)
                                                            <button type="button"
                                                                @click="openResponseClientModal({{ $interview->id }}, @js($selectedApplication->job->title ?? ''), 'reschedule_requested', true)"
                                                                class="px-3 py-2 rounded-xl bg-amber-600 hover:bg-amber-500 text-white text-xs font-bold transition cursor-pointer">
                                                                {{ __('Kirim Klarifikasi / Reschedule') }}
                                                            </button>
                                                        @endif
                                                        @if (! empty($interviewHrdWaUrls[$interview->id]))
                                                            <a href="{{ $interviewDirectWaUrls[$interview->id] ?? $interviewHrdWaUrls[$interview->id] }}"
                                                               data-track-url="{{ $interviewHrdWaUrls[$interview->id] }}"
                                                               onclick="if (this.dataset.trackUrl) { fetch(this.dataset.trackUrl, { keepalive: true }).catch(function () {}); }"
                                                               target="_blank"
                                                               rel="noopener noreferrer"
                                                               class="px-3 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 dark:bg-emerald-950/40 text-emerald-800 dark:text-emerald-200 border border-emerald-200 dark:border-emerald-800 text-xs font-semibold transition">
                                                                {{ __('Klarifikasi via WA HRD') }} (+{{ $hrdWaNumber }})
                                                            </a>
                                                        @endif
                                                    </div>
                                                </div>
                                            @endif

                                            @if (!$isModalMissed && $isModalOnline && $interview->meeting_link)
                                                <div class="pt-1">
                                                    <a href="{{ $interview->meeting_link }}" target="_blank" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white dark:bg-[#93F514] dark:hover:bg-[#82dc12] dark:text-black font-bold text-xs rounded-xl shadow-xs transition active:scale-[0.99] text-center">
                                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                                        </svg>
                                                        <span>{{ __('Buka Tautan Video Meeting') }}</span>
                                                    </a>
                                                </div>
                                            @elseif (!$isModalOnline && $interview->google_maps_url)
                                                <div class="pt-1">
                                                    <a href="{{ $interview->google_maps_url }}" target="_blank" rel="noopener noreferrer" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-blue-600 hover:bg-blue-500 text-white dark:bg-[#1D2E54] dark:hover:bg-[#253B6D] dark:text-[#93F514] font-bold text-xs rounded-xl shadow-xs transition active:scale-[0.99] text-center border border-blue-500 dark:border-blue-900">
                                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                                        </svg>
                                                        <span>{{ __('Buka di Google Maps') }}</span>
                                                    </a>
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <!-- Section: Riwayat Tes Online -->
                        @if ($selectedApplication->testAttempts && $selectedApplication->testAttempts->isNotEmpty())
                            <div>
                                <h4 class="text-xs font-bold text-slate-900 dark:text-white uppercase tracking-wider mb-3 flex items-center gap-2">
                                    <svg class="w-4 h-4 text-purple-600 dark:text-purple-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                    </svg>
                                    <span>{{ __('Tes Rekrutmen Online') }}</span>
                                </h4>
                                <div class="space-y-2">
                                    @foreach ($selectedApplication->testAttempts as $attempt)
                                        @php
                                            $catName = strtolower($attempt->test?->category?->name ?? '');
                                            $testTitle = strtolower($attempt->test?->title ?? '');
                                            $isPsychometric = (bool) ($attempt->is_psychometric ?? false)
                                                || str_contains($catName, 'disc')
                                                || str_contains($catName, 'papi')
                                                || str_contains($testTitle, 'disc')
                                                || str_contains($testTitle, 'papi')
                                                || (bool) ($attempt->discTestResult ?? false)
                                                || (bool) ($attempt->papiTestResult ?? false);
                                        @endphp
                                        <div class="p-3.5 bg-slate-50 dark:bg-[#14203A] rounded-xl border border-slate-100 dark:border-[#1D2E54] flex items-center justify-between">
                                            <div>
                                                <h5 class="text-xs font-bold text-slate-900 dark:text-white">
                                                    {{ $attempt->test->title ?? __('Ujian Tes Online') }}
                                                </h5>
                                                <span class="text-[10px] text-slate-400 dark:text-[#93A5C9]">
                                                    {{ __('Status:') }} {{ ucfirst($attempt->status) }}
                                                </span>
                                            </div>
                                            <div class="text-right">
                                                @if ($isPsychometric)
                                                    <span class="text-xs font-bold text-emerald-600 dark:text-[#93F514]">
                                                        {{ __('Selesai') }}
                                                    </span>
                                                @else
                                                    <span class="text-xs font-extrabold text-blue-600 dark:text-[#93F514]">
                                                        {{ __('Skor:') }} {{ $attempt->total_score ?? ($attempt->objective_score ?? '-') }}
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>

                    <!-- Modal Footer -->
                    <div class="px-6 py-4 bg-slate-50 dark:bg-[#14203A]/50 border-t border-slate-200/80 dark:border-[#1D2E54] flex justify-end">
                        <button type="button" wire:click="closeDetail"
                            class="px-5 py-2 text-xs font-semibold text-slate-700 dark:text-slate-300 bg-white dark:bg-[#0D1527] border border-slate-200 dark:border-[#1D2E54] hover:bg-slate-100 dark:hover:bg-[#14203A] rounded-xl transition">
                            {{ __('Tutup') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Modal Sukses Pengiriman Lamaran -->
    @if (session('application_submitted'))
        @php
            $submittedInfo = session('application_submitted');
            $submittedJobTitle = is_array($submittedInfo) ? ($submittedInfo['job_title'] ?? __('Posisi Pekerjaan')) : __('Posisi Pekerjaan');
            $submittedCompanyName = is_array($submittedInfo) ? ($submittedInfo['company_name'] ?? __('Perusahaan Mitra')) : __('Perusahaan Mitra');
            $submittedHasTest = is_array($submittedInfo) ? (bool) ($submittedInfo['has_test'] ?? false) : false;
        @endphp
        <div x-data="{ show: true }"
             x-show="show"
             x-on:keydown.escape.window="show = false"
             class="fixed inset-0 z-50 overflow-y-auto"
             aria-labelledby="modal-title-submitted"
             role="dialog"
             aria-modal="true">
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <!-- Backdrop -->
                <div x-show="show"
                     x-transition:enter="ease-out duration-300"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100"
                     x-transition:leave="ease-in duration-200"
                     x-transition:leave-start="opacity-100"
                     x-transition:leave-end="opacity-0"
                     @click="show = false"
                     class="fixed inset-0 transition-opacity bg-slate-950/75 backdrop-blur-sm"></div>

                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <!-- Modal Card -->
                <div x-show="show"
                     x-transition:enter="ease-out duration-300"
                     x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave="ease-in duration-200"
                     x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     class="relative inline-block w-full sm:max-w-lg overflow-hidden text-left align-bottom sm:align-middle sm:my-8 bg-white dark:bg-[#0D1527] rounded-3xl shadow-2xl border border-slate-200 dark:border-[#1D2E54] transform transition-all">

                    <div class="p-6 sm:p-7 space-y-5">
                        <!-- Header -->
                        <div class="flex items-start justify-between gap-4">
                            <div class="flex items-center gap-3.5">
                                <div class="w-12 h-12 rounded-2xl bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-[#93F514]/40 flex items-center justify-center text-emerald-600 dark:text-[#93F514] shrink-0 shadow-xs">
                                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                    </svg>
                                </div>
                                <div>
                                    <h3 class="text-lg font-semibold tracking-tight text-slate-900 dark:text-white leading-snug" id="modal-title-submitted">
                                        {{ __('Lamaran Berhasil Dikirimkan!') }}
                                    </h3>
                                    <p class="text-xs font-medium text-slate-500 dark:text-[#93A5C9] mt-0.5">
                                        <span class="font-bold text-slate-700 dark:text-slate-200">{{ $submittedJobTitle }}</span>
                                        <span>•</span>
                                        <span class="text-emerald-700 dark:text-[#93F514] font-semibold">{{ $submittedCompanyName }}</span>
                                    </p>
                                </div>
                            </div>
                            <button type="button" @click="show = false"
                                class="p-1.5 rounded-xl text-slate-400 hover:text-slate-700 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-[#14203A] transition shrink-0"
                                aria-label="{{ __('Tutup') }}">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>

                        <!-- Alur & Keterangan Tahap Berikutnya -->
                        <div class="space-y-3">
                            <!-- Step 1: Menunggu Dilihat Berkas & ACC Admin -->
                            <div class="p-3.5 rounded-2xl bg-emerald-50/70 dark:bg-emerald-950/25 border border-emerald-200/80 dark:border-emerald-800/50 flex items-start gap-3">
                                <div class="w-6 h-6 rounded-full bg-emerald-600 dark:bg-[#93F514] text-white dark:text-black text-xs font-extrabold flex items-center justify-center shrink-0 mt-0.5">
                                    1
                                </div>
                                <div class="text-xs space-y-0.5">
                                    <p class="font-bold text-emerald-900 dark:text-[#93F514]">
                                        {{ __('Menunggu Peninjauan Berkas & ACC Admin') }}
                                    </p>
                                    <p class="text-slate-600 dark:text-slate-300 leading-relaxed">
                                        {{ __('Lamaran Anda sudah masuk ke sistem. Tim HR/Admin akan melihat dan memverifikasi kelengkapan berkas Anda terlebih dahulu sebelum memberikan persetujuan (ACC) ke tahap berikutnya.') }}
                                    </p>
                                </div>
                            </div>

                            <!-- Step 2: Informasi Tes Online Setelah Lolos Administrasi -->
                            <div class="p-3.5 rounded-2xl bg-amber-50/80 dark:bg-amber-950/25 border border-amber-200/80 dark:border-amber-800/50 flex items-start gap-3">
                                <div class="w-6 h-6 rounded-full bg-amber-500 text-white text-xs font-extrabold flex items-center justify-center shrink-0 mt-0.5">
                                    2
                                </div>
                                <div class="text-xs space-y-0.5">
                                    <p class="font-bold text-amber-900 dark:text-amber-300">
                                        {{ __('Informasi Pengerjaan Tes Online') }}
                                    </p>
                                    <p class="text-slate-700 dark:text-slate-300 leading-relaxed">
                                        @if ($submittedHasTest)
                                            {{ __('Lowongan ini memiliki Tes Online yang harus dikerjakan. Akses tes saat ini masih terkunci dan tombol "Mulai Ujian Online" akan otomatis terbuka setelah berkas Anda dinyatakan Lolos Seleksi Administrasi (di-ACC Admin).') }}
                                        @else
                                            {{ __('Apabila lowongan ini menyertakan Tes Online, tes baru dapat dikerjakan setelah berkas Anda dinyatakan Lolos Seleksi Administrasi (di-ACC Admin).') }}
                                        @endif
                                    </p>
                                </div>
                            </div>

                            <!-- Step 3: Pantau Progress Melalui Menu Riwayat -->
                            <div class="p-3.5 rounded-2xl bg-blue-50/70 dark:bg-[#14203A] border border-blue-200/80 dark:border-[#1D2E54] flex items-start gap-3">
                                <div class="w-6 h-6 rounded-full bg-blue-600 text-white text-xs font-extrabold flex items-center justify-center shrink-0 mt-0.5">
                                    3
                                </div>
                                <div class="text-xs space-y-0.5">
                                    <p class="font-bold text-blue-900 dark:text-blue-300">
                                        {{ __('Pantau Progress di Menu Riwayat Lamaran') }}
                                    </p>
                                    <p class="text-slate-600 dark:text-[#93A5C9] leading-relaxed">
                                        {{ __('Untuk melihat perkembangan status lamaran, hasil ACC berkas, akses pengerjaan tes online, hingga jadwal wawancara, silakan cek secara berkala melalui halaman Riwayat Lamaran ini.') }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Footer Action -->
                        <div class="pt-1 flex justify-end">
                            <button type="button" @click="show = false"
                                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white dark:bg-[#93F514] dark:hover:bg-[#82dc12] dark:text-black font-semibold text-xs tracking-wide shadow-md shadow-emerald-600/20 dark:shadow-[#93F514]/20 transition active:scale-95 cursor-pointer">
                                <span>{{ __('Mengerti, Lihat Riwayat Lamaran') }}</span>
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Withdraw Confirmation Modal -->
    @if ($showWithdrawModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs transition-opacity" wire:click="closeWithdrawModal"></div>

            <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
                <div class="relative transform overflow-hidden rounded-2xl bg-white dark:bg-[#0D1527] text-left shadow-2xl transition-all sm:my-8 w-full sm:max-w-md border border-slate-200/80 dark:border-[#1D2E54]">
                    <!-- Modal Header -->
                    <div class="px-6 pt-6 pb-4 border-b border-slate-100 dark:border-[#1D2E54]/60 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-rose-100 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-base font-bold text-slate-900 dark:text-white" id="modal-title">
                                    {{ __('Batalkan Lamaran?') }}
                                </h3>
                                <p class="text-xs text-slate-500 dark:text-[#93A5C9] font-medium">
                                    {{ $withdrawJobTitle }}
                                </p>
                            </div>
                        </div>
                        <button type="button" wire:click="closeWithdrawModal" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <!-- Modal Body -->
                    <form wire:submit.prevent="confirmWithdraw">
                        <div class="p-6 space-y-4">
                            <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                                {{ __('Apakah Anda yakin ingin membatalkan lamaran pekerjaan ini? Jika Anda salah melamar, lamaran ini akan ditarik dan Anda dapat melamar kembali lowongan lain.') }}
                            </p>

                            <div class="space-y-1.5">
                                <label for="withdrawReason" class="block text-xs font-semibold text-slate-700 dark:text-slate-200">
                                    {{ __('Alasan Pembatalan (Opsional):') }}
                                </label>
                                <textarea id="withdrawReason" wire:model.defer="withdrawReason" rows="3"
                                    class="w-full text-xs rounded-xl border border-slate-200 dark:border-[#1D2E54] bg-slate-50 dark:bg-[#14203A] text-slate-900 dark:text-white p-3 focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500 transition resize-none placeholder-slate-400 dark:placeholder-slate-500"
                                    placeholder="{{ __('Misal: Salah memilih posisi, ingin memperbarui CV, dsb.') }}"></textarea>
                            </div>
                        </div>

                        <!-- Modal Footer -->
                        <div class="px-6 py-4 bg-slate-50 dark:bg-[#14203A]/50 border-t border-slate-200/80 dark:border-[#1D2E54] flex items-center justify-end gap-2.5">
                            <button type="button" wire:click="closeWithdrawModal"
                                class="px-4 py-2 text-xs font-semibold text-slate-700 dark:text-slate-300 bg-white dark:bg-[#0D1527] border border-slate-200 dark:border-[#1D2E54] hover:bg-slate-100 dark:hover:bg-[#14203A] rounded-xl transition">
                                {{ __('Batal') }}
                            </button>
                            <button type="submit"
                                class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-white bg-rose-600 hover:bg-rose-500 active:scale-95 rounded-xl transition shadow-xs">
                                <svg wire:loading wire:target="confirmWithdraw" class="animate-spin -ml-1 mr-1.5 h-3.5 w-3.5 text-white" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <span>{{ __('Ya, Batalkan Lamaran') }}</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <!-- Request Test Reopen Modal -->
    @if ($showReopenModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title-reopen" role="dialog" aria-modal="true">
            <div class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs transition-opacity" wire:click="closeReopenModal"></div>

            <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
                <div class="relative transform overflow-hidden rounded-2xl bg-white dark:bg-[#0D1527] text-left shadow-2xl transition-all sm:my-8 w-full sm:max-w-md border border-slate-200/80 dark:border-[#1D2E54]">
                    <div class="px-6 pt-6 pb-4 border-b border-slate-100 dark:border-[#1D2E54]/60 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-amber-100 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-base font-bold text-slate-900 dark:text-white" id="modal-title-reopen">
                                    {{ __('Ajukan Pembukaan Ulang Tes') }}
                                </h3>
                                <p class="text-xs text-slate-500 dark:text-[#93A5C9] font-medium">
                                    {{ $reopenJobTitle }}
                                </p>
                            </div>
                        </div>
                        <button type="button" wire:click="closeReopenModal" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <form wire:submit.prevent="submitTestReopen">
                        <div class="p-6 space-y-4">
                            <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                                {{ __('Anda hanya dapat mengajukan pembukaan ulang tes maksimal 1 kali. Pengajuan akan ditinjau terlebih dahulu oleh HR/Admin sebelum akses tes dibuka kembali.') }}
                            </p>

                            <div class="space-y-1.5">
                                <label for="reopenReason" class="block text-xs font-semibold text-slate-700 dark:text-slate-200">
                                    {{ __('Alasan Keterlambatan / Kendala') }} <span class="text-rose-500">*</span>
                                </label>
                                <textarea id="reopenReason" wire:model.defer="reopenReason" rows="3" required minlength="10" maxlength="500"
                                    class="w-full text-xs rounded-xl border border-slate-200 dark:border-[#1D2E54] bg-slate-50 dark:bg-[#14203A] text-slate-900 dark:text-white p-3 focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500 transition resize-none placeholder-slate-400 dark:placeholder-slate-500"
                                    placeholder="{{ __('Tuliskan kendala Anda secara jelas (minimal 10 karakter)...') }}"></textarea>
                                @error('reopenReason')
                                    <p class="text-[11px] text-rose-500 font-medium">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="px-6 py-4 bg-slate-50 dark:bg-[#14203A]/50 border-t border-slate-200/80 dark:border-[#1D2E54] flex items-center justify-end gap-2.5">
                            <button type="button" wire:click="closeReopenModal"
                                class="px-4 py-2 text-xs font-semibold text-slate-700 dark:text-slate-300 bg-white dark:bg-[#0D1527] border border-slate-200 dark:border-[#1D2E54] hover:bg-slate-100 dark:hover:bg-[#14203A] rounded-xl transition">
                                {{ __('Batal') }}
                            </button>
                            <button type="submit"
                                class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-white bg-amber-600 hover:bg-amber-500 active:scale-95 rounded-xl transition shadow-xs cursor-pointer">
                                <svg wire:loading wire:target="submitTestReopen" class="animate-spin -ml-1 mr-1 h-3.5 w-3.5 text-white" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <span>{{ __('Kirim Pengajuan') }}</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <!-- Interview Attendance Decline / Reschedule Modal (Instant Alpine) -->
    <div x-show="showResponseClientModal"
        style="display: none;"
        class="fixed inset-0 z-50 overflow-y-auto"
        aria-labelledby="modal-title-interview-response"
        role="dialog"
        aria-modal="true"
        @keydown.escape.window="if (!isSubmittingResponse) showResponseClientModal = false">
        <div class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs transition-opacity" @click="if (!isSubmittingResponse) showResponseClientModal = false"></div>

        <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
            <div class="relative transform overflow-hidden rounded-2xl bg-white dark:bg-[#0D1527] text-left shadow-2xl transition-all sm:my-8 w-full sm:max-w-md border border-slate-200/80 dark:border-[#1D2E54]">
                <div class="px-6 pt-5 pb-4 border-b border-slate-100 dark:border-[#1D2E54]/60 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-slate-900 dark:text-white" id="modal-title-interview-response"
                            x-text="responseClient.isMissed ? @js(__('Klarifikasi Jadwal Wawancara Terlewat')) : @js(__('Konfirmasi Kehadiran Wawancara'))">
                            {{ __('Konfirmasi Kehadiran Wawancara') }}
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-[#93A5C9] font-medium mt-0.5" x-text="responseClient.jobTitle"></p>
                    </div>
                    <button type="button" @click="if (!isSubmittingResponse) showResponseClientModal = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition cursor-pointer">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form @submit.prevent="submitResponseClientModal()">
                    <div class="p-6 space-y-4">
                        <div class="space-y-2">
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200">
                                {{ __('Pilihan Tanggapan') }} <span class="text-rose-500">*</span>
                            </label>
                            <label class="flex items-start gap-2.5 p-3 rounded-xl border border-slate-200 dark:border-[#1D2E54] cursor-pointer">
                                <input type="radio" x-model="responseClient.decision" value="reschedule_requested" class="mt-0.5 text-amber-600">
                                <span class="text-xs">
                                    <strong class="block text-slate-900 dark:text-white"
                                        x-text="responseClient.isMissed ? @js(__('Klarifikasi & Ajukan Jadwal Ulang (Reschedule)')) : @js(__('Ajukan Jadwal Ulang (Reschedule)'))"></strong>
                                    <span class="text-slate-500 dark:text-slate-400"
                                        x-text="responseClient.isMissed ? @js(__('Saya terlewat mengikuti wawancara dan memohon kesempatan penjadwalan ulang.')) : @js(__('Saya ingin mengikuti wawancara namun berhalangan di jadwal saat ini.'))"></span>
                                </span>
                            </label>
                            <label class="flex items-start gap-2.5 p-3 rounded-xl border border-slate-200 dark:border-[#1D2E54] cursor-pointer">
                                <input type="radio" x-model="responseClient.decision" value="declined" class="mt-0.5 text-rose-600">
                                <span class="text-xs">
                                    <strong class="block text-slate-900 dark:text-white"
                                        x-text="responseClient.isMissed ? @js(__('Klarifikasi Tidak Dapat Hadir')) : @js(__('Tidak Dapat Hadir'))"></strong>
                                    <span class="text-slate-500 dark:text-slate-400"
                                        x-text="responseClient.isMissed ? @js(__('Saya menyampaikan klarifikasi bahwa saya tidak dapat melanjutkan sesi wawancara ini.')) : @js(__('Saya tidak dapat mengikuti sesi wawancara ini.'))"></span>
                                </span>
                            </label>
                        </div>

                        <div class="space-y-1.5">
                            <label for="interviewResponseNotes" class="block text-xs font-semibold text-slate-700 dark:text-slate-200">
                                <span x-text="responseClient.isMissed ? @js(__('Alasan Terlewat / Usulan Jadwal Pengganti')) : @js(__('Alasan / Usulan Jadwal Pengganti'))"></span>
                                <span class="text-rose-500">*</span>
                            </label>
                            <textarea id="interviewResponseNotes" x-model="responseClient.notes" rows="3" required minlength="5" maxlength="500"
                                class="w-full text-xs rounded-xl border border-slate-200 dark:border-[#1D2E54] bg-slate-50 dark:bg-[#14203A] text-slate-900 dark:text-white p-3 focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500 transition resize-none"
                                placeholder="{{ __('Tuliskan alasan dan usulan waktu jika mengajukan reschedule...') }}"></textarea>
                            @error('interviewResponseNotes')
                                <p class="text-[11px] text-rose-500 font-medium">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="px-6 py-4 bg-slate-50 dark:bg-[#14203A]/50 border-t border-slate-200/80 dark:border-[#1D2E54] flex items-center justify-end gap-2.5">
                        <button type="button" @click="if (!isSubmittingResponse) showResponseClientModal = false"
                            class="px-4 py-2 text-xs font-semibold text-slate-700 dark:text-slate-300 bg-white dark:bg-[#0D1527] border border-slate-200 dark:border-[#1D2E54] hover:bg-slate-100 rounded-xl transition cursor-pointer">
                            {{ __('Batal') }}
                        </button>
                        <button type="submit"
                            :disabled="isSubmittingResponse"
                            class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-white bg-amber-600 hover:bg-amber-500 disabled:opacity-60 rounded-xl transition cursor-pointer">
                            <span x-text="isSubmittingResponse ? @js(__('Mengirim...')) : @js(__('Kirim Tanggapan'))">{{ __('Kirim Tanggapan') }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
