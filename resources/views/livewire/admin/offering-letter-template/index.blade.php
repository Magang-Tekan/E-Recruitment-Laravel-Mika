@php
    $routePrefix = request()->routeIs('admin.*') ? 'admin.' : 'recruiter.';
@endphp

<div x-data="{
    showDeleteModal: false,
    isDeleting: false,
    deleteTarget: { id: null, name: '', meta: '' },
    openDeleteModal(payload) {
        this.deleteTarget = {
            id: payload.id,
            name: payload.name || 'Template Offering Letter',
            meta: payload.meta || ''
        };
        this.isDeleting = false;
        this.showDeleteModal = true;
    },
    closeDeleteModal() {
        if (this.isDeleting) return;
        this.showDeleteModal = false;
    },
    async confirmDeleteModal() {
        if (this.isDeleting || !this.deleteTarget.id) return;
        this.isDeleting = true;
        try {
            await this.$wire.delete(this.deleteTarget.id);
            this.showDeleteModal = false;
        } finally {
            this.isDeleting = false;
        }
    }
}">
<div class="p-4 sm:p-6 max-w-7xl mx-auto space-y-5">
    {{-- Page Title --}}
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-white tracking-tight">Template Offering Letter</h1>
            <p class="text-xs sm:text-sm text-gray-500 dark:text-slate-400 mt-1">Kelola template dokumen Offering Letter dengan editor visual, kop surat, dan variabel dinamis.</p>
        </div>
    </div>

    {{-- Summary Stat Cards (Clickable Filters) --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
        <button type="button" wire:click="$set('statusFilter', '')"
            class="text-left p-4 rounded-2xl bg-white dark:bg-slate-900 border {{ $statusFilter === '' ? 'border-emerald-400 dark:border-[#93F514] ring-1 ring-emerald-400/30 dark:ring-[#93F514]/30' : 'border-gray-200 dark:border-slate-800' }} shadow-sm flex items-center justify-between hover:border-emerald-300 dark:hover:border-slate-700 transition cursor-pointer">
            <div>
                <p class="text-[11px] font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Total Template</p>
                <h3 class="text-2xl font-black text-gray-900 dark:text-white mt-1">{{ $stats['total'] }}</h3>
            </div>
            <div class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
            </div>
        </button>

        <button type="button" wire:click="$set('statusFilter', 'active')"
            class="text-left p-4 rounded-2xl bg-white dark:bg-slate-900 border {{ $statusFilter === 'active' ? 'border-emerald-400 dark:border-[#93F514] ring-1 ring-emerald-400/30 dark:ring-[#93F514]/30' : 'border-emerald-100 dark:border-emerald-900/30' }} shadow-sm flex items-center justify-between hover:border-emerald-300 dark:hover:border-emerald-700 transition cursor-pointer">
            <div>
                <p class="text-[11px] font-semibold text-emerald-600 dark:text-[#93F514] uppercase tracking-wider">Aktif</p>
                <h3 class="text-2xl font-black text-emerald-600 dark:text-[#93F514] mt-1">{{ $stats['active'] }}</h3>
            </div>
            <div class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-[#93F514] flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </button>

        <button type="button" wire:click="$set('statusFilter', 'inactive')"
            class="text-left p-4 rounded-2xl bg-white dark:bg-slate-900 border {{ $statusFilter === 'inactive' ? 'border-slate-400 dark:border-slate-500 ring-1 ring-slate-400/30' : 'border-gray-200 dark:border-slate-800' }} shadow-sm flex items-center justify-between hover:border-slate-300 dark:hover:border-slate-600 transition cursor-pointer">
            <div>
                <p class="text-[11px] font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Nonaktif</p>
                <h3 class="text-2xl font-black text-gray-700 dark:text-slate-200 mt-1">{{ $stats['inactive'] }}</h3>
            </div>
            <div class="w-10 h-10 rounded-xl bg-gray-100 dark:bg-slate-800 text-gray-500 dark:text-slate-400 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                </svg>
            </div>
        </button>
    </div>

    {{-- Flash Message --}}
    @if (session('success'))
        <div wire:key="tpl-index-flash-{{ hrtime(true) }}" x-data="{ show: true }" x-show="show"
            x-init="setTimeout(() => show = false, 2000)" x-transition.opacity.duration.300ms
            class="flex items-center justify-between gap-3 px-4 py-3 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-emerald-700 dark:text-[#93F514] text-xs font-semibold">
            <div class="flex items-center gap-2.5">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" @click="show = false" class="text-emerald-500 hover:text-emerald-700 dark:hover:text-emerald-200 cursor-pointer">&times;</button>
        </div>
    @endif

    {{-- Main Card: Header, Search, Filter --}}
    <div class="bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
        <div class="p-5 sm:p-6 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h2 class="text-base sm:text-lg font-bold text-gray-900 dark:text-white">Daftar Template</h2>
                    <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">Pilih template untuk diedit, diduplikasi, atau diaktifkan saat membuat Offering Letter.</p>
                </div>

                <a href="{{ route($routePrefix . 'offering_letter_template.create') }}"
                   class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white shadow-md shadow-emerald-600/20 dark:bg-[#93F514] dark:hover:bg-[#82dc12] dark:text-black dark:shadow-[#93F514]/20 text-xs font-bold transition active:scale-95 shrink-0">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Buat Template Baru</span>
                </a>
            </div>

            {{-- Search & Status Pills --}}
            <div class="pt-4 border-t border-gray-100 dark:border-slate-800 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 flex-1">
                    <div class="relative w-full sm:w-80">
                        <input type="text"
                               wire:model.live.debounce.300ms="search"
                               placeholder="Cari nama template atau tipe karyawan..."
                               class="w-full pl-9 pr-4 py-2.5 text-xs rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-800 dark:text-gray-200 placeholder-gray-400 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 focus:outline-none transition">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="text-[11px] font-bold text-gray-400 uppercase mr-1">Status:</span>
                        <button type="button" wire:click="$set('statusFilter', '')"
                            class="px-2.5 py-1 text-[11px] font-semibold rounded-lg transition cursor-pointer {{ $statusFilter === '' ? 'bg-gray-900 text-white dark:bg-white dark:text-slate-900 shadow-xs' : 'bg-white dark:bg-slate-800 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-slate-700 hover:bg-gray-50 dark:hover:bg-slate-700' }}">
                            Semua
                        </button>
                        <button type="button" wire:click="$set('statusFilter', 'active')"
                            class="px-2.5 py-1 text-[11px] font-semibold rounded-lg transition cursor-pointer {{ $statusFilter === 'active' ? 'bg-emerald-600 text-white dark:bg-[#93F514] dark:text-black shadow-xs' : 'bg-white dark:bg-slate-800 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800/60 hover:bg-emerald-50 dark:hover:bg-emerald-950/40' }}">
                            Aktif
                        </button>
                        <button type="button" wire:click="$set('statusFilter', 'inactive')"
                            class="px-2.5 py-1 text-[11px] font-semibold rounded-lg transition cursor-pointer {{ $statusFilter === 'inactive' ? 'bg-slate-600 text-white shadow-xs' : 'bg-white dark:bg-slate-800 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-slate-700 hover:bg-gray-50 dark:hover:bg-slate-700' }}">
                            Nonaktif
                        </button>

                        @if ($search !== '' || $statusFilter !== '')
                            <button type="button" wire:click="resetFilters"
                                class="ml-1 px-2 py-1 text-[11px] font-semibold text-rose-600 dark:text-rose-400 hover:underline cursor-pointer">
                                Reset
                            </button>
                        @endif
                    </div>
                </div>

                <span class="text-[11px] font-medium text-gray-500 dark:text-slate-400 shrink-0">
                    Menampilkan <strong class="text-gray-800 dark:text-white">{{ $templates->count() }}</strong> dari {{ $templates->total() }} template
                </span>
            </div>
        </div>

        {{-- Desktop Table --}}
        <div class="hidden md:block overflow-x-auto border-t border-gray-100 dark:border-slate-800">
            <table class="min-w-full divide-y divide-gray-100 dark:divide-slate-800 text-xs">
                <thead class="bg-gray-50/80 dark:bg-slate-800/50 text-gray-500 dark:text-slate-400 uppercase tracking-wider text-[11px] font-semibold">
                    <tr>
                        <th class="px-6 py-3.5 text-left">Nama Template</th>
                        <th class="px-6 py-3.5 text-left">Tipe Karyawan</th>
                        <th class="px-6 py-3.5 text-left">Status</th>
                        <th class="px-6 py-3.5 text-left">Dibuat Oleh</th>
                        <th class="px-6 py-3.5 text-center w-40">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-800">
                    @forelse ($templates as $template)
                        @php
                            $s = $template->settings ?? [];
                            $paperLabel = $s['paperLabel'] ?? 'A4';
                            $hasHf = !empty($s['showHeader']) || !empty($s['showFooter']);
                            $creatorName = $template->creator?->name ?? '-';
                            $creatorInitials = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $creatorName) ?: 'U', 0, 2));
                        @endphp
                        <tr wire:key="tpl-row-{{ $template->id }}" class="hover:bg-gray-50/80 dark:hover:bg-slate-800/40 transition-colors">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200/70 dark:border-emerald-800/50 text-emerald-600 dark:text-[#93F514] flex items-center justify-center shrink-0">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                    </div>
                                    <div class="min-w-0">
                                        <a href="{{ route($routePrefix . 'offering_letter_template.edit', $template->id) }}"
                                           class="font-bold text-gray-900 dark:text-white hover:text-emerald-600 dark:hover:text-[#93F514] transition block truncate">
                                            {{ $template->name }}
                                        </a>
                                        <span class="text-[11px] text-gray-500 dark:text-slate-400 block mt-0.5">
                                            {{ $paperLabel }}
                                            @if ($hasHf)
                                                &bull; Header &amp; Footer
                                            @endif
                                            &bull; Diperbarui {{ $template->updated_at?->diffForHumans() ?? '-' }}
                                        </span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-[11px] font-medium bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200/70 dark:border-slate-700">
                                    {{ $template->employee_type ?: 'Semua Tipe' }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <button type="button" wire:click="toggleActive({{ $template->id }})"
                                        title="Klik untuk ubah status"
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold border transition cursor-pointer {{ $template->is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100 dark:bg-emerald-950/50 dark:text-[#93F514] dark:border-emerald-800/60' : 'bg-gray-100 text-gray-600 border-gray-200 hover:bg-gray-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $template->is_active ? 'bg-emerald-500 dark:bg-[#93F514]' : 'bg-gray-400 dark:bg-slate-500' }}"></span>
                                    {{ $template->is_active ? 'Aktif' : 'Nonaktif' }}
                                </button>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-7 h-7 rounded-full bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 text-[10px] font-bold flex items-center justify-center shrink-0">
                                        {{ $creatorInitials }}
                                    </div>
                                    <span class="text-gray-700 dark:text-slate-300 font-medium">{{ $creatorName }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                <div class="inline-flex items-center justify-center gap-1.5">
                                    <button type="button" wire:click="duplicate({{ $template->id }})" title="Duplikat Template"
                                        class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400 border border-sky-200/70 dark:border-sky-800/60 hover:bg-sky-100 dark:hover:bg-sky-900/40 transition cursor-pointer">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                        </svg>
                                    </button>
                                    <x-admin.action-icon type="edit" :href="route($routePrefix . 'offering_letter_template.edit', $template->id)" title="Edit Template" class="w-8 h-8 border border-indigo-200/70 dark:border-indigo-800/60" />
                                    <x-admin.action-icon type="delete" @click="openDeleteModal({{ \Illuminate\Support\Js::from(['id' => $template->id, 'name' => $template->name, 'meta' => ($template->employee_type ?: 'Semua Tipe') . ' • ' . $paperLabel]) }})" title="Hapus Template" class="w-8 h-8 border border-rose-200/70 dark:border-rose-800/60" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center">
                                <div class="flex flex-col items-center justify-center space-y-2.5">
                                    <div class="w-12 h-12 rounded-2xl bg-gray-100 dark:bg-slate-800 text-gray-400 dark:text-slate-500 flex items-center justify-center">
                                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                    </div>
                                    <p class="text-sm font-semibold text-gray-700 dark:text-slate-300">Belum ada template ditemukan</p>
                                    <p class="text-xs text-gray-500 dark:text-slate-400">
                                        @if ($search !== '' || $statusFilter !== '')
                                            Coba ubah kata kunci pencarian atau reset filter status.
                                        @else
                                            Klik tombol <strong>Buat Template Baru</strong> untuk mulai mendesain surat penawaran.
                                        @endif
                                    </p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Mobile Card List --}}
        <div class="md:hidden divide-y divide-gray-100 dark:divide-slate-800 border-t border-gray-100 dark:border-slate-800">
            @forelse ($templates as $template)
                @php
                    $s = $template->settings ?? [];
                    $paperLabel = $s['paperLabel'] ?? 'A4';
                    $hasHf = !empty($s['showHeader']) || !empty($s['showFooter']);
                @endphp
                <div wire:key="tpl-card-{{ $template->id }}" class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <a href="{{ route($routePrefix . 'offering_letter_template.edit', $template->id) }}"
                               class="font-bold text-sm text-gray-900 dark:text-white hover:text-emerald-600 block truncate">
                                {{ $template->name }}
                            </a>
                            <p class="text-[11px] text-gray-500 dark:text-slate-400 mt-0.5">
                                {{ $template->employee_type ?: 'Semua Tipe' }} &bull; {{ $paperLabel }}@if ($hasHf) &bull; Header/Footer @endif
                            </p>
                        </div>
                        <button type="button" wire:click="toggleActive({{ $template->id }})"
                                class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold border shrink-0 {{ $template->is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/50 dark:text-[#93F514] dark:border-emerald-800/60' : 'bg-gray-100 text-gray-600 border-gray-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700' }}">
                            {{ $template->is_active ? 'Aktif' : 'Nonaktif' }}
                        </button>
                    </div>
                    <div class="flex items-center justify-between pt-1">
                        <span class="text-[11px] text-gray-500 dark:text-slate-400">Oleh {{ $template->creator?->name ?? '-' }}</span>
                        <div class="inline-flex items-center gap-1.5">
                            <button type="button" wire:click="duplicate({{ $template->id }})" title="Duplikat Template"
                                class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400 border border-sky-200/70 dark:border-sky-800/60 hover:bg-sky-100 dark:hover:bg-sky-900/40 transition cursor-pointer">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                </svg>
                            </button>
                            <x-admin.action-icon type="edit" :href="route($routePrefix . 'offering_letter_template.edit', $template->id)" title="Edit Template" class="w-8 h-8 border border-indigo-200/70 dark:border-indigo-800/60" />
                            <x-admin.action-icon type="delete" @click="openDeleteModal({{ \Illuminate\Support\Js::from(['id' => $template->id, 'name' => $template->name, 'meta' => ($template->employee_type ?: 'Semua Tipe') . ' • ' . $paperLabel]) }})" title="Hapus Template" class="w-8 h-8 border border-rose-200/70 dark:border-rose-800/60" />
                        </div>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-xs text-gray-500 dark:text-slate-400">Belum ada template Offering Letter.</div>
            @endforelse
        </div>

        @if ($templates->hasPages())
            <div class="px-5 py-4 border-t border-gray-100 dark:border-slate-800">
                {{ $templates->links() }}
            </div>
        @endif
    </div>
</div>

    <!-- Delete Confirmation Modal (Matching Admin Pages Design, Instant Alpine) -->
    <div x-show="showDeleteModal"
         style="display: none;"
         @click.self="closeDeleteModal()"
         @keydown.escape.window="if (showDeleteModal) closeDeleteModal()"
         class="fixed inset-0 !mt-0 z-[100] flex items-center justify-center bg-gray-900/60 dark:bg-black/70 backdrop-blur-sm p-4"
         role="dialog"
         aria-modal="true"
         aria-labelledby="modal-title-delete-template">
        <div class="bg-white dark:bg-slate-900 rounded-2xl text-left overflow-hidden shadow-xl max-w-sm w-full border border-gray-200 dark:border-slate-800">
            <div class="p-6 text-center">
                <div class="w-12 h-12 rounded-2xl bg-rose-50 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400 mx-auto flex items-center justify-center mb-4">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                </div>

                <h3 class="text-base font-bold text-gray-900 dark:text-white" id="modal-title-delete-template">
                    Hapus Template?
                </h3>

                <p class="text-xs text-gray-500 dark:text-gray-400 mt-2">
                    Apakah Anda yakin ingin menghapus template ini? Tindakan ini tidak dapat dibatalkan.
                </p>

                <div class="p-3 my-3 rounded-xl bg-gray-50 dark:bg-slate-800/70 border border-gray-200/60 dark:border-slate-700 text-xs flex items-center gap-3 text-left">
                    <div class="w-9 h-9 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200/70 dark:border-emerald-800/50 text-emerald-600 dark:text-[#93F514] flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <span class="font-bold text-gray-900 dark:text-white block truncate text-xs" x-text="deleteTarget.name"></span>
                        <span class="text-[10px] text-gray-400 block truncate" x-text="deleteTarget.meta"></span>
                    </div>
                </div>

                <div class="mt-6 flex items-center justify-center gap-3">
                    <button type="button" @click="closeDeleteModal()" :disabled="isDeleting"
                        class="px-4 py-2 text-xs font-semibold text-gray-700 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-800 rounded-xl transition cursor-pointer disabled:opacity-60">
                        Batal
                    </button>
                    <button type="button" @click="confirmDeleteModal()" :disabled="isDeleting"
                        class="px-5 py-2 text-xs font-bold text-white bg-rose-600 hover:bg-rose-500 rounded-xl shadow-md shadow-rose-500/20 transition flex items-center justify-center gap-2 disabled:opacity-60 disabled:cursor-not-allowed cursor-pointer">
                        <svg x-show="isDeleting" class="animate-spin w-3.5 h-3.5" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <span x-text="isDeleting ? 'Menghapus...' : 'Ya, Hapus Template'">Ya, Hapus Template</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
