<div x-data="{
    clientModalOpen: false,
    detailModalOpen: false,
    showSendModal: false,
    showDeleteModal: false,
    pdfMenu: {
        open: false,
        url: '',
        download: false,
        top: 0,
        left: 0
    },
    openPdfMenu(event, url, download = false) {
        const rect = event.currentTarget.getBoundingClientRect();
        const menuW = 196;
        const menuH = 148;
        const left = Math.max(12, Math.min(rect.right - menuW, window.innerWidth - menuW - 12));
        const spaceBelow = window.innerHeight - rect.bottom;
        const top = spaceBelow < menuH + 12
            ? Math.max(12, rect.top - menuH - 6)
            : rect.bottom + 6;
        if (this.pdfMenu.open && this.pdfMenu.url === url && this.pdfMenu.download === download) {
            this.pdfMenu.open = false;
            return;
        }
        this.pdfMenu = { open: true, url, download, top, left };
    },
    closePdfMenu() {
        this.pdfMenu.open = false;
    },
    pdfPaperUrl(paper) {
        if (!this.pdfMenu.url) return '#';
        const sep = this.pdfMenu.url.includes('?') ? '&' : '?';
        return this.pdfMenu.url + sep + (this.pdfMenu.download ? 'download=1&' : '') + 'paper=' + paper;
    },
    isSaving: false,
    isSending: false,
    isDeleting: false,
    defaultChecklist: [
        'Saya siap mulai bekerja pada tanggal yang tercantum.',
        'Saya menyetujui paket kompensasi/gaji yang ditawarkan.',
        'Saya menyetujui seluruh ketentuan dan peraturan perusahaan.'
    ],
    sendTarget: {
        id: null,
        candidate_name: '',
        candidate_email: '',
        initials: '',
        photo_url: '',
        letter_number: '',
        position_title: ''
    },
    deleteTarget: {
        id: null,
        candidate_name: '',
        initials: '',
        photo_url: '',
        letter_number: '',
        position_title: ''
    },
    form: {
        editingId: null,
        job_application_id: '',
        offering_letter_template_id: '',
        position_title: '',
        employee_type: 'permanent',
        department: '',
        salary_amount: '',
        benefits: '',
        join_date: '',
        contract_end_date: '',
        work_location: '',
        expired_at: '',
        notes: '',
        admin_sig_mode: 'none',
        admin_signature_data: '',
        save_as_default_signature: true,
        existing_admin_sig_url: '',
        saved_user_sig_url: '',
        checklist_questions: [],
        currentCandidateOption: null
    },
    detail: {
        id: null,
        letter_number: '',
        candidate_name: '-',
        position_title: '',
        employee_type_label: '',
        salary_formatted: '',
        join_date: '',
        contract_end_date: '',
        expired_at: '',
        status: '',
        status_label: '',
        checklist_items: [],
        rejection_reason: '',
        is_signed: false,
        signed_at: '',
        signed_ip: '',
        signature_url: '',
        admin_signature_url: '',
        pdf_url: ''
    },
    getEligibleMap() {
        try {
            return JSON.parse(this.$refs.eligibleData?.dataset.map || '{}');
        } catch (e) {
            return {};
        }
    },
    eligibleHasId(id) {
        if (!id) return false;
        const map = this.getEligibleMap();
        return Object.prototype.hasOwnProperty.call(map, String(id));
    },
    resetClientForm() {
        const defaultExp = this.$refs.eligibleData?.dataset.defaultExp || '';
        const userSigUrl = this.$refs.eligibleData?.dataset.userSigUrl || '';
        this.form = {
            editingId: null,
            job_application_id: '',
            offering_letter_template_id: '',
            position_title: '',
            employee_type: 'permanent',
            department: '',
            salary_amount: '',
            benefits: '',
            join_date: '',
            contract_end_date: '',
            work_location: '',
            expired_at: defaultExp,
            notes: '',
            admin_sig_mode: userSigUrl ? 'saved' : 'none',
            admin_signature_data: '',
            save_as_default_signature: true,
            existing_admin_sig_url: '',
            saved_user_sig_url: userSigUrl,
            checklist_questions: [...this.defaultChecklist],
            currentCandidateOption: null
        };
        if (this.$wire.adminSignatureUpload) {
            this.$wire.set('adminSignatureUpload', null);
        }
        window.dispatchEvent(new CustomEvent('reset-admin-sig-pad'));
    },
    openCreateInstant() {
        this.resetClientForm();
        this.isSaving = false;
        this.clientModalOpen = true;
        this.$nextTick(() => {
            if (this.$refs.candSelect) {
                this.$refs.candSelect.value = this.form.job_application_id;
            }
            window.dispatchEvent(new CustomEvent('init-admin-sig-pad'));
        });
    },
    openEditInstant(payload) {
        const questions = Array.isArray(payload.checklist_questions) && payload.checklist_questions.length
            ? [...payload.checklist_questions]
            : [...this.defaultChecklist];
        const userSigUrl = this.$refs.eligibleData?.dataset.userSigUrl || '';
        const existingSigUrl = payload.admin_signature_url || '';
        this.form = {
            editingId: payload.id,
            job_application_id: payload.job_application_id ? String(payload.job_application_id) : '',
            offering_letter_template_id: payload.offering_letter_template_id ? String(payload.offering_letter_template_id) : '',
            position_title: payload.position_title || '',
            employee_type: payload.employee_type || 'permanent',
            department: payload.department || '',
            salary_amount: payload.salary_amount !== null && payload.salary_amount !== undefined ? String(payload.salary_amount) : '',
            benefits: payload.benefits || '',
            join_date: payload.join_date || '',
            contract_end_date: payload.contract_end_date || '',
            work_location: payload.work_location || '',
            expired_at: payload.expired_at || '',
            notes: payload.notes || '',
            admin_sig_mode: existingSigUrl ? 'existing' : (userSigUrl ? 'saved' : 'none'),
            admin_signature_data: '',
            save_as_default_signature: true,
            existing_admin_sig_url: existingSigUrl,
            saved_user_sig_url: userSigUrl,
            checklist_questions: questions,
            currentCandidateOption: payload.job_application_id
                ? { id: String(payload.job_application_id), label: payload.candidate_label || '' }
                : null
        };
        if (this.$wire.adminSignatureUpload) {
            this.$wire.set('adminSignatureUpload', null);
        }
        window.dispatchEvent(new CustomEvent('reset-admin-sig-pad'));
        this.isSaving = false;
        this.clientModalOpen = true;
        this.$nextTick(() => {
            if (this.$refs.candSelect) {
                this.$refs.candSelect.value = this.form.job_application_id;
            }
            window.dispatchEvent(new CustomEvent('init-admin-sig-pad'));
        });
    },
    onCandidateChange() {
        const selectedId = String(this.form.job_application_id || '');
        if (!selectedId) {
            if (!this.form.editingId) {
                this.form.position_title = '';
                this.form.employee_type = 'permanent';
                this.form.department = '';
                this.form.contract_end_date = '';
                this.form.work_location = '';
            }
            return;
        }
        const map = this.getEligibleMap();
        const item = map[selectedId];
        if (item) {
            this.form.position_title = item.position_title || '';
            this.form.employee_type = item.employee_type || 'permanent';
            if (this.form.employee_type === 'permanent') {
                this.form.contract_end_date = '';
            }
            this.form.department = item.department || '';
            this.form.work_location = item.work_location || '';
        }
    },
    applyDurationPreset(months) {
        const baseStr = this.form.join_date || new Date().toISOString().slice(0, 10);
        if (!this.form.join_date) {
            this.form.join_date = baseStr;
        }
        const parts = baseStr.split('-').map(Number);
        const dt = new Date(parts[0], parts[1] - 1, parts[2]);
        dt.setMonth(dt.getMonth() + Number(months));
        const y = dt.getFullYear();
        const m = String(dt.getMonth() + 1).padStart(2, '0');
        const d = String(dt.getDate()).padStart(2, '0');
        this.form.contract_end_date = `${y}-${m}-${d}`;
    },
    addChecklistInstant() {
        this.form.checklist_questions.push('');
    },
    removeChecklistInstant(idx) {
        if (this.form.checklist_questions.length > 1) {
            this.form.checklist_questions.splice(idx, 1);
        }
    },
    closeCreateModal() {
        if (this.isSaving) return;
        this.clientModalOpen = false;
        if (this.$wire.showCreateModal) {
            this.$wire.set('showCreateModal', false);
        }
    },
    async submitForm(sendNow) {
        if (this.isSaving) return;
        this.isSaving = true;
        try {
            const ok = await this.$wire.saveFromForm(this.form, sendNow);
            if (ok) {
                this.clientModalOpen = false;
                this.resetClientForm();
            }
        } finally {
            this.isSaving = false;
        }
    },
    viewDetailInstant(payload) {
        this.detail = payload;
        this.detailModalOpen = true;
    },
    closeDetailModal() {
        this.detailModalOpen = false;
        if (this.$wire.showDetailModal) {
            this.$wire.set('showDetailModal', false);
        }
    },
    openSendModal(payload) {
        this.sendTarget = {
            id: payload.id,
            candidate_name: payload.candidate_name || 'Pelamar',
            candidate_email: payload.candidate_email || '',
            initials: payload.initials || 'OL',
            photo_url: payload.photo_url || '',
            letter_number: payload.letter_number || '',
            position_title: payload.position_title || ''
        };
        this.isSending = false;
        this.showSendModal = true;
    },
    closeSendModal() {
        if (this.isSending) return;
        this.showSendModal = false;
    },
    async confirmSendModal() {
        if (this.isSending || !this.sendTarget.id) return;
        this.isSending = true;
        try {
            await this.$wire.sendOffering(this.sendTarget.id);
            this.showSendModal = false;
        } finally {
            this.isSending = false;
        }
    },
    openDeleteModal(payload) {
        this.deleteTarget = {
            id: payload.id,
            candidate_name: payload.candidate_name || 'Pelamar',
            initials: payload.initials || 'OL',
            photo_url: payload.photo_url || '',
            letter_number: payload.letter_number || '',
            position_title: payload.position_title || ''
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
            await this.$wire.deleteOffering(this.deleteTarget.id);
            this.showDeleteModal = false;
        } finally {
            this.isDeleting = false;
        }
    }
}">
<div wire:key="eligible-map-data"
     x-ref="eligibleData"
     data-map='@json($eligibleMap)'
     data-default-exp="{{ now()->addDays(7)->format('Y-m-d\TH:i') }}"
     data-user-sig-url="{{ $savedAdminSignatureUrl ?? '' }}"
     class="hidden"></div>
<div class="space-y-6">
    @if (! empty($flashSuccess))
        <div wire:key="offering-flash-success-{{ hrtime(true) }}"
             x-data="{ show: true }"
             x-init="setTimeout(() => show = false, 5000)"
             x-show="show"
             x-transition.opacity.duration.300ms
             class="flex items-center justify-between gap-3 p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-emerald-700 dark:text-emerald-300 text-xs font-semibold shadow-sm">
            <div class="flex items-center gap-3">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>{{ $flashSuccess }}</span>
            </div>
            <button type="button" @click="show = false" class="text-emerald-500 hover:text-emerald-700 dark:hover:text-emerald-200 cursor-pointer shrink-0">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    @endif
    @if (! empty($flashError))
        <div wire:key="offering-flash-error-{{ hrtime(true) }}"
             x-data="{ show: true }"
             x-init="setTimeout(() => show = false, 6000)"
             x-show="show"
             x-transition.opacity.duration.300ms
             class="flex items-center justify-between gap-3 p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 text-rose-700 dark:text-rose-300 text-xs font-semibold shadow-sm">
            <div class="flex items-center gap-3">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>{{ $flashError }}</span>
            </div>
            <button type="button" @click="show = false" class="text-rose-500 hover:text-rose-700 dark:hover:text-rose-200 cursor-pointer shrink-0">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    @endif

    <!-- Top Summary Stat Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3.5 sm:gap-4">
        <!-- Total -->
        <div wire:click="$set('statusFilter', '')"
             class="cursor-pointer p-4 rounded-2xl bg-white dark:bg-slate-900 border {{ $statusFilter === '' ? 'border-indigo-400 dark:border-indigo-500 ring-1 ring-indigo-400/30' : 'border-gray-100 dark:border-slate-800' }} shadow-sm flex items-center justify-between hover:border-indigo-200 dark:hover:border-indigo-700 transition">
            <div>
                <p class="text-[11px] font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Total Surat</p>
                <h3 class="text-xl sm:text-2xl font-black text-gray-900 dark:text-white mt-1">{{ $stats['total'] }}</h3>
            </div>
            <div class="w-10 h-10 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
            </div>
        </div>

        <!-- Draft -->
        <div wire:click="$set('statusFilter', 'draft')"
             class="cursor-pointer p-4 rounded-2xl bg-white dark:bg-slate-900 border {{ $statusFilter === 'draft' ? 'border-blue-400 dark:border-blue-500 ring-1 ring-blue-400/30' : 'border-blue-100 dark:border-blue-900/30' }} shadow-sm flex items-center justify-between hover:border-blue-300 transition">
            <div>
                <p class="text-[11px] font-semibold text-blue-600 dark:text-blue-400 uppercase tracking-wider">Draft</p>
                <h3 class="text-xl sm:text-2xl font-black text-blue-600 dark:text-blue-400 mt-1">{{ $stats['draft'] }}</h3>
            </div>
            <div class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                </svg>
            </div>
        </div>

        <!-- Menunggu Respon -->
        <div wire:click="$set('statusFilter', 'sent')"
             class="cursor-pointer p-4 rounded-2xl bg-white dark:bg-slate-900 border {{ $statusFilter === 'sent' ? 'border-amber-400 dark:border-amber-500 ring-1 ring-amber-400/30' : 'border-amber-100 dark:border-amber-900/30' }} shadow-sm flex items-center justify-between hover:border-amber-300 transition">
            <div>
                <p class="text-[11px] font-semibold text-amber-600 dark:text-amber-400 uppercase tracking-wider">Menunggu</p>
                <h3 class="text-xl sm:text-2xl font-black text-amber-600 dark:text-amber-400 mt-1">{{ $stats['sent'] }}</h3>
            </div>
            <div class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>

        <!-- Diterima -->
        <div wire:click="$set('statusFilter', 'accepted')"
             class="cursor-pointer p-4 rounded-2xl bg-white dark:bg-slate-900 border {{ $statusFilter === 'accepted' ? 'border-emerald-400 dark:border-emerald-500 ring-1 ring-emerald-400/30' : 'border-emerald-100 dark:border-emerald-900/30' }} shadow-sm flex items-center justify-between hover:border-emerald-300 transition">
            <div>
                <p class="text-[11px] font-semibold text-emerald-600 dark:text-emerald-400 uppercase tracking-wider">Diterima</p>
                <h3 class="text-xl sm:text-2xl font-black text-emerald-600 dark:text-emerald-400 mt-1">{{ $stats['accepted'] }}</h3>
            </div>
            <div class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>

        <!-- Ditolak -->
        <div wire:click="$set('statusFilter', 'rejected')"
             class="cursor-pointer p-4 rounded-2xl bg-white dark:bg-slate-900 border {{ $statusFilter === 'rejected' ? 'border-rose-400 dark:border-rose-500 ring-1 ring-rose-400/30' : 'border-rose-100 dark:border-rose-900/30' }} shadow-sm flex items-center justify-between col-span-2 sm:col-span-1 hover:border-rose-300 transition">
            <div>
                <p class="text-[11px] font-semibold text-rose-600 dark:text-rose-400 uppercase tracking-wider">Ditolak</p>
                <h3 class="text-xl sm:text-2xl font-black text-rose-600 dark:text-rose-400 mt-1">{{ $stats['rejected'] }}</h3>
            </div>
            <div class="w-10 h-10 rounded-xl bg-rose-50 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>
    </div>

    <!-- Card 1: Header, Action & Filter Toolbar -->
    <div class="bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-800 rounded-2xl overflow-hidden shadow-sm p-5 sm:p-6 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h3 class="text-base sm:text-lg font-bold text-gray-900 dark:text-white">Daftar Offering Letter</h3>
                <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">Buat, kirim penawaran kerja, dan pantau tanda tangan digital kandidat yang lolos wawancara.</p>
            </div>

            <button type="button" @click="openCreateInstant()"
                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white shadow-md shadow-emerald-600/20 dark:bg-[#93F514] dark:hover:bg-[#82dc12] dark:text-black dark:shadow-[#93F514]/20 text-xs font-bold transition active:scale-95 shrink-0 cursor-pointer">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Buat Offering Letter</span>
            </button>
        </div>

        <!-- Filter & Search Row -->
        <div class="pt-4 border-t border-gray-100 dark:border-slate-800 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 flex-1">
                <!-- Search Input -->
                <div class="relative w-full sm:w-80">
                    <input type="text" wire:model.live.debounce.300ms="search"
                        placeholder="Cari nomor surat, nama pelamar, atau posisi..."
                        class="w-full pl-9 pr-4 py-2.5 text-xs rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-800 dark:text-gray-200 placeholder-gray-400 focus:ring-2 focus:ring-indigo-500 focus:outline-none transition">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                </div>

                <!-- Status Filter Pills -->
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="text-[11px] font-bold text-gray-400 uppercase mr-1">Status:</span>
                    <button type="button" wire:click="$set('statusFilter', '')"
                        class="px-2.5 py-1 text-[11px] font-semibold rounded-lg transition cursor-pointer {{ $statusFilter === '' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white dark:bg-slate-800 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-slate-700 hover:bg-gray-100 dark:hover:bg-slate-700' }}">
                        Semua
                    </button>
                    <button type="button" wire:click="$set('statusFilter', 'draft')"
                        class="px-2.5 py-1 text-[11px] font-semibold rounded-lg transition cursor-pointer {{ $statusFilter === 'draft' ? 'bg-blue-600 text-white shadow-xs' : 'bg-white dark:bg-slate-800 text-blue-700 dark:text-blue-400 border border-blue-200 dark:border-blue-800/60 hover:bg-blue-50 dark:hover:bg-blue-950/40' }}">
                        Draft
                    </button>
                    <button type="button" wire:click="$set('statusFilter', 'sent')"
                        class="px-2.5 py-1 text-[11px] font-semibold rounded-lg transition cursor-pointer {{ $statusFilter === 'sent' ? 'bg-amber-500 text-white shadow-xs' : 'bg-white dark:bg-slate-800 text-amber-700 dark:text-amber-400 border border-amber-200 dark:border-amber-800/60 hover:bg-amber-50 dark:hover:bg-amber-950/40' }}">
                        Menunggu Respon
                    </button>
                    <button type="button" wire:click="$set('statusFilter', 'accepted')"
                        class="px-2.5 py-1 text-[11px] font-semibold rounded-lg transition cursor-pointer {{ $statusFilter === 'accepted' ? 'bg-emerald-600 text-white shadow-xs' : 'bg-white dark:bg-slate-800 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800/60 hover:bg-emerald-50 dark:hover:bg-emerald-950/40' }}">
                        Diterima
                    </button>
                    <button type="button" wire:click="$set('statusFilter', 'rejected')"
                        class="px-2.5 py-1 text-[11px] font-semibold rounded-lg transition cursor-pointer {{ $statusFilter === 'rejected' ? 'bg-rose-600 text-white shadow-xs' : 'bg-white dark:bg-slate-800 text-rose-700 dark:text-rose-400 border border-rose-200 dark:border-rose-800/60 hover:bg-rose-50 dark:hover:bg-rose-950/40' }}">
                        Ditolak
                    </button>
                </div>
            </div>

            @if ($search || $statusFilter)
                <button type="button" wire:click="resetFilters"
                    class="text-xs font-semibold text-rose-600 dark:text-rose-400 hover:underline inline-flex items-center gap-1 cursor-pointer self-start lg:self-auto">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                    <span>Reset Filter</span>
                </button>
            @endif
        </div>
    </div>

    <!-- Card 2: Data Table Section -->
    <div class="relative bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-800 rounded-2xl overflow-hidden shadow-sm">
        <x-table-loading-overlay target="search, statusFilter, resetFilters, previousPage, nextPage, gotoPage" />

        <!-- Desktop Table -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-gray-200 dark:border-slate-800 bg-gray-50/50 dark:bg-slate-800/50 text-[11px] font-bold text-gray-500 dark:text-slate-400 uppercase tracking-wider">
                        <th class="px-6 py-4">No. Surat</th>
                        <th class="px-6 py-4">Kandidat &amp; Posisi</th>
                        <th class="px-6 py-4">Kompensasi</th>
                        <th class="px-6 py-4">Join Date &amp; Batas Respon</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-800/60 text-gray-700 dark:text-slate-300">
                    @forelse ($offerings as $item)
                        @php
                            $profile = $item->jobApplication?->applicantProfile;
                            $applicantUser = $item->jobApplication?->user;
                            $candidateName = $profile?->full_name ?? $applicantUser?->name ?? 'Pelamar';
                            $candidateInitials = strtoupper(substr($candidateName, 0, 2));
                            $photoUrl = $profile?->photo
                                ? (\Illuminate\Support\Str::startsWith($profile->photo, ['http://', 'https://']) ? $profile->photo : asset('storage/' . $profile->photo))
                                : $applicantUser?->avatar_url;

                            $badge = match(true) {
                                $item->status === 'accepted' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-[#93F514] dark:border-emerald-800/60',
                                $item->status === 'rejected' => 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-400 dark:border-rose-900/60',
                                $item->isExpired() || $item->status === 'expired' => 'bg-slate-100 text-slate-600 border-slate-300 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
                                $item->status === 'sent' => 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60',
                                default => 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60',
                            };

                            $editPayload = [
                                'id' => $item->id,
                                'job_application_id' => $item->job_application_id,
                                'offering_letter_template_id' => $item->offering_letter_template_id ? (string) $item->offering_letter_template_id : '',
                                'candidate_label' => $candidateName . ' — ' . ($item->position_title ?: '-'),
                                'position_title' => $item->position_title,
                                'employee_type' => $item->effective_employee_type,
                                'department' => $item->department ?? '',
                                'salary_amount' => (string) $item->salary_amount,
                                'benefits' => $item->benefits ?? '',
                                'join_date' => $item->join_date ? $item->join_date->format('Y-m-d') : '',
                                'contract_end_date' => $item->contract_end_date ? $item->contract_end_date->format('Y-m-d') : '',
                                'work_location' => $item->work_location ?? '',
                                'expired_at' => $item->expired_at ? $item->expired_at->format('Y-m-d\TH:i') : '',
                                'notes' => $item->notes ?? '',
                                'admin_signature_url' => $item->admin_signature_path ? asset('storage/' . $item->admin_signature_path) : '',
                                'checklist_questions' => collect($item->checklist_items ?? [])->pluck('question')->filter()->values()->all(),
                            ];

                            $detailPayload = [
                                'id' => $item->id,
                                'letter_number' => $item->letter_number,
                                'candidate_name' => $candidateName,
                                'position_title' => $item->position_title,
                                'employee_type_label' => $item->employee_type_label,
                                'salary_formatted' => 'Rp ' . number_format($item->salary_amount, 0, ',', '.'),
                                'join_date' => $item->join_date ? $item->join_date->format('d M Y') : '-',
                                'contract_end_date' => $item->contract_end_date ? $item->contract_end_date->format('d M Y') : '',
                                'expired_at' => $item->expired_at ? $item->expired_at->format('d M Y H:i') : '-',
                                'status' => $item->status,
                                'status_label' => $item->status_label,
                                'checklist_items' => $item->checklist_items ?? [],
                                'rejection_reason' => $item->rejection_reason ?? '',
                                'is_signed' => $item->isSigned(),
                                'signed_at' => $item->signed_at ? $item->signed_at->format('d M Y H:i') : '',
                                'signed_ip' => $item->signed_ip ?? '',
                                'signature_url' => $item->signature_path ? asset('storage/' . $item->signature_path) : '',
                                'admin_signature_url' => $item->admin_signature_path ? asset('storage/' . $item->admin_signature_path) : '',
                                'pdf_url' => route('offering_letter.download', $item->id),
                            ];

                            $sendPayload = [
                                'id' => $item->id,
                                'candidate_name' => $candidateName,
                                'candidate_email' => $applicantUser?->email ?? '',
                                'initials' => $candidateInitials,
                                'photo_url' => $photoUrl ?: '',
                                'letter_number' => $item->letter_number,
                                'position_title' => $item->position_title,
                            ];

                            $deletePayload = [
                                'id' => $item->id,
                                'candidate_name' => $candidateName,
                                'initials' => $candidateInitials,
                                'photo_url' => $photoUrl ?: '',
                                'letter_number' => $item->letter_number,
                                'position_title' => $item->position_title,
                            ];
                        @endphp
                        <tr wire:key="offering-row-{{ $item->id }}" class="hover:bg-gray-50/80 dark:hover:bg-slate-800/40 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="font-mono text-[11px] font-semibold px-2 py-1 rounded-lg bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-slate-300 border border-gray-200 dark:border-slate-700">
                                    {{ $item->letter_number }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="relative w-9 h-9 shrink-0">
                                        @if ($photoUrl)
                                            <img src="{{ $photoUrl }}" alt="{{ $candidateName }}" class="w-9 h-9 rounded-full object-cover border border-gray-200 dark:border-slate-700" onerror="this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.style.display='flex';">
                                            <div class="hidden w-9 h-9 rounded-full bg-slate-100 dark:bg-[#14203A] border border-slate-200 dark:border-[#1D2E54] text-slate-800 dark:text-[#93F514] font-bold text-xs items-center justify-center">
                                                {{ $candidateInitials }}
                                            </div>
                                        @else
                                            <div class="w-9 h-9 rounded-full bg-slate-100 dark:bg-[#14203A] border border-slate-200 dark:border-[#1D2E54] text-slate-800 dark:text-[#93F514] font-bold text-xs flex items-center justify-center">
                                                {{ $candidateInitials }}
                                            </div>
                                        @endif
                                    </div>
                                    <div>
                                        <span class="font-semibold text-gray-900 dark:text-white block">{{ $candidateName }}</span>
                                        <span class="text-[11px] text-gray-500 dark:text-slate-400 block">
                                            {{ $item->position_title }}
                                            @if ($item->department)
                                                • {{ $item->department }}
                                            @endif
                                        </span>
                                        <span class="text-[10.5px] text-slate-500 dark:text-slate-400 block">
                                            {{ $item->employee_type_label }}
                                            @if ($item->contract_end_date)
                                                (s/d {{ $item->contract_end_date->format('d M Y') }})
                                            @endif
                                        </span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="font-bold text-gray-900 dark:text-white block">Rp {{ number_format($item->salary_amount, 0, ',', '.') }}</span>
                                <span class="text-[11px] text-gray-500 dark:text-slate-400">{{ $item->work_location ?: '-' }}</span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="font-medium text-gray-900 dark:text-white block">Masuk: {{ $item->join_date->format('d M Y') }}</span>
                                <span class="text-[11px] text-gray-500 dark:text-slate-400">Exp: {{ $item->expired_at->format('d M Y, H:i') }}</span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-1 text-[11px] font-semibold rounded-full border {{ $badge }}">
                                    {{ $item->status_label }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <button type="button" @click='viewDetailInstant(@json($detailPayload))' title="Lihat Detail"
                                        class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-[11px] font-semibold transition cursor-pointer">
                                        Detail
                                    </button>
                                    @if ($item->status === 'draft')
                                        <button type="button" @click='openSendModal(@json($sendPayload))' title="Kirim ke Pelamar"
                                            class="px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-[11px] font-semibold transition cursor-pointer">
                                            Kirim
                                        </button>
                                    @endif
                                    @if ($item->status === 'accepted')
                                        <button type="button"
                                            @click.stop="openPdfMenu($event, '{{ route('offering_letter.download', $item->id) }}', false)"
                                            title="Pilih ukuran kertas PDF (A4, F4, Letter)"
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white dark:bg-[#93F514] dark:hover:bg-[#82dc12] dark:text-black text-[11px] font-bold transition cursor-pointer">
                                            <span>PDF</span>
                                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" />
                                            </svg>
                                        </button>
                                    @endif
                                    @if ($item->status !== 'accepted')
                                        <x-admin.action-icon type="edit" @click="openEditInstant({{ \Illuminate\Support\Js::from($editPayload) }})" title="Edit Offering" />
                                        <x-admin.action-icon type="delete" @click="openDeleteModal({{ \Illuminate\Support\Js::from($deletePayload) }})" title="Hapus" />
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center">
                                <div class="flex flex-col items-center justify-center text-gray-400 dark:text-slate-500 space-y-2">
                                    <svg class="w-10 h-10 opacity-60" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    <p class="text-sm font-semibold text-gray-600 dark:text-slate-300">Belum ada data Offering Letter</p>
                                    <p class="text-xs">Klik tombol "Buat Offering Letter" untuk mengirim penawaran kerja kepada pelamar.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Mobile Card View -->
        <div class="md:hidden divide-y divide-gray-100 dark:divide-slate-800">
            @forelse ($offerings as $item)
                @php
                    $profile = $item->jobApplication?->applicantProfile;
                    $applicantUser = $item->jobApplication?->user;
                    $candidateName = $profile?->full_name ?? $applicantUser?->name ?? 'Pelamar';
                @endphp
                <div wire:key="offering-mobile-{{ $item->id }}" class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <span class="font-mono text-[10px] text-gray-500 dark:text-slate-400">{{ $item->letter_number }}</span>
                            <h4 class="text-sm font-bold text-gray-900 dark:text-white">{{ $candidateName }}</h4>
                            <p class="text-xs text-gray-500 dark:text-slate-400">{{ $item->position_title }}</p>
                        </div>
                        <span class="px-2.5 py-1 text-[10px] font-semibold rounded-full bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-slate-300">
                            {{ $item->status_label }}
                        </span>
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-xs text-gray-600 dark:text-slate-300">
                        <div><span class="text-gray-400 block text-[10px]">Gaji</span>Rp {{ number_format($item->salary_amount, 0, ',', '.') }}</div>
                        <div><span class="text-gray-400 block text-[10px]">Join Date</span>{{ $item->join_date->format('d M Y') }}</div>
                    </div>
                    <div class="flex flex-wrap gap-2 pt-1">
                        @php
                            $mobileCandidateInitials = strtoupper(substr($candidateName, 0, 2));
                            $mobilePhotoUrl = $profile?->photo
                                ? (\Illuminate\Support\Str::startsWith($profile->photo, ['http://', 'https://']) ? $profile->photo : asset('storage/' . $profile->photo))
                                : $applicantUser?->avatar_url;

                            $mobileSendPayload = [
                                'id' => $item->id,
                                'candidate_name' => $candidateName,
                                'candidate_email' => $applicantUser?->email ?? '',
                                'initials' => $mobileCandidateInitials,
                                'photo_url' => $mobilePhotoUrl ?: '',
                                'letter_number' => $item->letter_number,
                                'position_title' => $item->position_title,
                            ];

                            $mobileDetailPayload = [
                                'id' => $item->id,
                                'letter_number' => $item->letter_number,
                                'candidate_name' => $candidateName,
                                'position_title' => $item->position_title,
                                'employee_type_label' => $item->employee_type_label,
                                'salary_formatted' => 'Rp ' . number_format($item->salary_amount, 0, ',', '.'),
                                'join_date' => $item->join_date ? $item->join_date->format('d M Y') : '-',
                                'contract_end_date' => $item->contract_end_date ? $item->contract_end_date->format('d M Y') : '',
                                'expired_at' => $item->expired_at ? $item->expired_at->format('d M Y H:i') : '-',
                                'status' => $item->status,
                                'status_label' => $item->status_label,
                                'checklist_items' => $item->checklist_items ?? [],
                                'rejection_reason' => $item->rejection_reason ?? '',
                                'is_signed' => $item->isSigned(),
                                'signed_at' => $item->signed_at ? $item->signed_at->format('d M Y H:i') : '',
                                'signed_ip' => $item->signed_ip ?? '',
                                'signature_url' => $item->signature_path ? asset('storage/' . $item->signature_path) : '',
                                'admin_signature_url' => $item->admin_signature_path ? asset('storage/' . $item->admin_signature_path) : '',
                                'pdf_url' => route('offering_letter.download', $item->id),
                            ];
                        @endphp
                        <button type="button" @click='viewDetailInstant(@json($mobileDetailPayload))' class="px-3 py-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-xs font-semibold text-slate-700 dark:text-slate-200 cursor-pointer">Detail</button>
                        @if ($item->status === 'draft')
                            <button type="button" @click='openSendModal(@json($mobileSendPayload))' class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-semibold transition cursor-pointer">Kirim</button>
                        @endif
                        @if ($item->status === 'accepted')
                            <button type="button"
                                @click.stop="openPdfMenu($event, '{{ route('offering_letter.download', $item->id) }}', false)"
                                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-semibold cursor-pointer">
                                <span>PDF</span>
                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>
                        @endif
                        @if ($item->status !== 'accepted')
                            @php
                                $mobileCandidateInitials = strtoupper(substr($candidateName, 0, 2));
                                $mobilePhotoUrl = $profile?->photo
                                    ? (\Illuminate\Support\Str::startsWith($profile->photo, ['http://', 'https://']) ? $profile->photo : asset('storage/' . $profile->photo))
                                    : $applicantUser?->avatar_url;
                                $mobileEditPayload = [
                                    'id' => $item->id,
                                    'job_application_id' => $item->job_application_id,
                                    'offering_letter_template_id' => $item->offering_letter_template_id ? (string) $item->offering_letter_template_id : '',
                                    'candidate_label' => $candidateName . ' — ' . ($item->position_title ?: '-'),
                                    'position_title' => $item->position_title,
                                    'employee_type' => $item->effective_employee_type,
                                    'department' => $item->department ?? '',
                                    'salary_amount' => (string) $item->salary_amount,
                                    'benefits' => $item->benefits ?? '',
                                    'join_date' => $item->join_date ? $item->join_date->format('Y-m-d') : '',
                                    'contract_end_date' => $item->contract_end_date ? $item->contract_end_date->format('Y-m-d') : '',
                                    'work_location' => $item->work_location ?? '',
                                    'expired_at' => $item->expired_at ? $item->expired_at->format('Y-m-d\TH:i') : '',
                                    'notes' => $item->notes ?? '',
                                    'admin_signature_url' => $item->admin_signature_path ? asset('storage/' . $item->admin_signature_path) : '',
                                    'checklist_questions' => collect($item->checklist_items ?? [])->pluck('question')->filter()->values()->all(),
                                ];
                                $mobileDeletePayload = [
                                    'id' => $item->id,
                                    'candidate_name' => $candidateName,
                                    'initials' => $mobileCandidateInitials,
                                    'photo_url' => $mobilePhotoUrl ?: '',
                                    'letter_number' => $item->letter_number,
                                    'position_title' => $item->position_title,
                                ];
                            @endphp
                            <div class="ml-auto flex items-center gap-1.5">
                                <x-admin.action-icon type="edit" @click="openEditInstant({{ \Illuminate\Support\Js::from($mobileEditPayload) }})" title="Edit Offering" />
                                <x-admin.action-icon type="delete" @click="openDeleteModal({{ \Illuminate\Support\Js::from($mobileDeletePayload) }})" title="Hapus" />
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-xs text-gray-500 dark:text-slate-400">Belum ada data Offering Letter.</div>
            @endforelse
        </div>

        @if ($offerings->hasPages())
            <div class="p-4 border-t border-gray-200 dark:border-slate-800">
                {{ $offerings->links() }}
            </div>
        @endif
    </div>
</div>

    <!-- Create / Edit Modal (Instant Alpine + Click Outside Close) -->
    <div x-show="clientModalOpen || $wire.showCreateModal"
         style="display: none;"
         @click.self="closeCreateModal()"
         @keydown.escape.window="if (clientModalOpen || $wire.showCreateModal) closeCreateModal()"
         class="fixed inset-0 !mt-0 z-[100] flex items-center justify-center bg-slate-950/60 backdrop-blur-xs p-4">
        <div class="bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-800 rounded-2xl max-w-2xl w-full shadow-2xl max-h-[88vh] flex flex-col overflow-hidden">
            <!-- Fixed Modal Header -->
            <div class="shrink-0 flex items-center justify-between border-b border-gray-200 dark:border-slate-800 px-6 py-4 bg-white dark:bg-slate-900">
                <div>
                    <h2 class="text-base sm:text-lg font-bold text-gray-900 dark:text-white"
                        x-text="form.editingId ? 'Edit Offering Letter' : 'Buat Offering Letter Baru'">
                        Buat Offering Letter Baru
                    </h2>
                    <p class="text-xs text-gray-500 dark:text-slate-400">Lengkapi rincian penawaran kerja dan poin persetujuan untuk pelamar.</p>
                </div>
                <button type="button" @click="closeCreateModal()" class="p-1.5 rounded-lg text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-slate-800 transition text-lg leading-none cursor-pointer">&times;</button>
            </div>

            <!-- Scrollable Modal Body -->
            <div class="flex-1 overflow-y-auto p-6">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1.5">Pilih Kandidat Lolos Wawancara *</label>
                        <select x-ref="candSelect" wire:key="offering-candidate-select" x-model="form.job_application_id" @change="onCandidateChange()" class="w-full rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-300 dark:border-slate-700 text-gray-900 dark:text-white text-xs px-3 py-2.5 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 focus:outline-none">
                            <option value="">-- Pilih Kandidat Lolos Wawancara --</option>
                            @foreach ($eligibleApplications as $app)
                                @php
                                    $appName = $app->applicantProfile?->full_name ?? $app->user?->name ?? 'Pelamar';
                                @endphp
                                <option wire:key="cand-opt-{{ $app->id }}" value="{{ $app->id }}">{{ $appName }} — {{ $app->job->title ?? '-' }} ({{ $app->status_label }})</option>
                            @endforeach
                            <template x-if="form.editingId && form.currentCandidateOption && !eligibleHasId(form.currentCandidateOption.id)">
                                <option :value="form.currentCandidateOption.id"
                                        :selected="String(form.job_application_id) === String(form.currentCandidateOption.id)"
                                        x-text="form.currentCandidateOption.label"></option>
                            </template>
                        </select>
                        @if ($eligibleApplications->isEmpty())
                            <span x-show="!form.editingId" class="text-[11px] text-amber-600 dark:text-amber-400 mt-1 block">Belum ada kandidat yang berstatus Lolos Wawancara (Diterima) atau semua kandidat yang lolos sudah memiliki Offering Letter.</span>
                        @else
                            <span class="text-[11px] text-gray-500 dark:text-slate-400 mt-1 block">Memilih kandidat akan mengisi data Posisi / Jabatan, Departemen, dan Lokasi Kerja secara otomatis dari lamaran pelamar.</span>
                        @endif
                        @error('job_application_id') <span class="text-[11px] text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1.5">
                            Template Offering Letter (Opsional)
                        </label>
                        <select x-model="form.offering_letter_template_id"
                                class="w-full rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-300 dark:border-slate-700 text-gray-900 dark:text-white text-xs px-3 py-2.5 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 focus:outline-none">
                            <option value="">-- Gunakan Layout Default --</option>
                            @foreach ($templates as $tpl)
                                <option value="{{ $tpl->id }}">{{ $tpl->name }} {{ $tpl->employee_type ? '(' . $tpl->employee_type . ')' : '' }}</option>
                            @endforeach
                        </select>
                        <span class="text-[11px] text-gray-500 dark:text-slate-400 mt-1 block">Jika dipilih, isi dokumen akan otomatis mengikuti template DOCX-like dengan variabel kandidat.</span>
                    </div>

                    <div x-show="Boolean(form.job_application_id)" style="display: none;"
                         class="sm:col-span-2 flex items-start gap-2.5 px-3.5 py-2.5 rounded-xl bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800/60 text-blue-800 dark:text-blue-200 text-[11px] leading-relaxed">
                        <svg class="w-4 h-4 text-blue-600 dark:text-blue-400 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>
                            <strong>Pengingat:</strong> Data <strong>Posisi / Jabatan</strong>, <strong>Departemen</strong>, dan <strong>Lokasi Kerja</strong> di bawah ini telah diisi otomatis dari data lamaran pelamar. Silakan periksa kembali atau ubah jika diperlukan.
                        </span>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300">Posisi / Jabatan *</label>
                            <span x-show="Boolean(form.job_application_id)" style="display: none;" class="px-1.5 py-0.5 rounded bg-blue-50 dark:bg-blue-950/50 text-blue-700 dark:text-blue-300 border border-blue-200/80 dark:border-blue-800/60 text-[10px] font-semibold">Diisi otomatis</span>
                        </div>
                        <input type="text" x-model="form.position_title" class="w-full rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-300 dark:border-slate-700 text-gray-900 dark:text-white text-xs px-3 py-2.5 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 focus:outline-none">
                        @error('position_title') <span class="text-[11px] text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300">Departemen</label>
                            <span x-show="Boolean(form.job_application_id)" style="display: none;" class="px-1.5 py-0.5 rounded bg-blue-50 dark:bg-blue-950/50 text-blue-700 dark:text-blue-300 border border-blue-200/80 dark:border-blue-800/60 text-[10px] font-semibold">Diisi otomatis</span>
                        </div>
                        <input type="text" x-model="form.department" class="w-full rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-300 dark:border-slate-700 text-gray-900 dark:text-white text-xs px-3 py-2.5 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 focus:outline-none">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1.5">Status Hubungan Kerja *</label>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                            @foreach ([
                                'permanent'  => ['label' => 'Karyawan Tetap', 'sub' => 'PKWTT'],
                                'contract'   => ['label' => 'Karyawan Kontrak', 'sub' => 'PKWT'],
                                'probation'  => ['label' => 'Probation', 'sub' => 'Masa Percobaan'],
                                'internship' => ['label' => 'Magang', 'sub' => 'Internship'],
                            ] as $empVal => $empMeta)
                                <label class="relative p-2.5 rounded-xl border cursor-pointer transition text-left"
                                    :class="form.employee_type === '{{ $empVal }}'
                                        ? 'border-emerald-500 bg-emerald-50/70 dark:bg-emerald-950/30 dark:border-[#93F514] ring-1 ring-emerald-500/40'
                                        : 'border-gray-200 dark:border-slate-700 bg-gray-50/60 dark:bg-slate-800/60 hover:border-gray-300 dark:hover:border-slate-600'">
                                    <input type="radio" value="{{ $empVal }}" x-model="form.employee_type"
                                        @change="if (form.employee_type === 'permanent') form.contract_end_date = ''"
                                        class="sr-only">
                                    <span class="block text-xs font-bold text-gray-900 dark:text-white">{{ $empMeta['label'] }}</span>
                                    <span class="block text-[10px] text-gray-500 dark:text-slate-400 mt-0.5">{{ $empMeta['sub'] }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error('employee_type') <span class="text-[11px] text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1.5">Gaji Pokok (Rp) *</label>
                        <input type="number" x-model="form.salary_amount" placeholder="Contoh: 6500000" class="w-full rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-300 dark:border-slate-700 text-gray-900 dark:text-white text-xs px-3 py-2.5 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 focus:outline-none">
                        @error('salary_amount') <span class="text-[11px] text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1.5">Tanggal Mulai Kerja *</label>
                        <input type="date" x-model="form.join_date"
                            @change="if (form.contract_end_date && form.join_date && form.contract_end_date <= form.join_date) form.contract_end_date = ''"
                            class="w-full rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-300 dark:border-slate-700 text-gray-900 dark:text-white text-xs px-3 py-2.5 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 focus:outline-none [color-scheme:light] dark:[color-scheme:dark]">
                        @error('join_date') <span class="text-[11px] text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div x-show="form.employee_type !== 'permanent'" style="display: none;" class="sm:col-span-2 p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300">
                                Tanggal Berakhir Kontrak / Periode
                                <span x-show="form.employee_type === 'contract' || form.employee_type === 'internship'" class="text-rose-500">*</span>
                                <span x-show="form.employee_type === 'probation'" class="text-gray-400 dark:text-slate-500 font-normal">(opsional)</span>
                            </label>
                            <div class="flex items-center gap-1.5">
                                <button type="button" @click="applyDurationPreset(3)" class="px-2 py-0.5 rounded-lg text-[10px] font-semibold bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-gray-700 dark:text-slate-300 hover:border-emerald-500 cursor-pointer">+3 Bln</button>
                                <button type="button" @click="applyDurationPreset(6)" class="px-2 py-0.5 rounded-lg text-[10px] font-semibold bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-gray-700 dark:text-slate-300 hover:border-emerald-500 cursor-pointer">+6 Bln</button>
                                <button type="button" @click="applyDurationPreset(12)" class="px-2 py-0.5 rounded-lg text-[10px] font-semibold bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-gray-700 dark:text-slate-300 hover:border-emerald-500 cursor-pointer">+1 Thn</button>
                            </div>
                        </div>
                        <input type="date" x-model="form.contract_end_date" :min="form.join_date"
                            class="w-full rounded-xl bg-white dark:bg-slate-900 border border-gray-300 dark:border-slate-700 text-gray-900 dark:text-white text-xs px-3 py-2.5 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 focus:outline-none [color-scheme:light] dark:[color-scheme:dark]">
                        <p class="text-[11px] text-gray-500 dark:text-slate-400">
                            <span x-show="form.employee_type === 'contract'">Wajib diisi untuk Karyawan Kontrak (PKWT), meskipun lowongan bertipe Full-time.</span>
                            <span x-show="form.employee_type === 'internship'">Wajib diisi untuk program Magang / Internship.</span>
                            <span x-show="form.employee_type === 'probation'">Umumnya 3 bulan; kosongkan jika masa percobaan tidak dibatasi tanggal tetap.</span>
                        </p>
                        @error('contract_end_date') <span class="text-[11px] text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300">Lokasi Kerja</label>
                            <span x-show="Boolean(form.job_application_id)" style="display: none;" class="px-1.5 py-0.5 rounded bg-blue-50 dark:bg-blue-950/50 text-blue-700 dark:text-blue-300 border border-blue-200/80 dark:border-blue-800/60 text-[10px] font-semibold">Diisi otomatis</span>
                        </div>
                        <input type="text" x-model="form.work_location" class="w-full rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-300 dark:border-slate-700 text-gray-900 dark:text-white text-xs px-3 py-2.5 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1.5">Batas Waktu Respon *</label>
                        <input type="datetime-local" x-model="form.expired_at" class="w-full rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-300 dark:border-slate-700 text-gray-900 dark:text-white text-xs px-3 py-2.5 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 focus:outline-none [color-scheme:light] dark:[color-scheme:dark]">
                        @error('expired_at') <span class="text-[11px] text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1.5">Tunjangan &amp; Benefit</label>
                        <textarea x-model="form.benefits" rows="4" class="w-full min-h-[110px] resize-y rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-300 dark:border-slate-700 text-gray-900 dark:text-white text-xs leading-relaxed px-3.5 py-2.5 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 focus:outline-none" placeholder="BPJS Kesehatan, BPJS Ketenagakerjaan, Uang Makan, dll."></textarea>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1.5">Catatan Tambahan</label>
                        <textarea x-model="form.notes" rows="4" class="w-full min-h-[110px] resize-y rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-300 dark:border-slate-700 text-gray-900 dark:text-white text-xs leading-relaxed px-3.5 py-2.5 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 focus:outline-none" placeholder="Catatan opsional untuk pelamar..."></textarea>
                    </div>

                    <div class="sm:col-span-2">
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300">Checklist Persetujuan Pelamar *</label>
                            <button type="button" @click="addChecklistInstant()" class="text-xs text-emerald-600 dark:text-[#93F514] font-semibold hover:underline cursor-pointer">+ Tambah Poin</button>
                        </div>
                        <div class="space-y-2">
                            <template x-for="(q, idx) in form.checklist_questions" :key="idx">
                                <div class="flex gap-2">
                                    <input type="text" x-model="form.checklist_questions[idx]" class="flex-1 rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-300 dark:border-slate-700 text-gray-900 dark:text-white text-xs px-3 py-2 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 focus:outline-none">
                                    <button type="button" x-show="form.checklist_questions.length > 1" @click="removeChecklistInstant(idx)" class="px-3 rounded-xl border border-rose-200 dark:border-rose-800/60 bg-rose-50 dark:bg-rose-950/40 text-rose-500 hover:text-rose-700 font-bold cursor-pointer">&times;</button>
                                </div>
                            </template>
                        </div>
                        @error('checklist_questions') <span class="text-[11px] text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <!-- Admin / Creator Digital Signature Section -->
                    <div class="sm:col-span-2 pt-2 border-t border-gray-200 dark:border-slate-800 space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300">Tanda Tangan Penerbit (Pihak Perusahaan)</label>
                                <p class="text-[11px] text-gray-500 dark:text-slate-400">Opsional. Ditampilkan pada sisi perusahaan di Offering Letter &amp; PDF.</p>
                            </div>
                        </div>

                        <div class="flex flex-wrap gap-1.5">
                            <button type="button" x-show="form.existing_admin_sig_url" @click="form.admin_sig_mode = 'existing'"
                                :class="form.admin_sig_mode === 'existing' ? 'bg-emerald-600 text-white border-emerald-600 dark:bg-[#93F514] dark:text-black dark:border-[#93F514]' : 'bg-gray-50 dark:bg-slate-800 text-gray-700 dark:text-slate-300 border-gray-200 dark:border-slate-700'"
                                class="px-3 py-1.5 rounded-lg border text-[11px] font-semibold transition cursor-pointer">
                                TTD Surat Saat Ini
                            </button>
                            <button type="button" x-show="form.saved_user_sig_url && form.saved_user_sig_url !== form.existing_admin_sig_url" @click="form.admin_sig_mode = 'saved'"
                                :class="form.admin_sig_mode === 'saved' ? 'bg-emerald-600 text-white border-emerald-600 dark:bg-[#93F514] dark:text-black dark:border-[#93F514]' : 'bg-gray-50 dark:bg-slate-800 text-gray-700 dark:text-slate-300 border-gray-200 dark:border-slate-700'"
                                class="px-3 py-1.5 rounded-lg border text-[11px] font-semibold transition cursor-pointer">
                                Gunakan TTD Tersimpan Akun
                            </button>
                            <button type="button" @click="form.admin_sig_mode = 'draw'; $nextTick(() => window.dispatchEvent(new CustomEvent('init-admin-sig-pad')))"
                                :class="form.admin_sig_mode === 'draw' ? 'bg-emerald-600 text-white border-emerald-600 dark:bg-[#93F514] dark:text-black dark:border-[#93F514]' : 'bg-gray-50 dark:bg-slate-800 text-gray-700 dark:text-slate-300 border-gray-200 dark:border-slate-700'"
                                class="px-3 py-1.5 rounded-lg border text-[11px] font-semibold transition cursor-pointer">
                                Gambar TTD
                            </button>
                            <button type="button" @click="form.admin_sig_mode = 'upload'"
                                :class="form.admin_sig_mode === 'upload' ? 'bg-emerald-600 text-white border-emerald-600 dark:bg-[#93F514] dark:text-black dark:border-[#93F514]' : 'bg-gray-50 dark:bg-slate-800 text-gray-700 dark:text-slate-300 border-gray-200 dark:border-slate-700'"
                                class="px-3 py-1.5 rounded-lg border text-[11px] font-semibold transition cursor-pointer">
                                Upload Foto TTD
                            </button>
                            <button type="button" @click="form.admin_sig_mode = 'none'"
                                :class="form.admin_sig_mode === 'none' ? 'bg-slate-700 text-white border-slate-700' : 'bg-gray-50 dark:bg-slate-800 text-gray-600 dark:text-slate-400 border-gray-200 dark:border-slate-700'"
                                class="px-3 py-1.5 rounded-lg border text-[11px] font-semibold transition cursor-pointer">
                                Tanpa Gambar TTD
                            </button>
                        </div>

                        <div x-show="form.admin_sig_mode === 'existing' && form.existing_admin_sig_url" style="display: none;"
                             class="p-3 rounded-xl bg-gray-50 dark:bg-slate-800/60 border border-gray-200 dark:border-slate-700 flex items-center gap-3">
                            <img :src="form.existing_admin_sig_url" alt="TTD Perusahaan" class="h-16 bg-white rounded-lg border border-gray-200 p-1.5">
                            <p class="text-[11px] text-gray-600 dark:text-slate-300">Menggunakan tanda tangan yang sudah tersimpan pada Offering Letter ini.</p>
                        </div>

                        <div x-show="form.admin_sig_mode === 'saved' && form.saved_user_sig_url" style="display: none;"
                             class="p-3 rounded-xl bg-emerald-50/60 dark:bg-emerald-950/20 border border-emerald-200 dark:border-emerald-800/60 flex items-center gap-3">
                            <img :src="form.saved_user_sig_url" alt="TTD Tersimpan Akun" class="h-16 bg-white rounded-lg border border-emerald-200 p-1.5">
                            <div class="text-[11px]">
                                <p class="font-semibold text-emerald-700 dark:text-[#93F514]">TTD Tersimpan Akun Siap Digunakan</p>
                                <p class="text-gray-500 dark:text-slate-400">Otomatis dipakai dari profil akun {{ auth()->user()->name ?? 'Admin' }}.</p>
                            </div>
                        </div>

                        <div x-show="form.admin_sig_mode === 'draw'" style="display: none;" wire:ignore
                             x-data="{
                                pad: null,
                                loadError: false,
                                setupCanvas() {
                                    const canvas = this.$refs.adminCanvas;
                                    if (!canvas || typeof window.SignaturePad === 'undefined') return;
                                    if (canvas.offsetWidth === 0) return;
                                    const ratio = Math.max(window.devicePixelRatio || 1, 1);
                                    const targetW = Math.round(canvas.offsetWidth * ratio);
                                    const targetH = Math.round(canvas.offsetHeight * ratio);
                                    if (this.pad && Math.abs(canvas.width - targetW) <= 2) return;
                                    canvas.width = targetW;
                                    canvas.height = targetH;
                                    canvas.getContext('2d').scale(ratio, ratio);
                                    this.pad = new window.SignaturePad(canvas, {
                                        backgroundColor: 'rgb(255, 255, 255)',
                                        penColor: 'rgb(15, 23, 42)'
                                    });
                                    this.pad.addEventListener('endStroke', () => {
                                        form.admin_signature_data = this.pad.toDataURL('image/png');
                                    });
                                },
                                init() {
                                    const ensureLib = () => {
                                        if (typeof window.SignaturePad !== 'undefined') {
                                            this.$nextTick(() => this.setupCanvas());
                                            return;
                                        }
                                        let script = document.getElementById('signature-pad-cdn');
                                        if (!script) {
                                            script = document.createElement('script');
                                            script.id = 'signature-pad-cdn';
                                            script.src = 'https://cdn.jsdelivr.net/npm/signature_pad@4.1.7/dist/signature_pad.umd.min.js';
                                            script.async = true;
                                            script.onload = () => this.$nextTick(() => this.setupCanvas());
                                            script.onerror = () => { this.loadError = true; };
                                            document.head.appendChild(script);
                                        } else {
                                            script.addEventListener('load', () => this.$nextTick(() => this.setupCanvas()));
                                        }
                                    };
                                    ensureLib();
                                    window.addEventListener('init-admin-sig-pad', () => this.$nextTick(() => ensureLib()));
                                    window.addEventListener('reset-admin-sig-pad', () => {
                                        if (this.pad) this.pad.clear();
                                    });
                                },
                                clearPad() {
                                    if (this.pad) this.pad.clear();
                                    form.admin_signature_data = '';
                                }
                             }"
                             class="space-y-2">
                            <div class="relative border-2 border-dashed border-gray-300 dark:border-slate-600 rounded-xl bg-white overflow-hidden">
                                <canvas x-ref="adminCanvas"
                                        style="cursor: url(&quot;data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='24' height='24' viewBox='0 0 24 24'%3E%3Cpath d='M3 21l3.75-.75L20.5 6.5a2.12 2.12 0 0 0-3-3L3.75 17.25L3 21z' fill='%230f172a' stroke='%23ffffff' stroke-width='1.6' stroke-linejoin='round'/%3E%3C/svg%3E&quot;) 3 21, default;"
                                        class="w-full h-36 touch-none block"></canvas>
                                <div class="pointer-events-none absolute bottom-2 left-3 text-[10px] font-medium text-slate-400">
                                    Goreskan tanda tangan penerbit / HR di area ini
                                </div>
                            </div>
                            <template x-if="loadError">
                                <p class="text-[11px] text-amber-600">Gagal memuat kanvas tanda tangan. Silakan gunakan tab &quot;Upload Foto TTD&quot;.</p>
                            </template>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <label class="inline-flex items-center gap-2 text-[11px] text-gray-600 dark:text-slate-300 cursor-pointer">
                                    <input type="checkbox" x-model="form.save_as_default_signature" class="rounded border-gray-300 dark:border-slate-600 text-emerald-600 focus:ring-emerald-500">
                                    <span>Simpan sebagai TTD default akun saya</span>
                                </label>
                                <button type="button" @click="clearPad()" class="px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-gray-100 dark:bg-slate-800 text-gray-600 dark:text-slate-300 hover:text-rose-600 cursor-pointer">
                                    Hapus / Ulangi TTD
                                </button>
                            </div>
                        </div>

                        <div x-show="form.admin_sig_mode === 'upload'" style="display: none;"
                             class="space-y-2.5 p-3.5 rounded-xl border-2 border-dashed border-gray-300 dark:border-slate-700 bg-gray-50/50 dark:bg-slate-800/40">
                            <input type="file" wire:model="adminSignatureUpload" accept="image/png,image/jpeg,.png,.jpg,.jpeg"
                                   class="block w-full text-xs text-gray-500 dark:text-slate-300 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-emerald-600 file:text-white hover:file:bg-emerald-500 cursor-pointer">
                            <p class="text-[11px] text-gray-400 dark:text-slate-400">Format PNG, JPG, JPEG (maks. 2 MB). Disarankan PNG latar transparan/putih.</p>

                            <div wire:loading wire:target="adminSignatureUpload" class="text-[11px] font-semibold text-emerald-600 dark:text-[#93F514]">
                                Mengunggah foto tanda tangan...
                            </div>

                            @if ($adminSignatureUpload && ! $errors->has('adminSignatureUpload'))
                                @php
                                    $adminPreviewUrl = null;
                                    try {
                                        if (method_exists($adminSignatureUpload, 'isPreviewable') && $adminSignatureUpload->isPreviewable()) {
                                            $adminPreviewUrl = $adminSignatureUpload->temporaryUrl();
                                        }
                                    } catch (\Throwable $e) {
                                        $adminPreviewUrl = null;
                                    }
                                @endphp
                                <div class="flex items-center gap-3 pt-1">
                                    @if ($adminPreviewUrl)
                                        <img src="{{ $adminPreviewUrl }}" alt="Preview TTD Admin" class="h-16 border border-gray-200 rounded-lg p-1 bg-white">
                                    @endif
                                    <div class="text-[11px] space-y-1">
                                        <p class="font-semibold text-emerald-700 dark:text-[#93F514]">Foto TTD siap disimpan</p>
                                        <button type="button" wire:click="$set('adminSignatureUpload', null)" class="text-rose-600 dark:text-rose-400 font-semibold hover:underline cursor-pointer">
                                            Hapus &amp; Pilih Ulang
                                        </button>
                                    </div>
                                </div>
                            @endif

                            <label class="inline-flex items-center gap-2 text-[11px] text-gray-600 dark:text-slate-300 cursor-pointer pt-1">
                                <input type="checkbox" x-model="form.save_as_default_signature" class="rounded border-gray-300 dark:border-slate-600 text-emerald-600 focus:ring-emerald-500">
                                <span>Simpan sebagai TTD default akun saya</span>
                            </label>
                        </div>

                        <div x-show="form.admin_sig_mode === 'none'" style="display: none;"
                             class="p-2.5 rounded-xl bg-gray-50 dark:bg-slate-800/50 border border-gray-200 dark:border-slate-700 text-[11px] text-gray-500 dark:text-slate-400">
                            PDF akan menampilkan blok <strong>Otorisasi Elektronik Resmi</strong> tanpa gambar tanda tangan.
                        </div>

                        @error('adminSignature') <span class="text-[11px] text-rose-500 block">{{ $message }}</span> @enderror
                        @error('adminSignatureUpload') <span class="text-[11px] text-rose-500 block">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>

            <!-- Fixed Modal Footer -->
            <div class="shrink-0 flex flex-wrap justify-end gap-2 px-6 py-4 border-t border-gray-200 dark:border-slate-800 bg-gray-50/70 dark:bg-slate-900">
                <button type="button" @click="closeCreateModal()" :disabled="isSaving" class="px-4 py-2 text-xs font-semibold rounded-xl border border-gray-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-gray-700 dark:text-slate-300 hover:bg-gray-50 dark:hover:bg-slate-700 disabled:opacity-60 cursor-pointer">Batal</button>
                <button type="button" @click="submitForm(false)" :disabled="isSaving" class="px-4 py-2 text-xs font-semibold rounded-xl bg-slate-700 hover:bg-slate-800 disabled:opacity-60 text-white cursor-pointer" x-text="isSaving ? 'Menyimpan...' : 'Simpan Draft'">Simpan Draft</button>
                <button type="button" @click="submitForm(true)" :disabled="isSaving" class="px-4 py-2 text-xs font-bold rounded-xl bg-emerald-600 hover:bg-emerald-500 disabled:opacity-60 text-white dark:bg-[#93F514] dark:hover:bg-[#82dc12] dark:text-black cursor-pointer" x-text="isSaving ? 'Memproses...' : 'Simpan & Kirim Email'">Simpan &amp; Kirim Email</button>
            </div>
        </div>
    </div>

    <!-- Detail Modal (Instant Alpine + Click Outside Close) -->
    <div x-show="detailModalOpen"
         style="display: none;"
         @click.self="closeDetailModal()"
         @keydown.escape.window="if (detailModalOpen) closeDetailModal()"
         class="fixed inset-0 !mt-0 z-[100] flex items-center justify-center bg-slate-950/60 backdrop-blur-xs p-4">
        <div class="bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-800 rounded-2xl max-w-xl w-full shadow-2xl max-h-[88vh] flex flex-col overflow-hidden">
            <!-- Fixed Modal Header -->
            <div class="shrink-0 flex items-center justify-between border-b border-gray-200 dark:border-slate-800 px-6 py-4 bg-white dark:bg-slate-900">
                <div>
                    <h2 class="text-base sm:text-lg font-bold text-gray-900 dark:text-white">Detail Offering Letter</h2>
                    <p class="text-xs font-mono text-gray-500 dark:text-slate-400" x-text="detail.letter_number"></p>
                </div>
                <button type="button" @click="closeDetailModal()" class="p-1.5 rounded-lg text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-slate-800 transition text-lg leading-none cursor-pointer">&times;</button>
            </div>

            <!-- Scrollable Modal Body -->
            <div class="flex-1 overflow-y-auto p-6 space-y-4">
                <div class="grid grid-cols-2 gap-3 text-xs text-gray-700 dark:text-slate-300 bg-gray-50 dark:bg-slate-800/60 p-4 rounded-xl border border-gray-100 dark:border-slate-800">
                    <div><span class="text-gray-400 block text-[10px]">Pelamar</span><strong class="text-gray-900 dark:text-white" x-text="detail.candidate_name"></strong></div>
                    <div><span class="text-gray-400 block text-[10px]">Posisi</span><strong class="text-gray-900 dark:text-white" x-text="detail.position_title"></strong></div>
                    <div><span class="text-gray-400 block text-[10px]">Status Hubungan Kerja</span><strong class="text-gray-900 dark:text-white" x-text="detail.employee_type_label || '-'"></strong></div>
                    <div><span class="text-gray-400 block text-[10px]">Gaji Pokok</span><strong class="text-emerald-600 dark:text-[#93F514]" x-text="detail.salary_formatted"></strong></div>
                    <div><span class="text-gray-400 block text-[10px]">Join Date</span><strong class="text-gray-900 dark:text-white" x-text="detail.join_date"></strong></div>
                    <div x-show="detail.contract_end_date"><span class="text-gray-400 block text-[10px]">Berakhir Kontrak / Periode</span><strong class="text-gray-900 dark:text-white" x-text="detail.contract_end_date"></strong></div>
                    <div><span class="text-gray-400 block text-[10px]">Batas Respon</span><strong class="text-gray-900 dark:text-white" x-text="detail.expired_at"></strong></div>
                    <div><span class="text-gray-400 block text-[10px]">Status</span><strong class="text-gray-900 dark:text-white" x-text="detail.status_label"></strong></div>
                </div>

                <div x-show="detail.checklist_items && detail.checklist_items.length > 0" class="space-y-1.5">
                    <p class="text-xs font-semibold text-gray-700 dark:text-slate-300">Checklist Persetujuan:</p>
                    <ul class="space-y-1 text-xs text-gray-600 dark:text-slate-400">
                        <template x-for="(chk, cIdx) in (detail.checklist_items || [])" :key="cIdx">
                            <li class="flex items-center gap-2">
                                <span :class="chk.agreed ? 'text-emerald-500' : 'text-gray-400'" x-text="chk.agreed ? '☑' : '☐'"></span>
                                <span x-text="chk.question || ''"></span>
                            </li>
                        </template>
                    </ul>
                </div>

                <div x-show="detail.status === 'rejected' && detail.rejection_reason" class="p-3 rounded-xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/60 text-rose-700 dark:text-rose-300 text-xs">
                    <strong>Alasan Penolakan:</strong> <span x-text="detail.rejection_reason"></span>
                </div>

                <div x-show="detail.admin_signature_url || detail.is_signed"
                     class="grid grid-cols-1 gap-3"
                     :class="(detail.admin_signature_url && detail.is_signed) ? 'sm:grid-cols-2' : ''">
                    <div x-show="detail.admin_signature_url" class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 space-y-2">
                        <p class="text-[11px] font-semibold text-gray-700 dark:text-slate-300">TTD Penerbit (Perusahaan)</p>
                        <div class="h-16 bg-white rounded-lg border overflow-hidden inline-flex items-center justify-center px-3">
                            <img :src="detail.admin_signature_url" alt="TTD Perusahaan" class="h-full w-auto object-contain scale-125">
                        </div>
                    </div>

                    <div x-show="detail.is_signed" class="p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800/60 space-y-2">
                        <p class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-300">
                            Ditandatangani <span x-text="detail.signed_at"></span> (IP: <span x-text="detail.signed_ip"></span>)
                        </p>
                        <div x-show="detail.signature_url" class="h-16 bg-white rounded-lg border overflow-hidden inline-flex items-center justify-center px-3">
                            <img :src="detail.signature_url" alt="Tanda Tangan" class="h-full w-auto object-contain scale-125">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Fixed Modal Footer -->
            <div class="shrink-0 flex flex-wrap justify-end gap-2 px-6 py-4 border-t border-gray-200 dark:border-slate-800 bg-gray-50/70 dark:bg-slate-900">
                <button type="button" x-show="detail.status === 'accepted'"
                    @click.stop="openPdfMenu($event, detail.pdf_url, false)"
                    class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white dark:bg-[#93F514] dark:hover:bg-[#82dc12] dark:text-black transition cursor-pointer">
                    <span>Preview PDF</span>
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>
                <button type="button" x-show="detail.status === 'accepted'"
                    @click.stop="openPdfMenu($event, detail.pdf_url, true)"
                    class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold rounded-xl border border-emerald-200 dark:border-emerald-800/60 bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-[#93F514] hover:bg-emerald-100 transition cursor-pointer">
                    <span>Unduh PDF</span>
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>
                <button type="button" @click="closeDetailModal()" class="px-4 py-2 text-xs font-semibold rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-gray-700 dark:text-slate-300 hover:bg-gray-50 dark:hover:bg-slate-700 cursor-pointer">Tutup</button>
            </div>
        </div>
    </div>

    <!-- Send Confirmation Modal (Instant Alpine) -->
    <div x-show="showSendModal"
         style="display: none;"
         @click.self="closeSendModal()"
         @keydown.escape.window="if (showSendModal) closeSendModal()"
         class="fixed inset-0 !mt-0 z-[100] flex items-center justify-center bg-gray-900/60 dark:bg-black/70 backdrop-blur-sm p-4"
         role="dialog"
         aria-modal="true"
         aria-labelledby="modal-title-send-offering">
        <div class="bg-white dark:bg-slate-900 rounded-2xl text-left overflow-hidden shadow-xl max-w-sm w-full border border-gray-200 dark:border-slate-800">
            <div class="p-6 text-center">
                <div class="w-12 h-12 rounded-2xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-[#93F514] mx-auto flex items-center justify-center mb-4">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                    </svg>
                </div>

                <h3 class="text-base font-bold text-gray-900 dark:text-white" id="modal-title-send-offering">
                    Kirim Offering Letter?
                </h3>

                <p class="text-xs text-gray-500 dark:text-gray-400 mt-2">
                    Apakah Anda yakin ingin mengirim Offering Letter ke pelamar berikut? Email notifikasi penawaran kerja akan langsung dikirimkan.
                </p>

                <div class="p-3 my-3 rounded-xl bg-gray-50 dark:bg-slate-800/70 border border-gray-200/60 dark:border-slate-700 text-xs flex items-center gap-3 text-left">
                    <template x-if="sendTarget.photo_url">
                        <img :src="sendTarget.photo_url" :alt="sendTarget.candidate_name" class="w-9 h-9 rounded-full object-cover border border-gray-200 dark:border-slate-700 shrink-0 shadow-xs">
                    </template>
                    <template x-if="!sendTarget.photo_url">
                        <div class="w-9 h-9 rounded-full bg-slate-100 dark:bg-[#14203A] border border-slate-200 dark:border-[#1D2E54] text-slate-800 dark:text-[#93F514] font-bold text-xs flex items-center justify-center shrink-0 shadow-2xs">
                            <span x-text="sendTarget.initials"></span>
                        </div>
                    </template>
                    <div class="min-w-0">
                        <span class="font-bold text-gray-900 dark:text-white block truncate text-xs" x-text="sendTarget.candidate_name"></span>
                        <span x-show="sendTarget.candidate_email" class="text-[11px] text-emerald-700 dark:text-[#93F514] font-medium block truncate" x-text="sendTarget.candidate_email"></span>
                        <span class="text-[10px] text-gray-400 block truncate" x-text="(sendTarget.letter_number ? sendTarget.letter_number + ' • ' : '') + (sendTarget.position_title || 'Offering Letter')"></span>
                    </div>
                </div>

                <div class="mt-6 flex items-center justify-center gap-3">
                    <button type="button" @click="closeSendModal()" :disabled="isSending"
                        class="px-4 py-2 text-xs font-semibold text-gray-700 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-800 rounded-xl transition cursor-pointer disabled:opacity-60">
                        Batal
                    </button>
                    <button type="button" @click="confirmSendModal()" :disabled="isSending"
                        class="px-5 py-2 text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-500 dark:bg-[#93F514] dark:hover:bg-[#82dc12] dark:text-black rounded-xl shadow-md shadow-emerald-500/20 transition flex items-center justify-center gap-2 disabled:opacity-60 disabled:cursor-not-allowed cursor-pointer">
                        <svg x-show="isSending" class="animate-spin w-3.5 h-3.5" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <span x-text="isSending ? 'Mengirim...' : 'Ya, Kirim Sekarang'">Ya, Kirim Sekarang</span>
                    </button>
                </div>
            </div>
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
         aria-labelledby="modal-title-delete-offering">
        <div class="bg-white dark:bg-slate-900 rounded-2xl text-left overflow-hidden shadow-xl max-w-sm w-full border border-gray-200 dark:border-slate-800">
            <div class="p-6 text-center">
                <div class="w-12 h-12 rounded-2xl bg-rose-50 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400 mx-auto flex items-center justify-center mb-4">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                </div>

                <h3 class="text-base font-bold text-gray-900 dark:text-white" id="modal-title-delete-offering">
                    Hapus Offering Letter?
                </h3>

                <p class="text-xs text-gray-500 dark:text-gray-400 mt-2">
                    Apakah Anda yakin ingin menghapus Offering Letter ini? Tindakan ini tidak dapat dibatalkan.
                </p>

                <div class="p-3 my-3 rounded-xl bg-gray-50 dark:bg-slate-800/70 border border-gray-200/60 dark:border-slate-700 text-xs flex items-center gap-3 text-left">
                    <template x-if="deleteTarget.photo_url">
                        <img :src="deleteTarget.photo_url" :alt="deleteTarget.candidate_name" class="w-9 h-9 rounded-full object-cover border border-gray-200 dark:border-slate-700 shrink-0 shadow-xs">
                    </template>
                    <template x-if="!deleteTarget.photo_url">
                        <div class="w-9 h-9 rounded-full bg-slate-100 dark:bg-[#14203A] border border-slate-200 dark:border-[#1D2E54] text-slate-800 dark:text-[#93F514] font-bold text-xs flex items-center justify-center shrink-0 shadow-2xs">
                            <span x-text="deleteTarget.initials"></span>
                        </div>
                    </template>
                    <div class="min-w-0">
                        <span class="font-bold text-gray-900 dark:text-white block truncate text-xs" x-text="deleteTarget.candidate_name"></span>
                        <span class="text-[10px] text-gray-400 block truncate" x-text="(deleteTarget.letter_number ? deleteTarget.letter_number + ' • ' : '') + (deleteTarget.position_title || 'Offering Letter')"></span>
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
                        <span x-text="isDeleting ? 'Menghapus...' : 'Ya, Hapus Offering'">Ya, Hapus Offering</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Floating PDF Paper Size Dropdown (A4, F4, Letter) -->
    <div x-show="pdfMenu.open"
         style="display: none;"
         @click.outside="closePdfMenu()"
         @keydown.escape.window="closePdfMenu()"
         @scroll.window="closePdfMenu()"
         :style="'top: ' + pdfMenu.top + 'px; left: ' + pdfMenu.left + 'px;'"
         class="fixed z-[120] w-52 rounded-xl bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 shadow-xl py-1.5 text-left">
        <div class="px-3 py-1.5 border-b border-gray-100 dark:border-slate-800">
            <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400 dark:text-slate-500"
               x-text="pdfMenu.download ? 'Unduh PDF — Pilih Kertas' : 'Preview PDF — Pilih Kertas'"></p>
        </div>
        <a :href="pdfPaperUrl('a4')" :target="pdfMenu.download ? null : '_blank'" @click="closePdfMenu()"
           class="flex items-center justify-between px-3 py-2 text-xs font-semibold text-gray-700 dark:text-slate-200 hover:bg-emerald-50 dark:hover:bg-emerald-950/40 hover:text-emerald-700 dark:hover:text-[#93F514] transition">
            <span>A4</span>
            <span class="text-[10px] font-normal text-gray-400 dark:text-slate-500">210 × 297 mm</span>
        </a>
        <a :href="pdfPaperUrl('f4')" :target="pdfMenu.download ? null : '_blank'" @click="closePdfMenu()"
           class="flex items-center justify-between px-3 py-2 text-xs font-semibold text-gray-700 dark:text-slate-200 hover:bg-emerald-50 dark:hover:bg-emerald-950/40 hover:text-emerald-700 dark:hover:text-[#93F514] transition">
            <span>F4 / Folio</span>
            <span class="text-[10px] font-normal text-gray-400 dark:text-slate-500">215 × 330 mm</span>
        </a>
        <a :href="pdfPaperUrl('letter')" :target="pdfMenu.download ? null : '_blank'" @click="closePdfMenu()"
           class="flex items-center justify-between px-3 py-2 text-xs font-semibold text-gray-700 dark:text-slate-200 hover:bg-emerald-50 dark:hover:bg-emerald-950/40 hover:text-emerald-700 dark:hover:text-[#93F514] transition">
            <span>Letter</span>
            <span class="text-[10px] font-normal text-gray-400 dark:text-slate-500">216 × 279 mm</span>
        </a>
    </div>
</div>
