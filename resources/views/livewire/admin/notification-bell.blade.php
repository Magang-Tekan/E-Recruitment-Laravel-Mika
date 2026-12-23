<div wire:poll.15s
     class="relative"
     x-data="{ notifOpen: false }"
     @click.outside="notifOpen = false"
     @keydown.escape.window="notifOpen = false">
    {{-- Bell Trigger Button --}}
    <button type="button"
            @click="notifOpen = !notifOpen"
            aria-haspopup="true"
            :aria-expanded="notifOpen"
            title="Notifikasi Lamaran Baru"
            class="relative flex items-center justify-center {{ $compact ? 'w-8 h-8' : 'w-9 h-9' }} rounded-full border border-slate-200/80 dark:border-[#1D2E54] bg-white dark:bg-[#14203A] hover:bg-slate-50 dark:hover:bg-[#1A2A4C] text-slate-700 dark:text-slate-200 shadow-sm transition-all duration-150 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:focus:ring-[#93F514]/20 cursor-pointer">
        <svg class="{{ $compact ? 'w-4 h-4' : 'w-[18px] h-[18px]' }} text-emerald-700 dark:text-[#93F514]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9" />
            <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0" />
        </svg>

        @if ($unreadCount > 0)
            <span class="absolute -top-1.5 -right-1.5 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-500 text-white text-[10px] font-bold leading-none flex items-center justify-center ring-2 ring-white dark:ring-[#0D1527] shadow-xs">
                {{ $unreadBadge }}
            </span>
        @endif
    </button>

    {{-- Floating Notification Dropdown --}}
    <div x-show="notifOpen"
         x-cloak
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0 translate-y-1 scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 translate-y-1 scale-95"
         class="absolute right-0 mt-2 w-80 sm:w-96 max-w-[calc(100vw-24px)] rounded-xl shadow-lg border border-slate-200/90 dark:border-[#1D2E54] bg-white dark:bg-[#0D1527] z-[60] overflow-hidden focus:outline-none">

        {{-- Dropdown Header --}}
        <div class="flex items-center justify-between gap-2 px-4 py-3 border-b border-slate-100 dark:border-[#1D2E54]">
            <div class="flex items-center gap-2">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">Notifikasi</h3>
                @if ($unreadCount > 0)
                    <span class="px-1.5 py-0.5 text-[10px] font-bold rounded-full bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400 border border-rose-200/70 dark:border-rose-800/60">
                        {{ $unreadBadge }} baru
                    </span>
                @endif
            </div>

            @if ($unreadCount > 0)
                <button type="button"
                        wire:click="markAllAsRead"
                        wire:loading.attr="disabled"
                        class="text-[11px] font-semibold text-emerald-600 dark:text-[#93F514] hover:text-emerald-700 dark:hover:underline transition cursor-pointer disabled:opacity-50">
                    Tandai semua dibaca
                </button>
            @endif
        </div>

        {{-- Scrollable Notification Items --}}
        <div class="max-h-96 overflow-y-auto custom-scrollbar divide-y divide-slate-100 dark:divide-[#1D2E54]">
            @forelse ($notifications as $notification)
                @php
                    $isUnread = is_null($notification->read_at);
                    $data = $notification->data ?? [];
                    $applicantName = $data['applicant_name'] ?? 'Pelamar Baru';
                    $jobTitle = $data['job_title'] ?? 'Lowongan Kerja';
                    $isReapply = ! empty($data['is_reapply']);
                    $timeAgo = $notification->created_at?->copy()->locale('id')->diffForHumans() ?? 'Baru saja';
                @endphp
                <button type="button"
                        wire:key="admin-notif-{{ $notification->id }}"
                        wire:click="markAsRead('{{ $notification->id }}')"
                        class="w-full text-left px-4 py-3 flex items-start gap-3 transition-colors cursor-pointer {{ $isUnread ? 'bg-emerald-50/60 dark:bg-emerald-950/25 hover:bg-emerald-50 dark:hover:bg-emerald-950/40' : 'bg-white dark:bg-[#0D1527] hover:bg-slate-50 dark:hover:bg-[#14203A]/70' }}">
                    {{-- Avatar / Icon --}}
                    <div class="w-8 h-8 rounded-xl flex items-center justify-center shrink-0 mt-0.5 {{ $isUnread ? 'bg-emerald-100 dark:bg-[#93F514]/15 text-emerald-700 dark:text-[#93F514]' : 'bg-slate-100 dark:bg-[#14203A] text-slate-500 dark:text-slate-400' }}">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                    </div>

                    {{-- Content --}}
                    <div class="min-w-0 flex-1">
                        <p class="text-xs leading-snug text-slate-700 dark:text-slate-200">
                            <span class="font-bold text-slate-900 dark:text-white">{{ $applicantName }}</span>
                            {{ $isReapply ? 'mengajukan ulang lamaran posisi' : 'melamar posisi' }}
                            <span class="font-semibold text-emerald-700 dark:text-[#93F514]">{{ $jobTitle }}</span>
                        </p>
                        <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-1">
                            {{ $timeAgo }}
                        </p>
                    </div>

                    {{-- Unread Dot --}}
                    @if ($isUnread)
                        <span class="w-2 h-2 rounded-full bg-emerald-500 dark:bg-[#93F514] shrink-0 mt-1.5" title="Belum dibaca"></span>
                    @endif
                </button>
            @empty
                <div class="px-6 py-10 text-center">
                    <div class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-[#14203A] text-slate-400 dark:text-slate-500 mx-auto flex items-center justify-center mb-2.5">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9" />
                            <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0" />
                        </svg>
                    </div>
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Belum ada notifikasi baru</p>
                </div>
            @endforelse
        </div>

        {{-- Dropdown Footer --}}
        <div class="px-4 py-2.5 border-t border-slate-100 dark:border-[#1D2E54] bg-slate-50/70 dark:bg-[#14203A]/50 text-center">
            <a href="{{ $allApplicantsUrl }}"
               @click="notifOpen = false"
               class="inline-flex items-center justify-center gap-1 text-xs font-semibold text-emerald-600 dark:text-[#93F514] hover:text-emerald-700 dark:hover:underline transition">
                <span>Lihat semua pelamar</span>
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                </svg>
            </a>
        </div>
    </div>
</div>
