<div class="space-y-6" x-data="{
    showFormModal: false,
    showDeleteModal: false,
    isSubmitting: false,
    form: {
        id: null,
        status: 'Reviewed',
        title: '',
        body: '',
        is_active: true,
    },
    deleteTarget: {
        id: null,
        title: '',
    },
    openCreateModal(defaultStatus = 'Reviewed') {
        this.form = {
            id: null,
            status: defaultStatus || 'Reviewed',
            title: '',
            body: '',
            is_active: true,
        };
        this.isSubmitting = false;
        this.showFormModal = true;
    },
    openEditModal(item) {
        this.form = {
            id: item.id,
            status: item.status || 'Reviewed',
            title: item.title || '',
            body: item.body || '',
            is_active: Boolean(item.is_active),
        };
        this.isSubmitting = false;
        this.showFormModal = true;
    },
    openDeleteModal(item) {
        this.deleteTarget = { id: item.id, title: item.title };
        this.isSubmitting = false;
        this.showDeleteModal = true;
    },
    submitForm() {
        this.isSubmitting = true;
        $wire.saveTemplate(
            this.form.id,
            this.form.status,
            this.form.title,
            this.form.body,
            0,
            Boolean(this.form.is_active)
        ).then((ok) => {
            this.isSubmitting = false;
            if (ok) {
                this.showFormModal = false;
            }
        }).catch(() => {
            this.isSubmitting = false;
        });
    },
    submitDelete() {
        if (!this.deleteTarget.id) return;
        this.isSubmitting = true;
        $wire.deleteTemplate(this.deleteTarget.id).then(() => {
            this.isSubmitting = false;
            this.showDeleteModal = false;
        }).catch(() => {
            this.isSubmitting = false;
        });
    }
}">
    @if (session('create') || session('update') || session('delete'))
        <div role="status"
             wire:key="tpl-flash-{{ hrtime(true) }}"
             x-data="{ show: true }"
             x-init="setTimeout(() => show = false, 4500)"
             x-show="show"
             x-transition.opacity.duration.300ms
             class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 flex items-center justify-between gap-3 text-xs font-semibold">
            <span>{{ session('create') ?? session('update') ?? session('delete') }}</span>
            <button type="button" @click="show = false" class="text-emerald-600 dark:text-emerald-300 hover:opacity-75 cursor-pointer">Tutup</button>
        </div>
    @endif

    <!-- Header & Filters -->
    <div class="bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h3 class="text-base sm:text-lg font-bold text-gray-900 dark:text-white">Master Template Pesan Status Lamaran</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                    Kelola beberapa variasi template pesan (Lolos Berkas, Lolos Ujian, Wawancara, Diterima, Ditolak) agar saat ubah status dan kirim email tinggal pilih &amp; klik.
                </p>
                <p class="text-[11px] text-indigo-600 dark:text-indigo-400 mt-1">
                    Variabel otomatis yang tersedia: <code class="px-1 py-0.5 rounded bg-indigo-50 dark:bg-indigo-950/60">{name}</code> (nama pelamar), <code class="px-1 py-0.5 rounded bg-indigo-50 dark:bg-indigo-950/60">{job}</code> (posisi), <code class="px-1 py-0.5 rounded bg-indigo-50 dark:bg-indigo-950/60">{days}</code> (batas hari tes).
                </p>
            </div>
            <button type="button" @click="openCreateModal('{{ $statusFilter ?: 'Reviewed' }}')"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white dark:bg-[#93F514] dark:hover:bg-[#82dc12] dark:text-black text-xs font-bold shadow-md transition shrink-0 cursor-pointer">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Tambah Template</span>
            </button>
        </div>

        <div class="pt-4 border-t border-gray-100 dark:border-slate-800 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-1.5">
                <button type="button" wire:click="$set('statusFilter', '')"
                        class="px-3 py-1.5 rounded-lg text-xs font-semibold transition cursor-pointer {{ $statusFilter === '' ? 'bg-indigo-600 text-white' : 'bg-gray-100 dark:bg-slate-800 text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-slate-700' }}">
                    Semua Status
                </button>
                @foreach ($statusLabels as $key => $label)
                    <button type="button" wire:click="$set('statusFilter', '{{ $key }}')"
                            class="px-3 py-1.5 rounded-lg text-xs font-semibold transition cursor-pointer {{ $statusFilter === $key ? 'bg-indigo-600 text-white' : 'bg-gray-100 dark:bg-slate-800 text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-slate-700' }}">
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            <div class="relative sm:w-64">
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari judul atau isi template..."
                       class="w-full pl-9 pr-3 py-2 text-xs rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
            </div>
        </div>
    </div>

    <!-- Table Card -->
    <div class="relative bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-800 rounded-2xl overflow-hidden shadow-sm">
        <x-table-loading-overlay target="search, statusFilter, perPage, previousPage, nextPage, gotoPage" />

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-gray-100 dark:border-slate-800 bg-gray-50/50 dark:bg-slate-800/30 text-[11px] font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider whitespace-nowrap">
                        <th class="py-3.5 px-4 sm:px-6">Status</th>
                        <th class="py-3.5 px-4">Nama Variasi</th>
                        <th class="py-3.5 px-4">Isi Pesan Template</th>
                        <th class="py-3.5 px-4 text-center">Aktif</th>
                        <th class="py-3.5 px-4 sm:px-6 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-800 text-xs">
                    @forelse ($templates as $tpl)
                        @php
                            $badgeStyle = match ($tpl->status) {
                                'Reviewed'    => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-800',
                                'Shortlisted' => 'bg-indigo-50 text-indigo-700 border-indigo-200 dark:bg-indigo-950/60 dark:text-indigo-300 dark:border-indigo-800',
                                'Interview'   => 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/60 dark:text-blue-300 dark:border-blue-800',
                                'Accepted'    => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800',
                                'Rejected'    => 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/60 dark:text-rose-300 dark:border-rose-800',
                                default       => 'bg-slate-50 text-slate-700 border-slate-200',
                            };
                        @endphp
                        <tr wire:key="tpl-row-{{ $tpl->id }}" class="hover:bg-gray-50/70 dark:hover:bg-slate-800/40 transition">
                            <td class="py-3.5 px-4 sm:px-6 whitespace-nowrap align-top">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-[11px] font-bold border {{ $badgeStyle }}">
                                    {{ $tpl->status_label }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 font-bold text-gray-900 dark:text-white align-top whitespace-nowrap">
                                {{ $tpl->title }}
                            </td>
                            <td class="py-3.5 px-4 text-gray-600 dark:text-gray-300 align-top max-w-md">
                                <p class="line-clamp-3 leading-relaxed">{{ $tpl->body }}</p>
                            </td>
                            <td class="py-3.5 px-4 text-center align-top">
                                <button type="button"
                                        wire:key="tpl-active-{{ $tpl->id }}-{{ $tpl->is_active ? '1' : '0' }}"
                                        wire:click="setTemplateActive({{ $tpl->id }}, {{ $tpl->is_active ? 'false' : 'true' }})"
                                        wire:loading.attr="disabled"
                                        wire:target="setTemplateActive({{ $tpl->id }}, {{ $tpl->is_active ? 'false' : 'true' }})"
                                        class="px-2.5 py-1 rounded-lg border text-[11px] font-bold transition cursor-pointer disabled:opacity-60 {{ $tpl->is_active ? 'bg-emerald-100 text-emerald-800 border-emerald-300 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-700' : 'bg-gray-100 text-gray-500 border-gray-200 dark:bg-slate-800 dark:text-gray-400 dark:border-slate-700' }}">
                                    {{ $tpl->is_active ? 'Aktif' : 'Nonaktif' }}
                                </button>
                            </td>
                            <td class="py-3.5 px-4 sm:px-6 text-right align-top whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <x-admin.action-icon type="edit" @click="openEditModal({{ json_encode($tpl) }})" title="Edit Template" />
                                    <x-admin.action-icon type="delete" @click="openDeleteModal({{ json_encode($tpl) }})" title="Hapus Template" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-10 px-4 text-center text-xs text-gray-500 dark:text-gray-400">
                                Belum ada template pesan yang cocok dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($templates->hasPages())
            <div class="p-4 border-t border-gray-100 dark:border-slate-800">
                {{ $templates->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Create / Edit Template -->
    <div x-show="showFormModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" @keydown.escape.window="showFormModal = false">
        <div class="flex items-center justify-center min-h-screen px-4 py-6">
            <div x-show="showFormModal" x-transition.opacity.duration.150ms @click="showFormModal = false" class="fixed inset-0 bg-gray-900/60 dark:bg-black/70 backdrop-blur-sm"></div>
            <div x-show="showFormModal" x-transition.scale.95.duration.150ms class="relative w-full max-w-lg bg-white dark:bg-slate-900 rounded-2xl shadow-2xl border border-gray-200 dark:border-slate-800 overflow-hidden p-6 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-gray-100 dark:border-slate-800">
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white" x-text="form.id ? 'Edit Template Pesan' : 'Tambah Template Pesan'"></h3>
                    <button type="button" @click="showFormModal = false" class="p-1.5 rounded-lg text-gray-400 hover:text-gray-600 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form @submit.prevent="submitForm()" class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1">
                            Kategori Status <span class="text-rose-500">*</span>
                        </label>
                        <select x-model="form.status" class="w-full px-3 py-2 text-xs rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                            @foreach ($statusLabels as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1">
                            Nama Variasi Template <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" x-model="form.title" required maxlength="120" placeholder="Contoh: Ramah & Apresiatif"
                               class="w-full px-3 py-2 text-xs rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                        @error('formTitle')
                            <p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1">
                            Isi Pesan Template <span class="text-rose-500">*</span>
                        </label>
                        <textarea rows="4" x-model="form.body" required maxlength="2000" placeholder="Tuliskan isi pesan yang akan otomatis muncul saat dipilih..."
                                  class="w-full px-3 py-2 text-xs rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:outline-none"></textarea>
                        <p class="text-[10.5px] text-gray-500 dark:text-slate-400 mt-1">
                            Opsional gunakan variabel: <code>{name}</code>, <code>{job}</code>, <code>{days}</code>.
                        </p>
                        @error('formBody')
                            <p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <label class="inline-flex items-center gap-2 text-xs font-medium text-gray-700 dark:text-slate-300 cursor-pointer">
                        <input type="checkbox" x-model="form.is_active" class="rounded text-emerald-600 focus:ring-emerald-500">
                        <span>Aktifkan template ini di pilihan pesan pelamar</span>
                    </label>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-gray-100 dark:border-slate-800">
                        <button type="button" @click="showFormModal = false" class="px-4 py-2 text-xs font-semibold text-gray-600 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-800 rounded-xl transition cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" :disabled="isSubmitting" class="px-4 py-2 text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-500 rounded-xl transition cursor-pointer disabled:opacity-60">
                            <span x-text="isSubmitting ? 'Menyimpan...' : 'Simpan Template'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Delete -->
    <div x-show="showDeleteModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" @keydown.escape.window="showDeleteModal = false">
        <div class="flex items-center justify-center min-h-screen px-4 py-6">
            <div x-show="showDeleteModal" x-transition.opacity.duration.150ms @click="showDeleteModal = false" class="fixed inset-0 bg-gray-900/60 dark:bg-black/70 backdrop-blur-sm"></div>
            <div x-show="showDeleteModal" x-transition.scale.95.duration.150ms class="relative w-full max-w-sm bg-white dark:bg-slate-900 rounded-2xl shadow-2xl border border-gray-200 dark:border-slate-800 overflow-hidden p-6 text-center space-y-4">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Hapus Template Pesan?</h3>
                <p class="text-xs text-gray-500 dark:text-slate-400">
                    Template "<strong x-text="deleteTarget.title"></strong>" akan dihapus dari Data Master.
                </p>
                <div class="flex items-center justify-center gap-2 pt-2">
                    <button type="button" @click="showDeleteModal = false" class="px-4 py-2 text-xs font-semibold text-gray-600 dark:text-slate-300 hover:bg-gray-100 rounded-xl cursor-pointer">
                        Batal
                    </button>
                    <button type="button" @click="submitDelete()" :disabled="isSubmitting" class="px-4 py-2 text-xs font-bold text-white bg-rose-600 hover:bg-rose-500 rounded-xl cursor-pointer disabled:opacity-60">
                        <span x-text="isSubmitting ? 'Menghapus...' : 'Ya, Hapus'"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
