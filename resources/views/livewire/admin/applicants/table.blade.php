@php
    $isAdmin = auth()->check() && (auth()->user()->role_id == 1 || strtolower(auth()->user()->role?->name ?? '') === 'admin');
    $isRecruiter = $isRecruiter ?? (auth()->check() && (auth()->user()->role_id == 2 || strtolower(auth()->user()->role?->name ?? '') === 'recruiter' || (bool) auth()->user()->is_recruiter));
    $formActionPrefix = ($isRecruiter && !$isAdmin) ? url('/recruiter/applicants') . '/' : url('/admin/applicants') . '/';
@endphp

<div class="space-y-6" x-data="{ 
    showDetailModal: false,
    isLoadingDetailModal: false,
    showStatusModal: false,
    showDeleteModal: false,
    showPromoteModal: false,
    showExtendTestModal: false,
    showReopenReviewModal: false,
    isSubmittingPromote: false,
    isSubmittingExtendTest: false,
    isSubmittingReopenReview: false,
    reopenReviewData: {
        id: '',
        applicant_name: '',
        job_title: '',
        job_status: 'Open',
        job_is_quota_full: false,
        reopen_reason: '',
        requested_at: '',
        decision: 'approved',
        extend_mode: '24h',
        custom_deadline: '',
        admin_note: '',
        send_email: true
    },
    extendTestData: {
        id: '',
        applicant_name: '',
        job_title: '',
        current_deadline: '',
        is_expired_failed: false,
        extend_mode: '24h',
        custom_deadline: '',
        extend_reason: '',
        send_email: false
    },
    promoteData: {
        id: '',
        applicant_name: '',
        job_title: '',
        employee_type: 'permanent',
        contract_start_date: '',
        contract_end_date: '',
        internal_note: ''
    },
    deleteData: {
        id: '',
        candidate_name: '',
        job_title: ''
    },
    isSubmittingStatus: false,
    isSubmittingDelete: false,
    detailData: {},
    activeDetailTab: 'pribadi',
    getRowPayload(appId) {
        try {
            const el = document.getElementById('applicant-row-payloads-{{ $this->getId() }}');
            const map = el ? JSON.parse(el.textContent || '{}') : {};
            return map[appId] || { id: appId };
        } catch (e) {
            return { id: appId };
        }
    },
    defaultGlobalDeadlineDays: {{ \App\Models\JobApplication::defaultTestDeadlineDays() }},
    reviewedTemplateForDays(days) {
        const d = Math.max(1, Number(days || this.defaultGlobalDeadlineDays || 1));
        return `Selamat! Anda lolos seleksi berkas administrasi. Mohon segera kerjakan ujian online dalam waktu ${d} hari kerja (${d} x 24 jam kerja, Senin–Jumat) melalui menu Riwayat Lamaran sebelum batas waktu yang tertera.`;
    },
    isReviewedTemplateNote(note) {
        const text = (note || '').trim();
        return text.startsWith('Selamat! Anda lolos seleksi berkas administrasi.');
    },
    statusTemplates: {
        'Reviewed': @js(\App\Models\JobApplication::reviewedNotesTemplate()),
        'Partial Approved': 'Lamaran Anda telah disetujui pada salah satu tahap verifikasi (Partial Approved) dan sedang dalam proses peninjauan akhir.',
        'Shortlisted': 'Selamat! Anda dinyatakan lolos tahap seleksi ujian online dan masuk ke dalam daftar kandidat terpilih (Shortlisted). Tim HR kami akan segera menginformasikan jadwal tahap wawancara.',
        'Interview': 'Anda diundang untuk mengikuti tahap wawancara. Silakan periksa jadwal dan informasi meeting yang tertera.',
        'Accepted': 'Selamat! Anda dinyatakan DITERIMA untuk bergabung bersama kami. Tim HR akan segera menghubungi Anda terkait proses offering dan onboarding.',
        'Rejected': 'Terima kasih atas partisipasi Anda. Saat ini kualifikasi Anda belum sesuai dengan kriteria yang kami butuhkan. Tetap semangat dan sukses untuk kesempatan berikutnya.',
        'Submitted': 'Lamaran Anda telah kami terima dan sedang dalam proses seleksi berkas oleh tim rekruter.'
    },
    masterTemplates: @js($messageTemplates ?? []),
    selectedTemplateId: null,
    formatTemplateBody(body) {
        const name = this.statusData.applicant_name || 'Pelamar';
        const job = this.statusData.job_title || 'Posisi';
        const days = Math.max(1, Number(this.statusData.job_test_deadline_days || this.defaultGlobalDeadlineDays || 1));
        return (body || '')
            .replaceAll('{name}', name)
            .replaceAll('{job}', job)
            .replaceAll('{days}', String(days));
    },
    getTargetStatusKey() {
        if (this.statusData.approval_mode === 'direct') {
            return this.statusData.status;
        }
        if (this.statusData.decision === 'rejected') {
            return 'Rejected';
        }
        if (this.statusData.decision === 'override_reviewed') {
            return 'Reviewed';
        }
        if (this.statusData.decision === 'override_shortlisted') {
            return 'Shortlisted';
        }
        if (this.statusData.decision === 'override_accepted') {
            return 'Accepted';
        }
        if (this.statusData.approval_mode === 'admin_review') {
            return (this.statusData.recruiter_approval === 'approved') ? 'Reviewed' : 'Partial Approved';
        }
        if (this.statusData.approval_mode === 'test_admin_review' && this.statusData.test_recruiter_approval === 'approved') {
            return 'Shortlisted';
        }
        if (this.statusData.approval_mode === 'interview_admin_review' && this.statusData.interview_recruiter_approval === 'approved') {
            return 'Accepted';
        }
        return this.statusData.status;
    },
    getTemplatesForCurrentTarget() {
        const key = this.getTargetStatusKey();
        return Array.isArray(this.masterTemplates[key]) ? this.masterTemplates[key] : [];
    },
    applyMasterTemplate(tpl) {
        if (!tpl) return;
        this.selectedTemplateId = tpl.id;
        this.statusData.notes = this.formatTemplateBody(tpl.body);
    },
    statusData: {
        id: '',
        applicant_name: '',
        applicant_email: '',
        job_title: '',
        status: '',
        notes: '',
        recruiter_approval: 'pending',
        recruiter_notes: '',
        admin_approval: 'pending',
        admin_notes: '',
        test_recruiter_approval: 'pending',
        test_recruiter_notes: '',
        test_recruiter_name: '',
        test_admin_approval: 'pending',
        test_admin_notes: '',
        test_admin_name: '',
        interview_recruiter_approval: 'pending',
        interview_recruiter_notes: '',
        interview_recruiter_name: '',
        interview_admin_approval: 'pending',
        interview_admin_notes: '',
        interview_admin_name: '',
        approval_mode: '{{ ($isRecruiter && !$isAdmin) ? "recruiter_review" : "admin_review" }}',
        decision: 'approved',
        send_email: true
    },
    modalImgFailed: false,
    getApplicantPhotoUrl(app) {
        if (!app || !app.applicant_profile) return null;
        const prof = app.applicant_profile;
        if (prof.photo_url) return prof.photo_url;
        const raw = prof.photo || (prof.user ? prof.user.avatar : null);
        if (raw) {
            return (raw.startsWith('http://') || raw.startsWith('https://')) ? raw : ('/storage/' + raw);
        }
        return null;
    },
    getDrivingLicenses(app) {
        if (!app || !app.applicant_profile || !app.applicant_profile.driving_licenses) return [];
        let lics = app.applicant_profile.driving_licenses;
        if (typeof lics === 'string') {
            try { lics = JSON.parse(lics); } catch (e) { return []; }
        }
        if (!Array.isArray(lics)) return [];
        return lics.filter(l => l && (l.type || l.number));
    },
    async fetchAndOpenDetailModal(applicationId) {
        if (this.isLoadingDetailModal) return;
        this.isLoadingDetailModal = true;
        try {
            const application = await $wire.getApplicationDetailPayload(applicationId);
            if (application) {
                this.openDetailModal(application);
            }
        } catch (err) {
            console.error('Gagal memuat detail profil pelamar:', err);
            alert('Gagal memuat detail profil pelamar. Silakan coba lagi.');
        } finally {
            this.isLoadingDetailModal = false;
        }
    },
    openDetailModal(application) {
        this.detailData = application;
        this.modalImgFailed = false;
        this.activeDetailTab = 'pribadi';
        this.showDetailModal = true;
    },
    openDeleteModal(data) {
        this.deleteData = {
            id: data.id,
            candidate_name: data.applicant_name || (data.applicant_profile ? data.applicant_profile.full_name : 'Pelamar'),
            job_title: data.job_title || (data.job ? data.job.title : 'Lowongan')
        };
        this.showDeleteModal = true;
    },
    openPromoteModal(data) {
        this.isSubmittingPromote = false;
        const jobType = (data.job_employment_type || '').toLowerCase();
        let defaultType = 'permanent';
        if (jobType.includes('magang') || jobType.includes('intern')) {
            defaultType = 'internship';
        } else if (jobType.includes('kontrak') || jobType.includes('contract') || jobType.includes('pkwt')) {
            defaultType = 'contract';
        } else if (jobType.includes('probation') || jobType.includes('percobaan')) {
            defaultType = 'probation';
        }
        this.promoteData = {
            id: data.id,
            applicant_name: data.applicant_name || 'Pelamar',
            job_title: data.job_title || 'Lowongan',
            employee_type: defaultType,
            contract_start_date: new Date().toISOString().slice(0, 10),
            contract_end_date: '',
            internal_note: '',
            send_email: true
        };
        this.showPromoteModal = true;
    },
    openExtendTestModal(data) {
        this.isSubmittingExtendTest = false;
        const isExpiredFailed = Boolean(data.is_expired_failed);
        this.extendTestData = {
            id: data.id,
            applicant_name: data.applicant_name || 'Pelamar',
            job_title: data.job_title || 'Lowongan',
            current_deadline: data.current_deadline || 'Belum diatur',
            is_expired_failed: isExpiredFailed,
            extend_mode: '24h',
            custom_deadline: '',
            extend_reason: '',
            send_email: isExpiredFailed
        };
        this.showExtendTestModal = true;
    },
    openReopenReviewModal(data) {
        this.isSubmittingReopenReview = false;
        this.reopenReviewData = {
            id: data.id,
            applicant_name: data.applicant_name || 'Pelamar',
            job_title: data.job_title || 'Lowongan',
            job_status: data.job_status || 'Open',
            job_is_quota_full: Boolean(data.job_is_quota_full),
            reopen_reason: data.reopen_reason || '-',
            requested_at: data.requested_at || '',
            decision: 'approved',
            extend_mode: '24h',
            custom_deadline: '',
            admin_note: '',
            send_email: true
        };
        this.showReopenReviewModal = true;
    },
    openStatusModal(data) {
        const initialStatus = data.status || 'Submitted';
        let initialNotes = (data.notes || '').trim();

        const effectiveDays = Number(data.job_test_deadline_days || this.defaultGlobalDeadlineDays || 1);
        const reviewedNote = this.reviewedTemplateForDays(effectiveDays);

        // Jika catatan kosong atau masih berupa template/catatan sistem dari tahapan sebelumnya, sinkronkan dengan status saat ini
        const systemNotes = [
            'Diajukan kembali setelah sebelumnya dibatalkan.',
            ...Object.values(this.statusTemplates),
        ];
        const isPreviousTemplate = this.isReviewedTemplateNote(initialNotes) || systemNotes.some(t => t.trim() === initialNotes);
        if (!initialNotes || isPreviousTemplate) {
            if (initialStatus === 'Reviewed') {
                initialNotes = reviewedNote;
            } else if (this.statusTemplates[initialStatus]) {
                initialNotes = this.statusTemplates[initialStatus];
            }
        }

        const isRecruiterOnly = {{ ($isRecruiter && !$isAdmin) ? 'true' : 'false' }};
        let defaultMode = isRecruiterOnly ? 'recruiter_review' : 'admin_review';
        if (initialStatus === 'Interview') {
            defaultMode = isRecruiterOnly ? 'interview_recruiter_review' : 'interview_admin_review';
        } else if (initialStatus === 'Reviewed' || initialStatus === 'Shortlisted') {
            defaultMode = isRecruiterOnly ? 'test_recruiter_review' : 'test_admin_review';
        } else if (!isRecruiterOnly && initialStatus === 'Accepted') {
            defaultMode = 'direct';
        }

        let defaultDecision = 'approved';
        if (isRecruiterOnly) {
            if (initialStatus === 'Interview' && data.interview_recruiter_approval === 'rejected') {
                defaultDecision = 'rejected';
            } else if ((initialStatus === 'Reviewed' || initialStatus === 'Shortlisted') && data.test_recruiter_approval === 'rejected') {
                defaultDecision = 'rejected';
            } else if (data.recruiter_approval === 'rejected') {
                defaultDecision = 'rejected';
            }
        } else {
            if (initialStatus === 'Interview' && data.interview_admin_approval === 'rejected') {
                defaultDecision = 'rejected';
            } else if ((initialStatus === 'Reviewed' || initialStatus === 'Shortlisted') && data.test_admin_approval === 'rejected') {
                defaultDecision = 'rejected';
            } else if (data.admin_approval === 'rejected') {
                defaultDecision = 'rejected';
            }
        }

        this.statusData = {
            id: data.id,
            applicant_name: data.applicant_name || (data.applicant_profile ? data.applicant_profile.full_name : 'Pelamar'),
            applicant_email: data.applicant_email || (data.applicant_profile && data.applicant_profile.user ? data.applicant_profile.user.email : ''),
            job_title: data.job_title || (data.job ? data.job.title : 'Lowongan'),
            job_quota: Number(data.job_quota || (data.job ? (data.job.quota || 0) : 0)),
            job_accepted_count: Number(data.job_accepted_count !== undefined ? data.job_accepted_count : (data.job ? (data.job.accepted_count || 0) : 0)),
            job_remaining_quota: Number(data.job_remaining_quota !== undefined ? data.job_remaining_quota : (data.job ? (data.job.remaining_quota || 0) : 0)),
            job_is_quota_full: Boolean(data.job_is_quota_full !== undefined ? data.job_is_quota_full : (data.job ? (data.job.is_quota_full || false) : false)),
            job_test_deadline_days: effectiveDays,
            status: initialStatus,
            initial_status: initialStatus,
            notes: initialNotes,
            recruiter_approval: data.recruiter_approval || 'pending',
            recruiter_notes: data.recruiter_notes || '',
            admin_approval: data.admin_approval || 'pending',
            admin_notes: data.admin_notes || '',
            test_recruiter_approval: data.test_recruiter_approval || 'pending',
            test_recruiter_notes: data.test_recruiter_notes || '',
            test_recruiter_name: (data.test_recruiter ? data.test_recruiter.name : (data.testRecruiter ? data.testRecruiter.name : '')),
            test_admin_approval: data.test_admin_approval || 'pending',
            test_admin_notes: data.test_admin_notes || '',
            test_admin_name: (data.test_admin ? data.test_admin.name : (data.testAdmin ? data.testAdmin.name : '')),
            interview_recruiter_approval: data.interview_recruiter_approval || 'pending',
            interview_recruiter_notes: data.interview_recruiter_notes || '',
            interview_recruiter_name: (data.interview_recruiter ? data.interview_recruiter.name : (data.interviewRecruiter ? data.interviewRecruiter.name : '')),
            interview_admin_approval: data.interview_admin_approval || 'pending',
            interview_admin_notes: data.interview_admin_notes || '',
            interview_admin_name: (data.interview_admin ? data.interview_admin.name : (data.interviewAdmin ? data.interviewAdmin.name : '')),
            approval_mode: defaultMode,
            decision: defaultDecision,
            send_email: true
        };
        this.selectedTemplateId = null;
        this.showStatusModal = true;
    },
    isAcceptedAction() {
        if (this.statusData.approval_mode === 'interview_admin_review') {
            return this.statusData.decision === 'override_accepted' || 
                   (this.statusData.decision === 'approved' && this.statusData.interview_recruiter_approval === 'approved');
        }
        if (this.statusData.approval_mode === 'interview_recruiter_review') {
            return this.statusData.decision === 'approved' && this.statusData.interview_admin_approval === 'approved';
        }
        return this.statusData.status === 'Accepted';
    },
    setDecision(dec, targetTemplateKey = null) {
        this.statusData.decision = dec;
        if (targetTemplateKey && (targetTemplateKey === 'Reviewed' || this.statusTemplates[targetTemplateKey])) {
            const currentNotes = (this.statusData.notes || '').trim();
            const isExistingTemplate = this.isReviewedTemplateNote(currentNotes) || Object.values(this.statusTemplates).some(t => t.trim() === currentNotes);
            if (!currentNotes || isExistingTemplate) {
                this.statusData.notes = targetTemplateKey === 'Reviewed'
                    ? this.reviewedTemplateForDays(this.statusData.job_test_deadline_days)
                    : this.statusTemplates[targetTemplateKey];
            }
        }
    },
    applyTemplate(statusKey = null) {
        if (statusKey && this.statusData.approval_mode === 'direct') {
            this.statusData.status = statusKey;
        }
        const target = statusKey || this.getTargetStatusKey();
        const masterList = Array.isArray(this.masterTemplates[target]) ? this.masterTemplates[target] : [];
        if (masterList.length > 0) {
            this.applyMasterTemplate(masterList[0]);
            return;
        }
        this.selectedTemplateId = null;
        if (target === 'Reviewed') {
            this.statusData.notes = this.reviewedTemplateForDays(this.statusData.job_test_deadline_days);
        } else if (this.statusTemplates[target]) {
            this.statusData.notes = this.statusTemplates[target];
        }
    },
    getSubmitButtonText() {
        if (this.isSubmittingStatus) return 'Menyimpan...';
        const mode = this.statusData.approval_mode;
        const dec = this.statusData.decision;
        if (mode === 'recruiter_review') return 'Kirim Rekomendasi';
        if (mode === 'admin_review') {
            if (dec === 'override_reviewed') return 'Eksekusi Override (Lolos Berkas)';
            if (dec === 'rejected') return 'Tolak Berkas';
            return 'Simpan Keputusan HR';
        }
        if (mode === 'test_recruiter_review') return 'Simpan Rekomendasi Teknis';
        if (mode === 'test_admin_review') {
            if (dec === 'override_shortlisted') return 'Eksekusi Override (Lolos Ujian)';
            if (dec === 'rejected') return 'Tolak Hasil Ujian';
            return 'Simpan Keputusan HR';
        }
        if (mode === 'interview_recruiter_review') return 'Simpan Evaluasi Wawancara';
        if (mode === 'interview_admin_review') {
            if (dec === 'override_accepted') return 'Eksekusi Override (Diterima)';
            if (dec === 'rejected') return 'Tolak Kandidat';
            return 'Simpan Persetujuan HR';
        }
        return 'Simpan Perubahan Status';
    },
    onStatusChange(newStatus) {
        this.statusData.status = newStatus;
        const currentNotes = (this.statusData.notes || '').trim();
        const isExistingTemplate = Object.values(this.statusTemplates).some(t => t.trim() === currentNotes);

        // Jika catatan kosong atau masih berupa template bawaan sebelumnya, gantikan otomatis dengan template status baru
        if (!currentNotes || isExistingTemplate) {
            if (this.statusTemplates[newStatus]) {
                this.statusData.notes = this.statusTemplates[newStatus];
            }
        }
    },
    switchToDirectMode() {
        this.statusData.approval_mode = 'direct';
        const currentNotes = (this.statusData.notes || '').trim();
        const isExistingTemplate = Object.values(this.statusTemplates).some(t => t.trim() === currentNotes);

        // Pastikan catatan tersinkronisasi saat masuk ke Ubah Status Bebas
        if (!currentNotes || isExistingTemplate) {
            if (this.statusTemplates[this.statusData.status]) {
                this.statusData.notes = this.statusTemplates[this.statusData.status];
            }
        }
    },
    formatDate(dateStr) {
        if (!dateStr) return '-';
        const d = new Date(dateStr);
        if (isNaN(d.getTime())) return dateStr;
        const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        return d.getDate() + ' ' + months[d.getMonth()] + ' ' + d.getFullYear();
    },
    formatDateTime(dateStr) {
        if (!dateStr) return '-';
        const d = new Date(dateStr);
        if (isNaN(d.getTime())) return dateStr;
        const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        const pad = (n) => n < 10 ? '0' + n : n;
        return pad(d.getDate()) + ' ' + months[d.getMonth()] + ' ' + d.getFullYear() + ', ' + pad(d.getHours()) + ':' + pad(d.getMinutes()) + ' WIB';
    },
    formatCurrency(val) {
        if (!val || isNaN(val)) return '-';
        return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val);
    }
}">
    <!-- Session Notifications -->
    @if (session('update'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)" x-transition class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-3">
                <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span class="text-xs font-semibold">{{ session('update') }}</span>
            </div>
            <button @click="show = false" class="text-emerald-500 hover:text-emerald-700 dark:hover:text-emerald-200">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    @endif

    @if (session('delete'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)" x-transition class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-3">
                <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                </svg>
                <span class="text-xs font-semibold">{{ session('delete') }}</span>
            </div>
            <button @click="show = false" class="text-emerald-500 hover:text-emerald-700 dark:hover:text-emerald-200">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    @endif

    @if (session('error'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)" x-transition class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-900/30 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-3">
                <svg class="w-5 h-5 text-rose-600 dark:text-rose-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span class="text-xs font-semibold">{{ session('error') }}</span>
            </div>
            <button @click="show = false" class="text-rose-500 hover:text-rose-700 dark:hover:text-rose-200">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    @endif
    <!-- Header, Quick Tabs & Filter Section -->
    <div class="relative z-20 bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-800 shadow-sm rounded-2xl p-4 sm:p-5 space-y-4">
        <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3.5 pb-3 border-b border-gray-100 dark:border-slate-800">
            <div>
                <h3 class="text-base font-bold text-gray-900 dark:text-white flex flex-wrap items-center gap-2">
                    <span>Daftar Lamaran Kerja Masuk</span>
                    @php
                        $pendingTotal = ($stats['submitted'] ?? 0) + ($stats['partial_approved'] ?? 0);
                    @endphp
                    @if($pendingTotal > 0)
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-bold bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 border border-amber-200 dark:border-amber-800">
                            {{-- <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span> --}}
                            {{ $pendingTotal }} Perlu Diproses
                        </span>
                    @endif
                </h3>
                <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">Kelola dan seleksi pelamar dari tahap pendaftaran hingga diterima.</p>
            </div>

            <!-- Quick Status Horizontal Pill Tabs -->
            <div class="flex items-center gap-1.5 overflow-x-auto pb-1.5 xl:pb-0 -mx-4 px-4 sm:mx-0 sm:px-0 custom-scrollbar touch-pan-x">
                @php
                    $tabs = [
                        '' => ['label' => 'Semua', 'count' => $stats['total'] ?? 0],
                        'reopen_pending' => ['label' => 'Request Tes Ulang', 'count' => $stats['reopen_pending'] ?? 0],
                        'Submitted' => ['label' => 'Diajukan', 'count' => $stats['submitted'] ?? 0],
                        'Partial Approved' => ['label' => 'Partial Approved', 'count' => $stats['partial_approved'] ?? 0],
                        'Reviewed' => ['label' => 'Lolos Berkas', 'count' => $stats['reviewed'] ?? 0],
                        'Shortlisted' => ['label' => 'Lolos Ujian', 'count' => $stats['shortlisted'] ?? 0],
                        'Interview' => ['label' => 'Wawancara', 'count' => $stats['interview'] ?? 0],
                        'Accepted' => ['label' => 'Diterima', 'count' => $stats['accepted'] ?? 0],
                        'Rejected' => ['label' => 'Ditolak', 'count' => $stats['rejected'] ?? 0],
                        'Withdrawn' => ['label' => 'Dibatalkan', 'count' => $stats['withdrawn'] ?? 0],
                    ];
                @endphp
                @foreach($tabs as $tabKey => $tabData)
                    <button type="button" 
                            wire:click="setStatusFilter('{{ $tabKey }}')"
                            class="px-2.5 py-1.5 rounded-xl text-xs font-semibold whitespace-nowrap transition-all flex items-center gap-1.5 cursor-pointer shrink-0 {{ (strtolower($statusFilter) === strtolower($tabKey) && empty($selectedStatuses)) ? 'bg-indigo-600 text-white shadow-sm shadow-indigo-500/20' : 'bg-gray-50 dark:bg-slate-800 text-gray-600 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-700/80 border border-gray-200/60 dark:border-slate-700/60' }}">
                        <span>{{ $tabData['label'] }}</span>
                        <span class="px-1.5 py-0.2 rounded-full text-[10px] font-bold {{ (strtolower($statusFilter) === strtolower($tabKey) && empty($selectedStatuses)) ? 'bg-white/20 text-white' : 'bg-gray-200/70 dark:bg-slate-700 text-gray-700 dark:text-slate-300' }}">
                            {{ $tabData['count'] }}
                        </span>
                    </button>
                @endforeach
            </div>
        </div>
        
        <!-- Filter Controls Toolbar -->
        <div class="space-y-2.5">
            <!-- Search and Select Filters -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_13rem_14rem] gap-2.5">
                <!-- Search Input (Full width di mobile, mengisi sisa ruang di desktop) -->
                <div class="relative sm:col-span-2 lg:col-span-1">
                    <input type="text" 
                           wire:model.live.debounce.300ms="search"
                           placeholder="Cari pelamar, email, NIK, posisi..." 
                           class="w-full pl-9 pr-4 py-2.5 text-xs rounded-xl bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-800 dark:text-gray-200 placeholder-gray-400 focus:ring-2 focus:ring-indigo-500 focus:outline-none transition">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                </div>

                <!-- Company Filter -->
                <div class="relative w-full">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                        </svg>
                    </div>
                    <select wire:model.live="companyFilter" class="w-full pl-9 pr-8 py-2.5 text-xs rounded-xl bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-indigo-500 focus:outline-none transition appearance-none cursor-pointer [color-scheme:light] dark:[color-scheme:dark]">
                        <option value="">Semua Perusahaan</option>
                        @foreach($companies as $company)
                            <option value="{{ $company->id }}">{{ $company->name }}</option>
                        @endforeach
                    </select>
                    <div class="absolute inset-y-0 right-0 pr-2.5 flex items-center pointer-events-none text-gray-400">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </div>
                </div>

                <!-- Job Filter -->
                <div class="relative w-full">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                        </svg>
                    </div>
                    <select wire:model.live="jobFilter" class="w-full pl-9 pr-8 py-2.5 text-xs rounded-xl bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-indigo-500 focus:outline-none transition appearance-none cursor-pointer [color-scheme:light] dark:[color-scheme:dark]">
                        <option value="">{{ $companyFilter ? 'Semua Lowongan di Perusahaan Ini' : 'Semua Lowongan' }}</option>
                        @foreach($jobs as $job)
                            <option value="{{ $job->id }}">{{ $job->title }}</option>
                        @endforeach
                    </select>
                    <div class="absolute inset-y-0 right-0 pr-2.5 flex items-center pointer-events-none text-gray-400">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Action Buttons (Filter Profil, Checklist Status, Atur Kolom & Reset) -->
            <div class="flex flex-wrap items-center gap-2">
                <!-- Dropdown Filter Profil (Asal Kota, Pendidikan, Kampus) -->
                <div x-data="{ open: false }" class="relative flex-1 sm:flex-initial">
                    @php
                        $profileFilterCount = ($cityFilter ? 1 : 0) + ($degreeFilter ? 1 : 0) + ($universityFilter ? 1 : 0);
                    @endphp
                    <button @click="open = !open" 
                            type="button" 
                            class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-3.5 py-2.5 text-xs rounded-xl bg-white dark:bg-slate-800 border {{ $profileFilterCount > 0 ? 'border-indigo-500 text-indigo-600 dark:text-indigo-400 font-bold bg-indigo-50/50 dark:bg-indigo-950/30 ring-1 ring-indigo-500/20' : 'border-gray-200 dark:border-slate-700 text-gray-800 dark:text-gray-200' }} hover:bg-gray-50 dark:hover:bg-slate-700/80 transition focus:outline-none cursor-pointer shadow-2xs">
                        <svg class="w-4 h-4 {{ $profileFilterCount > 0 ? 'text-indigo-600 dark:text-indigo-400' : 'text-gray-500' }} shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z" />
                        </svg>
                        <span class="whitespace-nowrap">Filter Profil</span>
                        @if($profileFilterCount > 0)
                            <span class="text-xs font-black text-emerald-600 dark:text-[#93F514] shrink-0">
                                {{ $profileFilterCount }}
                            </span>
                        @endif
                        <svg class="w-3.5 h-3.5 text-gray-400 ml-0.5 shrink-0 transition-transform duration-200" :class="{ 'rotate-180': open }" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>

                    <div x-show="open" 
                         @click.outside="open = false" 
                         x-transition:enter="transition ease-out duration-100"
                         x-transition:enter-start="transform opacity-0 scale-95"
                         x-transition:enter-end="transform opacity-100 scale-100"
                         x-transition:leave="transition ease-in duration-75"
                         x-transition:leave-start="transform opacity-100 scale-100"
                         x-transition:leave-end="transform opacity-0 scale-95"
                         x-cloak
                         class="absolute left-0 right-auto mt-2 w-72 sm:w-80 max-w-[calc(100vw-2.5rem)] rounded-2xl bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-800 shadow-xl z-50 p-4 space-y-3.5">
                        
                        <div class="flex items-center justify-between pb-2 border-b border-gray-100 dark:border-slate-800">
                            <div>
                                <span class="text-xs font-bold text-gray-900 dark:text-white block">Filter Profil Pelamar</span>
                                <span class="text-[10px] text-gray-400 dark:text-slate-500 block">Kota, Pendidikan & Kampus</span>
                            </div>
                            <div class="flex items-center gap-2">
                                @if($profileFilterCount > 0)
                                    <button type="button" 
                                            wire:click="resetProfileFilter" 
                                            class="text-[10px] text-rose-600 dark:text-rose-400 font-semibold hover:underline cursor-pointer">
                                        Reset Profil
                                    </button>
                                @endif
                                <button type="button" @click="open = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-slate-200 cursor-pointer p-0.5 rounded-lg transition" title="Tutup">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <!-- 1. Jenjang Pendidikan -->
                        <div class="space-y-1">
                            <label class="block text-[11px] font-bold text-gray-700 dark:text-slate-300">
                                Jenjang Pendidikan
                            </label>
                            <div class="relative">
                                <select wire:model.live="degreeFilter" class="w-full pl-3 pr-8 py-2 text-xs rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-indigo-500 focus:outline-none transition appearance-none cursor-pointer [color-scheme:light] dark:[color-scheme:dark]">
                                    <option value="">Semua Jenjang Pendidikan</option>
                                    @foreach($degrees as $deg)
                                        <option value="{{ $deg->name }}">{{ $deg->name }}</option>
                                    @endforeach
                                </select>
                                <div class="absolute inset-y-0 right-0 pr-2.5 flex items-center pointer-events-none text-gray-400">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </div>
                            </div>
                        </div>

                        <!-- 2. Asal Kota / Domisili -->
                        <div class="space-y-1">
                            <label class="block text-[11px] font-bold text-gray-700 dark:text-slate-300">
                                Asal Kota / Domisili
                            </label>
                            <div class="relative">
                                <select wire:model.live="cityFilter" class="w-full pl-8 pr-8 py-2 text-xs rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-indigo-500 focus:outline-none transition appearance-none cursor-pointer [color-scheme:light] dark:[color-scheme:dark]">
                                    <option value="">Semua Asal Kota</option>
                                    @foreach($availableCities as $c)
                                        <option value="{{ $c }}">{{ $c }}</option>
                                    @endforeach
                                </select>
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-gray-400">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                </div>
                                <div class="absolute inset-y-0 right-0 pr-2.5 flex items-center pointer-events-none text-gray-400">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </div>
                            </div>
                        </div>

                        <!-- 3. Universitas / Sekolah -->
                        <div class="space-y-1">
                            <label class="block text-[11px] font-bold text-gray-700 dark:text-slate-300">
                                Universitas / Sekolah
                            </label>
                            <div class="relative">
                                <input type="text" 
                                       wire:model.live.debounce.350ms="universityFilter" 
                                       placeholder="Ketik nama kampus / sekolah..." 
                                       class="w-full pl-8 pr-3 py-2 text-xs rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-800 dark:text-gray-200 placeholder-gray-400 focus:ring-2 focus:ring-indigo-500 focus:outline-none transition">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-gray-400">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5" />
                                    </svg>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Multi-Checklist Status Filter Dropdown -->
                <div x-data="{ open: false }" class="relative flex-1 sm:flex-initial">
                    <button @click="open = !open" 
                            type="button" 
                            class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-3.5 py-2.5 text-xs rounded-xl bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-800 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-slate-700/80 transition focus:outline-none cursor-pointer shadow-2xs">
                        <svg class="w-4 h-4 text-indigo-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                        </svg>
                        <span class="whitespace-nowrap">Checklist Status</span>
                        @if(!empty($selectedStatuses))
                            <span class="text-xs font-black text-emerald-600 dark:text-[#93F514] shrink-0">
                                {{ count($selectedStatuses) }}
                            </span>
                        @endif
                        <svg class="w-3.5 h-3.5 text-gray-400 ml-0.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>

                    <div x-show="open" 
                         @click.outside="open = false" 
                         x-transition:enter="transition ease-out duration-100"
                         x-transition:enter-start="transform opacity-0 scale-95"
                         x-transition:enter-end="transform opacity-100 scale-100"
                         x-transition:leave="transition ease-in duration-75"
                         x-transition:leave-start="transform opacity-100 scale-100"
                         x-transition:leave-end="transform opacity-0 scale-95"
                         x-cloak
                         class="absolute left-0 sm:left-auto sm:right-0 mt-2 w-56 max-w-[calc(100vw-2.5rem)] rounded-2xl bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-800 shadow-xl z-50 p-3 space-y-2">
                        
                        <div class="flex items-center justify-between pb-2 border-b border-gray-100 dark:border-slate-800">
                            <span class="text-xs font-bold text-gray-900 dark:text-white">Filter Multi-Status</span>
                            @if(!empty($selectedStatuses))
                                <button wire:click="$set('selectedStatuses', [])" class="text-[10px] text-indigo-600 dark:text-indigo-400 hover:underline">
                                    Reset
                                </button>
                            @endif
                        </div>

                        <div class="space-y-1.5 max-h-48 overflow-y-auto custom-scrollbar">
                            @foreach([
                                'Submitted'        => 'Diajukan',
                                'Partial Approved' => 'Partial Approved',
                                'Reviewed'         => 'Lolos Berkas',
                                'Shortlisted'      => 'Lolos Ujian',
                                'Interview'        => 'Wawancara',
                                'Accepted'         => 'Diterima',
                                'Rejected'         => 'Ditolak',
                                'Withdrawn'        => 'Dibatalkan'
                            ] as $val => $label)
                                <label class="flex items-center gap-2.5 px-2 py-1.5 hover:bg-gray-50 dark:hover:bg-slate-800/60 rounded-xl cursor-pointer transition text-xs text-gray-700 dark:text-slate-300">
                                    <input type="checkbox" 
                                           value="{{ $val }}" 
                                           wire:model.live="selectedStatuses"
                                           class="w-3.5 h-3.5 rounded border-gray-300 dark:border-slate-700 text-indigo-600 focus:ring-indigo-500">
                                    <span class="truncate">{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- Dynamic Columns Toggle Dropdown (Desktop & Tablet) -->
                <div x-data="{ open: false }" class="relative flex-1 sm:flex-initial hidden sm:block">
                    <button @click="open = !open" 
                            type="button" 
                            class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-3.5 py-2.5 text-xs rounded-xl bg-indigo-50 dark:bg-indigo-950/40 border border-indigo-200 dark:border-indigo-800/60 text-indigo-700 dark:text-indigo-300 hover:bg-indigo-100 dark:hover:bg-indigo-900/60 transition focus:outline-none font-semibold cursor-pointer">
                        <svg class="w-4 h-4 text-indigo-600 dark:text-indigo-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2" />
                        </svg>
                        <span class="whitespace-nowrap">Atur Kolom</span>
                        <span class="text-xs font-black text-emerald-600 dark:text-[#93F514] shrink-0">
                            {{ count($selectedColumns) }}
                        </span>
                        <svg class="w-3.5 h-3.5 text-indigo-400 ml-0.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>

                    <div x-show="open" 
                         @click.outside="open = false" 
                         x-transition:enter="transition ease-out duration-100"
                         x-transition:enter-start="transform opacity-0 scale-95"
                         x-transition:enter-end="transform opacity-100 scale-100"
                         x-transition:leave="transition ease-in duration-75"
                         x-transition:leave-start="transform opacity-100 scale-100"
                         x-transition:leave-end="transform opacity-0 scale-95"
                         x-cloak
                         class="absolute right-0 mt-2 w-60 max-w-[calc(100vw-2.5rem)] rounded-2xl bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-800 shadow-xl z-50 p-3 space-y-2">
                        
                        <div class="flex items-center justify-between pb-2 border-b border-gray-100 dark:border-slate-800">
                            <span class="text-xs font-bold text-gray-900 dark:text-white">Tampilkan Kolom</span>
                            <div class="flex gap-2 text-[10px]">
                                <button wire:click="selectAllColumns" class="text-indigo-600 dark:text-indigo-400 hover:underline">Semua</button>
                                <span class="text-gray-300 dark:text-slate-700">•</span>
                                <button wire:click="resetColumnSelection" class="text-gray-500 hover:underline">Reset</button>
                            </div>
                        </div>

                        <div class="space-y-1.5 max-h-56 overflow-y-auto custom-scrollbar">
                            @foreach([
                                'applicant' => 'Pelamar (Nama & Email)',
                                'contact' => 'Kontak & NIK',
                                'job' => 'Posisi & Perusahaan',
                                'applied_at' => 'Tanggal Melamar',
                                'status' => 'Status & Catatan',
                                'actions' => 'Aksi'
                            ] as $colKey => $colLabel)
                                <label class="flex items-center gap-2.5 px-2 py-1.5 hover:bg-gray-50 dark:hover:bg-slate-800/60 rounded-xl cursor-pointer transition text-xs text-gray-700 dark:text-slate-300">
                                    <input type="checkbox" 
                                           value="{{ $colKey }}" 
                                           wire:model.live="selectedColumns"
                                           class="w-3.5 h-3.5 rounded border-gray-300 dark:border-slate-700 text-indigo-600 focus:ring-indigo-500">
                                    <span>{{ $colLabel }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>

                @if(!empty($selectedStatuses) || $statusFilter || $companyFilter || $jobFilter || $cityFilter || $degreeFilter || $universityFilter || $search || $sortField !== 'id')
                    <button wire:click="resetAllFilters" class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 text-xs font-semibold rounded-xl bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 border border-rose-200 dark:border-rose-900/60 hover:bg-rose-100 dark:hover:bg-rose-900/60 transition cursor-pointer whitespace-nowrap">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                        Reset Filter
                    </button>
                @endif
            </div>
        </div>

        <!-- Active Filter Badges/Chips (Pendidikan, Univ, Kota) -->
        @if($cityFilter || $degreeFilter || $universityFilter)
            <div class="flex flex-wrap items-center gap-1.5 pt-2 border-t border-gray-100 dark:border-slate-800/80">
                <span class="text-[11px] text-gray-400 dark:text-slate-500 font-medium">Filter Profil Aktif:</span>
                @if($degreeFilter)
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-200 dark:border-indigo-800/60 shadow-2xs">
                        <span>Pendidikan: {{ $degreeFilter }}</span>
                        <button type="button" wire:click="clearDegreeFilter" class="hover:text-indigo-900 dark:hover:text-white ml-0.5 cursor-pointer text-xs">&times;</button>
                    </span>
                @endif
                @if($universityFilter)
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-200 dark:border-indigo-800/60 shadow-2xs">
                        <span>Univ: {{ $universityFilter }}</span>
                        <button type="button" wire:click="clearUniversityFilter" class="hover:text-indigo-900 dark:hover:text-white ml-0.5 cursor-pointer text-xs">&times;</button>
                    </span>
                @endif
                @if($cityFilter)
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-200 dark:border-indigo-800/60 shadow-2xs">
                        <span>Kota: {{ $cityFilter }}</span>
                        <button type="button" wire:click="clearCityFilter" class="hover:text-indigo-900 dark:hover:text-white ml-0.5 cursor-pointer text-xs">&times;</button>
                    </span>
                @endif
            </div>
        @endif
    </div>

    @php
        $rowActionPayloads = [];
        foreach ($applications as $rowApp) {
            $deadlineWibRow = $rowApp->test_deadline_at ? $rowApp->test_deadline_at->copy()->timezone('Asia/Jakarta') : null;
            $rowActionPayloads[$rowApp->id] = [
                'id'                           => $rowApp->id,
                'applicant_name'               => $rowApp->applicantProfile->full_name ?? 'Pelamar',
                'applicant_email'              => $rowApp->applicantProfile->user->email ?? '',
                'job_title'                    => $rowApp->job->title ?? 'Lowongan',
                'job_employment_type'          => $rowApp->job->employment_type ?? '',
                'job_status'                   => $rowApp->job->status ?? 'Open',
                'job_quota'                    => (int) ($rowApp->job->quota ?? 0),
                'job_accepted_count'           => (int) ($rowApp->job->accepted_count ?? 0),
                'job_remaining_quota'          => (int) ($rowApp->job->remaining_quota ?? 0),
                'job_is_quota_full'            => (bool) ($rowApp->job->is_quota_full ?? false),
                'job_test_deadline_days'       => $rowApp->effectiveTestDeadlineDays(),
                'status'                       => $rowApp->status ?? 'Submitted',
                'notes'                        => $rowApp->notes ?? '',
                'recruiter_approval'           => $rowApp->recruiter_approval ?? 'pending',
                'recruiter_notes'              => $rowApp->recruiter_notes ?? '',
                'admin_approval'               => $rowApp->admin_approval ?? 'pending',
                'admin_notes'                  => $rowApp->admin_notes ?? '',
                'test_recruiter_approval'      => $rowApp->test_recruiter_approval ?? 'pending',
                'test_recruiter_notes'         => $rowApp->test_recruiter_notes ?? '',
                'test_recruiter'               => $rowApp->testRecruiter ? ['name' => $rowApp->testRecruiter->name] : null,
                'test_admin_approval'          => $rowApp->test_admin_approval ?? 'pending',
                'test_admin_notes'             => $rowApp->test_admin_notes ?? '',
                'test_admin'                   => $rowApp->testAdmin ? ['name' => $rowApp->testAdmin->name] : null,
                'interview_recruiter_approval' => $rowApp->interview_recruiter_approval ?? 'pending',
                'interview_recruiter_notes'    => $rowApp->interview_recruiter_notes ?? '',
                'interview_recruiter'          => $rowApp->interviewRecruiter ? ['name' => $rowApp->interviewRecruiter->name] : null,
                'interview_admin_approval'     => $rowApp->interview_admin_approval ?? 'pending',
                'interview_admin_notes'        => $rowApp->interview_admin_notes ?? '',
                'interview_admin'              => $rowApp->interviewAdmin ? ['name' => $rowApp->interviewAdmin->name] : null,
                'current_deadline'             => $deadlineWibRow ? $deadlineWibRow->translatedFormat('l, d F Y • H:i') . ' WIB' : 'Belum diatur',
                'reopen_reason'                => $rowApp->test_reopen_reason ?? '-',
                'requested_at'                 => $rowApp->test_reopen_requested_at ? $rowApp->test_reopen_requested_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB' : '',
            ];
        }
    @endphp

    <!-- Data Table Section -->
    <div class="relative bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-800 rounded-2xl overflow-hidden shadow-sm">
        <script type="application/json" id="applicant-row-payloads-{{ $this->getId() }}">@json($rowActionPayloads)</script>
        
        <!-- Livewire Loading Overlay -->
        <x-table-loading-overlay target="search, statusFilter, setStatusFilter, companyFilter, jobFilter, cityFilter, degreeFilter, universityFilter, resetProfileFilter, clearDegreeFilter, clearCityFilter, clearUniversityFilter, resetAllFilters, perPage, sortField, sortDirection, sortBy, selectedStatuses, selectedColumns, previousPage, nextPage, gotoPage" />
        <!-- Lazy Detail Modal Loading Overlay -->
        <div x-show="isLoadingDetailModal" x-cloak class="fixed inset-0 bg-slate-900/20 dark:bg-slate-950/60 backdrop-blur-[1px] flex items-center justify-center z-[90]">
            <div class="flex items-center gap-2.5 px-4 py-2.5 bg-white/95 dark:bg-slate-800/95 text-slate-800 dark:text-slate-100 border border-gray-200 dark:border-slate-700 rounded-xl shadow-lg dark:shadow-2xl text-xs font-semibold">
                <svg class="animate-spin w-4 h-4 text-indigo-600 dark:text-indigo-400" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span>Membuka profil pelamar...</span>
            </div>
        </div>

        <!-- Mobile Card List View (Visible on mobile screens < 768px) -->
        <div class="block md:hidden divide-y divide-gray-100 dark:divide-slate-800">
            @forelse ($applications as $app)
                @php
                    $cvUrl = $app->applicantProfile?->cv_preview_url;
                    $isWithdrawn = in_array(strtolower((string) $app->status), ['withdrawn', 'dibatalkan']);
                    $withdrawReason = ($isWithdrawn && $app->notes)
                        ? trim(preg_replace('/^.*?Alasan:\s*/i', '', $app->notes))
                        : '';
                @endphp
                <div class="p-4 space-y-3 transition-colors {{ $isWithdrawn ? 'bg-rose-50/50 dark:bg-rose-950/20 border-l-4 border-l-rose-400' : 'hover:bg-gray-50/50 dark:hover:bg-slate-800/30' }}">
                    <!-- Top Row: Candidate Profile Info & Status Badge -->
                    <div class="flex items-start justify-between gap-2.5">
                        <div class="flex items-center gap-3 min-w-0">
                            @php
                                $applicantPhoto = $app->applicantProfile?->photo_url;
                                $applicantName = $app->applicantProfile?->full_name ?? 'Pelamar';
                                $applicantInitials = strtoupper(substr($applicantName, 0, 2));
                            @endphp
                            <div class="relative w-11 h-11 shrink-0">
                                @if ($applicantPhoto)
                                    <img src="{{ $applicantPhoto }}" 
                                         alt="{{ $applicantName }}" 
                                         referrerpolicy="no-referrer" 
                                         class="w-11 h-11 rounded-full object-cover border border-gray-200 dark:border-slate-700 shadow-sm"
                                         onerror="this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.style.display='flex';">
                                    <div class="hidden w-11 h-11 rounded-full bg-slate-100 dark:bg-[#14203A] border border-slate-200 dark:border-[#1D2E54] text-slate-800 dark:text-[#93F514] font-bold text-xs items-center justify-center shadow-2xs">
                                        {{ $applicantInitials }}
                                    </div>
                                @else
                                    <div class="w-11 h-11 rounded-full bg-slate-100 dark:bg-[#14203A] border border-slate-200 dark:border-[#1D2E54] text-slate-800 dark:text-[#93F514] font-bold text-xs flex items-center justify-center shadow-2xs">
                                        {{ $applicantInitials }}
                                    </div>
                                @endif
                            </div>
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="font-bold text-gray-900 dark:text-white text-sm truncate max-w-[170px] sm:max-w-xs">{{ $app->applicantProfile->full_name ?? 'Pelamar' }}</span>
                                    @if (!$isWithdrawn && ($app->status === 'Submitted' || \Carbon\Carbon::parse($app->applied_at)->greaterThanOrEqualTo(now()->subHours(48))))
                                        <span class="inline-flex items-center px-1.5 py-0.2 rounded-full text-[9.5px] font-bold bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border border-amber-300/60 shrink-0">
                                            Baru
                                        </span>
                                    @endif
                                </div>
                                <span class="text-[11px] text-gray-500 dark:text-slate-400 block truncate">{{ $app->applicantProfile->user->email ?? '-' }}</span>
                                @if($app->applicantProfile && $app->applicantProfile->phone)
                                    <span class="text-[10.5px] text-gray-400 dark:text-slate-500 block">{{ $app->applicantProfile->phone }}</span>
                                @endif
                            </div>
                        </div>

                        <!-- Status Badge -->
                        <div class="shrink-0">
                            @if ($app->status === 'Accepted')
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10.5px] font-bold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800">
                                    Diterima
                                </span>
                            @elseif ($app->status === 'Rejected')
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10.5px] font-bold bg-rose-50 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400 border border-rose-200 dark:border-rose-800">
                                    Ditolak
                                </span>
                            @elseif ($app->status === 'Interview')
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10.5px] font-bold bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-200 dark:border-indigo-800">
                                    Wawancara
                                </span>
                            @elseif ($app->status === 'Shortlisted')
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10.5px] font-bold bg-purple-50 dark:bg-purple-950/60 text-purple-600 dark:text-purple-400 border border-purple-200 dark:border-purple-800">
                                    Lolos Ujian
                                </span>
                            @elseif ($app->status === 'Partial Approved')
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10.5px] font-bold bg-sky-50 dark:bg-sky-950/60 text-sky-700 dark:text-sky-300 border border-sky-200 dark:border-sky-800">
                                    Partial Approved
                                </span>
                            @elseif ($app->status === 'Reviewed')
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10.5px] font-bold bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 border border-amber-200 dark:border-amber-800">
                                    Lolos Berkas
                                </span>
                            @elseif ($isWithdrawn)
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10.5px] font-bold bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-300 dark:border-rose-800">
                                    <svg class="w-3 h-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                                    Dibatalkan
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10.5px] font-bold bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400 border border-blue-200 dark:border-blue-800">
                                    Diajukan
                                </span>
                            @endif
                        </div>
                    </div>

                    <!-- Job Position & Details Container -->
                    <div class="bg-gray-50/80 dark:bg-slate-800/40 rounded-xl p-3 border border-gray-100 dark:border-slate-800 space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-xs text-gray-900 dark:text-white truncate">{{ $app->job->title ?? 'Lowongan' }}</span>
                            @if ($app->job && $app->job->company)
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-semibold bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-900/60 shrink-0">
                                    {{ $app->job->company->name }}
                                </span>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-y-1 text-[11px] text-gray-500 dark:text-slate-400 pt-1 border-t border-gray-200/60 dark:border-slate-700/60">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                @if ($app->job && $app->job->department)
                                    <span class="text-gray-600 dark:text-slate-400 font-medium">{{ $app->job->department->name }}</span>
                                @endif
                                @if($app->applicantProfile && $app->applicantProfile->nik)
                                    <span class="text-gray-400 dark:text-slate-500">• NIK: {{ $app->applicantProfile->nik }}</span>
                                @endif
                                @if($app->applicantProfile && $app->applicantProfile->city)
                                    <span class="text-emerald-600 dark:text-emerald-400 font-medium">• {{ $app->applicantProfile->formatted_location }}</span>
                                @endif
                                @if($app->applicantProfile && $app->applicantProfile->domicile_same_as_ktp)
                                    <span class="text-amber-600 dark:text-amber-400 font-semibold" title="Pelamar menyalin alamat & kota domisili dari KTP — perlu diverifikasi">• Domisili = KTP</span>
                                @endif
                            </div>
                            <span class="text-[10.5px] text-gray-400 dark:text-slate-500 font-medium">
                                {{ \Carbon\Carbon::parse($app->applied_at)->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB
                            </span>
                        </div>
                    </div>

                    @if ($isWithdrawn)
                        <div class="px-3 py-2 rounded-xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-900/50 text-[11px] leading-relaxed">
                            <p class="font-bold text-rose-800 dark:text-rose-300 flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m0 3.75h.008v.008H12v-.008zM10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                                Dibatalkan oleh Pelamar
                            </p>
                            <p class="mt-0.5 text-rose-700 dark:text-rose-400 italic break-words">
                                Alasan: {{ $withdrawReason !== '' ? $withdrawReason : ($app->notes ?: 'Tidak ada alasan tertulis.') }}
                            </p>
                        </div>
                    @elseif ($app->notes)
                        <div class="px-3 py-2 rounded-xl bg-amber-50/60 dark:bg-amber-950/30 border border-amber-200/60 dark:border-amber-900/40 text-[11px] text-amber-800 dark:text-amber-300 italic leading-relaxed">
                            "{{ $app->notes }}"
                        </div>
                    @endif

                    @if (($app->test_reopen_status ?? 'none') === 'pending')
                        <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-300/80 dark:border-amber-800/70 text-[11px] text-amber-900 dark:text-amber-200">
                            <div class="min-w-0">
                                <p class="font-bold">Pengajuan Tes Ulang</p>
                                <p class="text-[10.5px] italic truncate">{{ $app->test_reopen_reason }}</p>
                            </div>
                            @if ($isAdmin)
                                <button type="button" @click="openReopenReviewModal(getRowPayload({{ $app->id }}))" class="px-2.5 py-1 rounded-lg bg-amber-600 text-white font-bold text-[10.5px] shrink-0 cursor-pointer">
                                    Tinjau
                                </button>
                            @endif
                        </div>
                    @endif

                    @php
                        $mobileHasTests = $app->activeJobTests()->isNotEmpty();
                        $mobileAllDone = $app->hasCompletedAllTests();
                        $mobileTestExpired = $app->isTestExpired();
                        $mobileDeadlineWib = $app->test_deadline_at ? $app->test_deadline_at->copy()->timezone('Asia/Jakarta') : null;
                    @endphp
                    @if (strtolower(trim($app->status ?? '')) === 'reviewed' && $mobileHasTests && !$mobileAllDone && $mobileDeadlineWib)
                        <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl border text-[11px] {{ $mobileTestExpired ? 'bg-rose-50 dark:bg-rose-950/30 border-rose-200 dark:border-rose-900/50 text-rose-700 dark:text-rose-300' : 'bg-blue-50/70 dark:bg-blue-950/30 border-blue-200/80 dark:border-blue-900/50 text-blue-700 dark:text-blue-300' }}">
                            <span class="font-semibold">
                                {{ $mobileTestExpired ? 'Tes Kadaluwarsa:' : 'Batas Tes:' }}
                                {{ $mobileDeadlineWib->translatedFormat('d M Y, H:i') }} WIB
                            </span>
                            @if ($isAdmin)
                                <button type="button" @click="openExtendTestModal(getRowPayload({{ $app->id }}))" class="px-2 py-1 rounded-lg bg-white dark:bg-slate-800 border border-current/30 font-bold text-[10.5px] shrink-0 cursor-pointer">
                                    Perpanjang
                                </button>
                            @endif
                        </div>
                    @elseif (in_array(strtolower(trim($app->status ?? '')), ['reviewed', 'shortlisted', 'interview']) && $mobileHasTests && $mobileAllDone)
                        <div class="flex items-center gap-2 px-3 py-2 rounded-xl border text-[11px] bg-teal-50/70 dark:bg-teal-950/30 border-teal-200/80 dark:border-teal-800/60 text-teal-700 dark:text-teal-300 font-semibold">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5" />
                            </svg>
                            <span>Semua tes pada lamaran sudah dikerjakan</span>
                        </div>
                    @endif

                    @if($isAdmin && strtolower(trim($app->status ?? '')) === 'accepted')
                        @if(($app->applicantProfile->user->role_id ?? null) == 4)
                            <div class="flex items-center justify-center gap-2 py-2 px-3 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-900/60 text-emerald-700 dark:text-emerald-300 text-xs font-semibold">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>Sudah menjadi karyawan</span>
                            </div>
                        @else
                            <button type="button" @click="openPromoteModal(getRowPayload({{ $app->id }}))" class="w-full inline-flex items-center justify-center gap-1.5 py-2 px-3 rounded-xl text-white bg-indigo-600 hover:bg-indigo-500 transition shadow-sm text-xs font-semibold cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                </svg>
                                <span>Angkat Jadi Karyawan</span>
                            </button>
                        @endif
                    @endif

                    <!-- Touch-Friendly Action Buttons -->
                    <div class="flex items-center gap-2 pt-1">
                        @if($cvUrl)
                            <a href="{{ $cvUrl }}" target="_blank" class="flex-1 inline-flex items-center justify-center gap-1.5 py-2 px-3 rounded-xl text-rose-600 dark:text-rose-400 bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/50 dark:hover:bg-rose-900/60 transition border border-rose-200/80 dark:border-rose-900/60 text-xs font-semibold cursor-pointer shadow-2xs" title="Buka Dokumen CV">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                </svg>
                                <span>CV</span>
                            </a>
                        @endif

                        <button type="button" @click="fetchAndOpenDetailModal({{ $app->id }})" class="flex-1 inline-flex items-center justify-center gap-1.5 py-2 px-3 rounded-xl text-gray-700 dark:text-slate-200 bg-gray-100 hover:bg-gray-200 dark:bg-slate-800 dark:hover:bg-slate-700 transition border border-gray-200 dark:border-slate-700 text-xs font-semibold cursor-pointer shadow-2xs">
                            <svg class="w-3.5 h-3.5 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            <span>Detail</span>
                        </button>

                        <button type="button" @click="openStatusModal(getRowPayload({{ $app->id }}))" class="flex-1 inline-flex items-center justify-center gap-1.5 py-2 px-3 rounded-xl text-white bg-emerald-600 hover:bg-emerald-500 transition shadow-sm text-xs font-semibold cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                            </svg>
                            <span>Proses</span>
                        </button>
                    </div>
                </div>
            @empty
                <div class="px-4 py-12 text-center text-gray-400 dark:text-slate-500">
                    <div class="flex flex-col items-center justify-center gap-2">
                        <svg class="w-10 h-10 text-gray-300 dark:text-slate-700" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        @if(!empty($isDesignatedRecruiter) && ($assignedJobsCount ?? 0) === 0)
                            <span class="text-sm font-bold text-gray-800 dark:text-slate-200">Belum Ada Lowongan yang Ditugaskan ke Anda</span>
                            <span class="text-xs text-gray-500 dark:text-slate-400 max-w-sm">Hak Recruiter Anda sudah aktif. Namun Admin HR belum memilih Anda sebagai Reviewer pada lowongan kerja mana pun. Setelah ditugaskan pada lowongan, pelamar posisi tersebut akan muncul di sini.</span>
                        @else
                            <span class="text-sm font-medium">Belum ada data lamaran kerja</span>
                            <span class="text-xs">Lamaran yang diajukan oleh pelamar akan muncul di sini.</span>
                        @endif
                    </div>
                </div>
            @endforelse
        </div>

        <!-- Desktop Table View (Visible on md: screens and above) -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-center border-collapse text-xs" style="min-width:890px">
                <thead>
                    <tr class="border-b border-gray-200 dark:border-slate-800 bg-gray-50/70 dark:bg-slate-800/50 text-gray-500 dark:text-slate-400 text-[10.5px] uppercase tracking-wide font-semibold">
                        {{-- Kolom No --}}
                        <th class="px-2 py-3 text-center w-9">No</th>
                        @if(in_array('applicant', $selectedColumns))
                            <th class="px-2.5 py-3 text-center cursor-pointer select-none hover:text-indigo-600 dark:hover:text-indigo-400 transition whitespace-nowrap" wire:click="sortBy('applicant')">
                                <div class="flex items-center justify-center gap-1">
                                    <span>Pelamar</span>
                                    @if($sortField === 'applicant')
                                        <svg class="w-3 h-3 text-indigo-600 dark:text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            @if($sortDirection === 'asc')
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 15l7-7 7 7" />
                                            @else
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" />
                                            @endif
                                        </svg>
                                    @else
                                        <svg class="w-3 h-3 text-gray-300 dark:text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4" />
                                        </svg>
                                    @endif
                                </div>
                            </th>
                        @endif
                        @if(in_array('contact', $selectedColumns))
                            <th class="px-2.5 py-3 text-center whitespace-nowrap">Kontak & NIK</th>
                        @endif
                        @if(in_array('job', $selectedColumns))
                            <th class="px-2.5 py-3 text-center whitespace-nowrap">
                                <div class="flex items-center justify-center gap-1.5">
                                    <button type="button" wire:click="sortBy('position')" class="flex items-center gap-0.5 uppercase cursor-pointer select-none hover:text-indigo-600 dark:hover:text-indigo-400 transition">
                                        <span>Posisi</span>
                                        @if($sortField === 'position')
                                            <svg class="w-3 h-3 text-indigo-600 dark:text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                @if($sortDirection === 'asc')
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 15l7-7 7 7" />
                                                @else
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" />
                                                @endif
                                            </svg>
                                        @else
                                            <svg class="w-3 h-3 text-gray-300 dark:text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4" />
                                            </svg>
                                        @endif
                                    </button>
                                    <span class="text-gray-300 dark:text-slate-700">|</span>
                                    <button type="button" wire:click="sortBy('company')" class="flex items-center gap-0.5 uppercase cursor-pointer select-none hover:text-indigo-600 dark:hover:text-indigo-400 transition">
                                        <span>Perusahaan</span>
                                        @if($sortField === 'company')
                                            <svg class="w-3 h-3 text-indigo-600 dark:text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                @if($sortDirection === 'asc')
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 15l7-7 7 7" />
                                                @else
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" />
                                                @endif
                                            </svg>
                                        @else
                                            <svg class="w-3 h-3 text-gray-300 dark:text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4" />
                                            </svg>
                                        @endif
                                    </button>
                                </div>
                            </th>
                        @endif
                        @if(in_array('applied_at', $selectedColumns))
                            <th class="px-2.5 py-3 text-center cursor-pointer select-none hover:text-indigo-600 dark:hover:text-indigo-400 transition whitespace-nowrap" wire:click="sortBy('applied_at')">
                                <div class="flex items-center justify-center gap-1">
                                    <span>Tanggal Melamar</span>
                                    @if($sortField === 'applied_at')
                                        <svg class="w-3 h-3 text-indigo-600 dark:text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            @if($sortDirection === 'asc')
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 15l7-7 7 7" />
                                            @else
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" />
                                            @endif
                                        </svg>
                                    @else
                                        <svg class="w-3 h-3 text-gray-300 dark:text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4" />
                                        </svg>
                                    @endif
                                </div>
                            </th>
                        @endif
                        @if(in_array('status', $selectedColumns))
                            <th class="px-2.5 py-3 text-center cursor-pointer select-none hover:text-indigo-600 dark:hover:text-indigo-400 transition whitespace-nowrap" wire:click="sortBy('status')">
                                <div class="flex items-center justify-center gap-1">
                                    <span>Status & Catatan</span>
                                    @if($sortField === 'status')
                                        <svg class="w-3 h-3 text-indigo-600 dark:text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            @if($sortDirection === 'asc')
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 15l7-7 7 7" />
                                            @else
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" />
                                            @endif
                                        </svg>
                                    @else
                                        <svg class="w-3 h-3 text-gray-300 dark:text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4" />
                                        </svg>
                                    @endif
                                </div>
                            </th>
                        @endif
                        @if(in_array('actions', $selectedColumns))
                            <th class="px-2.5 py-3 text-center whitespace-nowrap w-px">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-800/60 text-gray-700 dark:text-slate-300">
                    @forelse ($applications as $app)
                        @php
                            $isWithdrawn = in_array(strtolower((string) $app->status), ['withdrawn', 'dibatalkan']);
                            $withdrawReason = ($isWithdrawn && $app->notes)
                                ? trim(preg_replace('/^.*?Alasan:\s*/i', '', $app->notes))
                                : '';
                        @endphp
                        <tr class="transition-colors {{ $isWithdrawn ? 'bg-rose-50/60 dark:bg-rose-950/20 border-l-4 border-l-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/30' : 'hover:bg-gray-50/80 dark:hover:bg-slate-800/40' }}">
                            {{-- Nomor urut --}}
                            <td class="px-2 py-3 text-center align-middle text-xs font-semibold text-gray-400 dark:text-slate-500 shrink-0">
                                {{ ($applications->currentPage() - 1) * $applications->perPage() + $loop->iteration }}
                            </td>
                            @if(in_array('applicant', $selectedColumns))
                                <td class="px-2.5 py-3 text-left align-middle">
                                    <div class="flex items-center gap-2.5">
                                        @php
                                            $applicantPhoto = $app->applicantProfile?->photo_url;
                                            $applicantName = $app->applicantProfile?->full_name ?? 'Pelamar';
                                            $applicantInitials = strtoupper(substr($applicantName, 0, 2));
                                        @endphp
                                        <div class="relative w-9 h-9 shrink-0">
                                            @if ($applicantPhoto)
                                                <img src="{{ $applicantPhoto }}" 
                                                     alt="{{ $applicantName }}" 
                                                     referrerpolicy="no-referrer" 
                                                     class="w-9 h-9 rounded-full object-cover border border-gray-200 dark:border-slate-700 shadow-sm"
                                                     onerror="this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.style.display='flex';">
                                                <div class="hidden w-9 h-9 rounded-full bg-slate-100 dark:bg-[#14203A] border border-slate-200 dark:border-[#1D2E54] text-slate-800 dark:text-[#93F514] font-bold text-xs items-center justify-center shadow-2xs">
                                                    {{ $applicantInitials }}
                                                </div>
                                            @else
                                                <div class="w-9 h-9 rounded-full bg-slate-100 dark:bg-[#14203A] border border-slate-200 dark:border-[#1D2E54] text-slate-800 dark:text-[#93F514] font-bold text-xs flex items-center justify-center shadow-2xs">
                                                    {{ $applicantInitials }}
                                                </div>
                                            @endif
                                        </div>
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-1 flex-wrap">
                                                <span class="font-bold text-gray-900 dark:text-white text-[13px] leading-tight">{{ $app->applicantProfile->full_name ?? 'Pelamar' }}</span>
                                                @if (!$isWithdrawn && ($app->status === 'Submitted' || \Carbon\Carbon::parse($app->applied_at)->greaterThanOrEqualTo(now()->subHours(48))))
                                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded-full text-[9.5px] font-bold bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border border-amber-300/60" title="Lamaran baru diajukan">
                                                        Baru
                                                    </span>
                                                @endif
                                            </div>
                                            <span class="text-[11px] text-gray-500 dark:text-slate-400 block mt-0.5 truncate max-w-[145px]" title="{{ $app->applicantProfile->user->email ?? '-' }}">{{ $app->applicantProfile->user->email ?? '-' }}</span>
                                            @if($app->applicantProfile && $app->applicantProfile->phone)
                                                <span class="text-[10.5px] text-gray-400 dark:text-slate-500 block">{{ $app->applicantProfile->phone }}</span>
                                            @endif
                                            @if($app->applicantProfile && $app->applicantProfile->city)
                                                <div class="mt-1 space-y-0.5 text-[10.5px]">
                                                    <div class="flex items-center gap-1 text-emerald-600 dark:text-emerald-400 font-medium whitespace-nowrap"
                                                         title="Domisili: {{ $app->applicantProfile->city }}{{ $app->applicantProfile->ktp_city ? ' | KTP: ' . $app->applicantProfile->ktp_city : '' }}">
                                                        <svg class="w-3 h-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                                        </svg>
                                                        <span>{{ $app->applicantProfile->display_city }}</span>
                                                    </div>
                                                    @if($app->applicantProfile->display_ktp_city && strcasecmp($app->applicantProfile->display_city, $app->applicantProfile->display_ktp_city) !== 0)
                                                        <div class="flex items-center gap-1 pl-3.5 text-[9.5px] text-gray-400 dark:text-slate-400 font-normal whitespace-nowrap"
                                                             title="KTP: {{ $app->applicantProfile->ktp_city }}">
                                                            <span class="text-gray-400 dark:text-slate-500 font-mono text-[10px] leading-none">↳</span>
                                                            <span>KTP: {{ $app->applicantProfile->display_ktp_city }}</span>
                                                        </div>
                                                    @endif
                                                    @if($app->applicantProfile->domicile_same_as_ktp)
                                                        <div class="flex items-center gap-1 pl-3.5 text-[9.5px] text-amber-600 dark:text-amber-400 font-semibold whitespace-nowrap"
                                                             title="Pelamar menyalin alamat & kota domisili dari KTP — perlu diverifikasi">
                                                            <span class="font-mono text-[10px] leading-none">↳</span>
                                                            <span>Domisili = KTP</span>
                                                        </div>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                            @endif

                            @if(in_array('contact', $selectedColumns))
                                <td class="px-2.5 py-3 text-center align-middle">
                                    <div>
                                        <span class="font-medium text-gray-800 dark:text-slate-200 block">{{ $app->applicantProfile->phone ?? '-' }}</span>
                                        <span class="text-[11px] text-gray-400 block">NIK: {{ $app->applicantProfile->nik ?? '-' }}</span>
                                    </div>
                                </td>
                            @endif

                            @if(in_array('job', $selectedColumns))
                                <td class="px-2.5 py-3 text-center align-middle">
                                    <div class="flex flex-col items-center">
                                        <span class="font-semibold text-gray-800 dark:text-slate-200 block text-xs leading-snug">{{ $app->job->title ?? 'Lowongan' }}</span>
                                        <div class="flex flex-col items-center gap-1 mt-1">
                                            @if ($app->job && $app->job->company)
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-semibold bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-900/60">
                                                    {{ $app->job->company->name }}
                                                </span>
                                            @endif
                                            @if ($app->job && $app->job->department)
                                                <span class="text-[10px] text-gray-400 dark:text-slate-500">
                                                    {{ $app->job->department->name }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                            @endif

                            @if(in_array('applied_at', $selectedColumns))
                                <td class="px-2.5 py-3 text-center align-middle whitespace-nowrap">
                                    <div>
                                        <span class="text-gray-900 dark:text-white font-medium text-[11.5px] block">
                                            {{ \Carbon\Carbon::parse($app->applied_at)->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB
                                        </span>
                                        <span class="text-[10.5px] text-gray-400 dark:text-slate-500 block mt-0.5">
                                            {{ \Carbon\Carbon::parse($app->applied_at)->timezone('Asia/Jakarta')->diffForHumans() }}
                                        </span>
                                    </div>
                                </td>
                            @endif

                            @if(in_array('status', $selectedColumns))
                                <td class="px-2.5 py-3 text-center align-middle">
                                    <div class="flex flex-col items-center space-y-1">
                                        @php
                                            $appStatus = $app->status;
                                            $isOverride = str_contains($app->notes ?? '', 'Admin Override')
                                                || str_contains($app->recruiter_notes ?? '', 'Admin Override')
                                                || str_contains($app->admin_notes ?? '', 'Admin Override')
                                                || str_contains($app->test_recruiter_notes ?? '', 'Admin Override')
                                                || str_contains($app->test_admin_notes ?? '', 'Admin Override')
                                                || str_contains($app->interview_recruiter_notes ?? '', 'Admin Override')
                                                || str_contains($app->interview_admin_notes ?? '', 'Admin Override');
                                        @endphp

                                        @if ($appStatus === 'Accepted')
                                            @if ($isOverride)
                                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border border-amber-300 dark:border-amber-800 shadow-2xs whitespace-nowrap" title="Diterima melalui Admin Override / Emergency Approval">
                                                    <span>Diterima (Override)</span>
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800 whitespace-nowrap" title="Double Approved oleh Recruiter & HR">
                                                    <svg class="w-3.5 h-3.5 text-emerald-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                                    <span>Diterima (Double Approved)</span>
                                                </span>
                                            @endif
                                        @elseif ($appStatus === 'Rejected')
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-rose-50 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400 border border-rose-200 dark:border-rose-800 whitespace-nowrap">
                                                Ditolak
                                            </span>
                                        @elseif ($appStatus === 'Interview')
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-200 dark:border-indigo-800 whitespace-nowrap">
                                                Wawancara
                                            </span>
                                        @elseif ($appStatus === 'Shortlisted')
                                            @if ($isOverride)
                                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border border-amber-300 dark:border-amber-800 shadow-2xs whitespace-nowrap" title="Lolos Ujian melalui Admin Override (Hak Veto)">
                                                    <span>Lolos Ujian (Override)</span>
                                                </span>
                                            @else
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-purple-50 dark:bg-purple-950/60 text-purple-600 dark:text-purple-400 border border-purple-200 dark:border-purple-800 whitespace-nowrap">
                                                    Lolos Ujian
                                                </span>
                                            @endif
                                        @elseif ($appStatus === 'Partial Approved')
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-sky-50 dark:bg-sky-950/60 text-sky-700 dark:text-sky-300 border border-sky-200 dark:border-sky-800 whitespace-nowrap">
                                                Partial Approved
                                            </span>
                                        @elseif ($appStatus === 'Reviewed')
                                            @if ($isOverride)
                                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border border-amber-300 dark:border-amber-800 shadow-2xs whitespace-nowrap" title="Lolos Berkas melalui Admin Override (Hak Veto)">
                                                    <span>Lolos Berkas (Override)</span>
                                                </span>
                                            @else
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 border border-amber-200 dark:border-amber-800 whitespace-nowrap">
                                                    Lolos Berkas
                                                </span>
                                            @endif
                                        @elseif ($isWithdrawn)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-300 dark:border-rose-800 whitespace-nowrap" title="Pelamar membatalkan lamaran ini">
                                                <svg class="w-3 h-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                                                <span>Dibatalkan</span>
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400 border border-blue-200 dark:border-blue-800 whitespace-nowrap">
                                                Diajukan
                                            </span>
                                        @endif

                                        @if($appStatus === 'Interview' || $appStatus === 'Accepted')
                                            <!-- Tahap 3 (Pasca Wawancara) Double Approval Indicator -->
                                            <div class="flex items-center justify-center gap-1.5 mt-1 text-[10.5px] whitespace-nowrap">
                                                <span class="text-[10px] text-gray-400 font-semibold shrink-0">T3 Wawancara:</span>
                                                <span class="inline-flex items-center gap-0.5 font-medium {{ $app->interview_recruiter_approval === 'approved' ? 'text-emerald-600 dark:text-emerald-400' : ($app->interview_recruiter_approval === 'rejected' ? 'text-rose-500' : 'text-amber-600 dark:text-amber-400') }}" title="Kelayakan Recruiter: {{ ucfirst($app->interview_recruiter_approval) }}{{ $app->interview_recruiter_notes ? ' - ' . $app->interview_recruiter_notes : '' }}">
                                                    <span class="text-[9.5px]">Recruiter</span>
                                                    @if($app->interview_recruiter_approval === 'approved')
                                                        <span class="font-bold text-emerald-600">✓</span>
                                                    @elseif($app->interview_recruiter_approval === 'rejected')
                                                        <span class="font-bold text-rose-500">✕</span>
                                                    @else
                                                        <span class="font-bold text-amber-500">⏳</span>
                                                    @endif
                                                </span>
                                                <span class="text-gray-300 dark:text-slate-700">•</span>
                                                <span class="inline-flex items-center gap-0.5 font-medium {{ $app->interview_admin_approval === 'approved' ? 'text-emerald-600 dark:text-emerald-400' : ($app->interview_admin_approval === 'rejected' ? 'text-rose-500' : 'text-amber-600 dark:text-amber-400') }}" title="Persetujuan HR: {{ ucfirst($app->interview_admin_approval) }}{{ $app->interview_admin_notes ? ' - ' . $app->interview_admin_notes : '' }}">
                                                    <span class="text-[9.5px]">HR</span>
                                                    @if($app->interview_admin_approval === 'approved')
                                                        <span class="font-bold text-emerald-600">✓</span>
                                                    @elseif($app->interview_admin_approval === 'rejected')
                                                        <span class="font-bold text-rose-500">✕</span>
                                                    @else
                                                        <span class="font-bold text-amber-500">⏳</span>
                                                    @endif
                                                </span>
                                            </div>
                                        @elseif($appStatus === 'Reviewed' || $appStatus === 'Shortlisted' || $app->test_recruiter_approval !== 'pending' || $app->test_admin_approval !== 'pending')
                                            <!-- Tahap 2 (Ujian Online & Psikotes) Double Approval Indicator -->
                                            <div class="flex items-center justify-center gap-1.5 mt-1 text-[10.5px] whitespace-nowrap">
                                                <span class="text-[10px] text-gray-400 font-semibold shrink-0">T2 Ujian:</span>
                                                <span class="inline-flex items-center gap-0.5 font-medium {{ $app->test_recruiter_approval === 'approved' ? 'text-emerald-600 dark:text-emerald-400' : ($app->test_recruiter_approval === 'rejected' ? 'text-rose-500' : 'text-amber-600 dark:text-amber-400') }}" title="Recruiter Teknis: {{ ucfirst($app->test_recruiter_approval) }}{{ $app->test_recruiter_notes ? ' - ' . $app->test_recruiter_notes : '' }}">
                                                    <span class="text-[9.5px]">Teknis</span>
                                                    @if($app->test_recruiter_approval === 'approved')
                                                        <span class="font-bold text-emerald-600">✓</span>
                                                    @elseif($app->test_recruiter_approval === 'rejected')
                                                        <span class="font-bold text-rose-500">✕</span>
                                                    @else
                                                        <span class="font-bold text-amber-500">⏳</span>
                                                    @endif
                                                </span>
                                                <span class="text-gray-300 dark:text-slate-700">•</span>
                                                <span class="inline-flex items-center gap-0.5 font-medium {{ $app->test_admin_approval === 'approved' ? 'text-emerald-600 dark:text-emerald-400' : ($app->test_admin_approval === 'rejected' ? 'text-rose-500' : 'text-amber-600 dark:text-amber-400') }}" title="HR Verifikasi: {{ ucfirst($app->test_admin_approval) }}{{ $app->test_admin_notes ? ' - ' . $app->test_admin_notes : '' }}">
                                                    <span class="text-[9.5px]">HR</span>
                                                    @if($app->test_admin_approval === 'approved')
                                                        <span class="font-bold text-emerald-600">✓</span>
                                                    @elseif($app->test_admin_approval === 'rejected')
                                                        <span class="font-bold text-rose-500">✕</span>
                                                    @else
                                                        <span class="font-bold text-amber-500">⏳</span>
                                                    @endif
                                                </span>
                                            </div>
                                            @php
                                                $desktopHasTests = $app->activeJobTests()->isNotEmpty();
                                                $desktopAllDone = $app->hasCompletedAllTests();
                                                $desktopTestExpired = $app->isTestExpired();
                                                $desktopDeadlineWib = $app->test_deadline_at ? $app->test_deadline_at->copy()->timezone('Asia/Jakarta') : null;
                                            @endphp
                                            @if ($appStatus === 'Reviewed' && $desktopHasTests && !$desktopAllDone && $desktopDeadlineWib)
                                                <div class="mt-1 inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-semibold border whitespace-nowrap {{ $desktopTestExpired ? 'bg-rose-50 dark:bg-rose-950/40 border-rose-200 dark:border-rose-800/60 text-rose-700 dark:text-rose-300' : 'bg-blue-50 dark:bg-blue-950/40 border-blue-200 dark:border-blue-800/60 text-blue-700 dark:text-blue-300' }}"
                                                    title="Batas akhir pengerjaan tes online">
                                                    <span>{{ $desktopTestExpired ? 'Tes Kadaluwarsa:' : 'Batas Tes:' }} {{ $desktopDeadlineWib->translatedFormat('d M, H:i') }} WIB</span>
                                                </div>
                                            @endif
                                        @else
                                            <!-- Tahap 1 (Berkas Administrasi) Double Approval Indicator -->
                                            <div class="flex items-center justify-center gap-1.5 mt-1 text-[10.5px] whitespace-nowrap">
                                                <span class="text-[10px] text-gray-400 font-semibold shrink-0">T1 Berkas:</span>
                                                <span class="inline-flex items-center gap-0.5 font-medium {{ $app->recruiter_approval === 'approved' ? 'text-emerald-600 dark:text-emerald-400' : ($app->recruiter_approval === 'rejected' ? 'text-rose-500' : 'text-gray-400 dark:text-slate-500') }}" title="Verifikasi Recruiter: {{ ucfirst($app->recruiter_approval) }}{{ $app->recruiter_notes ? ' - ' . $app->recruiter_notes : '' }}">
                                                    <span class="text-[9.5px]">Recruiter</span>
                                                    @if($app->recruiter_approval === 'approved')
                                                        <span class="font-bold text-emerald-600">✓</span>
                                                    @elseif($app->recruiter_approval === 'rejected')
                                                        <span class="font-bold text-rose-500">✕</span>
                                                    @else
                                                        <span class="font-bold text-amber-500">⏳</span>
                                                    @endif
                                                </span>
                                                <span class="text-gray-300 dark:text-slate-700">•</span>
                                                <span class="inline-flex items-center gap-0.5 font-medium {{ $app->admin_approval === 'approved' ? 'text-emerald-600 dark:text-emerald-400' : ($app->admin_approval === 'rejected' ? 'text-rose-500' : 'text-gray-400 dark:text-slate-500') }}" title="Verifikasi HR/Admin: {{ ucfirst($app->admin_approval) }}{{ $app->admin_notes ? ' - ' . $app->admin_notes : '' }}">
                                                    <span class="text-[9.5px]">HR</span>
                                                    @if($app->admin_approval === 'approved')
                                                        <span class="font-bold text-emerald-600">✓</span>
                                                    @elseif($app->admin_approval === 'rejected')
                                                        <span class="font-bold text-rose-500">✕</span>
                                                    @else
                                                        <span class="font-bold text-amber-500">⏳</span>
                                                    @endif
                                                </span>
                                            </div>
                                        @endif

                                        @if ($app->isExpiredFailed())
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[9.5px] font-bold bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 text-rose-700 dark:text-rose-300 whitespace-nowrap">
                                                Gugur Batas Tes
                                            </span>
                                        @endif

                                        @if (($app->test_reopen_status ?? 'none') === 'pending')
                                            <div class="mt-1 px-2 py-1 rounded-lg bg-amber-50 dark:bg-amber-950/40 border border-amber-300/80 dark:border-amber-800/70 max-w-[185px] mx-auto text-center">
                                                <p class="text-[10px] font-bold text-amber-800 dark:text-amber-300 whitespace-nowrap">
                                                    Request Tes Ulang
                                                </p>
                                                <p class="text-[10px] text-amber-700 dark:text-amber-200 italic mt-0.5 truncate" title="{{ $app->test_reopen_reason }}">
                                                    {{ $app->test_reopen_reason }}
                                                </p>
                                            </div>
                                        @endif

                                        @if ($isWithdrawn)
                                            <div class="mt-1 px-2 py-1 rounded-lg bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-900/50 max-w-[180px] mx-auto text-center">
                                                <p class="text-[10px] font-bold text-rose-800 dark:text-rose-300 flex items-center justify-center gap-1 whitespace-nowrap">
                                                    <svg class="w-3 h-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m0 3.75h.008v.008H12v-.008zM10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                                                    <span>Dibatalkan oleh Pelamar</span>
                                                </p>
                                                <p class="text-[10px] text-rose-700 dark:text-rose-400 italic mt-0.5 truncate" title="{{ $withdrawReason !== '' ? $withdrawReason : ($app->notes ?: 'Tidak ada alasan tertulis.') }}">
                                                    Alasan: {{ $withdrawReason !== '' ? $withdrawReason : ($app->notes ?: 'Tidak ada alasan tertulis.') }}
                                                </p>
                                            </div>
                                        @elseif ($app->notes)
                                            <p class="text-[10.5px] text-gray-400 dark:text-slate-500 italic truncate max-w-[180px] mx-auto" title="{{ $app->notes }}">
                                                "{{ $app->notes }}"
                                            </p>
                                        @endif
                                    </div>
                                </td>
                            @endif

                            @if(in_array('actions', $selectedColumns))
                                <td class="px-2.5 py-3 text-center align-middle w-px">
                                    <div class="flex items-center gap-1 flex-nowrap w-full">
                                        @php
                                            $cvUrl = $app->applicantProfile?->cv_preview_url;
                                        @endphp

                                        {{-- CV badge --}}
                                        @if($cvUrl)
                                            <a href="{{ $cvUrl }}" target="_blank"
                                               class="shrink-0 inline-flex items-center gap-1 px-2 py-1 rounded-lg text-[11px] font-semibold text-rose-600 dark:text-rose-400 bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/50 dark:hover:bg-rose-900/60 border border-rose-200/80 dark:border-rose-900/60 transition-colors cursor-pointer whitespace-nowrap shadow-2xs"
                                               title="Buka Dokumen CV Pelamar (PDF)">
                                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                                </svg>
                                                <span>CV</span>
                                            </a>
                                        @endif

                                        {{-- Detail (eye) icon --}}
                                        <button @click="fetchAndOpenDetailModal({{ $app->id }})"
                                                class="shrink-0 inline-flex items-center justify-center w-7 h-7 rounded-lg text-gray-500 hover:text-indigo-600 dark:hover:text-indigo-400 bg-white hover:bg-gray-100 dark:bg-slate-800 dark:hover:bg-slate-700 border border-gray-200 dark:border-slate-700 transition-colors cursor-pointer shadow-2xs"
                                                title="Lihat Profil Lengkap">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                            </svg>
                                        </button>

                                        {{-- Proses button --}}
                                        <button @click="openStatusModal(getRowPayload({{ $app->id }}))"
                                                class="flex-auto inline-flex items-center justify-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-semibold text-white bg-emerald-600 hover:bg-emerald-500 transition-all cursor-pointer whitespace-nowrap shadow-xs"
                                                title="Update Status Lamaran">
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                            <span>Proses</span>
                                        </button>

                                        @php
                                            $desktopNormalizedStatus = strtolower(trim($app->status ?? ''));
                                            $desktopHasTests = $app->activeJobTests()->isNotEmpty();
                                            $desktopAllTestsDone = $desktopHasTests && $app->hasCompletedAllTests();
                                        @endphp
                                        {{-- Extend Test Deadline (Admin only, Reviewed with unfinished tests) / Completed All Tests badge --}}
                                        @if ($isAdmin && $desktopNormalizedStatus === 'reviewed' && $desktopHasTests && !$desktopAllTestsDone)
                                            <button type="button" @click="openExtendTestModal(getRowPayload({{ $app->id }}))"
                                                    class="shrink-0 inline-flex items-center justify-center w-7 h-7 rounded-lg text-amber-600 dark:text-amber-400 bg-amber-50 hover:bg-amber-100 dark:bg-amber-950/50 dark:hover:bg-amber-900/60 border border-amber-200 dark:border-amber-900/60 transition-colors cursor-pointer shadow-2xs"
                                                    title="Belum semua tes selesai — klik untuk perpanjang batas waktu">
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                </svg>
                                            </button>
                                        @elseif (in_array($desktopNormalizedStatus, ['reviewed', 'shortlisted', 'interview']) && $desktopAllTestsDone)
                                            <span class="shrink-0 inline-flex items-center justify-center w-7 h-7 rounded-lg text-teal-600 dark:text-teal-400 bg-teal-50 dark:bg-teal-950/50 border border-teal-200 dark:border-teal-800/80 shadow-2xs"
                                                  title="Semua tes pada lamaran sudah dikerjakan">
                                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5" />
                                                </svg>
                                            </span>
                                        @endif

                                        {{-- Review Test Reopen Request (Admin only) --}}
                                        @if ($isAdmin && ($app->test_reopen_status ?? 'none') === 'pending')
                                            <button type="button" @click="openReopenReviewModal(getRowPayload({{ $app->id }}))"
                                                    class="shrink-0 inline-flex items-center justify-center w-7 h-7 rounded-lg text-amber-700 dark:text-amber-300 bg-amber-100 hover:bg-amber-200 dark:bg-amber-950/60 dark:hover:bg-amber-900/70 border border-amber-300 dark:border-amber-800 transition-colors cursor-pointer shadow-2xs"
                                                    title="Tinjau Permintaan Tes Ulang">
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                                </svg>
                                            </button>
                                        @endif

                                        {{-- Promote to Employee --}}
                                        @if($isAdmin && strtolower(trim($app->status ?? '')) === 'accepted')
                                            @if(($app->applicantProfile->user->role_id ?? null) == 4)
                                                <span class="shrink-0 inline-flex items-center justify-center w-7 h-7 rounded-lg text-emerald-600 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-900/60"
                                                      title="Sudah menjadi karyawan">
                                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                    </svg>
                                                </span>
                                            @else
                                                <button @click="openPromoteModal(getRowPayload({{ $app->id }}))"
                                                        class="shrink-0 inline-flex items-center justify-center w-7 h-7 rounded-lg text-indigo-600 dark:text-indigo-400 bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-950/50 dark:hover:bg-indigo-900/60 border border-indigo-200 dark:border-indigo-900/60 transition-colors cursor-pointer shadow-2xs"
                                                        title="Angkat Jadi Karyawan">
                                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                                    </svg>
                                                </button>
                                            @endif
                                        @endif

                                        {{-- Delete icon --}}
                                        <button @click="openDeleteModal(getRowPayload({{ $app->id }}))"
                                                class="shrink-0 inline-flex items-center justify-center w-7 h-7 rounded-lg text-gray-400 hover:text-rose-600 dark:hover:text-rose-400 bg-white hover:bg-rose-50 dark:bg-slate-800 dark:hover:bg-rose-950/40 border border-gray-200 dark:border-slate-700 hover:border-rose-200 dark:hover:border-rose-900/50 transition-colors cursor-pointer shadow-2xs"
                                                title="Hapus Data Lamaran">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ max(count($selectedColumns), 1) + 1 }}" class="px-6 py-12 text-center text-gray-400 dark:text-slate-500">
                                <div class="flex flex-col items-center justify-center gap-2">
                                    <svg class="w-10 h-10 text-gray-300 dark:text-slate-700" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    @if(!empty($isDesignatedRecruiter) && ($assignedJobsCount ?? 0) === 0)
                                        <span class="text-sm font-bold text-gray-800 dark:text-slate-200">Belum Ada Lowongan yang Ditugaskan ke Anda</span>
                                        <span class="text-xs text-gray-500 dark:text-slate-400 max-w-md">Hak Recruiter Anda sudah aktif. Namun Admin HR belum memilih Anda sebagai Reviewer pada lowongan kerja mana pun. Setelah ditugaskan pada lowongan, pelamar posisi tersebut akan muncul di sini.</span>
                                    @else
                                        <span class="text-sm font-medium">Belum ada data lamaran kerja</span>
                                        <span class="text-xs">Lamaran yang diajukan oleh pelamar akan muncul di sini.</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($applications->hasPages() || $perPage != 10)
            <div class="px-4 sm:px-6 py-3.5 sm:py-4 border-t border-gray-200 dark:border-slate-800 flex flex-col sm:flex-row items-center justify-between gap-3">
                <div class="flex items-center justify-between sm:justify-start w-full sm:w-auto gap-2">
                    <span class="text-xs text-gray-500 dark:text-slate-400">Tampilkan</span>
                    <select wire:model.live="perPage" class="pl-2.5 pr-7 py-1.5 text-xs rounded-lg bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-700 dark:text-slate-200 focus:ring-2 focus:ring-indigo-500 focus:outline-none transition cursor-pointer">
                        <option value="10">10</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                        <option value="250">250</option>
                        <option value="500">500</option>
                    </select>
                    <span class="text-xs text-gray-500 dark:text-slate-400">data per halaman</span>
                </div>
                @if ($applications->hasPages())
                    <div class="w-full sm:w-auto flex justify-center sm:justify-end overflow-x-auto">
                        {{ $applications->links() }}
                    </div>
                @endif
            </div>
        @endif
    </div>

    <!-- Detail Applicant Modal (Portrait Document View - Read Only) -->
    @include('livewire.admin.applicants.partials.detail-modal-portrait')

    <!-- Update Status Modal (Update Only) -->
    <div x-show="showStatusModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title-status" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen p-3 sm:p-4 text-center sm:block sm:p-0">
            <div x-show="showStatusModal" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" @click="showStatusModal = false" class="fixed inset-0 transition-opacity bg-gray-900/60 dark:bg-black/70 backdrop-blur-sm"></div>

            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

            <div x-show="showStatusModal" 
                x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" 
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100" 
                x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100" 
                x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" 
                @keydown.escape.window="showStatusModal = false"
                class="inline-block align-bottom sm:align-middle bg-white dark:bg-slate-900 rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:max-w-2xl w-full border border-gray-200 dark:border-slate-800 my-auto">
                
                <div class="p-4 sm:p-6">
                    <!-- Modal Header -->
                    <div class="flex items-center justify-between pb-3.5 border-b border-gray-100 dark:border-slate-800">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0 border border-indigo-100 dark:border-indigo-900/50">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-sm sm:text-base font-bold text-gray-900 dark:text-white leading-tight" id="modal-title-status">
                                    <span x-show="statusData.approval_mode === 'recruiter_review'">Rekomendasi Berkas (Recruiter)</span>
                                    <span x-show="statusData.approval_mode === 'admin_review'">Verifikasi Berkas HR / Admin</span>
                                    <span x-show="statusData.approval_mode === 'test_recruiter_review'">Evaluasi Teknis Ujian (Recruiter)</span>
                                    <span x-show="statusData.approval_mode === 'test_admin_review'">Verifikasi Hasil Ujian HR / Admin</span>
                                    <span x-show="statusData.approval_mode === 'interview_recruiter_review'">Persetujuan Recruiter (Pasca Wawancara)</span>
                                    <span x-show="statusData.approval_mode === 'interview_admin_review'">Persetujuan HR / Admin (Pasca Wawancara)</span>
                                    <span x-show="statusData.approval_mode === 'direct'">Ubah Status Lamaran Langsung</span>
                                </h3>
                                <p class="text-[11px] text-gray-500 dark:text-slate-400">Pembaruan keputusan dan alur seleksi pelamar</p>
                            </div>
                        </div>
                        <button type="button" @click="showStatusModal = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 p-1.5 rounded-lg hover:bg-gray-100 dark:hover:bg-slate-800 transition cursor-pointer">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <!-- Modal Body Form -->
                    <form :action="'{{ $formActionPrefix }}' + statusData.id" method="POST" @submit="setTimeout(() => isSubmittingStatus = true, 50)" class="mt-4 space-y-3.5">
                        @csrf
                        @method('PUT')

                        <!-- Hidden Approval Type Field -->
                        <input type="hidden" name="approval_type" :value="statusData.approval_mode">

                        <!-- Scrollable Form Body Container -->
                        <div class="max-h-[62vh] overflow-y-auto space-y-3.5 pr-1.5 custom-scrollbar">

                            <!-- Compact Applicant Identity & Workflow Status Strip -->
                            <div class="p-3 rounded-xl bg-gray-50/80 dark:bg-slate-800/60 border border-gray-200/70 dark:border-slate-700/60 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 text-xs">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="font-bold text-sm text-gray-900 dark:text-white" x-text="statusData.applicant_name"></span>
                                        <span class="px-2 py-0.5 rounded-md text-[10.5px] font-semibold bg-gray-200/70 dark:bg-slate-700 text-gray-700 dark:text-slate-200 shrink-0" x-text="statusData.initial_status || statusData.status"></span>
                                    </div>
                                    <div class="flex items-center gap-2 text-[11px] text-gray-500 dark:text-slate-400 mt-0.5 flex-wrap">
                                        <span class="font-medium text-indigo-600 dark:text-indigo-400" x-text="statusData.job_title"></span>
                                        <template x-if="statusData.applicant_email">
                                            <span class="inline-flex items-center gap-1 text-gray-400 dark:text-slate-500">
                                                <span>&bull;</span>
                                                <span x-text="statusData.applicant_email" class="truncate max-w-[220px]"></span>
                                            </span>
                                        </template>
                                    </div>
                                </div>

                                <!-- Mini Stage Progress Badges -->
                                <div class="flex items-center gap-1.5 shrink-0 flex-wrap">
                                    <!-- Tahap 1: Berkas -->
                                    <template x-if="statusData.status === 'Submitted' || statusData.status === 'Partial Approved' || statusData.approval_mode === 'recruiter_review' || statusData.approval_mode === 'admin_review'">
                                        <div class="flex items-center gap-1.5 text-[11px]">
                                            <span class="px-2 py-0.5 rounded-md border text-[10.5px]" :class="statusData.recruiter_approval === 'approved' ? 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 font-medium' : (statusData.recruiter_approval === 'rejected' ? 'bg-rose-50 dark:bg-rose-950/40 border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 font-medium' : 'bg-white dark:bg-slate-900 border-gray-200 dark:border-slate-700 text-gray-500 dark:text-slate-400')">
                                                Recruiter: <strong x-text="statusData.recruiter_approval === 'approved' ? 'Disetujui' : (statusData.recruiter_approval === 'rejected' ? 'Ditolak' : 'Menunggu')"></strong>
                                            </span>
                                            <span class="px-2 py-0.5 rounded-md border text-[10.5px]" :class="statusData.admin_approval === 'approved' ? 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 font-medium' : (statusData.admin_approval === 'rejected' ? 'bg-rose-50 dark:bg-rose-950/40 border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 font-medium' : 'bg-white dark:bg-slate-900 border-gray-200 dark:border-slate-700 text-gray-500 dark:text-slate-400')">
                                                HR: <strong x-text="statusData.admin_approval === 'approved' ? 'Disetujui' : (statusData.admin_approval === 'rejected' ? 'Ditolak' : 'Menunggu')"></strong>
                                            </span>
                                        </div>
                                    </template>

                                    <!-- Tahap 2: Ujian -->
                                    <template x-if="statusData.status === 'Reviewed' || statusData.status === 'Shortlisted' || statusData.approval_mode === 'test_recruiter_review' || statusData.approval_mode === 'test_admin_review'">
                                        <div class="flex items-center gap-1.5 text-[11px]">
                                            <span class="px-2 py-0.5 rounded-md border text-[10.5px]" :class="statusData.test_recruiter_approval === 'approved' ? 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 font-medium' : (statusData.test_recruiter_approval === 'rejected' ? 'bg-rose-50 dark:bg-rose-950/40 border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 font-medium' : 'bg-white dark:bg-slate-900 border-gray-200 dark:border-slate-700 text-gray-500 dark:text-slate-400')">
                                                Teknis: <strong x-text="statusData.test_recruiter_approval === 'approved' ? 'Lolos' : (statusData.test_recruiter_approval === 'rejected' ? 'Tidak Lolos' : 'Menunggu')"></strong>
                                            </span>
                                            <span class="px-2 py-0.5 rounded-md border text-[10.5px]" :class="statusData.test_admin_approval === 'approved' ? 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 font-medium' : (statusData.test_admin_approval === 'rejected' ? 'bg-rose-50 dark:bg-rose-950/40 border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 font-medium' : 'bg-white dark:bg-slate-900 border-gray-200 dark:border-slate-700 text-gray-500 dark:text-slate-400')">
                                                HR: <strong x-text="statusData.test_admin_approval === 'approved' ? 'Disetujui' : (statusData.test_admin_approval === 'rejected' ? 'Ditolak' : 'Menunggu')"></strong>
                                            </span>
                                        </div>
                                    </template>

                                    <!-- Tahap 3: Wawancara -->
                                    <template x-if="statusData.status === 'Interview' || statusData.status === 'Accepted' || statusData.approval_mode === 'interview_recruiter_review' || statusData.approval_mode === 'interview_admin_review'">
                                        <div class="flex items-center gap-1.5 text-[11px]">
                                            <span class="px-2 py-0.5 rounded-md border text-[10.5px]" :class="statusData.interview_recruiter_approval === 'approved' ? 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 font-medium' : (statusData.interview_recruiter_approval === 'rejected' ? 'bg-rose-50 dark:bg-rose-950/40 border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 font-medium' : 'bg-white dark:bg-slate-900 border-gray-200 dark:border-slate-700 text-gray-500 dark:text-slate-400')">
                                                Recruiter: <strong x-text="statusData.interview_recruiter_approval === 'approved' ? 'Layak' : (statusData.interview_recruiter_approval === 'rejected' ? 'Tidak Layak' : 'Menunggu')"></strong>
                                            </span>
                                            <span class="px-2 py-0.5 rounded-md border text-[10.5px]" :class="statusData.interview_admin_approval === 'approved' ? 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 font-medium' : (statusData.interview_admin_approval === 'rejected' ? 'bg-rose-50 dark:bg-rose-950/40 border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 font-medium' : 'bg-white dark:bg-slate-900 border-gray-200 dark:border-slate-700 text-gray-500 dark:text-slate-400')">
                                                HR: <strong x-text="statusData.interview_admin_approval === 'approved' ? 'Disetujui' : (statusData.interview_admin_approval === 'rejected' ? 'Ditolak' : 'Menunggu')"></strong>
                                            </span>
                                        </div>
                                    </template>
                                </div>
                            </div>

                            <!-- Reactive Quota Status Alert -->
                            <template x-if="statusData.job_quota > 0 && isAcceptedAction()">
                                <div class="transition-all duration-200">
                                    <template x-if="statusData.job_is_quota_full">
                                        <div class="p-3 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-300 dark:border-amber-800 text-amber-900 dark:text-amber-200 text-xs flex items-start gap-2.5 shadow-xs">
                                            <svg class="w-4 h-4 text-amber-600 dark:text-amber-400 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                            </svg>
                                            <div class="space-y-0.5">
                                                <span class="font-bold block text-amber-800 dark:text-amber-300">Pemberitahuan: Target Kuota Posisi Sudah Terpenuhi</span>
                                                <p class="text-[11px] leading-relaxed text-amber-700 dark:text-amber-300/90">
                                                    Target kuota untuk lowongan ini telah terisi penuh (<strong x-text="statusData.job_accepted_count + '/' + statusData.job_quota + ' orang'"></strong>). Menyetujui kandidat ini akan menambah penerimaan melebihi kuota awal. Keputusan tetap berada di tangan Anda.
                                                </p>
                                            </div>
                                        </div>
                                    </template>
                                    <template x-if="!statusData.job_is_quota_full">
                                        <div class="p-2.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 text-xs flex items-center justify-between gap-2 shadow-xs">
                                            <div class="flex items-center gap-2">
                                                <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                </svg>
                                                <span>Status Kuota: <strong x-text="statusData.job_accepted_count + '/' + statusData.job_quota"></strong> kuota telah terisi (Sisa: <strong x-text="statusData.job_remaining_quota + ' orang'"></strong>).</span>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </template>

                            <!-- Subtle Recruiter Feedback Note (if present) -->
                            <template x-if="(statusData.approval_mode === 'test_admin_review' && statusData.test_recruiter_notes) || (statusData.approval_mode === 'interview_admin_review' && statusData.interview_recruiter_notes) || (statusData.approval_mode === 'admin_review' && statusData.recruiter_notes)">
                                <div class="px-3 py-2 rounded-xl bg-amber-50/70 dark:bg-amber-950/30 border border-amber-200/70 dark:border-amber-800/50 text-[11px] text-amber-900 dark:text-amber-200 flex items-start gap-2">
                                    <svg class="w-4 h-4 text-amber-600 dark:text-amber-400 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z" />
                                    </svg>
                                    <div>
                                        <span class="font-semibold">Catatan Recruiter:</span>
                                        <span class="italic" x-text="'“' + (statusData.test_recruiter_notes || statusData.interview_recruiter_notes || statusData.recruiter_notes) + '”'"></span>
                                    </div>
                                </div>
                            </template>

                            @if($isAdmin)
                                <!-- Mode Switcher Tabs for Admin -->
                                <div class="flex items-center p-1 bg-gray-100 dark:bg-slate-800 rounded-xl text-xs font-medium">
                                    <template x-if="statusData.initial_status === 'Interview'">
                                        <button type="button" 
                                            @click="statusData.approval_mode = 'interview_admin_review'; statusData.status = statusData.initial_status"
                                            :class="statusData.approval_mode === 'interview_admin_review' ? 'bg-white dark:bg-slate-900 text-indigo-600 dark:text-indigo-400 shadow-sm font-bold' : 'text-gray-500 dark:text-slate-400 hover:text-gray-900 dark:hover:text-white'"
                                            class="flex-1 py-1.5 px-3 rounded-lg transition text-center flex items-center justify-center gap-1.5 cursor-pointer">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                            </svg>
                                            <span>Verifikasi HR Wawancara</span>
                                        </button>
                                    </template>
                                    <template x-if="statusData.initial_status === 'Reviewed' || statusData.initial_status === 'Shortlisted'">
                                        <button type="button" 
                                            @click="statusData.approval_mode = 'test_admin_review'; statusData.status = statusData.initial_status"
                                            :class="statusData.approval_mode === 'test_admin_review' ? 'bg-white dark:bg-slate-900 text-indigo-600 dark:text-indigo-400 shadow-sm font-bold' : 'text-gray-500 dark:text-slate-400 hover:text-gray-900 dark:hover:text-white'"
                                            class="flex-1 py-1.5 px-3 rounded-lg transition text-center flex items-center justify-center gap-1.5 cursor-pointer">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                            </svg>
                                            <span>Verifikasi HR Ujian</span>
                                        </button>
                                    </template>
                                    <template x-if="statusData.initial_status !== 'Interview' && statusData.initial_status !== 'Reviewed' && statusData.initial_status !== 'Shortlisted'">
                                        <button type="button" 
                                            @click="statusData.approval_mode = 'admin_review'; statusData.status = statusData.initial_status"
                                            :class="statusData.approval_mode === 'admin_review' ? 'bg-white dark:bg-slate-900 text-indigo-600 dark:text-indigo-400 shadow-sm font-bold' : 'text-gray-500 dark:text-slate-400 hover:text-gray-900 dark:hover:text-white'"
                                            class="flex-1 py-1.5 px-3 rounded-lg transition text-center flex items-center justify-center gap-1.5 cursor-pointer">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                            </svg>
                                            <span>Verifikasi HR Berkas</span>
                                        </button>
                                    </template>
                                    <button type="button" 
                                        @click="switchToDirectMode()"
                                        :class="statusData.approval_mode === 'direct' ? 'bg-white dark:bg-slate-900 text-indigo-600 dark:text-indigo-400 shadow-sm font-bold' : 'text-gray-500 dark:text-slate-400 hover:text-gray-900 dark:hover:text-white'"
                                        class="flex-1 py-1.5 px-3 rounded-lg transition text-center flex items-center justify-center gap-1.5 cursor-pointer">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7" />
                                        </svg>
                                        <span>Ubah Status Bebas</span>
                                    </button>
                                </div>
                            @endif

                            <!-- Double Approval Review Decision (For Recruiter or Admin Review Mode) -->
                            <div x-show="statusData.approval_mode !== 'direct'" class="space-y-3">
                                <input type="hidden" name="decision" :value="statusData.decision">

                                <!-- Tahap 2: Recruiter Test Review -->
                                <template x-if="statusData.approval_mode === 'test_recruiter_review'">
                                    <div class="space-y-2">
                                        <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300">
                                            Keputusan Kelayakan Teknis Ujian <span class="text-rose-500">*</span>
                                        </label>
                                        <div class="grid grid-cols-2 gap-2.5">
                                            <button type="button" 
                                                @click="setDecision('approved', 'Reviewed')"
                                                :class="statusData.decision === 'approved' ? 'border-emerald-500 bg-emerald-50/70 dark:bg-emerald-950/40 text-emerald-900 dark:text-emerald-200 ring-1 ring-emerald-500' : 'border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-gray-700 dark:text-slate-300 hover:border-emerald-300 dark:hover:border-slate-600'"
                                                class="p-3 rounded-xl border text-left transition flex flex-col justify-between cursor-pointer">
                                                <div class="flex items-center justify-between mb-1">
                                                    <span class="font-bold text-xs flex items-center gap-1.5 text-emerald-600 dark:text-emerald-400">
                                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                                        </svg>
                                                        Lolos Tes Teknis
                                                    </span>
                                                    <span class="w-3.5 h-3.5 rounded-full border flex items-center justify-center shrink-0" :class="statusData.decision === 'approved' ? 'border-emerald-500 bg-emerald-500' : 'border-gray-300 dark:border-slate-600'">
                                                        <span x-show="statusData.decision === 'approved'" class="w-1.5 h-1.5 rounded-full bg-white"></span>
                                                    </span>
                                                </div>
                                                <p class="text-[10.5px] text-gray-500 dark:text-slate-400 leading-snug">
                                                    Nilai esai/teknis &ge; KKM. Diteruskan ke HR untuk verifikasi karakter & psikotes.
                                                </p>
                                            </button>

                                            <button type="button" 
                                                @click="setDecision('rejected', 'Rejected')"
                                                :class="statusData.decision === 'rejected' ? 'border-rose-500 bg-rose-50/70 dark:bg-rose-950/40 text-rose-900 dark:text-rose-200 ring-1 ring-rose-500' : 'border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-gray-700 dark:text-slate-300 hover:border-rose-300 dark:hover:border-slate-600'"
                                                class="p-3 rounded-xl border text-left transition flex flex-col justify-between cursor-pointer">
                                                <div class="flex items-center justify-between mb-1">
                                                    <span class="font-bold text-xs flex items-center gap-1.5 text-rose-600 dark:text-rose-400">
                                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
                                                        </svg>
                                                        Tidak Lolos Teknis
                                                    </span>
                                                    <span class="w-3.5 h-3.5 rounded-full border flex items-center justify-center shrink-0" :class="statusData.decision === 'rejected' ? 'border-rose-500 bg-rose-500' : 'border-gray-300 dark:border-slate-600'">
                                                        <span x-show="statusData.decision === 'rejected'" class="w-1.5 h-1.5 rounded-full bg-white"></span>
                                                    </span>
                                                </div>
                                                <p class="text-[10.5px] text-gray-500 dark:text-slate-400 leading-snug">
                                                    Nilai teknis belum mencapai KKM. Diteruskan ke HR untuk konfirmasi penolakan.
                                                </p>
                                            </button>
                                        </div>
                                    </div>
                                </template>

                                <!-- Tahap 2: HR / Admin Test Review -->
                                <template x-if="statusData.approval_mode === 'test_admin_review'">
                                    <div class="space-y-2">
                                        <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300">
                                            Keputusan HR / Kuasa Admin Ujian <span class="text-rose-500">*</span>
                                        </label>
                                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                            <!-- Option 1: Persetujuan HR Normal -->
                                            <button type="button" 
                                                @click="setDecision('approved', (statusData.test_recruiter_approval === 'approved' ? 'Shortlisted' : null))"
                                                :class="statusData.decision === 'approved' ? 'border-emerald-500 bg-emerald-50/70 dark:bg-emerald-950/40 text-emerald-900 dark:text-emerald-200 ring-1 ring-emerald-500' : 'border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-gray-700 dark:text-slate-300 hover:border-emerald-300 dark:hover:border-slate-600'"
                                                class="p-3 rounded-xl border text-left transition flex flex-col justify-between cursor-pointer group">
                                                <div class="flex items-center justify-between mb-1.5">
                                                    <span class="inline-flex items-center gap-1.5 font-bold text-xs text-emerald-600 dark:text-emerald-400">
                                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                                        </svg>
                                                        <span>Setujui HR</span>
                                                    </span>
                                                    <span class="w-3.5 h-3.5 rounded-full border flex items-center justify-center shrink-0" :class="statusData.decision === 'approved' ? 'border-emerald-500 bg-emerald-500' : 'border-gray-300 dark:border-slate-600'">
                                                        <span x-show="statusData.decision === 'approved'" class="w-1.5 h-1.5 rounded-full bg-white"></span>
                                                    </span>
                                                </div>
                                                <p class="text-[10.5px] text-gray-500 dark:text-slate-400 leading-snug">
                                                    Normal. Status otomatis <strong>Shortlisted</strong> jika Recruiter sudah setuju teknis.
                                                </p>
                                            </button>

                                            <!-- Option 2: Admin Override (Hak Veto) -->
                                            <button type="button" 
                                                @click="setDecision('override_shortlisted', 'Shortlisted')"
                                                :class="statusData.decision === 'override_shortlisted' ? 'border-amber-500 bg-amber-50/70 dark:bg-amber-950/40 text-amber-900 dark:text-amber-200 ring-1 ring-amber-500' : 'border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-gray-700 dark:text-slate-300 hover:border-amber-300 dark:hover:border-slate-600'"
                                                class="p-3 rounded-xl border text-left transition flex flex-col justify-between cursor-pointer group">
                                                <div class="flex items-center justify-between mb-1.5">
                                                    <span class="inline-flex items-center gap-1.5 font-bold text-xs text-amber-600 dark:text-amber-400">
                                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                                        </svg>
                                                        <span>Admin Override</span>
                                                    </span>
                                                    <span class="w-3.5 h-3.5 rounded-full border flex items-center justify-center shrink-0" :class="statusData.decision === 'override_shortlisted' ? 'border-amber-500 bg-amber-500' : 'border-gray-300 dark:border-slate-600'">
                                                        <span x-show="statusData.decision === 'override_shortlisted'" class="w-1.5 h-1.5 rounded-full bg-white"></span>
                                                    </span>
                                                </div>
                                                <p class="text-[10.5px] text-gray-500 dark:text-slate-400 leading-snug">
                                                    Hak Veto. Bypass recruiter & seketika loloskan ke <strong>Shortlisted</strong>.
                                                </p>
                                            </button>

                                            <!-- Option 3: Tolak Hasil Ujian -->
                                            <button type="button" 
                                                @click="setDecision('rejected', 'Rejected')"
                                                :class="statusData.decision === 'rejected' ? 'border-rose-500 bg-rose-50/70 dark:bg-rose-950/40 text-rose-900 dark:text-rose-200 ring-1 ring-rose-500' : 'border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-gray-700 dark:text-slate-300 hover:border-rose-300 dark:hover:border-slate-600'"
                                                class="p-3 rounded-xl border text-left transition flex flex-col justify-between cursor-pointer group">
                                                <div class="flex items-center justify-between mb-1.5">
                                                    <span class="inline-flex items-center gap-1.5 font-bold text-xs text-rose-600 dark:text-rose-400">
                                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
                                                        </svg>
                                                        <span>Tolak Ujian</span>
                                                    </span>
                                                    <span class="w-3.5 h-3.5 rounded-full border flex items-center justify-center shrink-0" :class="statusData.decision === 'rejected' ? 'border-rose-500 bg-rose-500' : 'border-gray-300 dark:border-slate-600'">
                                                        <span x-show="statusData.decision === 'rejected'" class="w-1.5 h-1.5 rounded-full bg-white"></span>
                                                    </span>
                                                </div>
                                                <p class="text-[10.5px] text-gray-500 dark:text-slate-400 leading-snug">
                                                    Tolak kandidat pada tahap ini (status seketika <strong>Rejected</strong>).
                                                </p>
                                            </button>
                                        </div>
                                    </div>
                                </template>

                                <!-- Tahap 3: Recruiter Interview Review -->
                                <template x-if="statusData.approval_mode === 'interview_recruiter_review'">
                                    <div class="space-y-2">
                                        <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300">
                                            Keputusan Kelayakan Kompetensi Wawancara <span class="text-rose-500">*</span>
                                        </label>
                                        <div class="grid grid-cols-2 gap-2.5">
                                            <button type="button" 
                                                @click="setDecision('approved', 'Interview')"
                                                :class="statusData.decision === 'approved' ? 'border-emerald-500 bg-emerald-50/70 dark:bg-emerald-950/40 text-emerald-900 dark:text-emerald-200 ring-1 ring-emerald-500' : 'border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-gray-700 dark:text-slate-300 hover:border-emerald-300 dark:hover:border-slate-600'"
                                                class="p-3 rounded-xl border text-left transition flex flex-col justify-between cursor-pointer">
                                                <div class="flex items-center justify-between mb-1">
                                                    <span class="font-bold text-xs flex items-center gap-1.5 text-emerald-600 dark:text-emerald-400">
                                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                                        </svg>
                                                        Kompetensi Layak
                                                    </span>
                                                    <span class="w-3.5 h-3.5 rounded-full border flex items-center justify-center shrink-0" :class="statusData.decision === 'approved' ? 'border-emerald-500 bg-emerald-500' : 'border-gray-300 dark:border-slate-600'">
                                                        <span x-show="statusData.decision === 'approved'" class="w-1.5 h-1.5 rounded-full bg-white"></span>
                                                    </span>
                                                </div>
                                                <p class="text-[10.5px] text-gray-500 dark:text-slate-400 leading-snug">
                                                    Kandidat memenuhi kualifikasi tim. Diteruskan ke HR untuk verifikasi offering & kontrak.
                                                </p>
                                            </button>

                                            <button type="button" 
                                                @click="setDecision('rejected', 'Rejected')"
                                                :class="statusData.decision === 'rejected' ? 'border-rose-500 bg-rose-50/70 dark:bg-rose-950/40 text-rose-900 dark:text-rose-200 ring-1 ring-rose-500' : 'border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-gray-700 dark:text-slate-300 hover:border-rose-300 dark:hover:border-slate-600'"
                                                class="p-3 rounded-xl border text-left transition flex flex-col justify-between cursor-pointer">
                                                <div class="flex items-center justify-between mb-1">
                                                    <span class="font-bold text-xs flex items-center gap-1.5 text-rose-600 dark:text-rose-400">
                                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
                                                        </svg>
                                                        Tidak Layak
                                                    </span>
                                                    <span class="w-3.5 h-3.5 rounded-full border flex items-center justify-center shrink-0" :class="statusData.decision === 'rejected' ? 'border-rose-500 bg-rose-500' : 'border-gray-300 dark:border-slate-600'">
                                                        <span x-show="statusData.decision === 'rejected'" class="w-1.5 h-1.5 rounded-full bg-white"></span>
                                                    </span>
                                                </div>
                                                <p class="text-[10.5px] text-gray-500 dark:text-slate-400 leading-snug">
                                                    Kompetensi teknis belum sesuai standar tim kerja.
                                                </p>
                                            </button>
                                        </div>
                                    </div>
                                </template>

                                <!-- Tahap 3: HR / Admin Interview Review -->
                                <template x-if="statusData.approval_mode === 'interview_admin_review'">
                                    <div class="space-y-2">
                                        <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300">
                                            Keputusan HR / Kuasa Admin Wawancara <span class="text-rose-500">*</span>
                                        </label>
                                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                            <!-- Option 1: Persetujuan HR Normal -->
                                            <button type="button" 
                                                @click="setDecision('approved', (statusData.interview_recruiter_approval === 'approved' ? 'Accepted' : null))"
                                                :class="statusData.decision === 'approved' ? 'border-emerald-500 bg-emerald-50/70 dark:bg-emerald-950/40 text-emerald-900 dark:text-emerald-200 ring-1 ring-emerald-500' : 'border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-gray-700 dark:text-slate-300 hover:border-emerald-300 dark:hover:border-slate-600'"
                                                class="p-3 rounded-xl border text-left transition flex flex-col justify-between cursor-pointer group">
                                                <div class="flex items-center justify-between mb-1.5">
                                                    <span class="inline-flex items-center gap-1.5 font-bold text-xs text-emerald-600 dark:text-emerald-400">
                                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                                        </svg>
                                                        <span>Setujui HR</span>
                                                    </span>
                                                    <span class="w-3.5 h-3.5 rounded-full border flex items-center justify-center shrink-0" :class="statusData.decision === 'approved' ? 'border-emerald-500 bg-emerald-500' : 'border-gray-300 dark:border-slate-600'">
                                                        <span x-show="statusData.decision === 'approved'" class="w-1.5 h-1.5 rounded-full bg-white"></span>
                                                    </span>
                                                </div>
                                                <p class="text-[10.5px] text-gray-500 dark:text-slate-400 leading-snug">
                                                    Setujui penawaran. Otomatis <strong>Accepted</strong> jika Recruiter sudah setuju kompetensi.
                                                </p>
                                            </button>

                                            <!-- Option 2: Admin Override (Hak Veto) -->
                                            <button type="button" 
                                                @click="setDecision('override_accepted', 'Accepted')"
                                                :class="statusData.decision === 'override_accepted' ? 'border-amber-500 bg-amber-50/70 dark:bg-amber-950/40 text-amber-900 dark:text-amber-200 ring-1 ring-amber-500' : 'border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-gray-700 dark:text-slate-300 hover:border-amber-300 dark:hover:border-slate-600'"
                                                class="p-3 rounded-xl border text-left transition flex flex-col justify-between cursor-pointer group">
                                                <div class="flex items-center justify-between mb-1.5">
                                                    <span class="inline-flex items-center gap-1.5 font-bold text-xs text-amber-600 dark:text-amber-400">
                                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                                        </svg>
                                                        <span>Admin Override</span>
                                                    </span>
                                                    <span class="w-3.5 h-3.5 rounded-full border flex items-center justify-center shrink-0" :class="statusData.decision === 'override_accepted' ? 'border-amber-500 bg-amber-500' : 'border-gray-300 dark:border-slate-600'">
                                                        <span x-show="statusData.decision === 'override_accepted'" class="w-1.5 h-1.5 rounded-full bg-white"></span>
                                                    </span>
                                                </div>
                                                <p class="text-[10.5px] text-gray-500 dark:text-slate-400 leading-snug">
                                                    Hak Veto. Bypass recruiter & seketika putuskan <strong>Resmi Diterima (Accepted)</strong>.
                                                </p>
                                            </button>

                                            <!-- Option 3: Tolak Kandidat -->
                                            <button type="button" 
                                                @click="setDecision('rejected', 'Rejected')"
                                                :class="statusData.decision === 'rejected' ? 'border-rose-500 bg-rose-50/70 dark:bg-rose-950/40 text-rose-900 dark:text-rose-200 ring-1 ring-rose-500' : 'border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-gray-700 dark:text-slate-300 hover:border-rose-300 dark:hover:border-slate-600'"
                                                class="p-3 rounded-xl border text-left transition flex flex-col justify-between cursor-pointer group">
                                                <div class="flex items-center justify-between mb-1.5">
                                                    <span class="inline-flex items-center gap-1.5 font-bold text-xs text-rose-600 dark:text-rose-400">
                                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
                                                        </svg>
                                                        <span>Tolak Kandidat</span>
                                                    </span>
                                                    <span class="w-3.5 h-3.5 rounded-full border flex items-center justify-center shrink-0" :class="statusData.decision === 'rejected' ? 'border-rose-500 bg-rose-500' : 'border-gray-300 dark:border-slate-600'">
                                                        <span x-show="statusData.decision === 'rejected'" class="w-1.5 h-1.5 rounded-full bg-white"></span>
                                                    </span>
                                                </div>
                                                <p class="text-[10.5px] text-gray-500 dark:text-slate-400 leading-snug">
                                                    Keputusan akhir tolak pelamar (status seketika <strong>Rejected</strong>).
                                                </p>
                                            </button>
                                        </div>
                                    </div>
                                </template>

                                <!-- Tahap 1: Recruiter Berkas Review -->
                                <template x-if="statusData.approval_mode === 'recruiter_review'">
                                    <div class="space-y-2">
                                        <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300">
                                            Keputusan Rekomendasi Berkas <span class="text-rose-500">*</span>
                                        </label>
                                        <div class="grid grid-cols-2 gap-2.5">
                                            <button type="button" 
                                                @click="setDecision('approved', (statusData.admin_approval === 'approved' ? 'Reviewed' : 'Partial Approved'))"
                                                :class="statusData.decision === 'approved' ? 'border-emerald-500 bg-emerald-50/70 dark:bg-emerald-950/40 text-emerald-900 dark:text-emerald-200 ring-1 ring-emerald-500' : 'border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-gray-700 dark:text-slate-300 hover:border-emerald-300 dark:hover:border-slate-600'"
                                                class="p-3 rounded-xl border text-left transition flex flex-col justify-between cursor-pointer">
                                                <div class="flex items-center justify-between mb-1">
                                                    <span class="font-bold text-xs flex items-center gap-1.5 text-emerald-600 dark:text-emerald-400">
                                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                                        </svg>
                                                        Rekomendasi Lolos
                                                    </span>
                                                    <span class="w-3.5 h-3.5 rounded-full border flex items-center justify-center shrink-0" :class="statusData.decision === 'approved' ? 'border-emerald-500 bg-emerald-500' : 'border-gray-300 dark:border-slate-600'">
                                                        <span x-show="statusData.decision === 'approved'" class="w-1.5 h-1.5 rounded-full bg-white"></span>
                                                    </span>
                                                </div>
                                                <p class="text-[10.5px] text-gray-500 dark:text-slate-400 leading-snug">
                                                    Kandidat memenuhi kriteria awal CV. Diteruskan ke HR untuk verifikasi administrasi.
                                                </p>
                                            </button>

                                            <button type="button" 
                                                @click="setDecision('rejected', 'Rejected')"
                                                :class="statusData.decision === 'rejected' ? 'border-rose-500 bg-rose-50/70 dark:bg-rose-950/40 text-rose-900 dark:text-rose-200 ring-1 ring-rose-500' : 'border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-gray-700 dark:text-slate-300 hover:border-rose-300 dark:hover:border-slate-600'"
                                                class="p-3 rounded-xl border text-left transition flex flex-col justify-between cursor-pointer">
                                                <div class="flex items-center justify-between mb-1">
                                                    <span class="font-bold text-xs flex items-center gap-1.5 text-rose-600 dark:text-rose-400">
                                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
                                                        </svg>
                                                        Rekomendasi Tolak
                                                    </span>
                                                    <span class="w-3.5 h-3.5 rounded-full border flex items-center justify-center shrink-0" :class="statusData.decision === 'rejected' ? 'border-rose-500 bg-rose-500' : 'border-gray-300 dark:border-slate-600'">
                                                        <span x-show="statusData.decision === 'rejected'" class="w-1.5 h-1.5 rounded-full bg-white"></span>
                                                    </span>
                                                </div>
                                                <p class="text-[10.5px] text-gray-500 dark:text-slate-400 leading-snug">
                                                    Kualifikasi berkas belum sesuai standar kebutuhan lowongan.
                                                </p>
                                            </button>
                                        </div>
                                    </div>
                                </template>

                                <!-- Tahap 1: HR / Admin Berkas Review -->
                                <template x-if="statusData.approval_mode === 'admin_review'">
                                    <div class="space-y-2">
                                        <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300">
                                            Keputusan HR / Kuasa Admin Berkas <span class="text-rose-500">*</span>
                                        </label>
                                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                            <!-- Option 1: Persetujuan HR Normal -->
                                            <button type="button" 
                                                @click="setDecision('approved', (statusData.recruiter_approval === 'approved' ? 'Reviewed' : 'Partial Approved'))"
                                                :class="statusData.decision === 'approved' ? 'border-emerald-500 bg-emerald-50/70 dark:bg-emerald-950/40 text-emerald-900 dark:text-emerald-200 ring-1 ring-emerald-500' : 'border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-gray-700 dark:text-slate-300 hover:border-emerald-300 dark:hover:border-slate-600'"
                                                class="p-3 rounded-xl border text-left transition flex flex-col justify-between cursor-pointer group">
                                                <div class="flex items-center justify-between mb-1.5">
                                                    <span class="inline-flex items-center gap-1.5 font-bold text-xs text-emerald-600 dark:text-emerald-400">
                                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                                        </svg>
                                                        <span>Setujui HR</span>
                                                    </span>
                                                    <span class="w-3.5 h-3.5 rounded-full border flex items-center justify-center shrink-0" :class="statusData.decision === 'approved' ? 'border-emerald-500 bg-emerald-500' : 'border-gray-300 dark:border-slate-600'">
                                                        <span x-show="statusData.decision === 'approved'" class="w-1.5 h-1.5 rounded-full bg-white"></span>
                                                    </span>
                                                </div>
                                                <p class="text-[10.5px] text-gray-500 dark:text-slate-400 leading-snug">
                                                    Normal. Status otomatis <strong>Reviewed</strong> jika Recruiter sudah setuju berkas.
                                                </p>
                                            </button>

                                            <!-- Option 2: Admin Override (Hak Veto) -->
                                            <button type="button" 
                                                @click="setDecision('override_reviewed', 'Reviewed')"
                                                :class="statusData.decision === 'override_reviewed' ? 'border-amber-500 bg-amber-50/70 dark:bg-amber-950/40 text-amber-900 dark:text-amber-200 ring-1 ring-amber-500' : 'border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-gray-700 dark:text-slate-300 hover:border-amber-300 dark:hover:border-slate-600'"
                                                class="p-3 rounded-xl border text-left transition flex flex-col justify-between cursor-pointer group">
                                                <div class="flex items-center justify-between mb-1.5">
                                                    <span class="inline-flex items-center gap-1.5 font-bold text-xs text-amber-600 dark:text-amber-400">
                                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                                        </svg>
                                                        <span>Admin Override</span>
                                                    </span>
                                                    <span class="w-3.5 h-3.5 rounded-full border flex items-center justify-center shrink-0" :class="statusData.decision === 'override_reviewed' ? 'border-amber-500 bg-amber-500' : 'border-gray-300 dark:border-slate-600'">
                                                        <span x-show="statusData.decision === 'override_reviewed'" class="w-1.5 h-1.5 rounded-full bg-white"></span>
                                                    </span>
                                                </div>
                                                <p class="text-[10.5px] text-gray-500 dark:text-slate-400 leading-snug">
                                                    Hak Veto. Bypass recruiter & seketika loloskan ke <strong>Reviewed</strong>.
                                                </p>
                                            </button>

                                            <!-- Option 3: Tolak Berkas -->
                                            <button type="button" 
                                                @click="setDecision('rejected', 'Rejected')"
                                                :class="statusData.decision === 'rejected' ? 'border-rose-500 bg-rose-50/70 dark:bg-rose-950/40 text-rose-900 dark:text-rose-200 ring-1 ring-rose-500' : 'border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-gray-700 dark:text-slate-300 hover:border-rose-300 dark:hover:border-slate-600'"
                                                class="p-3 rounded-xl border text-left transition flex flex-col justify-between cursor-pointer group">
                                                <div class="flex items-center justify-between mb-1.5">
                                                    <span class="inline-flex items-center gap-1.5 font-bold text-xs text-rose-600 dark:text-rose-400">
                                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
                                                        </svg>
                                                        <span>Tolak Berkas</span>
                                                    </span>
                                                    <span class="w-3.5 h-3.5 rounded-full border flex items-center justify-center shrink-0" :class="statusData.decision === 'rejected' ? 'border-rose-500 bg-rose-500' : 'border-gray-300 dark:border-slate-600'">
                                                        <span x-show="statusData.decision === 'rejected'" class="w-1.5 h-1.5 rounded-full bg-white"></span>
                                                    </span>
                                                </div>
                                                <p class="text-[10.5px] text-gray-500 dark:text-slate-400 leading-snug">
                                                    Tolak kandidat pada tahap ini (status seketika <strong>Rejected</strong>).
                                                </p>
                                            </button>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            <!-- Direct Status Selection (Only when approval_mode === 'direct') -->
                            <div x-show="statusData.approval_mode === 'direct'" class="space-y-3">
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label for="status_select" class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1">
                                            Status Lamaran <span class="text-rose-500">*</span>
                                        </label>
                                        <select name="status" id="status_select" x-model="statusData.status" @change="onStatusChange($event.target.value)" :disabled="statusData.approval_mode !== 'direct'" class="w-full px-3 py-2 text-xs rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-indigo-500 focus:outline-none transition cursor-pointer font-medium">
                                            <optgroup label="Tahap 1: Seleksi Berkas">
                                                <option value="Submitted">Diajukan (Submitted)</option>
                                                <option value="Reviewed">Lolos Berkas (Reviewed)</option>
                                            </optgroup>
                                            <optgroup label="Tahap 2: Evaluasi Ujian">
                                                <option value="Shortlisted">Lolos Ujian (Shortlisted)</option>
                                            </optgroup>
                                            <optgroup label="Tahap 3: Wawancara">
                                                <option value="Interview">Wawancara (Interview)</option>
                                            </optgroup>
                                            <optgroup label="Keputusan Akhir">
                                                <option value="Accepted">Diterima Resmi (Accepted)</option>
                                                <option value="Rejected">Ditolak (Rejected)</option>
                                            </optgroup>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1">
                                            Template Cepat Pesan:
                                        </label>
                                        <div class="flex flex-wrap gap-1.5">
                                            <button type="button" @click="applyTemplate('Reviewed')" 
                                                :class="statusData.status === 'Reviewed' ? 'bg-amber-100 text-amber-900 border-amber-400 dark:bg-amber-900/80 dark:text-amber-200 ring-1 ring-amber-400 font-bold' : 'bg-amber-50 dark:bg-amber-950/40 hover:bg-amber-100 dark:hover:bg-amber-900/60 border-amber-200 dark:border-amber-800/80 text-amber-800 dark:text-amber-300 font-medium'"
                                                class="px-2 py-1 border rounded-lg text-[10px] transition cursor-pointer">
                                                Lolos Berkas
                                            </button>
                                            <button type="button" @click="applyTemplate('Shortlisted')" 
                                                :class="statusData.status === 'Shortlisted' ? 'bg-indigo-100 text-indigo-900 border-indigo-400 dark:bg-indigo-900/80 dark:text-indigo-200 ring-1 ring-indigo-400 font-bold' : 'bg-indigo-50 dark:bg-indigo-950/40 hover:bg-indigo-100 dark:hover:bg-indigo-900/60 border-indigo-200 dark:border-indigo-800/80 text-indigo-700 dark:text-indigo-300 font-medium'"
                                                class="px-2 py-1 border rounded-lg text-[10px] transition cursor-pointer">
                                                Lolos Ujian
                                            </button>
                                            <button type="button" @click="applyTemplate('Interview')" 
                                                :class="statusData.status === 'Interview' ? 'bg-blue-100 text-blue-900 border-blue-400 dark:bg-blue-900/80 dark:text-blue-200 ring-1 ring-blue-400 font-bold' : 'bg-blue-50 dark:bg-blue-950/40 hover:bg-blue-100 dark:hover:bg-blue-900/60 border-blue-200 dark:border-blue-800/80 text-blue-700 dark:text-blue-300 font-medium'"
                                                class="px-2 py-1 border rounded-lg text-[10px] transition cursor-pointer">
                                                Wawancara
                                            </button>
                                            <button type="button" @click="applyTemplate('Accepted')" 
                                                :class="statusData.status === 'Accepted' ? 'bg-emerald-100 text-emerald-900 border-emerald-400 dark:bg-emerald-900/80 dark:text-emerald-200 ring-1 ring-emerald-400 font-bold' : 'bg-emerald-50 dark:bg-emerald-950/40 hover:bg-emerald-100 dark:hover:bg-emerald-900/60 border-emerald-200 dark:border-emerald-800/80 text-emerald-700 dark:text-emerald-300 font-medium'"
                                                class="px-2 py-1 border rounded-lg text-[10px] transition cursor-pointer">
                                                Diterima
                                            </button>
                                            <button type="button" @click="applyTemplate('Rejected')" 
                                                :class="statusData.status === 'Rejected' ? 'bg-rose-100 text-rose-900 border-rose-400 dark:bg-rose-900/80 dark:text-rose-200 ring-1 ring-rose-400 font-bold' : 'bg-rose-50 dark:bg-rose-950/40 hover:bg-rose-100 dark:hover:bg-rose-900/60 border-rose-200 dark:border-rose-800/80 text-rose-700 dark:text-rose-300 font-medium'"
                                                class="px-2 py-1 border rounded-lg text-[10px] transition cursor-pointer">
                                                Ditolak
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <div class="px-2.5 py-1.5 rounded-lg bg-indigo-50/60 dark:bg-slate-800/60 border border-indigo-100/80 dark:border-slate-700/60 text-[10.5px] text-indigo-700 dark:text-indigo-300 flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 shrink-0 text-indigo-500 dark:text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span>Hak Akses Penuh Admin: Pesan untuk pelamar di bawah otomatis diselaraskan dengan status yang dipilih.</span>
                                </div>
                            </div>

                            <!-- Master Message Template Variations Picker -->
                            <div x-show="getTemplatesForCurrentTarget().length > 0" class="p-3 rounded-xl bg-slate-50/90 dark:bg-slate-800/50 border border-slate-200/80 dark:border-slate-700/80 space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[11px] font-bold text-slate-700 dark:text-slate-200">
                                        Pilih Variasi Template Pesan (<span x-text="getTemplatesForCurrentTarget().length"></span>):
                                    </span>
                                    @if ($isAdmin)
                                        <a href="{{ route('admin.message_template') }}" target="_blank" class="text-[10.5px] font-semibold text-indigo-600 dark:text-indigo-400 hover:underline">
                                            Kelola Master Template
                                        </a>
                                    @endif
                                </div>
                                <div class="flex flex-wrap gap-1.5">
                                    <template x-for="tpl in getTemplatesForCurrentTarget()" :key="tpl.id">
                                        <button type="button"
                                                @click="applyMasterTemplate(tpl)"
                                                :title="formatTemplateBody(tpl.body)"
                                                :class="selectedTemplateId === tpl.id
                                                    ? 'bg-indigo-600 text-white border-indigo-600 shadow-xs font-bold'
                                                    : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-700 hover:border-indigo-400 font-medium'"
                                                class="px-2.5 py-1 rounded-lg border text-[11px] transition cursor-pointer">
                                            <span x-text="tpl.title"></span>
                                        </button>
                                    </template>
                                </div>
                            </div>

                            <!-- Notes / Justification Textarea -->
                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <label for="notes_text" class="block text-xs font-semibold text-gray-700 dark:text-slate-300">
                                        <span x-show="statusData.approval_mode === 'recruiter_review'">Catatan Review Berkas</span>
                                        <span x-show="statusData.approval_mode === 'admin_review'">Catatan Verifikasi Berkas HR</span>
                                        <span x-show="statusData.approval_mode === 'test_recruiter_review'">Catatan Teknis Recruiter</span>
                                        <span x-show="statusData.approval_mode === 'test_admin_review'">Catatan Verifikasi Ujian HR</span>
                                        <span x-show="statusData.approval_mode === 'interview_recruiter_review'">Catatan Evaluasi Wawancara</span>
                                        <span x-show="statusData.approval_mode === 'interview_admin_review'">Catatan Verifikasi HR (Offering & Kontrak)</span>
                                        <span x-show="statusData.approval_mode === 'direct'">Pesan untuk Pelamar</span>
                                    </label>
                                    <button type="button" @click="applyTemplate()" class="text-[10.5px] text-indigo-600 dark:text-indigo-400 hover:underline flex items-center gap-1 cursor-pointer">
                                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                        </svg>
                                        <span>Terapkan Pesan Template</span>
                                    </button>
                                </div>
                                <textarea name="notes" id="notes_text" rows="2" x-model="statusData.notes" :placeholder="statusData.approval_mode === 'interview_recruiter_review' ? 'Tuliskan catatan evaluasi kompetensi pelamar...' : (statusData.approval_mode === 'interview_admin_review' ? 'Tuliskan catatan offering gaji, kuota & kontrak...' : 'Tuliskan catatan atau pesan pemberitahuan status untuk pelamar...')" class="w-full px-3 py-2 text-xs rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-indigo-500 focus:outline-none transition leading-relaxed custom-scrollbar"></textarea>
                            </div>

                            @if($isAdmin)
                                <!-- Email Notification Option (Admin Only) - Compact Inline -->
                                <div class="px-3 py-2 rounded-xl bg-gray-50 dark:bg-slate-800/60 border border-gray-200/60 dark:border-slate-700/60 flex items-center justify-between">
                                    <label class="flex items-center gap-2.5 cursor-pointer select-none text-xs font-medium text-gray-800 dark:text-slate-200">
                                        <input type="hidden" name="send_email" value="0">
                                        <input type="checkbox" name="send_email" value="1" x-model="statusData.send_email" class="w-4 h-4 text-indigo-600 rounded border-gray-300 dark:border-slate-600 focus:ring-indigo-500 transition cursor-pointer">
                                        <span class="flex items-center gap-1.5">
                                            <svg class="w-3.5 h-3.5 text-indigo-500 dark:text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                            </svg>
                                            <span>Kirim email pemberitahuan otomatis ke pelamar</span>
                                        </span>
                                    </label>
                                    <span class="text-[10px] text-gray-400 dark:text-slate-500 hidden sm:inline">Notifikasi resmi terkirim otomatis</span>
                                </div>
                            @else
                                <!-- Recruiter Notification Note -->
                                <div class="px-3 py-1.5 rounded-lg bg-slate-50 dark:bg-slate-800/40 border border-slate-200/60 dark:border-slate-700/60 text-[10.5px] text-slate-500 dark:text-slate-400 flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span>Pengiriman email resmi dan keputusan akhir lamaran diproses oleh HR/Admin.</span>
                                </div>
                                <input type="hidden" name="send_email" value="0">
                            @endif

                        </div>

                        <!-- Modal Actions Footer -->
                        <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-gray-100 dark:border-slate-800">
                            <button type="button" @click="showStatusModal = false" class="px-4 py-2 text-xs font-semibold text-gray-600 dark:text-slate-400 hover:text-gray-900 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-slate-800 rounded-xl transition cursor-pointer">
                                Batal
                            </button>
                            <button type="submit" :disabled="isSubmittingStatus" class="px-5 py-2 text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-500 shadow-sm shadow-emerald-600/20 dark:text-slate-950 dark:bg-[#93F514] dark:hover:bg-[#82dc12] dark:shadow-[#93F514]/20 rounded-xl transition flex items-center justify-center gap-2 disabled:opacity-60 disabled:cursor-not-allowed cursor-pointer">
                                <svg x-show="isSubmittingStatus" class="animate-spin w-3.5 h-3.5 text-white dark:text-slate-950" fill="none" viewBox="0 0 24 24" style="display: none;">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <span x-text="getSubmitButtonText()">Simpan Keputusan HR</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @if($isAdmin)
    <!-- Promote to Employee Modal -->
    <div x-show="showPromoteModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen p-4 text-center sm:block sm:p-0">
            <div x-show="showPromoteModal"
                x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                @click="showPromoteModal = false" class="fixed inset-0 transition-opacity bg-gray-900/60 dark:bg-black/70 backdrop-blur-sm"></div>

            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

            <div x-show="showPromoteModal"
                x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                @keydown.escape.window="showPromoteModal = false"
                class="inline-block align-bottom sm:align-middle bg-white dark:bg-slate-900 rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:max-w-lg w-full border border-gray-200 dark:border-slate-800">

                <form :action="'{{ url('/admin/applicants') }}/' + promoteData.id + '/promote'" method="POST" @submit="isSubmittingPromote = true" class="p-6 space-y-4">
                    @csrf

                    <div class="flex items-center gap-3 pb-4 border-b border-gray-100 dark:border-slate-800">
                        <div class="w-10 h-10 rounded-xl bg-indigo-100 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-gray-900 dark:text-white">Angkat Jadi Karyawan</h3>
                            <p class="text-xs text-gray-500 dark:text-slate-400">
                                <span x-text="promoteData.applicant_name"></span> &middot; <span x-text="promoteData.job_title"></span>
                            </p>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-2">
                            Tipe Karyawan <span class="text-rose-500">*</span>
                        </label>
                        <div class="grid grid-cols-2 gap-2.5">
                            @foreach ([
                                'permanent'  => ['label' => 'Karyawan Tetap', 'desc' => 'Tanpa batas kontrak', 'accent' => 'emerald'],
                                'contract'   => ['label' => 'Karyawan Kontrak', 'desc' => 'PKWT / berdurasi', 'accent' => 'blue'],
                                'internship' => ['label' => 'Magang', 'desc' => 'Program magang / PKL', 'accent' => 'amber'],
                                'probation'  => ['label' => 'Masa Percobaan', 'desc' => 'Tahap sebelum tetap', 'accent' => 'orange'],
                            ] as $value => $type)
                                <label class="relative p-3 rounded-xl border cursor-pointer transition-all"
                                    :class="promoteData.employee_type === '{{ $value }}'
                                        ? 'border-indigo-500 bg-indigo-50/70 dark:bg-indigo-950/40 ring-1 ring-indigo-500'
                                        : 'border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 hover:border-indigo-300 dark:hover:border-slate-600'">
                                    <input type="radio" name="employee_type" value="{{ $value }}" x-model="promoteData.employee_type" class="sr-only">
                                    <span class="block text-xs font-bold text-gray-900 dark:text-white">{{ $type['label'] }}</span>
                                    <span class="block text-[10.5px] text-gray-500 dark:text-slate-400 mt-0.5">{{ $type['desc'] }}</span>
                                    <span class="absolute top-2.5 right-2.5 w-3.5 h-3.5 rounded-full border flex items-center justify-center"
                                        :class="promoteData.employee_type === '{{ $value }}' ? 'border-indigo-500 bg-indigo-500' : 'border-gray-300 dark:border-slate-600'">
                                        <span x-show="promoteData.employee_type === '{{ $value }}'" class="w-1.5 h-1.5 rounded-full bg-white"></span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="promote_start_date" class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1">
                                Tanggal Mulai Bekerja <span class="text-rose-500">*</span>
                            </label>
                            <input type="date" name="contract_start_date" id="promote_start_date" x-model="promoteData.contract_start_date" required
                                @change="if (promoteData.contract_end_date && promoteData.contract_end_date <= promoteData.contract_start_date) promoteData.contract_end_date = ''"
                                class="w-full px-3 py-2 text-xs rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-indigo-500 focus:outline-none transition">
                        </div>
                        <div x-show="promoteData.employee_type !== 'permanent'" x-transition x-cloak>
                            <label for="promote_end_date" class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1">
                                Bekerja Sampai
                                <span x-show="promoteData.employee_type === 'contract' || promoteData.employee_type === 'internship'" class="text-rose-500">*</span>
                                <span x-show="promoteData.employee_type === 'probation'" class="text-gray-400 dark:text-slate-500">(opsional)</span>
                            </label>
                            <input type="date" name="contract_end_date" id="promote_end_date" x-model="promoteData.contract_end_date"
                                :required="promoteData.employee_type === 'contract' || promoteData.employee_type === 'internship'"
                                :min="promoteData.contract_start_date"
                                class="w-full px-3 py-2 text-xs rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-indigo-500 focus:outline-none transition">
                        </div>
                    </div>

                    <p x-show="promoteData.employee_type === 'contract'" x-cloak class="text-[11px] text-blue-600 dark:text-blue-400 flex items-start gap-1.5">
                        <span>&#8505;</span><span>PKWT wajib mencantumkan tanggal berakhir kontrak.</span>
                    </p>
                    <p x-show="promoteData.employee_type === 'internship'" x-cloak class="text-[11px] text-amber-600 dark:text-amber-400 flex items-start gap-1.5">
                        <span>&#8505;</span><span>Program magang wajib ada batas waktu.</span>
                    </p>
                    <p x-show="promoteData.employee_type === 'probation'" x-cloak class="text-[11px] text-orange-600 dark:text-orange-400 flex items-start gap-1.5">
                        <span>&#8505;</span><span>Masa percobaan umumnya 3 bulan. Kosongkan jika belum ditentukan.</span>
                    </p>

                    <div>
                        <label for="promote_internal_note" class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1">Catatan Internal</label>
                        <input type="text" name="internal_note" id="promote_internal_note" x-model="promoteData.internal_note" maxlength="1000" placeholder="Misal: Mulai onboarding 1 Desember..."
                            class="w-full px-3 py-2 text-xs rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-indigo-500 focus:outline-none transition">
                    </div>

                    <label class="flex items-start gap-2.5 p-2.5 rounded-xl bg-indigo-50/60 dark:bg-indigo-950/30 border border-indigo-200/70 dark:border-indigo-900/50 cursor-pointer select-none">
                        <input type="hidden" name="send_email" value="0">
                        <input type="checkbox" name="send_email" value="1" x-model="promoteData.send_email"
                            class="mt-0.5 rounded border-gray-300 dark:border-slate-600 text-indigo-600 focus:ring-indigo-500 cursor-pointer">
                        <span class="text-[11px] text-gray-700 dark:text-slate-300 leading-relaxed">
                            <strong class="block text-gray-900 dark:text-white">Kirim email pemberitahuan pengangkatan ke pelamar</strong>
                            Menginformasikan status kepegawaian, tanggal mulai bekerja, dan tautan masuk ke Portal Karyawan.
                        </span>
                    </label>

                    <p class="text-[11px] text-gray-500 dark:text-slate-400 bg-gray-50 dark:bg-slate-800/60 p-2.5 rounded-xl border border-gray-200/60 dark:border-slate-700/60 leading-relaxed">
                        Data profil karyawan (NIK, nama, gender, kontak, unit &amp; posisi) otomatis diisi dari profil pelamar dan lowongan. Role akun pelamar diubah menjadi <strong>Employee</strong> dan lamaran aktif lainnya otomatis ditutup.
                    </p>

                    <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-gray-100 dark:border-slate-800">
                        <button type="button" @click="showPromoteModal = false" class="px-4 py-2 text-xs font-semibold text-gray-600 dark:text-slate-400 hover:text-gray-900 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-slate-800 rounded-xl transition cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" :disabled="isSubmittingPromote" class="px-4 py-2 text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-500 active:scale-95 rounded-xl shadow-xs transition cursor-pointer flex items-center gap-1.5 disabled:opacity-60 disabled:cursor-not-allowed">
                            <svg x-show="isSubmittingPromote" class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24" style="display: none;">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span x-text="isSubmittingPromote ? 'Memproses...' : 'Ya, Angkat Jadi Karyawan'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif

    @include('livewire.admin.partials.extend-test-deadline-modal')

    @if($isAdmin)
    <!-- Review Test Reopen Request Modal (Admin only) -->
    <div x-show="showReopenReviewModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen p-4 text-center sm:block sm:p-0">
            <div x-show="showReopenReviewModal"
                x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                @click="showReopenReviewModal = false" class="fixed inset-0 transition-opacity bg-gray-900/60 dark:bg-black/70 backdrop-blur-sm"></div>

            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

            <div x-show="showReopenReviewModal"
                x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                @keydown.escape.window="showReopenReviewModal = false"
                class="inline-block align-bottom sm:align-middle bg-white dark:bg-slate-900 rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:max-w-lg w-full border border-gray-200 dark:border-slate-800">

                <form :action="'{{ url('/admin/applicants') }}/' + reopenReviewData.id + '/review-test-reopen'" method="POST" @submit="isSubmittingReopenReview = true" class="p-6 space-y-4">
                    @csrf
                    @method('PUT')

                    <div class="flex items-center gap-3 pb-4 border-b border-gray-100 dark:border-slate-800">
                        <div class="w-10 h-10 rounded-xl bg-amber-100 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-gray-900 dark:text-white">Tinjau Pengajuan Tes Ulang</h3>
                            <p class="text-xs text-gray-500 dark:text-slate-400">
                                <span x-text="reopenReviewData.applicant_name"></span> &middot; <span x-text="reopenReviewData.job_title"></span>
                            </p>
                        </div>
                    </div>

                    <div class="p-3.5 rounded-xl bg-amber-50/70 dark:bg-amber-950/30 border border-amber-200/80 dark:border-amber-800/50 text-xs space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[10.5px] uppercase font-bold text-amber-700 dark:text-amber-300">Alasan Pelamar</span>
                            <span class="text-[10.5px] text-amber-600 dark:text-amber-400" x-text="reopenReviewData.requested_at"></span>
                        </div>
                        <p class="text-gray-800 dark:text-slate-200 leading-relaxed" x-text="reopenReviewData.reopen_reason"></p>
                    </div>

                    <div x-show="reopenReviewData.job_is_quota_full || reopenReviewData.job_status === 'Closed'" x-cloak
                        class="p-3 rounded-xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/60 text-[11px] text-rose-700 dark:text-rose-300 font-medium">
                        Perhatian: Lowongan ini saat ini berstatus <strong x-text="reopenReviewData.job_status"></strong>
                        <span x-show="reopenReviewData.job_is_quota_full">(kuota sudah terpenuhi)</span>.
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-2">Keputusan Admin <span class="text-rose-500">*</span></label>
                        <div class="grid grid-cols-2 gap-2">
                            <label class="flex items-center gap-2 p-3 rounded-xl border cursor-pointer text-xs font-bold transition"
                                :class="reopenReviewData.decision === 'approved'
                                    ? 'border-emerald-500 bg-emerald-50/70 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300'
                                    : 'border-gray-200 dark:border-slate-700 text-gray-700 dark:text-slate-300'">
                                <input type="radio" name="decision" value="approved" x-model="reopenReviewData.decision" class="text-emerald-600 focus:ring-emerald-500">
                                <span>ACC &amp; Buka Tes</span>
                            </label>
                            <label class="flex items-center gap-2 p-3 rounded-xl border cursor-pointer text-xs font-bold transition"
                                :class="reopenReviewData.decision === 'rejected'
                                    ? 'border-rose-500 bg-rose-50/70 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300'
                                    : 'border-gray-200 dark:border-slate-700 text-gray-700 dark:text-slate-300'">
                                <input type="radio" name="decision" value="rejected" x-model="reopenReviewData.decision" class="text-rose-600 focus:ring-rose-500">
                                <span>Tolak Pengajuan</span>
                            </label>
                        </div>
                    </div>

                    <div x-show="reopenReviewData.decision === 'approved'" class="space-y-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-2">Batas Waktu Baru <span class="text-rose-500">*</span></label>
                            <div class="grid grid-cols-2 gap-2">
                                @foreach ([
                                    '24h'    => '+1 Hari Kerja (24 Jam)',
                                    '48h'    => '+2 Hari Kerja (48 Jam)',
                                    '72h'    => '+3 Hari Kerja (72 Jam)',
                                    'custom' => 'Pilih Tanggal Manual',
                                ] as $modeVal => $modeLabel)
                                    <label class="flex items-center gap-2 p-2.5 rounded-xl border cursor-pointer text-xs font-semibold transition"
                                        :class="reopenReviewData.extend_mode === '{{ $modeVal }}'
                                            ? 'border-amber-500 bg-amber-50/70 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300'
                                            : 'border-gray-200 dark:border-slate-700 text-gray-700 dark:text-slate-300'">
                                        <input type="radio" name="extend_mode" value="{{ $modeVal }}" x-model="reopenReviewData.extend_mode" class="text-amber-600 focus:ring-amber-500">
                                        <span>{{ $modeLabel }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div x-show="reopenReviewData.extend_mode === 'custom'" x-cloak>
                            <label for="reopen_custom_deadline" class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1">
                                Batas Tanggal &amp; Jam Baru (WIB) <span class="text-rose-500">*</span>
                            </label>
                            <input type="datetime-local" name="custom_deadline" id="reopen_custom_deadline" x-model="reopenReviewData.custom_deadline"
                                :required="reopenReviewData.decision === 'approved' && reopenReviewData.extend_mode === 'custom'"
                                class="w-full px-3 py-2 text-xs rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-amber-500 focus:outline-none">
                        </div>
                    </div>

                    <div>
                        <label for="reopen_admin_note" class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1">Catatan HR/Admin (Opsional)</label>
                        <input type="text" name="admin_note" id="reopen_admin_note" x-model="reopenReviewData.admin_note" maxlength="500"
                            placeholder="Misal: Kesempatan terakhir diberikan hingga batas waktu baru..."
                            class="w-full px-3 py-2 text-xs rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                    </div>

                    <label class="flex items-center gap-2 text-xs text-gray-600 dark:text-slate-300 cursor-pointer select-none">
                        <input type="hidden" name="send_email" value="0">
                        <input type="checkbox" name="send_email" value="1" x-model="reopenReviewData.send_email" class="rounded border-gray-300 text-emerald-600 focus:ring-emerald-500">
                        <span>Kirim email pemberitahuan ke pelamar</span>
                    </label>

                    <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-gray-100 dark:border-slate-800">
                        <button type="button" @click="showReopenReviewModal = false" class="px-4 py-2 text-xs font-semibold text-gray-600 dark:text-slate-400 hover:text-gray-900 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-slate-800 rounded-xl transition cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" :disabled="isSubmittingReopenReview"
                            :class="reopenReviewData.decision === 'rejected' ? 'bg-rose-600 hover:bg-rose-500' : 'bg-emerald-600 hover:bg-emerald-500'"
                            class="px-4 py-2 text-xs font-bold text-white active:scale-95 rounded-xl shadow-xs transition cursor-pointer flex items-center gap-1.5 disabled:opacity-60 disabled:cursor-not-allowed">
                            <span x-text="isSubmittingReopenReview ? 'Memproses...' : (reopenReviewData.decision === 'rejected' ? 'Tolak Permintaan' : 'ACC & Buka Tes')"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif

    <!-- Delete Confirmation Modal -->
    <div x-show="showDeleteModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title-delete" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen p-4 text-center sm:block sm:p-0">
            <div x-show="showDeleteModal" 
                x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" 
                x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" 
                @click="showDeleteModal = false" class="fixed inset-0 transition-opacity bg-gray-900/60 dark:bg-black/70 backdrop-blur-sm"></div>

            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

            <div x-show="showDeleteModal" 
                x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" 
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100" 
                x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100" 
                x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" 
                @keydown.escape.window="showDeleteModal = false"
                class="inline-block align-bottom sm:align-middle bg-white dark:bg-slate-900 rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:max-w-md w-full border border-gray-200 dark:border-slate-800">
                
                <div class="p-6">
                    <div class="flex items-center gap-3 pb-4 border-b border-gray-100 dark:border-slate-800">
                        <div class="w-10 h-10 rounded-xl bg-rose-100 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-gray-900 dark:text-white" id="modal-title-delete">
                                Hapus Data Lamaran?
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-slate-400">
                                Tindakan ini tidak dapat dibatalkan.
                            </p>
                        </div>
                    </div>

                    <form :action="'{{ $formActionPrefix }}' + deleteData.id" method="POST" @submit="isSubmittingDelete = true" class="mt-4 space-y-4">
                        @csrf
                        @method('DELETE')

                        <p class="text-xs text-gray-600 dark:text-slate-300 leading-relaxed">
                            Apakah Anda yakin ingin menghapus data lamaran dari kandidat <strong class="text-gray-900 dark:text-white" x-text="deleteData.candidate_name"></strong> untuk posisi <strong class="text-indigo-600 dark:text-indigo-400" x-text="deleteData.job_title"></strong>?
                        </p>
                        <p class="text-[11px] text-amber-600 dark:text-amber-400 bg-amber-50 dark:bg-amber-950/40 p-2.5 rounded-xl border border-amber-200 dark:border-amber-800/60">
                            Perhatian: Seluruh riwayat seleksi, jadwal interview, dan jawaban tes terkait lamaran ini akan ikut terhapus dari sistem.
                        </p>

                        <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-gray-100 dark:border-slate-800">
                            <button type="button" @click="showDeleteModal = false" class="px-4 py-2 text-xs font-semibold text-gray-600 dark:text-slate-400 hover:text-gray-900 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-slate-800 rounded-xl transition cursor-pointer">
                                Batal
                            </button>
                            <button type="submit" :disabled="isSubmittingDelete" class="px-4 py-2 text-xs font-bold text-white bg-rose-600 hover:bg-rose-500 active:scale-95 rounded-xl shadow-xs transition cursor-pointer flex items-center gap-1.5 disabled:opacity-60 disabled:cursor-not-allowed">
                                <svg x-show="!isSubmittingDelete" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                                <svg x-show="isSubmittingDelete" class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <span x-text="isSubmittingDelete ? 'Menghapus...' : 'Ya, Hapus Lamaran'"></span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
