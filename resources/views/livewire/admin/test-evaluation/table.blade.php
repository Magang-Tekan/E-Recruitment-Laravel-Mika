@php
    $user = auth()->user();
    $isAdmin = $user && ($user->role_id == 1 || in_array(strtolower($user->role?->name ?? ''), ['admin', 'superadmin']));
    $isRecruiter = request()->is('recruiter*') || request()->routeIs('recruiter.*') || ($user && ($user->role_id == 2 || strtolower($user->role?->name ?? '') === 'recruiter' || (bool) $user->is_recruiter));
    $gradeActionPrefix = (request()->is('recruiter*') || ($isRecruiter && !$isAdmin)) ? '/recruiter/test-evaluations/' : '/admin/test-evaluations/';
@endphp

<div class="space-y-6" x-data="{ 
    showGradingModal: false,
    isLoadingGradingModal: false,
    isSubmittingGrading: false,
    showExtendTestModal: false,
    isSubmittingExtendTest: false,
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
    showResetAttemptModal: false,
    isSubmittingResetAttempt: false,
    resetAttemptData: {
        id: '',
        applicant_name: '',
        job_title: '',
        test_title: '',
        package_label: null,
        status: 'in_progress',
        score: null,
        is_completed: false,
        has_other_completed_test: false,
        needs_deadline_attention: false,
        current_deadline: '',
        reset_reason: '',
        extend_deadline: false,
        extend_mode: '24h',
        send_email: false
    },
    openResetAttemptModal(data) {
        this.isSubmittingResetAttempt = false;
        this.resetAttemptData = {
            id: data.id,
            applicant_name: data.applicant_name || 'Pelamar',
            job_title: data.job_title || '-',
            test_title: data.test_title || 'Tes Online',
            package_label: data.package_label || null,
            status: data.status || 'in_progress',
            score: data.score !== undefined ? data.score : null,
            is_completed: Boolean(data.is_completed),
            has_other_completed_test: Boolean(data.has_other_completed_test),
            needs_deadline_attention: Boolean(data.needs_deadline_attention),
            current_deadline: data.current_deadline || 'Belum diatur',
            reset_reason: '',
            extend_deadline: Boolean(data.needs_deadline_attention),
            extend_mode: '24h',
            send_email: false
        };
        this.showResetAttemptModal = true;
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
    statusTemplates: {
        'Reviewed': 'Selamat! Anda lolos seleksi berkas administrasi. Silakan lanjut kerjakan ujian online yang tersedia pada menu Riwayat Lamaran.',
        'Shortlisted': 'Selamat! Anda dinyatakan lolos tahap evaluasi ujian dan masuk ke dalam daftar kandidat terpilih (Shortlisted). Kami akan segera menginformasikan jadwal wawancara.',
        'Interview': 'Anda diundang untuk mengikuti tahap wawancara kerja. Silakan periksa jadwal dan informasi meeting yang tertera pada akun Anda.',
        'Accepted': 'Selamat! Anda dinyatakan DITERIMA untuk bergabung bersama kami. Tim HR akan segera menghubungi Anda terkait proses offering dan onboarding.',
        'Rejected': 'Terima kasih atas partisipasi Anda dalam mengikuti rangkaian ujian seleksi. Saat ini hasil evaluasi belum sesuai dengan kriteria yang kami butuhkan. Tetap semangat dan sukses selalu.'
    },
    gradingData: {
        id: '',
        applicant_name: '',
        applicant_email: '',
        applicant_photo: null,
        job_title: '',
        test_title: '',
        passing_score: 0,
        objective_score: 0,
        essay_score: 0,
        total_score: 0,
        status: '',
        application_status: 'Reviewed',
        application_notes: '',
        test_recruiter_approval: 'pending',
        test_recruiter_notes: '',
        test_recruiter_name: '',
        test_admin_approval: 'pending',
        test_admin_notes: '',
        test_admin_name: '',
        test_decision: 'approved',
        send_email: true,
        answers: [],
        aspect_evaluation: null,
        multi_test_summary: null
    },

    async fetchAndOpenGradingModal(attemptId, isDisc = false, isPapi = false) {
        if (this.isLoadingGradingModal) return;
        this.isLoadingGradingModal = true;
        try {
            const att = await $wire.getAttemptDetailPayload(attemptId);
            if (att) {
                this.openGradingModal(att, isDisc, isPapi);
            }
        } catch (err) {
            console.error('Gagal memuat detail evaluasi ujian:', err);
            alert('Gagal memuat detail evaluasi ujian. Silakan coba lagi.');
        } finally {
            this.isLoadingGradingModal = false;
        }
    },

    openGradingModal(att, isDisc = false, isPapi = false) {
        let name = 'Pelamar';
        let email = '';
        let photo = null;
        if (att.job_application && att.job_application.applicant_profile) {
            name = att.job_application.applicant_profile.full_name || 'Pelamar';
            let p = att.job_application.applicant_profile.photo_url || att.job_application.applicant_profile.photo || (att.job_application.applicant_profile.user ? att.job_application.applicant_profile.user.avatar : null);
            if (p) {
                photo = p.startsWith('http') ? p : ('/storage/' + p);
            }
            if (att.job_application.applicant_profile.user) {
                email = att.job_application.applicant_profile.user.email || '';
            }
        }

        const app = att.job_application;
        const initialStatus = app ? (app.status || 'Reviewed') : 'Reviewed';
        let initialNotes = app ? (app.notes || '') : '';

        // Jika catatan masih kosong, gunakan template status default
        if (!initialNotes && this.statusTemplates[initialStatus]) {
            initialNotes = this.statusTemplates[initialStatus];
        }

        const recruiterAppr = app ? (app.test_recruiter_approval || 'pending') : 'pending';
        const adminAppr = app ? (app.test_admin_approval || 'pending') : 'pending';
        const recruiterName = app && (app.test_recruiter || app.testRecruiter) ? (app.test_recruiter?.name || app.testRecruiter?.name) : '';
        const adminName = app && (app.test_admin || app.testAdmin) ? (app.test_admin?.name || app.testAdmin?.name) : '';

        this.gradingData = {
            id: att.id,
            applicant_name: name,
            applicant_email: email,
            applicant_photo: photo,
            job_title: app && app.job ? app.job.title : '-',
            test_title: att.test ? att.test.title : '-',
            passing_score: att.test ? att.test.passing_score : 0,
            objective_score: att.objective_score || 0,
            essay_score: att.essay_score || 0,
            total_score: att.total_score || 0,
            status: att.status || 'in_progress',
            application_status: initialStatus,
            application_notes: initialNotes,
            test_recruiter_approval: recruiterAppr,
            test_recruiter_notes: app ? (app.test_recruiter_notes || '') : '',
            test_recruiter_name: recruiterName,
            test_admin_approval: adminAppr,
            test_admin_notes: app ? (app.test_admin_notes || '') : '',
            test_admin_name: adminName,
            test_decision: (adminAppr === 'rejected') ? 'rejected' : 'approved',
            send_email: true,
            question_ids: Array.isArray(att.question_ids) ? att.question_ids : (typeof att.question_ids === 'string' ? JSON.parse(att.question_ids || '[]') : (att.question_ids || [])),
            answers: att.answers || [],
            aspect_evaluation: att.aspect_evaluation || null,
            disc_result: att.disc_test_result || null,
            is_disc: isDisc,
            papi_result: att.papi_test_result || null,
            is_papi: isPapi,
            participant_name: att.participant_name || name,
            participant_age: att.participant_age || (app && app.applicant_profile ? app.applicant_profile.age : null),
            participant_gender: att.participant_gender || (app && app.applicant_profile ? app.applicant_profile.gender : null),
            test_date: att.test_date || att.started_at || null,
            multi_test_summary: att.multi_test_summary || null
        };
        this.showGradingModal = true;
    },

    applyTemplate(statusKey) {
        if (statusKey) {
            this.gradingData.application_status = statusKey;
        }
        const targetStatus = statusKey || this.gradingData.application_status;
        if (this.statusTemplates[targetStatus]) {
            this.gradingData.application_notes = this.statusTemplates[targetStatus];
        }
    },

    onStatusChange(newStatus) {
        const currentNotes = (this.gradingData.application_notes || '').trim();
        const isExistingTemplate = Object.values(this.statusTemplates).some(t => t.trim() === currentNotes);

        if (!currentNotes || isExistingTemplate) {
            if (this.statusTemplates[newStatus]) {
                this.gradingData.application_notes = this.statusTemplates[newStatus];
            }
        }
    },

    calcY(score) {
        let val = Math.max(-8, Math.min(8, parseFloat(score) || 0));
        return 80 - (val * 8.125);
    },

    // Tanggal tes tampil dalam format Indonesia (16 November 2026). Nilai dari server berupa
    // ISO UTC (tengah malam WIB = 17:00Z hari sebelumnya), jadi konversi memakai zona aplikasi
    // dan jangan dipotong substring.
    formatTanggalTes(value) {
        if (!value) return '-';
        const d = new Date(value);
        if (isNaN(d.getTime())) return String(value).substring(0, 10);
        return d.toLocaleDateString('id-ID', {
            day: 'numeric', month: 'long', year: 'numeric',
            timeZone: '{{ config('app.timezone', 'Asia/Jakarta') }}',
        });
    },

    getGroupedQuestions() {
        if (!this.gradingData || !this.gradingData.answers) return [];
        
        let groups = [];
        let map = {};

        this.gradingData.answers.forEach(ans => {
            let qId = ans.question_id || (ans.question ? ans.question.id : 0);
            if (!map[qId]) {
                map[qId] = {
                    question_id: qId,
                    question: ans.question,
                    question_type: ans.question ? ans.question.question_type : (ans.answer_type === 'most' || ans.answer_type === 'least' ? 'disc' : 'multiple_choice'),
                    points: ans.question ? ans.question.points : 1,
                    answers: [],
                    most_answer: null,
                    least_answer: null,
                    single_answer: null
                };
                groups.push(map[qId]);
            }

            map[qId].answers.push(ans);

            if (ans.answer_type === 'most') {
                map[qId].most_answer = ans;
            } else if (ans.answer_type === 'least') {
                map[qId].least_answer = ans;
            } else {
                map[qId].single_answer = ans;
            }
        });

        // Urutkan pembahasan dan butir soal persis sesuai urutan pengerjaan pada attempt (question_ids)
        let qIds = this.gradingData.question_ids;
        if (typeof qIds === 'string') {
            try { qIds = JSON.parse(qIds); } catch (e) { qIds = []; }
        }

        if (Array.isArray(qIds) && qIds.length > 0) {
            const orderMap = {};
            qIds.forEach((id, idx) => {
                orderMap[String(id)] = idx;
            });
            groups.sort((a, b) => {
                const idxA = orderMap[String(a.question_id)] !== undefined ? orderMap[String(a.question_id)] : 999999;
                const idxB = orderMap[String(b.question_id)] !== undefined ? orderMap[String(b.question_id)] : 999999;
                if (idxA !== idxB) {
                    return idxA - idxB;
                }
                return (Number(a.question_id) || 0) - (Number(b.question_id) || 0);
            });
        } else {
            // Fallback: Urutkan berdasarkan nomor urut metadata atau ID pertanyaan
            groups.sort((a, b) => {
                const numA = a.question?.metadata?.number ?? a.question_id ?? 0;
                const numB = b.question?.metadata?.number ?? b.question_id ?? 0;
                return Number(numA) - Number(numB);
            });
        }

        return groups;
    },

    getQuestionMetadata(item) {
        if (!item || !item.question || !item.question.metadata) return {};
        let meta = item.question.metadata;
        if (typeof meta === 'string') {
            try {
                meta = JSON.parse(meta);
            } catch (e) {
                return {};
            }
        }
        return (typeof meta === 'object' && meta !== null) ? meta : {};
    },

    getCorrectOption(item) {
        if (!item || !item.question || !item.question.options) return null;
        return item.question.options.find(opt => opt.is_correct === true || opt.is_correct === 1 || opt.is_correct === '1');
    },

    getOptionWeights(item) {
        const meta = this.getQuestionMetadata(item);
        let weights = meta.option_weights;
        if (typeof weights === 'string') {
            try { weights = JSON.parse(weights); } catch (e) { weights = null; }
        }
        return Array.isArray(weights) ? weights : null;
    },

    getOptionWeight(item, optionId) {
        const weights = this.getOptionWeights(item);
        if (!weights) return null;
        const opts = item.question?.options || [];
        const idx = opts.findIndex(opt => String(opt.id) === String(optionId));
        if (idx < 0 || weights[idx] === undefined) return null;
        return parseFloat(weights[idx]) || 0;
    },

    getAnswerQuality(item) {
        const ans = item.single_answer;
        if (!ans || !ans.option_id) return 'empty';
        const score = parseFloat(ans.score) || 0;
        const max = parseFloat(item.points) || 0;
        if (score <= 0) return 'wrong';
        if (max > 0 && score >= max) return 'best';
        return 'partial';
    },

    getQualityBadgeClass(item) {
        const q = this.getAnswerQuality(item);
        if (q === 'best') return 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-300';
        if (q === 'partial') return 'bg-amber-100 text-amber-800 dark:bg-amber-900/60 dark:text-amber-300';
        return 'bg-rose-100 text-rose-800 dark:bg-rose-900/60 dark:text-rose-300';
    },

    getQualityBoxClass(item) {
        const q = this.getAnswerQuality(item);
        if (q === 'best') return 'bg-emerald-50/60 dark:bg-emerald-950/30 border-emerald-200 dark:border-emerald-800/60 text-emerald-900 dark:text-emerald-200';
        if (q === 'partial') return 'bg-amber-50/60 dark:bg-amber-950/30 border-amber-200 dark:border-amber-800/60 text-amber-900 dark:text-amber-200';
        return 'bg-rose-50/60 dark:bg-rose-950/30 border-rose-200 dark:border-rose-800/60 text-rose-900 dark:text-rose-200';
    },

    getQualityScoreClass(item) {
        const q = this.getAnswerQuality(item);
        if (q === 'best') return 'text-emerald-600 dark:text-emerald-400';
        if (q === 'partial') return 'text-amber-600 dark:text-amber-400';
        return 'text-rose-600 dark:text-rose-400';
    },

    getExplanation(item) {
        const meta = this.getQuestionMetadata(item);
        return meta.explanation || meta.pembahasan || '';
    },

    getReference(item) {
        const meta = this.getQuestionMetadata(item);
        return meta.reference || meta.referensi || '';
    },

    getSubCategory(item) {
        const meta = this.getQuestionMetadata(item);
        return meta.sub_category || meta.topic || (item.question?.sub_category ? (item.question.sub_category.name || item.question.sub_category) : (item.question?.subCategory?.name || ''));
    },

    getDocument(item) {
        const meta = this.getQuestionMetadata(item);
        return meta.document || null;
    },

    cleanQuestionText(text) {
        if (!text) return '';
        return text.replace(/\[\[DOK\]\]/g, '').trim();
    },

    getPolyline(scores) {
        if (!scores) return '';
        let dY = this.calcY(scores.D || 0);
        let iY = this.calcY(scores.I || 0);
        let sY = this.calcY(scores.S || 0);
        let cY = this.calcY(scores.C || 0);
        return `35,${dY} 85,${iY} 135,${sY} 185,${cY}`;
    },

    getPapiSheetRows() {
        if (!this.gradingData || !this.gradingData.papi_result) return [];
        let raw = this.gradingData.papi_result.raw_answers || {};
        let rows = [];
        let startCols = [1, 11, 21, 31, 41, 51, 61, 71, 81];
        for (let r = 0; r < 10; r++) {
            let cells = [];
            startCols.forEach(startNum => {
                let qNum = startNum + r;
                let ans = raw[qNum] || raw[String(qNum)];
                let choice = '-';
                if (ans) {
                    if (ans.choice) {
                        choice = String(ans.choice).toLowerCase();
                    } else if (ans.tag) {
                        choice = String(ans.tag).toLowerCase();
                    }
                }
                // Cell 1: Nomor Soal (peach background)
                cells.push({
                    text: qNum,
                    isNum: true
                });
                // Cell 2: Pilihan Jawaban a/b (white background)
                cells.push({
                    text: choice,
                    isNum: false
                });
            });
            rows.push(cells);
        }
        return rows;
    },

    getPapiScore(code) {
        if (!this.gradingData || !this.gradingData.papi_result) return 0;
        let scores = this.gradingData.papi_result.scores || {};
        if (scores[code] !== undefined) return scores[code];
        let interp = this.gradingData.papi_result.interpretations || {};
        return interp[code] ? (interp[code].score || 0) : 0;
    },

    getPapiInterpretation(code) {
        if (!this.gradingData || !this.gradingData.papi_result) return '-';
        let interp = this.gradingData.papi_result.interpretations || {};
        if (interp[code]) {
            return interp[code].interpretation || interp[code].description || '-';
        }
        return '-';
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

    <!-- Card 1: Header & Action Section Card -->
    <div class="bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-800 rounded-2xl overflow-hidden shadow-sm p-5 sm:p-6 space-y-4">
        
        <!-- Header Section -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h3 class="text-base sm:text-lg font-bold text-gray-900 dark:text-white">Hasil & Evaluasi Ujian Pelamar</h3>
                <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">Tinjau riwayat pengerjaan tes pelamar, berikan penilaian (grading) soal essay, dan evaluasi hasil tes.</p>
            </div>

            <!-- Switcher Mode Tampilan: Per Pelamar (Rekap) vs Per Sesi Ujian (Detail) -->
            <div class="inline-flex p-1 bg-gray-100 dark:bg-slate-800 rounded-xl border border-gray-200 dark:border-slate-700 text-xs font-semibold self-start sm:self-auto shrink-0 shadow-2xs">
                <button type="button" wire:click="$set('viewMode', 'by_applicant')"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg transition cursor-pointer {{ $viewMode === 'by_applicant' ? 'bg-white dark:bg-slate-900 text-indigo-600 dark:text-indigo-400 shadow-sm font-bold' : 'text-gray-500 hover:text-gray-700 dark:text-slate-400 hover:dark:text-slate-200' }}">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                    <span>Per Pelamar (Rekap)</span>
                </button>
                <button type="button" wire:click="$set('viewMode', 'by_attempt')"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg transition cursor-pointer {{ $viewMode === 'by_attempt' ? 'bg-white dark:bg-slate-900 text-indigo-600 dark:text-indigo-400 shadow-sm font-bold' : 'text-gray-500 hover:text-gray-700 dark:text-slate-400 hover:dark:text-slate-200' }}">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                    </svg>
                    <span>Per Sesi Ujian (Detail)</span>
                </button>
            </div>
        </div>

        <!-- Filter & Search Toolbar Row -->
        <div class="pt-4 border-t border-gray-100 dark:border-slate-800 space-y-3.5">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3">
                <!-- Search Input -->
                <div class="relative lg:col-span-3">
                    <input type="text" 
                           wire:model.live.debounce.300ms="search" 
                           placeholder="Cari nama pelamar, lowongan..." 
                           class="w-full pl-9 pr-4 py-2.5 text-xs rounded-xl bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-gray-800 dark:text-gray-200 placeholder-gray-400 focus:ring-2 focus:ring-indigo-500 focus:outline-none transition">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                </div>

                <!-- Filter Perusahaan -->
                <div class="relative lg:col-span-3">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                        </svg>
                    </div>
                    <select wire:model.live="companyId" class="w-full pl-9 pr-8 py-2.5 text-xs rounded-xl bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-indigo-500 focus:outline-none transition appearance-none cursor-pointer [color-scheme:light] dark:[color-scheme:dark]">
                        <option value="">Semua Perusahaan</option>
                        @foreach ($companies as $comp)
                            <option value="{{ $comp->id }}">{{ $comp->name }}</option>
                        @endforeach
                    </select>
                    <div class="absolute inset-y-0 right-0 pr-2.5 flex items-center pointer-events-none text-gray-400">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </div>
                </div>

                <!-- Filter Lowongan -->
                <div class="relative lg:col-span-2">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                        </svg>
                    </div>
                    <select wire:model.live="jobId" class="w-full pl-9 pr-8 py-2.5 text-xs rounded-xl bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-indigo-500 focus:outline-none transition appearance-none cursor-pointer [color-scheme:light] dark:[color-scheme:dark]">
                        <option value="">Semua Lowongan</option>
                        @foreach ($jobs as $job)
                            <option value="{{ $job->id }}">
                                {{ $job->title }} @if(!$companyId && $job->company)({{ $job->company->name }})@endif
                            </option>
                        @endforeach
                    </select>
                    <div class="absolute inset-y-0 right-0 pr-2.5 flex items-center pointer-events-none text-gray-400">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </div>
                </div>

                <!-- Filter Paket Ujian -->
                <div class="relative lg:col-span-2">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                        </svg>
                    </div>
                    <select wire:model.live="testId" class="w-full pl-9 pr-8 py-2.5 text-xs rounded-xl bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-indigo-500 focus:outline-none transition appearance-none cursor-pointer [color-scheme:light] dark:[color-scheme:dark]">
                        <option value="">Semua Ujian</option>
                        @foreach ($tests as $t)
                            <option value="{{ $t->id }}">{{ $t->title }}</option>
                        @endforeach
                    </select>
                    <div class="absolute inset-y-0 right-0 pr-2.5 flex items-center pointer-events-none text-gray-400">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </div>
                </div>

                <!-- Filter Status -->
                <div class="relative lg:col-span-2">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <select wire:model.live="status" class="w-full pl-9 pr-8 py-2.5 text-xs rounded-xl bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-indigo-500 focus:outline-none transition appearance-none cursor-pointer [color-scheme:light] dark:[color-scheme:dark]">
                        <option value="">Semua Status</option>
                        <option value="needs_grading">Perlu Koreksi Essay</option>
                        <option value="waiting_hr">Menunggu Verifikasi HR</option>
                        <option value="double_approved">Double Approved</option>
                        <option value="psychometric">Tes Kepribadian (DISC / PAPI)</option>
                        <option value="passed">Lolos Standar</option>
                        <option value="failed">Di Bawah Standar</option>
                        <option value="in_progress">Sedang Mengerjakan</option>
                        <option value="unfinished_expired">Belum Selesai / Lewat Tenggat</option>
                    </select>
                    <div class="absolute inset-y-0 right-0 pr-2.5 flex items-center pointer-events-none text-gray-400">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Toolbar Bottom Row: Quick Badges & Reset Button -->
            <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                    <span class="text-[11px] font-bold text-gray-400 uppercase mr-1">Filter Cepat:</span>
                    <button type="button" wire:click="$set('status', '')"
                        class="px-2.5 py-1 text-[11px] font-semibold rounded-lg transition cursor-pointer {{ $status === '' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white dark:bg-slate-900 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-slate-700 hover:bg-gray-100 dark:hover:bg-slate-800' }}">
                        Semua
                    </button>
                    <button type="button" wire:click="$set('status', 'needs_grading')"
                        class="px-2.5 py-1 text-[11px] font-semibold rounded-lg transition cursor-pointer {{ $status === 'needs_grading' ? 'bg-amber-500 text-white shadow-xs' : 'bg-white dark:bg-slate-900 text-amber-700 dark:text-amber-400 border border-amber-200 dark:border-amber-800 hover:bg-amber-50 dark:hover:bg-amber-950/40' }}">
                        Perlu Koreksi
                    </button>
                    <button type="button" wire:click="$set('status', 'waiting_hr')"
                        class="px-2.5 py-1 text-[11px] font-semibold rounded-lg transition cursor-pointer {{ $status === 'waiting_hr' ? 'bg-sky-600 text-white shadow-xs' : 'bg-white dark:bg-slate-900 text-sky-700 dark:text-sky-400 border border-sky-200 dark:border-sky-800 hover:bg-sky-50 dark:hover:bg-sky-950/40' }}">
                        Menunggu HR
                    </button>
                    <button type="button" wire:click="$set('status', 'double_approved')"
                        class="px-2.5 py-1 text-[11px] font-semibold rounded-lg transition cursor-pointer {{ $status === 'double_approved' ? 'bg-emerald-600 text-white shadow-xs' : 'bg-white dark:bg-slate-900 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800 hover:bg-emerald-50 dark:hover:bg-emerald-950/40' }}">
                        Double Approved
                    </button>
                    <button type="button" wire:click="$set('status', 'psychometric')"
                        class="px-2.5 py-1 text-[11px] font-semibold rounded-lg transition cursor-pointer {{ $status === 'psychometric' ? 'bg-purple-600 text-white shadow-xs' : 'bg-white dark:bg-slate-900 text-purple-700 dark:text-purple-400 border border-purple-200 dark:border-purple-800 hover:bg-purple-50 dark:hover:bg-purple-950/40' }}">
                        DISC & PAPI
                    </button>
                    <button type="button" wire:click="$set('status', 'passed')"
                        class="px-2.5 py-1 text-[11px] font-semibold rounded-lg transition cursor-pointer {{ $status === 'passed' ? 'bg-emerald-600 text-white shadow-xs' : 'bg-white dark:bg-slate-900 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800 hover:bg-emerald-50 dark:hover:bg-emerald-950/40' }}">
                        Lolos Standar
                    </button>
                    <button type="button" wire:click="$set('status', 'failed')"
                        class="px-2.5 py-1 text-[11px] font-semibold rounded-lg transition cursor-pointer {{ $status === 'failed' ? 'bg-rose-600 text-white shadow-xs' : 'bg-white dark:bg-slate-900 text-rose-700 dark:text-rose-400 border border-rose-200 dark:border-rose-800 hover:bg-rose-50 dark:hover:bg-rose-950/40' }}">
                        Di Bawah Standar
                    </button>
                    <button type="button" wire:click="$set('status', 'in_progress')"
                        class="px-2.5 py-1 text-[11px] font-semibold rounded-lg transition cursor-pointer {{ $status === 'in_progress' ? 'bg-blue-600 text-white shadow-xs' : 'bg-white dark:bg-slate-900 text-blue-700 dark:text-blue-400 border border-blue-200 dark:border-blue-800 hover:bg-blue-50 dark:hover:bg-blue-950/40' }}">
                        Mengerjakan
                    </button>
                    <button type="button" wire:click="$set('status', 'unfinished_expired')"
                        class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-semibold rounded-lg transition cursor-pointer {{ $status === 'unfinished_expired' ? 'bg-rose-600 text-white shadow-xs' : 'bg-white dark:bg-slate-900 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800 hover:bg-amber-50 dark:hover:bg-amber-950/40' }}">
                        <span>Lewat Tenggat / Belum Tuntas</span>
                        @if (($unfinishedExpiredCount ?? 0) > 0)
                            <span class="px-1.5 py-0.2 rounded-md text-[10px] font-bold {{ $status === 'unfinished_expired' ? 'bg-white/20 text-white' : 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300' }}">
                                {{ $unfinishedExpiredCount }}
                            </span>
                        @endif
                    </button>
                </div>

                @if ($search || $companyId || $jobId || $testId || $status || $sortField !== 'id')
                    <button type="button" wire:click="resetFilters"
                        class="text-xs font-semibold text-rose-600 dark:text-rose-400 hover:underline inline-flex items-center gap-1 cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M6 18L18 6M6 6l12 12" />
                        </svg>
                        <span>Reset Filter</span>
                    </button>
                @endif
            </div>
        </div>
    </div>
        
    <!-- Card 2: Data Table Section Card -->
    <div class="relative bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-800 rounded-2xl overflow-hidden shadow-sm">
        
        <!-- Livewire Loading Overlay -->
        <x-table-loading-overlay target="search, companyId, jobId, testId, status, viewMode, perPage, sortField, sortDirection, sortBy, previousPage, nextPage, gotoPage, resetFilters" />
        <!-- Lazy Modal Detail Loading Overlay -->
        <div x-show="isLoadingGradingModal" x-cloak class="fixed inset-0 bg-slate-900/20 dark:bg-slate-950/60 backdrop-blur-[1px] flex items-center justify-center z-[90]">
            <div class="flex items-center gap-2.5 px-4 py-2.5 bg-white/95 dark:bg-slate-800/95 text-slate-800 dark:text-slate-100 border border-gray-200 dark:border-slate-700 rounded-xl shadow-lg dark:shadow-2xl text-xs font-semibold">
                <svg class="animate-spin w-4 h-4 text-indigo-600 dark:text-indigo-400" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span>Membuka detail evaluasi...</span>
            </div>
        </div>

        @if ($viewMode === 'by_applicant')
            <!-- Desktop: Mode Per Pelamar (Rekap) -->
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full min-w-[960px] text-left border-collapse table-fixed">
                    <colgroup>
                        <col style="width:40px">
                        <col style="width:21%">
                        <col style="width:16%">
                        <col style="width:32%">
                        <col style="width:15%">
                        <col style="width:160px">
                    </colgroup>
                    <thead>
                        <tr class="border-b border-gray-200 dark:border-slate-800 bg-gray-50/50 dark:bg-slate-800/50 text-gray-500 dark:text-slate-400 uppercase tracking-wider font-semibold text-[11px]">
                            <th class="py-3 px-3 text-center">No</th>
                            <th class="py-3 px-3 cursor-pointer select-none hover:text-indigo-600 transition" wire:click="sortBy('applicant')">
                                <div class="flex items-center gap-1">
                                    <span>Pelamar</span>
                                    @if ($sortField === 'applicant')
                                        <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                    @endif
                                </div>
                            </th>
                            <th class="py-3 px-3">Lowongan</th>
                            <th class="py-3 px-3">Tes yang Dikerjakan</th>
                            <th class="py-3 px-3 text-center cursor-pointer select-none hover:text-indigo-600 transition" wire:click="sortBy('status')">
                                <div class="flex items-center justify-center gap-1">
                                    <span>Status & Approval</span>
                                    @if ($sortField === 'status')
                                        <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                    @endif
                                </div>
                            </th>
                            <th class="py-3 px-3 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-slate-800/60 text-xs text-gray-700 dark:text-slate-300">
                        @forelse ($applications as $index => $appItem)
                            @php
                                $profile = $appItem->applicantProfile;
                                $applicantName = $profile?->full_name ?? 'Pelamar';
                                $candPhotoUrl = $profile?->photo_url ?? ($profile?->user?->avatar ? (\Illuminate\Support\Str::startsWith($profile->user->avatar, ['http://', 'https://']) ? $profile->user->avatar : asset('storage/' . $profile->user->avatar)) : null);
                                $appStatus = $appItem->status ?? 'Reviewed';
                                $appBadgeClass = match(strtolower($appStatus)) {
                                    'accepted' => 'text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/50 border-emerald-200 dark:border-emerald-800',
                                    'rejected' => 'text-rose-700 dark:text-rose-300 bg-rose-50 dark:bg-rose-950/50 border-rose-200 dark:border-rose-800',
                                    'interview' => 'text-indigo-700 dark:text-indigo-300 bg-indigo-50 dark:bg-indigo-950/50 border-indigo-200 dark:border-indigo-800',
                                    'shortlisted' => 'text-purple-700 dark:text-purple-300 bg-purple-50 dark:bg-purple-950/50 border-purple-200 dark:border-purple-800',
                                    'reviewed' => 'text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/50 border-amber-200 dark:border-amber-800',
                                    default => 'text-blue-700 dark:text-blue-300 bg-blue-50 dark:bg-blue-950/50 border-blue-200 dark:border-blue-800',
                                };

                                $testRecruiterAppr = $appItem->test_recruiter_approval ?? 'pending';
                                $testAdminAppr = $appItem->test_admin_approval ?? 'pending';
                                $isTestDoubleApproved = ($testRecruiterAppr === 'approved' && $testAdminAppr === 'approved');
                                $isTestRejected = ($testRecruiterAppr === 'rejected' || $testAdminAppr === 'rejected');
                                
                                // Cek apakah ada essay yang belum dikoreksi (dari flag subquery withExists)
                                $hasUnreviewedEssay = $appItem->testAttempts->contains(fn ($att) => (bool) ($att->has_unreviewed_essay ?? false));

                                // Sesi ujian pertama untuk tombol evaluasi cepat
                                $firstAttempt = $appItem->testAttempts->first();
                                $assignedTestsCount = $appItem->activeJobTests()->count();
                                $completedTestsCount = $appItem->testAttempts->whereIn('status', ['completed', 'passed', 'failed'])->pluck('test_id')->unique()->count();
                                $deadlineWib = $appItem->test_deadline_at ? $appItem->test_deadline_at->copy()->timezone('Asia/Jakarta') : null;
                                $isAppTestExpired = $appItem->isTestExpired() || $appItem->isExpiredFailed();
                                $canExtendAppDeadline = $isAdmin && $appItem->canExtendTestDeadline();
                            @endphp
                            <tr class="hover:bg-gray-50/80 dark:hover:bg-slate-800/40 transition duration-150">
                                <td class="py-3.5 px-3 text-center font-medium text-gray-400 dark:text-slate-500">
                                    {{ $applications->firstItem() + $index }}
                                </td>
                                <td class="py-3.5 px-3">
                                    <div class="flex items-center gap-3">
                                        <div class="relative w-9 h-9 shrink-0">
                                            @if ($candPhotoUrl)
                                                <img src="{{ $candPhotoUrl }}" alt="{{ $applicantName }}" referrerpolicy="no-referrer" class="w-9 h-9 rounded-full object-cover border border-slate-200 dark:border-[#1D2E54] shadow-2xs" onerror="this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.style.display='flex';">
                                                <div class="hidden w-9 h-9 rounded-full bg-slate-100 dark:bg-[#14203A] border border-slate-200 dark:border-[#1D2E54] text-slate-800 dark:text-[#93F514] font-bold text-xs items-center justify-center shadow-2xs">
                                                    {{ strtoupper(substr($applicantName, 0, 2)) }}
                                                </div>
                                            @else
                                                <div class="w-9 h-9 rounded-full bg-slate-100 dark:bg-[#14203A] border border-slate-200 dark:border-[#1D2E54] text-slate-800 dark:text-[#93F514] font-bold text-xs flex items-center justify-center shadow-2xs">
                                                    {{ strtoupper(substr($applicantName, 0, 2)) }}
                                                </div>
                                            @endif
                                        </div>
                                        <div class="min-w-0">
                                            <div class="font-bold text-gray-900 dark:text-white text-sm truncate">
                                                {{ $applicantName }}
                                            </div>
                                            <div class="text-[11px] text-gray-400 dark:text-slate-400 mt-0.5 space-y-0.5">
                                                @if($profile?->nik)
                                                    <div class="truncate">NIK: {{ $profile->nik }}</div>
                                                @endif
                                                <div class="truncate">{{ $profile?->user?->email ?? '-' }}</div>
                                            </div>
                                            <div class="mt-1">
                                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium border {{ $appBadgeClass }}">
                                                    Lamaran: {{ $appItem->status_label ?? $appStatus }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3.5 px-3">
                                    <div class="font-semibold text-gray-800 dark:text-slate-200 truncate">
                                        {{ $appItem->job?->title ?? '-' }}
                                    </div>
                                    <div class="text-[11px] text-gray-400 dark:text-slate-500 truncate mt-0.5">
                                        {{ $appItem->job?->company?->name ?? '-' }}
                                    </div>
                                    @if ($appItem->job?->department)
                                        <div class="text-[10px] text-gray-400 dark:text-slate-600 truncate">
                                            {{ $appItem->job->department->name }}
                                        </div>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3">
                                    <div class="space-y-1.5">
                                        @forelse ($appItem->testAttempts as $attItem)
                                            @php
                                                $attPapi = $attItem->papiTestResult;
                                                $attDisc = $attItem->discTestResult;
                                                $isAttPapi = $attPapi ||
                                                    str_contains(strtolower($attItem->test?->category?->name ?? ''), 'papi') ||
                                                    str_contains(strtolower($attItem->test?->title ?? ''), 'papi') ||
                                                    (bool) ($attItem->has_papi_answer ?? false);
                                                $isAttDisc = !$isAttPapi && (
                                                    $attDisc ||
                                                    str_contains(strtolower($attItem->test?->title ?? ''), 'disc') ||
                                                    str_contains(strtolower($attItem->test?->category?->name ?? ''), 'disc') ||
                                                    str_contains(strtolower($attItem->test?->category?->name ?? ''), 'kepribadian') ||
                                                    (bool) ($attItem->has_disc_answer ?? false)
                                                );
                                                $attHasUnreviewedEssay = (bool) ($attItem->has_unreviewed_essay ?? false);
                                            @endphp

                                            <div class="flex items-center justify-between gap-2.5 px-3 py-1.5 rounded-lg border border-gray-100 dark:border-slate-800 bg-gray-50/70 dark:bg-slate-800/40 hover:bg-gray-100/60 dark:hover:bg-slate-800/70 transition">
                                                <div class="flex items-center gap-2 min-w-0">
                                                    @if ($isAttDisc)
                                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-purple-100 text-purple-700 dark:bg-purple-950/60 dark:text-purple-300 border border-purple-200/80 dark:border-purple-800/60 shrink-0">
                                                            DISC
                                                        </span>
                                                        <span class="text-xs font-medium text-gray-800 dark:text-slate-200 truncate">
                                                            {{ $attDisc?->discProfile?->pattern_name ?? ($attDisc?->primary_trait ?? 'DISC Profil') }}
                                                        </span>
                                                    @elseif ($isAttPapi)
                                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300 border border-amber-200/80 dark:border-amber-800/60 shrink-0">
                                                            PAPI
                                                        </span>
                                                        <span class="text-xs font-medium text-gray-800 dark:text-slate-200 truncate">
                                                            {{ $attPapi ? ($attPapi->is_valid ? 'Valid (45/45)' : 'Perlu Cek') : 'PAPI Kostick' }}
                                                        </span>
                                                    @else
                                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 border border-slate-200 dark:border-slate-700 shrink-0">
                                                            Teknis
                                                        </span>
                                                        <span class="text-xs font-medium text-gray-800 dark:text-slate-200 truncate" title="{{ $attItem->test?->title }}">
                                                            {{ $attItem->test?->title ?? 'Tes' }}
                                                        </span>
                                                        <span class="text-[11px] font-bold {{ $attItem->status === 'passed' ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                                            ({{ (float)($attItem->total_score ?? 0) }})
                                                        </span>
                                                        @if ($attHasUnreviewedEssay)
                                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-semibold bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-300 border border-amber-200 dark:border-amber-800 shrink-0">
                                                                Esai ?
                                                            </span>
                                                        @endif
                                                    @endif
                                                </div>

                                                <div class="shrink-0 flex items-center gap-1">
                                                    @if ($isAttDisc)
                                                        <button type="button" @click="fetchAndOpenGradingModal({{ $attItem->id }}, true, false)"
                                                            class="inline-flex items-center justify-center w-[62px] py-1 text-xs font-medium rounded-lg text-purple-700 bg-purple-50 hover:bg-purple-100 dark:text-purple-300 dark:bg-purple-950/60 dark:hover:bg-purple-900/60 border border-purple-200 dark:border-purple-800/80 transition cursor-pointer">
                                                            Profil
                                                        </button>
                                                    @elseif ($isAttPapi)
                                                        <button type="button" @click="fetchAndOpenGradingModal({{ $attItem->id }}, false, true)"
                                                            class="inline-flex items-center justify-center w-[62px] py-1 text-xs font-medium rounded-lg text-amber-700 bg-amber-50 hover:bg-amber-100 dark:text-amber-300 dark:bg-amber-950/60 dark:hover:bg-amber-900/60 border border-amber-200 dark:border-amber-800/80 transition cursor-pointer">
                                                            Diagram
                                                        </button>
                                                    @else
                                                        <button type="button" @click="fetchAndOpenGradingModal({{ $attItem->id }}, false, false)"
                                                            class="inline-flex items-center justify-center w-[62px] py-1 text-xs font-medium rounded-lg {{ $attHasUnreviewedEssay ? 'text-amber-700 bg-amber-50 hover:bg-amber-100 dark:text-amber-300 dark:bg-amber-950/60 border-amber-300 dark:border-amber-700' : 'text-indigo-700 bg-indigo-50 hover:bg-indigo-100 dark:text-indigo-300 dark:bg-indigo-950/60 border-indigo-200 dark:border-indigo-800/80' }} border transition cursor-pointer">
                                                            {{ $attHasUnreviewedEssay ? 'Koreksi' : 'Detail' }}
                                                        </button>
                                                    @endif

                                                    @if ($isAdmin && $appItem->canResetTestAttempt())
                                                        <button type="button"
                                                            @click="openResetAttemptModal({{ \Illuminate\Support\Js::from($attItem->resetModalPayload($appItem)) }})"
                                                            class="inline-flex items-center justify-center w-[26px] h-[26px] rounded-lg text-rose-600 dark:text-rose-400 bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/50 dark:hover:bg-rose-900/60 border border-rose-200 dark:border-rose-800/80 transition cursor-pointer"
                                                            title="Reset Sesi Tes (Izinkan Pelamar Mengerjakan Ulang)">
                                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                                            </svg>
                                                        </button>
                                                    @endif
                                                </div>
                                            </div>
                                        @empty
                                            <div class="text-[11px] text-gray-400 dark:text-slate-500 italic py-1">
                                                @if ($assignedTestsCount > 0)
                                                    Belum mengerjakan tes (0 dari {{ $assignedTestsCount }} paket selesai).
                                                @else
                                                    Belum ada sesi tes yang dikerjakan.
                                                @endif
                                            </div>
                                        @endforelse

                                        @if ($assignedTestsCount > 0 && !$appItem->hasCompletedAllTests() && ($deadlineWib || $isAppTestExpired))
                                            <div class="mt-1 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[10.5px] font-semibold border {{ $isAppTestExpired ? 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60' : 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-950/40 dark:text-sky-300 dark:border-sky-800/60' }}">
                                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                </svg>
                                                <span>
                                                    {{ $isAppTestExpired ? 'Lewat Tenggat:' : 'Batas Tes:' }}
                                                    {{ $deadlineWib ? $deadlineWib->translatedFormat('d M Y, H:i') . ' WIB' : 'Belum diatur' }}
                                                    ({{ $completedTestsCount }}/{{ $assignedTestsCount }} tes)
                                                </span>
                                            </div>
                                        @endif
                                    </div>
                                </td>
                                <td class="py-3.5 px-3 text-center">
                                    <div class="inline-flex flex-col items-center">
                                        @if ($hasUnreviewedEssay)
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-amber-100 dark:bg-amber-900/40 text-amber-700 dark:text-amber-300 font-semibold text-[11px] border border-amber-200 dark:border-amber-800">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                                <span>Perlu Koreksi</span>
                                            </span>
                                            <span class="text-[10px] text-amber-600 dark:text-amber-400 mt-1 font-medium">Esai Belum Dinilai</span>
                                        @elseif ($isTestDoubleApproved)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-800" title="Ujian telah disetujui oleh Recruiter Teknis dan HR/Admin (Double Approved).">
                                                <svg class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" /></svg>
                                                <span>Double Approved</span>
                                            </span>
                                            <div class="flex items-center justify-center gap-1 text-[10px] text-emerald-600 dark:text-emerald-400 mt-1 font-medium">
                                                <span>Teknis ✓</span>
                                                <span class="text-gray-300 dark:text-slate-700">•</span>
                                                <span>HR ✓</span>
                                            </div>
                                        @elseif ($testRecruiterAppr === 'approved' && $testAdminAppr !== 'approved')
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-sky-100 text-sky-800 dark:bg-sky-950/60 dark:text-sky-300 border border-sky-300 dark:border-sky-800" title="Recruiter Teknis telah menyetujui. Menunggu keputusan verifikasi HR.">
                                                <span class="w-1.5 h-1.5 rounded-full bg-sky-500 animate-pulse"></span>
                                                <span>Menunggu HR</span>
                                            </span>
                                            <div class="flex items-center justify-center gap-1 text-[10px] text-gray-500 dark:text-slate-400 mt-1">
                                                <span class="text-emerald-600 dark:text-emerald-400 font-medium">Teknis ✓</span>
                                                <span class="text-gray-300 dark:text-slate-700">•</span>
                                                <span class="text-amber-600 dark:text-amber-400 font-medium">HR ⏳</span>
                                            </div>
                                        @elseif ($testAdminAppr === 'approved' && $testRecruiterAppr !== 'approved')
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300 border border-amber-300 dark:border-amber-800" title="HR telah menyetujui. Menunggu konfirmasi koreksi teknis Recruiter.">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                                <span>Menunggu Recruiter</span>
                                            </span>
                                            <div class="flex items-center justify-center gap-1 text-[10px] text-gray-500 dark:text-slate-400 mt-1">
                                                <span class="text-amber-600 dark:text-amber-400 font-medium">Teknis ⏳</span>
                                                <span class="text-gray-300 dark:text-slate-700">•</span>
                                                <span class="text-emerald-600 dark:text-emerald-400 font-medium">HR ✓</span>
                                            </div>
                                        @elseif ($isTestRejected)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300 border border-rose-300 dark:border-rose-800">
                                                <svg class="w-3.5 h-3.5 text-rose-500 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm-1.414-1.414L10 10.586l1.414 1.414a1 1 0 001.414-1.414L11.414 9.172l1.414-1.414a1 1 0 00-1.414-1.414L10 7.758 8.586 6.344a1 1 0 00-1.414 1.414l1.414 1.414-1.414 1.414a1 1 0 001.414 1.414z" clip-rule="evenodd" /></svg>
                                                <span>Ujian Ditolak</span>
                                            </span>
                                            <span class="text-[10px] text-rose-500 mt-1">Tidak Direkomendasikan</span>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-slate-300 border border-gray-200 dark:border-slate-700">
                                                Evaluasi Ujian
                                            </span>
                                            <div class="flex items-center justify-center gap-1 text-[10px] text-gray-400 mt-1">
                                                <span>Teknis ⏳</span>
                                                <span>•</span>
                                                <span>HR ⏳</span>
                                            </div>
                                        @endif
                                    </div>
                                </td>
                                @php
                                    $hasCompletedAllAppTests = $assignedTestsCount > 0 && $appItem->hasCompletedAllTests();
                                    $incompleteAppTestTooltip = $assignedTestsCount === 0
                                        ? 'Belum ada paket tes aktif pada lowongan ini'
                                        : (!$isAdmin
                                            ? 'Belum selesai semua tes (perpanjangan waktu hanya oleh Admin/HR)'
                                            : 'Belum selesai semua tes — perpanjangan ditutup (status: ' . ($appItem->status_label ?? 'Diajukan') . ')');
                                @endphp
                                <td class="py-3.5 px-3 text-center align-middle">
                                    <div class="flex items-center gap-1.5 flex-nowrap w-full">
                                        @if ($firstAttempt)
                                            @php
                                                $firstPapi = $firstAttempt->papiTestResult;
                                                $firstDisc = $firstAttempt->discTestResult;
                                                $isFirstPapi = $firstPapi || str_contains(strtolower($firstAttempt->test?->category?->name ?? ''), 'papi') || str_contains(strtolower($firstAttempt->test?->title ?? ''), 'papi') || (bool) ($firstAttempt->has_papi_answer ?? false);
                                                $isFirstDisc = !$isFirstPapi && ($firstDisc || str_contains(strtolower($firstAttempt->test?->title ?? ''), 'disc') || str_contains(strtolower($firstAttempt->test?->category?->name ?? ''), 'disc') || (bool) ($firstAttempt->has_disc_answer ?? false));
                                            @endphp
                                            <button @click="fetchAndOpenGradingModal({{ $firstAttempt->id }}, {{ $isFirstDisc ? 'true' : 'false' }}, {{ $isFirstPapi ? 'true' : 'false' }})"
                                                class="flex-auto inline-flex items-center justify-center gap-1.5 h-[30px] px-3 rounded-lg text-xs font-semibold bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 hover:bg-indigo-500/20 border border-indigo-500/30 transition shadow-2xs cursor-pointer whitespace-nowrap"
                                                title="Evaluasi Hasil Tes & Keputusan Tahap">
                                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                                                </svg>
                                                <span>Evaluasi</span>
                                            </button>
                                        @endif

                                        @if ($canExtendAppDeadline)
                                            <button type="button" @click="openExtendTestModal({{ \Illuminate\Support\Js::from($appItem->extendTestDeadlinePayload()) }})"
                                                class="inline-flex items-center justify-center {{ $firstAttempt ? 'w-[30px] h-[30px] shrink-0' : 'flex-auto h-[30px] px-3 gap-1.5' }} rounded-lg text-xs font-semibold text-amber-600 dark:text-amber-400 bg-amber-50 hover:bg-amber-100 dark:bg-amber-950/50 dark:hover:bg-amber-900/60 border border-amber-200 dark:border-amber-800/80 transition shadow-2xs cursor-pointer whitespace-nowrap"
                                                title="Belum semua tes selesai — klik untuk perpanjang batas waktu">
                                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                </svg>
                                                @if (!$firstAttempt)
                                                    <span>Perpanjang</span>
                                                @endif
                                            </button>
                                        @elseif ($hasCompletedAllAppTests)
                                            <span class="shrink-0 inline-flex items-center justify-center w-[30px] h-[30px] rounded-lg text-teal-600 dark:text-teal-400 bg-teal-50 dark:bg-teal-950/50 border border-teal-200 dark:border-teal-800/80 shadow-2xs"
                                                title="Semua tes pada lamaran sudah dikerjakan">
                                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5" />
                                                </svg>
                                            </span>
                                        @else
                                            <span class="{{ $firstAttempt ? 'shrink-0 w-[30px]' : 'flex-auto px-3 gap-1.5' }} inline-flex items-center justify-center h-[30px] rounded-lg text-slate-500 dark:text-slate-400 bg-slate-100 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 shadow-2xs"
                                                title="{{ $incompleteAppTestTooltip }}">
                                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                                </svg>
                                            </span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-12 text-center text-gray-400 dark:text-slate-500">
                                    <div class="flex flex-col items-center justify-center gap-2">
                                        <svg class="w-8 h-8 text-gray-300 dark:text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                                        </svg>
                                        <span>Belum ada pelamar yang mengerjakan tes.</span>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Mobile: Mode Per Pelamar (Rekap) -->
            <div class="lg:hidden">
                @if ($applications->isEmpty())
                    <div class="py-12 px-4 text-center text-gray-400 dark:text-slate-500">
                        <div class="flex flex-col items-center justify-center gap-2">
                            <svg class="w-8 h-8 text-gray-300 dark:text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                            </svg>
                            <span>Belum ada pelamar yang mengerjakan tes.</span>
                        </div>
                    </div>
                @else
                    <div class="p-3.5 sm:p-4 grid grid-cols-1 md:grid-cols-2 gap-3.5">
                        @foreach ($applications as $index => $appItem)
                            @php
                                $profile = $appItem->applicantProfile;
                                $applicantName = $profile?->full_name ?? 'Pelamar';
                                $candPhotoUrl = $profile?->photo_url ?? ($profile?->user?->avatar ? (\Illuminate\Support\Str::startsWith($profile->user->avatar, ['http://', 'https://']) ? $profile->user->avatar : asset('storage/' . $profile->user->avatar)) : null);
                                $appStatus = $appItem->status ?? 'Reviewed';
                                $appBadgeClass = match(strtolower($appStatus)) {
                                    'accepted' => 'text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/50 border-emerald-200 dark:border-emerald-800',
                                    'rejected' => 'text-rose-700 dark:text-rose-300 bg-rose-50 dark:bg-rose-950/50 border-rose-200 dark:border-rose-800',
                                    'interview' => 'text-indigo-700 dark:text-indigo-300 bg-indigo-50 dark:bg-indigo-950/50 border-indigo-200 dark:border-indigo-800',
                                    'shortlisted' => 'text-purple-700 dark:text-purple-300 bg-purple-50 dark:bg-purple-950/50 border-purple-200 dark:border-purple-800',
                                    'reviewed' => 'text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/50 border-amber-200 dark:border-amber-800',
                                    default => 'text-blue-700 dark:text-blue-300 bg-blue-50 dark:bg-blue-950/50 border-blue-200 dark:border-blue-800',
                                };
                                $testRecruiterAppr = $appItem->test_recruiter_approval ?? 'pending';
                                $testAdminAppr = $appItem->test_admin_approval ?? 'pending';
                                $isTestDoubleApproved = ($testRecruiterAppr === 'approved' && $testAdminAppr === 'approved');
                                $isTestRejected = ($testRecruiterAppr === 'rejected' || $testAdminAppr === 'rejected');
                                $hasUnreviewedEssay = $appItem->testAttempts->contains(fn ($att) => (bool) ($att->has_unreviewed_essay ?? false));
                                $firstAttempt = $appItem->testAttempts->first();
                            @endphp
                            <div class="bg-gray-50/60 dark:bg-slate-800/40 rounded-xl p-3.5 border border-gray-200 dark:border-slate-800 space-y-3">
                                <!-- Pelamar & Info Lowongan -->
                                <div class="flex items-start justify-between gap-2.5">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <div class="relative w-9 h-9 shrink-0">
                                            @if ($candPhotoUrl)
                                                <img src="{{ $candPhotoUrl }}" alt="{{ $applicantName }}" referrerpolicy="no-referrer" class="w-9 h-9 rounded-full object-cover border border-slate-200 dark:border-[#1D2E54]" onerror="this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.style.display='flex';">
                                                <div class="hidden w-9 h-9 rounded-full bg-slate-100 dark:bg-[#14203A] border border-slate-200 dark:border-[#1D2E54] text-slate-800 dark:text-[#93F514] font-bold text-xs items-center justify-center">
                                                    {{ strtoupper(substr($applicantName, 0, 2)) }}
                                                </div>
                                            @else
                                                <div class="w-9 h-9 rounded-full bg-slate-100 dark:bg-[#14203A] border border-slate-200 dark:border-[#1D2E54] text-slate-800 dark:text-[#93F514] font-bold text-xs flex items-center justify-center">
                                                    {{ strtoupper(substr($applicantName, 0, 2)) }}
                                                </div>
                                            @endif
                                        </div>
                                        <div class="min-w-0">
                                            <h4 class="font-bold text-gray-900 dark:text-white text-xs truncate">{{ $applicantName }}</h4>
                                            <p class="text-[11px] text-gray-400 dark:text-slate-400 truncate">{{ $profile?->user?->email ?? '-' }}</p>
                                            <p class="text-[11px] text-gray-500 dark:text-slate-300 font-medium truncate mt-0.5">{{ $appItem->job?->title }}</p>
                                        </div>
                                    </div>
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9.5px] font-semibold border {{ $appBadgeClass }} shrink-0">
                                        {{ $appItem->status_label ?? $appStatus }}
                                    </span>
                                </div>

                                <!-- List Tes yang Dikerjakan -->
                                <div class="space-y-1.5 pt-2 border-t border-gray-200/60 dark:border-slate-700/50">
                                    <div class="text-[10px] font-bold uppercase tracking-wider text-gray-400 dark:text-slate-500">Ujian yang Dikerjakan:</div>
                                    @forelse ($appItem->testAttempts as $attItem)
                                        @php
                                            $attPapi = $attItem->papiTestResult;
                                            $attDisc = $attItem->discTestResult;
                                            $isAttPapi = $attPapi || str_contains(strtolower($attItem->test?->category?->name ?? ''), 'papi') || str_contains(strtolower($attItem->test?->title ?? ''), 'papi') || (bool) ($attItem->has_papi_answer ?? false);
                                            $isAttDisc = !$isAttPapi && ($attDisc || str_contains(strtolower($attItem->test?->title ?? ''), 'disc') || str_contains(strtolower($attItem->test?->category?->name ?? ''), 'disc') || (bool) ($attItem->has_disc_answer ?? false));
                                            $attHasUnreviewedEssay = (bool) ($attItem->has_unreviewed_essay ?? false);
                                        @endphp
                                        <div class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-lg border border-gray-100 dark:border-slate-800 bg-white dark:bg-slate-900/80">
                                            <div class="flex items-center gap-1.5 min-w-0">
                                                @if ($isAttDisc)
                                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-bold bg-purple-100 text-purple-700 dark:bg-purple-950/60 dark:text-purple-300 shrink-0">DISC</span>
                                                    <span class="text-xs font-medium text-gray-800 dark:text-slate-200 truncate">{{ $attDisc?->discProfile?->pattern_name ?? ($attDisc?->primary_trait ?? 'DISC Profil') }}</span>
                                                @elseif ($isAttPapi)
                                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-bold bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300 shrink-0">PAPI</span>
                                                    <span class="text-xs font-medium text-gray-800 dark:text-slate-200 truncate">{{ $attPapi ? ($attPapi->is_valid ? 'Valid (45/45)' : 'Perlu Cek') : 'PAPI' }}</span>
                                                @else
                                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-bold bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 shrink-0">Teknis</span>
                                                    <span class="text-xs font-medium text-gray-800 dark:text-slate-200 truncate">{{ $attItem->test?->title ?? 'Tes' }}</span>
                                                    <span class="text-[11px] font-bold {{ $attItem->status === 'passed' ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">({{ (float)($attItem->total_score ?? 0) }})</span>
                                                @endif
                                            </div>
                                            <div class="shrink-0 flex items-center gap-1">
                                                @if ($isAttDisc)
                                                    <button type="button" @click="fetchAndOpenGradingModal({{ $attItem->id }}, true, false)"
                                                        class="px-2 py-0.5 rounded text-[11px] font-medium text-purple-700 bg-purple-50 hover:bg-purple-100 dark:text-purple-300 dark:bg-purple-950/60 border border-purple-200 dark:border-purple-800/80 transition cursor-pointer">
                                                        Profil
                                                    </button>
                                                @elseif ($isAttPapi)
                                                    <button type="button" @click="fetchAndOpenGradingModal({{ $attItem->id }}, false, true)"
                                                        class="px-2 py-0.5 rounded text-[11px] font-medium text-amber-700 bg-amber-50 hover:bg-amber-100 dark:text-amber-300 dark:bg-amber-950/60 border border-amber-200 dark:border-amber-800/80 transition cursor-pointer">
                                                        Diagram
                                                    </button>
                                                @else
                                                    <button type="button" @click="fetchAndOpenGradingModal({{ $attItem->id }}, false, false)"
                                                        class="px-2 py-0.5 rounded text-[11px] font-medium {{ $attHasUnreviewedEssay ? 'text-amber-700 bg-amber-50 border-amber-300 dark:border-amber-700' : 'text-indigo-700 bg-indigo-50 border-indigo-200 dark:border-indigo-800/80' }} dark:bg-slate-900 border transition cursor-pointer">
                                                        {{ $attHasUnreviewedEssay ? 'Koreksi' : 'Detail' }}
                                                    </button>
                                                @endif

                                                @if ($isAdmin && $appItem->canResetTestAttempt())
                                                    <button type="button"
                                                        @click="openResetAttemptModal({{ \Illuminate\Support\Js::from($attItem->resetModalPayload($appItem)) }})"
                                                        class="inline-flex items-center justify-center w-6 h-6 rounded text-rose-600 dark:text-rose-400 bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800/80 transition cursor-pointer"
                                                        title="Reset Sesi Tes (Izinkan Pelamar Mengerjakan Ulang)">
                                                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                                        </svg>
                                                    </button>
                                                @endif
                                            </div>
                                        </div>
                                    @empty
                                        <p class="text-[11px] text-gray-400 italic">Belum ada ujian.</p>
                                    @endforelse
                                </div>

                                <!-- Footer Status & Action -->
                                @php
                                    $mobileDeadlineWib = $appItem->test_deadline_at ? $appItem->test_deadline_at->copy()->timezone('Asia/Jakarta') : null;
                                    $mobileExpired = $appItem->isTestExpired() || $appItem->isExpiredFailed();
                                    $mobileCanExtend = $isAdmin && $appItem->canExtendTestDeadline();
                                @endphp
                                @if ($mobileCanExtend && $mobileDeadlineWib)
                                    <div class="px-2.5 py-1.5 rounded-lg border text-[10.5px] font-semibold {{ $mobileExpired ? 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60' : 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-950/40 dark:text-sky-300 dark:border-sky-800/60' }}">
                                        {{ $mobileExpired ? 'Lewat Tenggat:' : 'Batas Tes:' }} {{ $mobileDeadlineWib->translatedFormat('d M Y, H:i') }} WIB
                                    </div>
                                @endif
                                <div class="flex items-center justify-between gap-2 pt-2 border-t border-gray-200/60 dark:border-slate-700/50">
                                    <div>
                                        @if ($appItem->isExpiredFailed())
                                            <span class="inline-flex items-center gap-1 text-[10px] font-bold text-rose-600 dark:text-rose-400">
                                                <span>Gugur (Lewat Tenggat)</span>
                                            </span>
                                        @elseif ($isTestDoubleApproved)
                                            <span class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-600 dark:text-emerald-400">
                                                <span>✓ Double Approved</span>
                                            </span>
                                        @elseif ($testRecruiterAppr === 'approved')
                                            <span class="inline-flex items-center gap-1 text-[10px] font-semibold text-sky-600 dark:text-sky-400">
                                                <span>Teknis ✓ • Menunggu HR</span>
                                            </span>
                                        @else
                                            <span class="text-[10px] text-gray-400">Evaluasi Ujian</span>
                                        @endif
                                    </div>
                                    <div class="flex items-center gap-1.5 shrink-0">
                                        @if ($mobileCanExtend)
                                            <button type="button" @click="openExtendTestModal({{ \Illuminate\Support\Js::from($appItem->extendTestDeadlinePayload()) }})"
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-semibold text-amber-700 dark:text-amber-300 bg-amber-50 hover:bg-amber-100 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800/80 transition cursor-pointer"
                                                title="Belum semua tes selesai — klik untuk perpanjang batas waktu">
                                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                </svg>
                                                <span>Perpanjang</span>
                                            </button>
                                        @elseif ($assignedTestsCount > 0 && $appItem->hasCompletedAllTests())
                                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg text-teal-600 dark:text-teal-400 bg-teal-50 dark:bg-teal-950/50 border border-teal-200 dark:border-teal-800/80 shadow-2xs shrink-0"
                                                title="Semua tes pada lamaran sudah dikerjakan">
                                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5" />
                                                </svg>
                                            </span>
                                        @else
                                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg text-slate-500 dark:text-slate-400 bg-slate-100 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 shadow-2xs shrink-0"
                                                title="{{ $assignedTestsCount === 0 ? 'Belum ada paket tes aktif pada lowongan ini' : (!$isAdmin ? 'Belum selesai semua tes (perpanjangan waktu hanya oleh Admin/HR)' : 'Belum selesai semua tes — perpanjangan ditutup (status: ' . ($appItem->status_label ?? 'Diajukan') . ')') }}">
                                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                                </svg>
                                            </span>
                                        @endif
                                        @if ($firstAttempt)
                                            @php
                                                $mFirstPapi = $firstAttempt->papiTestResult;
                                                $mFirstDisc = $firstAttempt->discTestResult;
                                                $isMFirstPapi = $mFirstPapi || str_contains(strtolower($firstAttempt->test?->category?->name ?? ''), 'papi') || str_contains(strtolower($firstAttempt->test?->title ?? ''), 'papi') || (bool) ($firstAttempt->has_papi_answer ?? false);
                                                $isMFirstDisc = !$isMFirstPapi && ($mFirstDisc || str_contains(strtolower($firstAttempt->test?->title ?? ''), 'disc') || str_contains(strtolower($firstAttempt->test?->category?->name ?? ''), 'disc') || (bool) ($firstAttempt->has_disc_answer ?? false));
                                            @endphp
                                            <button @click="fetchAndOpenGradingModal({{ $firstAttempt->id }}, {{ $isMFirstDisc ? 'true' : 'false' }}, {{ $isMFirstPapi ? 'true' : 'false' }})"
                                                class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 hover:bg-indigo-500/20 border border-indigo-500/30 transition cursor-pointer">
                                                Evaluasi
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @else
            <!-- Desktop & tablet landscape: tabel penuh (Mode Per Sesi Ujian) -->
        <div class="hidden lg:block overflow-x-auto">
            <table class="w-full min-w-[960px] text-left border-collapse table-fixed">
                <colgroup>
                    <col style="width:40px">
                    <col style="width:18%">
                    <col style="width:13%">
                    <col style="width:15%">
                    <col style="width:12%">
                    <col style="width:11%">
                    <col style="width:13%">
                    <col style="width:196px">
                </colgroup>
                <thead>
                    <tr class="border-b border-gray-200 dark:border-slate-800 bg-gray-50/50 dark:bg-slate-800/50 text-gray-500 dark:text-slate-400 uppercase tracking-wider font-semibold text-[11px]">
                        <th class="py-3 px-3 text-center">No</th>
                        <th class="py-3 px-3 cursor-pointer select-none hover:text-indigo-600 transition" wire:click="sortBy('applicant')">
                            <div class="flex items-center gap-1">
                                <span>Pelamar</span>
                                @if ($sortField === 'applicant')
                                    <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                @endif
                            </div>
                        </th>
                        <th class="py-3 px-3">Lowongan</th>
                        <th class="py-3 px-3">Paket Ujian</th>
                        <th class="py-3 px-3 text-center cursor-pointer select-none hover:text-indigo-600 transition" wire:click="sortBy('started_at')">
                            <div class="flex items-center justify-center gap-1">
                                <span>Waktu</span>
                                @if ($sortField === 'started_at')
                                    <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                @endif
                            </div>
                        </th>
                        <th class="py-3 px-3 text-center cursor-pointer select-none hover:text-indigo-600 transition" wire:click="sortBy('score')">
                            <div class="flex items-center justify-center gap-1">
                                <span>Hasil / Nilai</span>
                                @if ($sortField === 'score')
                                    <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                @endif
                            </div>
                        </th>
                        <th class="py-3 px-3 text-center cursor-pointer select-none hover:text-indigo-600 transition" wire:click="sortBy('status')">
                            <div class="flex items-center justify-center gap-1">
                                <span>Status & Approval</span>
                                @if ($sortField === 'status')
                                    <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                @endif
                            </div>
                        </th>
                        <th class="py-3 px-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-800/60 text-xs text-gray-700 dark:text-slate-300">
                    @forelse ($attempts as $index => $att)
                        @php
                            $profile = $att->jobApplication?->applicantProfile ?? null;
                            $applicantName = $profile?->full_name ?? 'Pelamar';
                            $hasUnreviewedEssay = (bool) ($att->has_unreviewed_essay ?? false);
                            $papiResult = $att->papiTestResult;
                            $discResult = $att->discTestResult;
                            $isPapi =
                                $papiResult ||
                                str_contains(strtolower($att->test?->category?->name ?? ''), 'papi') ||
                                str_contains(strtolower($att->test?->title ?? ''), 'papi') ||
                                (bool) ($att->has_papi_answer ?? false);
                            $isDisc = !$isPapi && (
                                $discResult ||
                                str_contains(strtolower($att->test?->title ?? ''), 'disc') ||
                                str_contains(strtolower($att->test?->category?->name ?? ''), 'disc') ||
                                str_contains(strtolower($att->test?->category?->name ?? ''), 'kepribadian') ||
                                (bool) ($att->has_disc_answer ?? false)
                            );
                        @endphp
                        <tr class="hover:bg-gray-50/80 dark:hover:bg-slate-800/40 transition duration-150">
                            <td class="py-3 px-3 text-center font-medium text-gray-400 dark:text-slate-500">
                                {{ $attempts->firstItem() + $index }}
                            </td>
                            <td class="py-3 px-3">
                                <div class="flex items-center gap-3">
                                    @php
                                        $candPhotoUrl = $profile?->photo_url ?? ($profile?->user?->avatar ? (\Illuminate\Support\Str::startsWith($profile->user->avatar, ['http://', 'https://']) ? $profile->user->avatar : asset('storage/' . $profile->user->avatar)) : null);
                                        $jobApp = $att->jobApplication;
                                        $appStatus = $jobApp?->status ?? 'Reviewed';
                                        $appBadgeClass = match(strtolower($appStatus)) {
                                            'accepted' => 'text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/50 border-emerald-200 dark:border-emerald-800',
                                            'rejected' => 'text-rose-700 dark:text-rose-300 bg-rose-50 dark:bg-rose-950/50 border-rose-200 dark:border-rose-800',
                                            'interview' => 'text-indigo-700 dark:text-indigo-300 bg-indigo-50 dark:bg-indigo-950/50 border-indigo-200 dark:border-indigo-800',
                                            'shortlisted' => 'text-purple-700 dark:text-purple-300 bg-purple-50 dark:bg-purple-950/50 border-purple-200 dark:border-purple-800',
                                            'reviewed' => 'text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/50 border-amber-200 dark:border-amber-800',
                                            default => 'text-blue-700 dark:text-blue-300 bg-blue-50 dark:bg-blue-950/50 border-blue-200 dark:border-blue-800',
                                        };
                                    @endphp
                                    <div class="relative w-9 h-9 shrink-0">
                                        @if ($candPhotoUrl)
                                            <img src="{{ $candPhotoUrl }}" alt="{{ $applicantName }}" referrerpolicy="no-referrer" class="w-9 h-9 rounded-full object-cover border border-slate-200 dark:border-[#1D2E54] shadow-2xs" onerror="this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.style.display='flex';">
                                            <div class="hidden w-9 h-9 rounded-full bg-slate-100 dark:bg-[#14203A] border border-slate-200 dark:border-[#1D2E54] text-slate-800 dark:text-[#93F514] font-bold text-xs items-center justify-center shadow-2xs">
                                                {{ strtoupper(substr($applicantName, 0, 2)) }}
                                            </div>
                                        @else
                                            <div class="w-9 h-9 rounded-full bg-slate-100 dark:bg-[#14203A] border border-slate-200 dark:border-[#1D2E54] text-slate-800 dark:text-[#93F514] font-bold text-xs flex items-center justify-center shadow-2xs">
                                                {{ strtoupper(substr($applicantName, 0, 2)) }}
                                            </div>
                                        @endif
                                    </div>
                                    <div class="min-w-0">
                                        <div class="font-bold text-gray-900 dark:text-white text-sm truncate">
                                            {{ $applicantName }}
                                        </div>
                                        <div class="text-[11px] text-gray-400 dark:text-slate-400 mt-0.5 space-y-0.5">
                                            @if($profile?->nik)
                                                <div class="truncate">NIK: {{ $profile->nik }}</div>
                                            @endif
                                            <div class="truncate">{{ $profile?->user?->email ?? ($att->jobApplication?->applicantProfile?->user?->email ?? '-') }}</div>
                                        </div>
                                        @if ($jobApp)
                                            <div class="mt-1">
                                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium border {{ $appBadgeClass }}">
                                                    Lamaran: {{ $jobApp->status_label ?? $appStatus }}
                                                </span>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="py-3 px-3">
                                <div class="font-semibold text-gray-700 dark:text-slate-200 truncate">
                                    {{ $att->jobApplication?->job?->title ?? '-' }}
                                </div>
                                <div class="text-[11px] text-gray-400 dark:text-slate-500 truncate mt-0.5">
                                    {{ $att->jobApplication?->job?->company?->name ?? '-' }}
                                </div>
                            </td>
                            <td class="py-3 px-3">
                                <div class="font-semibold text-gray-800 dark:text-slate-200 truncate">
                                    {{ $att->test?->title ?? '-' }}
                                </div>
                                <div class="mt-1 flex items-center gap-1.5">
                                    @if ($isDisc)
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-purple-100 text-purple-700 dark:bg-purple-950/50 dark:text-purple-300 border border-purple-200 dark:border-purple-800/60">
                                            DISC
                                        </span>
                                    @elseif ($isPapi)
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-amber-100 text-amber-700 dark:bg-amber-950/50 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60">
                                            PAPI Kostick
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                                            Teknis
                                        </span>
                                    @endif
                                    <span class="text-[11px] text-gray-400 truncate">
                                        {{ $att->test?->category?->name ?? 'Tes Rekrutmen' }}
                                    </span>
                                </div>
                            </td>
                            <td class="py-3 px-3 text-center">
                                <div class="font-medium text-gray-700 dark:text-slate-300">
                                    {{ $att->started_at ? \Carbon\Carbon::parse($att->started_at)->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') : '-' }}
                                </div>
                                @if ($att->duration)
                                    <div class="text-[10px] text-gray-400 mt-0.5">Durasi: {{ round($att->duration / 60) }} mnt</div>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-center">
                                @if ($isDisc && $discResult)
                                    <div class="inline-flex flex-col items-center">
                                        <span class="px-2.5 py-1 rounded-lg bg-purple-50 dark:bg-purple-950/40 text-purple-700 dark:text-purple-300 font-bold text-xs border border-purple-200 dark:border-purple-800/60">
                                            {{ $discResult->discProfile?->pattern_name ?? ($discResult->primary_trait ?? 'DISC Profil') }}
                                        </span>
                                        <span class="text-[10px] text-gray-400 mt-0.5">Profil Kepribadian</span>
                                    </div>
                                @elseif ($isPapi)
                                    <div class="inline-flex flex-col items-center">
                                        <span class="px-2.5 py-1 rounded-lg bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 font-bold text-xs border border-amber-200 dark:border-amber-800/60">
                                            PAPI Kostick
                                        </span>
                                        @if ($papiResult)
                                            <span class="text-[10px] text-gray-400 mt-0.5">
                                                {{ $papiResult->is_valid ? 'Valid (45/45)' : 'Perlu Cek' }}
                                            </span>
                                        @endif
                                    </div>
                                @else
                                    <div class="font-bold text-base {{ $att->status === 'passed' ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                        {{ (float) ($att->total_score ?? 0) }}
                                    </div>
                                    <div class="text-[10px] text-gray-400">Standar: {{ (float) ($att->test?->passing_score ?? 0) }}</div>
                                    @if(($att->objective_score !== null || $att->essay_score !== null) && ($att->objective_score > 0 || $att->essay_score > 0))
                                        <div class="text-[9px] text-gray-400 mt-0.5">
                                            <span class="text-indigo-600 dark:text-indigo-400 font-medium">PG: {{ (float) $att->objective_score }}</span>
                                            <span>•</span>
                                            <span class="text-amber-600 dark:text-amber-400 font-medium">E: {{ (float) $att->essay_score }}</span>
                                        </div>
                                    @endif
                                @endif
                            </td>
                            <td class="py-3 px-3 text-center">
                                @php
                                    $jobApp = $att->jobApplication;
                                    $testRecruiterAppr = $jobApp?->test_recruiter_approval ?? 'pending';
                                    $testAdminAppr = $jobApp?->test_admin_approval ?? 'pending';
                                    $isTestDoubleApproved = ($testRecruiterAppr === 'approved' && $testAdminAppr === 'approved');
                                    $isTestRejected = ($testRecruiterAppr === 'rejected' || $testAdminAppr === 'rejected');
                                @endphp

                                <div class="inline-flex flex-col items-center">
                                    {{-- Primary Status Pill --}}
                                    @if ($att->status === 'in_progress')
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-sky-100 dark:bg-sky-950/60 text-sky-700 dark:text-sky-300 font-semibold text-[11px] border border-sky-200 dark:border-sky-800">
                                            <span class="w-1.5 h-1.5 rounded-full bg-sky-500 animate-pulse"></span>
                                            <span>Mengerjakan</span>
                                        </span>
                                        <span class="text-[10px] text-gray-400 mt-1">Ujian Sedang Berlangsung</span>
                                    @elseif ($hasUnreviewedEssay)
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-amber-100 dark:bg-amber-900/40 text-amber-700 dark:text-amber-300 font-semibold text-[11px] border border-amber-200 dark:border-amber-800">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                            <span>Perlu Koreksi</span>
                                        </span>
                                        <span class="text-[10px] text-amber-600 dark:text-amber-400 mt-1 font-medium">Esai Belum Dinilai</span>
                                    @elseif ($isTestDoubleApproved)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-800" title="Ujian telah disetujui oleh Recruiter Teknis dan HR/Admin (Double Approved).">
                                            <svg class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" /></svg>
                                            <span>Double Approved</span>
                                        </span>
                                        <div class="flex items-center justify-center gap-1 text-[10px] text-emerald-600 dark:text-emerald-400 mt-1 font-medium">
                                            <span>Teknis ✓</span>
                                            <span class="text-gray-300 dark:text-slate-700">•</span>
                                            <span>HR ✓</span>
                                        </div>
                                    @elseif ($testRecruiterAppr === 'approved' && $testAdminAppr !== 'approved')
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-sky-100 text-sky-800 dark:bg-sky-950/60 dark:text-sky-300 border border-sky-300 dark:border-sky-800" title="Recruiter Teknis telah menyetujui. Menunggu keputusan verifikasi HR.">
                                            <span class="w-1.5 h-1.5 rounded-full bg-sky-500 animate-pulse"></span>
                                            <span>Menunggu HR</span>
                                        </span>
                                        <div class="flex items-center justify-center gap-1 text-[10px] text-gray-500 dark:text-slate-400 mt-1">
                                            <span class="text-emerald-600 dark:text-emerald-400 font-medium">Teknis ✓</span>
                                            <span class="text-gray-300 dark:text-slate-700">•</span>
                                            <span class="text-amber-600 dark:text-amber-400 font-medium">HR ⏳</span>
                                        </div>
                                    @elseif ($testAdminAppr === 'approved' && $testRecruiterAppr !== 'approved')
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300 border border-amber-300 dark:border-amber-800" title="HR telah menyetujui. Menunggu konfirmasi koreksi teknis Recruiter.">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                            <span>Menunggu Recruiter</span>
                                        </span>
                                        <div class="flex items-center justify-center gap-1 text-[10px] text-gray-500 dark:text-slate-400 mt-1">
                                            <span class="text-amber-600 dark:text-amber-400 font-medium">Teknis ⏳</span>
                                            <span class="text-gray-300 dark:text-slate-700">•</span>
                                            <span class="text-emerald-600 dark:text-emerald-400 font-medium">HR ✓</span>
                                        </div>
                                    @elseif ($isTestRejected)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300 border border-rose-300 dark:border-rose-800">
                                            <svg class="w-3.5 h-3.5 text-rose-500 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm-1.414-1.414L10 10.586l1.414 1.414a1 1 0 001.414-1.414L11.414 9.172l1.414-1.414a1 1 0 00-1.414-1.414L10 7.758 8.586 6.344a1 1 0 00-1.414 1.414l1.414 1.414-1.414 1.414a1 1 0 001.414 1.414z" clip-rule="evenodd" /></svg>
                                            <span>Ujian Ditolak</span>
                                        </span>
                                        <span class="text-[10px] text-rose-500 mt-1">Tidak Direkomendasikan</span>
                                    @elseif ($isDisc || $isPapi)
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold {{ $isPapi ? 'bg-amber-100 dark:bg-amber-900/40 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800' : 'bg-purple-100 dark:bg-purple-900/40 text-purple-700 dark:text-purple-300 border border-purple-200 dark:border-purple-800' }}">
                                            Selesai
                                        </span>
                                        <span class="text-[10px] text-gray-400 mt-1">Interpretasi Otomatis</span>
                                    @elseif ($att->status === 'passed')
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-100 dark:bg-emerald-900/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                                            Lolos Standar
                                        </span>
                                        <div class="flex items-center justify-center gap-1 text-[10px] text-gray-400 mt-1">
                                            <span>Teknis ⏳</span>
                                            <span>•</span>
                                            <span>HR ⏳</span>
                                        </div>
                                    @elseif ($att->status === 'failed')
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold bg-rose-100 dark:bg-rose-900/40 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800">
                                            Di Bawah Standar
                                        </span>
                                        <span class="text-[10px] text-gray-400 mt-1">Nilai &lt; KKM</span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-slate-300 border border-gray-200 dark:border-slate-700">
                                            Selesai
                                        </span>
                                        <span class="text-[10px] text-gray-400 mt-1">Selesai Dikerjakan</span>
                                    @endif
                                </div>
                            </td>
                            @php
                                $jobHasAssignedTests = $jobApp && $jobApp->activeJobTests()->isNotEmpty();
                                $hasCompletedAllJobTests = $jobHasAssignedTests && $jobApp->hasCompletedAllTests();
                                $incompleteJobTestTooltip = !$jobHasAssignedTests
                                    ? 'Belum ada paket tes aktif pada lowongan ini'
                                    : (!$isAdmin
                                        ? 'Belum selesai semua tes (perpanjangan waktu hanya oleh Admin/HR)'
                                        : 'Belum selesai semua tes — perpanjangan ditutup (status: ' . ($jobApp->status_label ?? 'Diajukan') . ')');
                            @endphp
                            <td class="py-3 px-3 text-center align-middle">
                                <div class="flex items-center justify-center gap-1.5 flex-nowrap w-full">
                                    @if ($isAdmin && $jobApp && $jobApp->canExtendTestDeadline())
                                        <button type="button" @click="openExtendTestModal({{ \Illuminate\Support\Js::from($jobApp->extendTestDeadlinePayload()) }})"
                                            class="inline-flex items-center justify-center w-[30px] h-[30px] rounded-lg text-amber-600 dark:text-amber-400 bg-amber-50 hover:bg-amber-100 dark:bg-amber-950/50 dark:hover:bg-amber-900/60 border border-amber-200 dark:border-amber-800/80 transition shadow-2xs cursor-pointer shrink-0"
                                            title="Belum semua tes selesai — klik untuk perpanjang batas waktu">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                        </button>
                                    @elseif ($hasCompletedAllJobTests)
                                        <span class="inline-flex items-center justify-center w-[30px] h-[30px] rounded-lg text-teal-600 dark:text-teal-400 bg-teal-50 dark:bg-teal-950/50 border border-teal-200 dark:border-teal-800/80 shadow-2xs shrink-0"
                                            title="Semua tes pada lamaran sudah dikerjakan">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5" />
                                            </svg>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center justify-center w-[30px] h-[30px] rounded-lg text-slate-500 dark:text-slate-400 bg-slate-100 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 shadow-2xs shrink-0"
                                            title="{{ $incompleteJobTestTooltip }}">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                            </svg>
                                        </span>
                                    @endif
                                    @if ($hasUnreviewedEssay)
                                        <button @click="fetchAndOpenGradingModal({{ $att->id }}, {{ $isDisc ? 'true' : 'false' }}, {{ $isPapi ? 'true' : 'false' }})" 
                                            class="w-[96px] shrink-0 inline-flex items-center justify-center gap-1.5 h-[30px] px-2.5 rounded-lg text-xs font-semibold bg-amber-500/10 text-amber-600 dark:text-amber-400 hover:bg-amber-500/20 border border-amber-500/30 transition shadow-2xs cursor-pointer whitespace-nowrap"
                                            title="Buka Lembar Koreksi Esai">
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                            <span>Koreksi</span>
                                        </button>
                                    @elseif ($isDisc)
                                        <button @click="fetchAndOpenGradingModal({{ $att->id }}, true, false)" 
                                            class="w-[96px] shrink-0 inline-flex items-center justify-center gap-1.5 h-[30px] px-2.5 rounded-lg text-xs font-semibold bg-purple-500/10 text-purple-600 dark:text-purple-400 hover:bg-purple-500/20 border border-purple-500/30 transition shadow-2xs cursor-pointer whitespace-nowrap"
                                            title="Lihat Profil & Analisis Kepribadian DISC">
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                                            </svg>
                                            <span>Profil</span>
                                        </button>
                                    @elseif ($isPapi)
                                        <button @click="fetchAndOpenGradingModal({{ $att->id }}, false, true)" 
                                            class="w-[96px] shrink-0 inline-flex items-center justify-center gap-1.5 h-[30px] px-2.5 rounded-lg text-xs font-semibold bg-amber-500/10 text-amber-600 dark:text-amber-400 hover:bg-amber-500/20 border border-amber-500/30 transition shadow-2xs cursor-pointer whitespace-nowrap"
                                            title="Lihat Diagram & Analisis PAPI Kostick">
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                            </svg>
                                            <span>Diagram</span>
                                        </button>
                                    @else
                                        <button @click="fetchAndOpenGradingModal({{ $att->id }}, false, false)" 
                                            class="w-[96px] shrink-0 inline-flex items-center justify-center gap-1.5 h-[30px] px-2.5 rounded-lg text-xs font-semibold bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 hover:bg-indigo-500/20 border border-indigo-500/30 transition shadow-2xs cursor-pointer whitespace-nowrap"
                                            title="Periksa Detail Jawaban & Nilai Ujian">
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                            </svg>
                                            <span>Periksa</span>
                                        </button>
                                    @endif
                                    @if ($isAdmin && $jobApp && $jobApp->canResetTestAttempt())
                                        <button type="button"
                                            @click="openResetAttemptModal({{ \Illuminate\Support\Js::from($att->resetModalPayload($jobApp)) }})"
                                            class="inline-flex items-center justify-center w-[30px] h-[30px] rounded-lg text-rose-600 dark:text-rose-400 bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/50 dark:hover:bg-rose-900/60 border border-rose-200 dark:border-rose-800/80 transition shadow-2xs cursor-pointer shrink-0"
                                            title="Reset Sesi Tes (Izinkan Pelamar Mengerjakan Ulang)">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                            </svg>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 text-center text-gray-400 dark:text-slate-500">
                                <div class="flex flex-col items-center justify-center gap-2">
                                    <svg class="w-8 h-8 text-gray-300 dark:text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                    </svg>
                                    @if(!empty($isDesignatedRecruiter) && ($assignedJobsCount ?? 0) === 0)
                                        <span class="text-sm font-bold text-gray-800 dark:text-slate-200">Belum Ada Lowongan yang Ditugaskan ke Anda</span>
                                        <span class="text-xs text-gray-500 dark:text-slate-400 max-w-sm">Anda telah ditunjuk sebagai Recruiter, namun belum dipilih sebagai Reviewer pada lowongan aktif. Hasil evaluasi ujian akan tampil di sini saat pelamar pada lowongan tugas Anda telah mengerjakan tes.</span>
                                    @else
                                        <span>Belum ada data pengerjaan tes pelamar.</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- HP & tablet portrait: daftar kartu evaluasi ujian pelamar -->
        <div class="lg:hidden">
            @if ($attempts->isEmpty())
                <div class="py-12 px-4 text-center text-gray-400 dark:text-slate-500">
                    <div class="flex flex-col items-center justify-center gap-2">
                        <svg class="w-8 h-8 text-gray-300 dark:text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                        </svg>
                        @if(!empty($isDesignatedRecruiter) && ($assignedJobsCount ?? 0) === 0)
                            <span class="text-sm font-bold text-gray-800 dark:text-slate-200">Belum Ada Lowongan yang Ditugaskan ke Anda</span>
                            <span class="text-xs text-gray-500 dark:text-slate-400 max-w-sm">Anda telah ditunjuk sebagai Recruiter, namun belum dipilih sebagai Reviewer pada lowongan aktif.</span>
                        @else
                            <span>Belum ada data pengerjaan tes pelamar.</span>
                        @endif
                    </div>
                </div>
            @else
                <div class="p-3.5 sm:p-4 grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    @foreach ($attempts as $index => $att)
                        @php
                            $profile = $att->jobApplication?->applicantProfile ?? null;
                            $applicantName = $profile?->full_name ?? 'Pelamar';
                            $candPhotoUrl = $profile?->photo_url ?? ($profile?->user?->avatar ? (\Illuminate\Support\Str::startsWith($profile->user->avatar, ['http://', 'https://']) ? $profile->user->avatar : asset('storage/' . $profile->user->avatar)) : null);
                            $jobApp = $att->jobApplication;
                            $appStatus = $jobApp?->status ?? 'Reviewed';
                            $appBadgeClass = match(strtolower($appStatus)) {
                                'accepted' => 'text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/50 border-emerald-200 dark:border-emerald-800',
                                'rejected' => 'text-rose-700 dark:text-rose-300 bg-rose-50 dark:bg-rose-950/50 border-rose-200 dark:border-rose-800',
                                'interview' => 'text-indigo-700 dark:text-indigo-300 bg-indigo-50 dark:bg-indigo-950/50 border-indigo-200 dark:border-indigo-800',
                                'shortlisted' => 'text-purple-700 dark:text-purple-300 bg-purple-50 dark:bg-purple-950/50 border-purple-200 dark:border-purple-800',
                                'reviewed' => 'text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/50 border-amber-200 dark:border-amber-800',
                                default => 'text-blue-700 dark:text-blue-300 bg-blue-50 dark:bg-blue-950/50 border-blue-200 dark:border-blue-800',
                            };
                            $hasUnreviewedEssay = (bool) ($att->has_unreviewed_essay ?? false);
                            $papiResult = $att->papiTestResult;
                            $discResult = $att->discTestResult;
                            $isPapi =
                                $papiResult ||
                                str_contains(strtolower($att->test?->category?->name ?? ''), 'papi') ||
                                str_contains(strtolower($att->test?->title ?? ''), 'papi') ||
                                (bool) ($att->has_papi_answer ?? false);
                            $isDisc = !$isPapi && (
                                $discResult ||
                                str_contains(strtolower($att->test?->title ?? ''), 'disc') ||
                                str_contains(strtolower($att->test?->category?->name ?? ''), 'disc') ||
                                str_contains(strtolower($att->test?->category?->name ?? ''), 'kepribadian') ||
                                (bool) ($att->has_disc_answer ?? false)
                            );
                            $testRecruiterAppr = $jobApp?->test_recruiter_approval ?? 'pending';
                            $testAdminAppr = $jobApp?->test_admin_approval ?? 'pending';
                            $isTestDoubleApproved = ($testRecruiterAppr === 'approved' && $testAdminAppr === 'approved');
                            $isTestRejected = ($testRecruiterAppr === 'rejected' || $testAdminAppr === 'rejected');
                        @endphp
                        <div class="rounded-2xl border border-gray-200 dark:border-slate-800 bg-gray-50/50 dark:bg-slate-800/20 p-3.5 sm:p-4 flex flex-col justify-between gap-3 min-w-0 shadow-2xs">
                            <!-- Identitas Pelamar -->
                            <div class="flex items-start gap-3 min-w-0">
                                <div class="relative w-10 h-10 shrink-0">
                                    @if ($candPhotoUrl)
                                        <img src="{{ $candPhotoUrl }}" alt="{{ $applicantName }}" referrerpolicy="no-referrer"
                                            class="w-10 h-10 rounded-full object-cover border border-slate-200 dark:border-[#1D2E54] shadow-2xs"
                                            onerror="this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.style.display='flex';">
                                        <div class="hidden w-10 h-10 rounded-full bg-slate-100 dark:bg-[#14203A] border border-slate-200 dark:border-[#1D2E54] text-slate-800 dark:text-[#93F514] font-bold text-xs items-center justify-center shadow-2xs">
                                            {{ strtoupper(substr($applicantName, 0, 2)) }}
                                        </div>
                                    @else
                                        <div class="w-10 h-10 rounded-full bg-slate-100 dark:bg-[#14203A] border border-slate-200 dark:border-[#1D2E54] text-slate-800 dark:text-[#93F514] font-bold text-xs flex items-center justify-center shadow-2xs">
                                            {{ strtoupper(substr($applicantName, 0, 2)) }}
                                        </div>
                                    @endif
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="font-bold text-gray-900 dark:text-white text-sm break-words leading-snug">
                                            {{ $applicantName }}
                                        </div>
                                        @if ($jobApp)
                                            <span class="shrink-0 px-2 py-0.5 rounded-lg text-[10px] font-semibold border {{ $appBadgeClass }}">
                                                {{ $jobApp->status_label ?? $appStatus }}
                                            </span>
                                        @endif
                                    </div>
                                    <div class="text-[11px] text-gray-400 dark:text-slate-500 mt-0.5 space-y-0.5">
                                        @if($profile?->nik)
                                            <div class="truncate">NIK: <span class="font-mono font-medium text-gray-600 dark:text-slate-300">{{ $profile->nik }}</span></div>
                                        @endif
                                        <div class="truncate">{{ $profile?->user?->email ?? ($att->jobApplication?->applicantProfile?->user?->email ?? '-') }}</div>
                                    </div>
                                </div>
                            </div>

                            <!-- Info Lowongan -->
                            <div class="bg-white/70 dark:bg-slate-900/60 p-2.5 rounded-xl border border-gray-100 dark:border-slate-800/80">
                                <span class="block text-[10px] uppercase font-semibold text-gray-400 dark:text-slate-500">Lowongan Kerja</span>
                                <div class="font-bold text-gray-900 dark:text-slate-100 text-xs truncate mt-0.5" title="{{ $att->jobApplication?->job?->title ?? '-' }}">
                                    {{ $att->jobApplication?->job?->title ?? '-' }}
                                </div>
                                <div class="text-[10.5px] text-gray-400 dark:text-slate-400 truncate mt-0.5" title="{{ $att->jobApplication?->job?->company?->name ?? '-' }}">
                                    {{ $att->jobApplication?->job?->company?->name ?? '-' }}
                                </div>
                            </div>

                            <!-- Paket Ujian & Waktu -->
                            <div class="space-y-1.5 text-xs">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <span class="block text-[10px] uppercase font-semibold text-gray-400 dark:text-slate-500">Paket Ujian</span>
                                        <div class="font-bold text-gray-900 dark:text-white text-xs truncate mt-0.5" title="{{ $att->test?->title ?? '-' }}">
                                            {{ $att->test?->title ?? '-' }}
                                        </div>
                                        <div class="mt-1 flex items-center gap-1.5 flex-wrap">
                                            @if ($isDisc)
                                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9.5px] font-semibold bg-purple-100 text-purple-700 dark:bg-purple-950/50 dark:text-purple-300 border border-purple-200 dark:border-purple-800/60">
                                                    DISC
                                                </span>
                                            @elseif ($isPapi)
                                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9.5px] font-semibold bg-amber-100 text-amber-700 dark:bg-amber-950/50 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60">
                                                    PAPI Kostick
                                                </span>
                                            @else
                                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9.5px] font-semibold bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                                                    Teknis
                                                </span>
                                            @endif
                                            <span class="text-[10.5px] text-gray-400 truncate">
                                                {{ $att->test?->category?->name ?? 'Tes Rekrutmen' }}
                                            </span>
                                        </div>
                                    </div>
                                    <div class="text-right shrink-0">
                                        <span class="block text-[10px] uppercase font-semibold text-gray-400 dark:text-slate-500">Waktu Ujian</span>
                                        <div class="font-medium text-gray-700 dark:text-slate-300 text-[11px] mt-0.5">
                                            {{ $att->started_at ? \Carbon\Carbon::parse($att->started_at)->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') : '-' }}
                                        </div>
                                        @if ($att->duration)
                                            <div class="text-[10px] text-gray-400">
                                                Durasi: {{ round($att->duration / 60) }} mnt
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <!-- Nilai & Status & Aksi -->
                            <div class="flex items-center justify-between gap-2 pt-2.5 border-t border-gray-200/80 dark:border-slate-700/60">
                                <div class="flex items-center gap-2 flex-wrap min-w-0">
                                    @if ($isDisc && $discResult)
                                        <span class="px-2 py-0.5 rounded-lg bg-purple-50 dark:bg-purple-950/40 text-purple-700 dark:text-purple-300 font-bold text-xs border border-purple-200 dark:border-purple-800/60">
                                            {{ $discResult->discProfile?->pattern_name ?? ($discResult->primary_trait ?? 'DISC') }}
                                        </span>
                                    @elseif ($isPapi)
                                        <span class="px-2 py-0.5 rounded-lg bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 font-bold text-xs border border-amber-200 dark:border-amber-800/60">
                                            PAPI Kostick
                                        </span>
                                    @else
                                        <div class="flex items-baseline gap-1">
                                            <span class="font-extrabold text-base {{ $att->status === 'passed' ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                                {{ (float) ($att->total_score ?? 0) }}
                                            </span>
                                            <span class="text-[10px] text-gray-400">/ {{ (float) ($att->test?->passing_score ?? 0) }}</span>
                                        </div>
                                    @endif

                                    <!-- Status Pill -->
                                    @if ($att->status === 'in_progress')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-sky-100 dark:bg-sky-950/60 text-sky-700 dark:text-sky-300 font-semibold text-[10px] border border-sky-200 dark:border-sky-800">
                                            Mengerjakan
                                        </span>
                                    @elseif ($hasUnreviewedEssay)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-amber-100 dark:bg-amber-900/40 text-amber-700 dark:text-amber-300 font-semibold text-[10px] border border-amber-200 dark:border-amber-800">
                                            Perlu Koreksi
                                        </span>
                                    @elseif ($isTestDoubleApproved)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-800">
                                            <span>Double Approved</span>
                                        </span>
                                    @elseif ($testRecruiterAppr === 'approved' && $testAdminAppr !== 'approved')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-sky-100 text-sky-800 dark:bg-sky-950/60 dark:text-sky-300 border border-sky-300 dark:border-sky-800">
                                            Menunggu HR
                                        </span>
                                    @elseif ($testAdminAppr === 'approved' && $testRecruiterAppr !== 'approved')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300 border border-amber-300 dark:border-amber-800">
                                            Menunggu Recruiter
                                        </span>
                                    @elseif ($isTestRejected)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300 border border-rose-300 dark:border-rose-800">
                                            Ditolak
                                        </span>
                                    @elseif ($isDisc || $isPapi)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $isPapi ? 'bg-amber-100 dark:bg-amber-900/40 text-amber-700 dark:text-amber-300' : 'bg-purple-100 dark:bg-purple-900/40 text-purple-700 dark:text-purple-300' }}">
                                            Selesai
                                        </span>
                                    @elseif ($att->status === 'passed')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-100 dark:bg-emerald-900/40 text-emerald-700 dark:text-emerald-300">
                                            Lolos KKM
                                        </span>
                                    @elseif ($att->status === 'failed')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-rose-100 dark:bg-rose-900/40 text-rose-700 dark:text-rose-300">
                                            Di Bawah KKM
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-slate-300">
                                            Selesai
                                        </span>
                                    @endif
                                </div>

                                <!-- Tombol Aksi Evaluasi -->
                                @php
                                    $mobileHasAssignedJobTests = $jobApp && $jobApp->activeJobTests()->isNotEmpty();
                                    $mobileHasCompletedAllJobTests = $mobileHasAssignedJobTests && $jobApp->hasCompletedAllTests();
                                @endphp
                                <div class="flex items-center gap-1.5 shrink-0">
                                    @if ($isAdmin && $jobApp && $jobApp->canExtendTestDeadline())
                                        <button type="button" @click="openExtendTestModal({{ \Illuminate\Support\Js::from($jobApp->extendTestDeadlinePayload()) }})"
                                            class="inline-flex items-center justify-center w-8 h-8 rounded-xl text-amber-600 dark:text-amber-400 bg-amber-50 hover:bg-amber-100 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800/80 transition shadow-2xs cursor-pointer"
                                            title="Belum semua tes selesai — klik untuk perpanjang batas waktu">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                        </button>
                                    @elseif ($mobileHasCompletedAllJobTests)
                                        <span class="inline-flex items-center justify-center w-8 h-8 rounded-xl text-teal-600 dark:text-teal-400 bg-teal-50 dark:bg-teal-950/50 border border-teal-200 dark:border-teal-800/80 shadow-2xs shrink-0"
                                            title="Semua tes pada lamaran sudah dikerjakan">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5" />
                                            </svg>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center justify-center w-8 h-8 rounded-xl text-slate-500 dark:text-slate-400 bg-slate-100 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 shadow-2xs shrink-0"
                                            title="{{ !$mobileHasAssignedJobTests ? 'Belum ada paket tes aktif pada lowongan ini' : (!$isAdmin ? 'Belum selesai semua tes (perpanjangan waktu hanya oleh Admin/HR)' : 'Belum selesai semua tes — perpanjangan ditutup (status: ' . ($jobApp->status_label ?? 'Diajukan') . ')') }}">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                            </svg>
                                        </span>
                                    @endif
                                    @if ($hasUnreviewedEssay)
                                    <button @click="fetchAndOpenGradingModal({{ $att->id }}, {{ $isDisc ? 'true' : 'false' }}, {{ $isPapi ? 'true' : 'false' }})" 
                                        class="inline-flex items-center justify-center gap-1.5 w-[96px] h-8 px-2.5 rounded-xl text-xs font-semibold bg-amber-500/10 text-amber-600 dark:text-amber-400 hover:bg-amber-500/20 border border-amber-500/30 transition shadow-2xs cursor-pointer shrink-0"
                                        title="Buka Lembar Koreksi Esai">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                        <span>Koreksi</span>
                                    </button>
                                @elseif ($isDisc)
                                    <button @click="fetchAndOpenGradingModal({{ $att->id }}, true, false)" 
                                        class="inline-flex items-center justify-center gap-1.5 w-[96px] h-8 px-2.5 rounded-xl text-xs font-semibold bg-purple-500/10 text-purple-600 dark:text-purple-400 hover:bg-purple-500/20 border border-purple-500/30 transition shadow-2xs cursor-pointer shrink-0"
                                        title="Lihat Profil & Analisis Kepribadian DISC">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                                        </svg>
                                        <span>Profil</span>
                                    </button>
                                @elseif ($isPapi)
                                    <button @click="fetchAndOpenGradingModal({{ $att->id }}, false, true)" 
                                        class="inline-flex items-center justify-center gap-1.5 w-[96px] h-8 px-2.5 rounded-xl text-xs font-semibold bg-amber-500/10 text-amber-600 dark:text-amber-400 hover:bg-amber-500/20 border border-amber-500/30 transition shadow-2xs cursor-pointer shrink-0"
                                        title="Lihat Diagram & Analisis PAPI Kostick">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                        <span>Diagram</span>
                                    </button>
                                @else
                                    <button @click="fetchAndOpenGradingModal({{ $att->id }}, false, false)" 
                                        class="inline-flex items-center justify-center gap-1.5 w-[96px] h-8 px-2.5 rounded-xl text-xs font-semibold bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 hover:bg-indigo-500/20 border border-indigo-500/30 transition shadow-2xs cursor-pointer shrink-0"
                                        title="Periksa Detail Jawaban & Nilai Ujian">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        <span>Periksa</span>
                                    </button>
                                @endif
                                @if ($isAdmin && $jobApp && $jobApp->canResetTestAttempt())
                                    <button type="button"
                                        @click="openResetAttemptModal({{ \Illuminate\Support\Js::from($att->resetModalPayload($jobApp)) }})"
                                        class="inline-flex items-center justify-center w-8 h-8 rounded-xl text-rose-600 dark:text-rose-400 bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800/80 transition shadow-2xs cursor-pointer shrink-0"
                                        title="Reset Sesi Tes (Izinkan Pelamar Mengerjakan Ulang)">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                        </svg>
                                    </button>
                                @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
        @endif

        @php
            $paginationRecords = ($viewMode === 'by_applicant') ? ($applications ?? $attempts) : $attempts;
        @endphp
        @if ($paginationRecords && ($paginationRecords->hasPages() || $perPage != 10))
            <div class="px-4 sm:px-6 py-4 border-t border-gray-200 dark:border-slate-800 flex flex-col sm:flex-row items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <span class="text-xs text-gray-500 dark:text-slate-400">Tampilkan</span>
                    <select wire:model.live="perPage" class="pl-2.5 pr-7 py-1.5 text-xs rounded-lg bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-700 dark:text-slate-200 focus:ring-2 focus:ring-indigo-500 focus:outline-none transition cursor-pointer">
                        <option value="10">10</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                        <option value="250">250</option>
                        <option value="500">500</option>
                    </select>
                    <span class="text-xs text-gray-500 dark:text-slate-400">{{ $viewMode === 'by_applicant' ? 'pelamar per halaman' : 'data per halaman' }}</span>
                </div>
                @if ($paginationRecords->hasPages())
                    <div>
                        {{ $paginationRecords->links() }}
                    </div>
                @endif
            </div>
        @endif
    </div>

    @php
        $papiAspects = [
            [
                'name' => 'Arah kerja',
                'factors' => [
                    ['code' => 'N', 'name' => 'Penyelesaian secara prestasi'],
                    ['code' => 'G', 'name' => 'Peranan sebagai pekerja keras'],
                    ['code' => 'A', 'name' => 'Hasrat untuk berprestasi'],
                ],
            ],
            [
                'name' => 'Kepemimpinan',
                'factors' => [
                    ['code' => 'L', 'name' => 'Peran sebagai pimpinan'],
                    ['code' => 'P', 'name' => 'Pengendalian orang lain'],
                    ['code' => 'I', 'name' => 'Mudah dalam mengambil keputusan'],
                ],
            ],
            [
                'name' => 'Aktivitas',
                'factors' => [
                    ['code' => 'T', 'name' => 'Tipe selalu sibuk'],
                    ['code' => 'V', 'name' => 'Tipe yang bersemangat'],
                ],
            ],
            [
                'name' => 'Pergaulan',
                'factors' => [
                    ['code' => 'X', 'name' => 'Kebutuhan untuk mendapatkan perhatian'],
                    ['code' => 'S', 'name' => 'Pergaulan luas'],
                    ['code' => 'B', 'name' => 'Kebutuhan berkelompok'],
                    ['code' => 'O', 'name' => 'Kebutuhan untuk dekat dan menyayangi'],
                ],
            ],
            [
                'name' => 'Gaya kerja',
                'factors' => [
                    ['code' => 'R', 'name' => 'Tipe teoritikal'],
                    ['code' => 'D', 'name' => 'Suka pekerjaan yang terperinci'],
                    ['code' => 'C', 'name' => 'Tipe teratur'],
                ],
            ],
            [
                'name' => 'Sifat',
                'factors' => [
                    ['code' => 'Z', 'name' => 'Hasrat untuk berubah'],
                    ['code' => 'E', 'name' => 'Pengendalian emosi'],
                    ['code' => 'K', 'name' => 'Agresi'],
                ],
            ],
            [
                'name' => 'Ketaatan',
                'factors' => [
                    ['code' => 'F', 'name' => 'Dukungan terhadap atasan'],
                    ['code' => 'W', 'name' => 'Kebutuhan taat pada aturan dan pengarahan'],
                ],
            ],
        ];
    @endphp

    <!-- Modal Evaluasi & Essay Grading -->
    <div x-show="showGradingModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <!-- Backdrop -->
        <div x-show="showGradingModal" 
             x-transition:enter="ease-out duration-300" 
             x-transition:enter-start="opacity-0" 
             x-transition:enter-end="opacity-100" 
             x-transition:leave="ease-in duration-200" 
             x-transition:leave-start="opacity-100" 
             x-transition:leave-end="opacity-0" 
             @click="showGradingModal = false" 
             class="fixed inset-0 transition-opacity bg-gray-900/60 dark:bg-black/70 backdrop-blur-sm"></div>

        <div class="flex items-center justify-center min-h-screen p-3 sm:p-5 md:p-6 text-center">
            <div x-show="showGradingModal" 
                 x-transition:enter="ease-out duration-300" 
                 x-transition:enter-start="opacity-0 translate-y-4 sm:scale-95" 
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100" 
                 x-transition:leave="ease-in duration-200" 
                 x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100" 
                 x-transition:leave-end="opacity-0 translate-y-4 sm:scale-95" 
                 class="relative inline-block w-full max-w-4xl bg-white dark:bg-slate-900 rounded-2xl sm:rounded-3xl shadow-2xl border border-gray-200 dark:border-slate-800 flex flex-col max-h-[90vh] sm:max-h-[88vh] z-10 text-left overflow-hidden my-auto">
                
                <!-- Modal Header (Pinned / Sticky at top) -->
                <div class="flex items-start justify-between p-4 sm:p-6 pb-4 border-b border-gray-100 dark:border-slate-800 gap-3 shrink-0 bg-white dark:bg-slate-900">
                    <div class="flex items-start gap-3 min-w-0">
                        <template x-if="gradingData.applicant_photo">
                            <img :src="gradingData.applicant_photo" :alt="gradingData.applicant_name" class="w-10 h-10 rounded-full object-cover border border-gray-200 dark:border-slate-700 shadow-sm shrink-0">
                        </template>
                        <template x-if="!gradingData.applicant_photo">
                            <div class="w-10 h-10 rounded-full bg-slate-100 dark:bg-[#14203A] border border-slate-200 dark:border-[#1D2E54] text-slate-800 dark:text-[#93F514] font-bold text-xs flex items-center justify-center shrink-0 shadow-2xs">
                                <span x-text="gradingData.applicant_name ? gradingData.applicant_name.substring(0, 2).toUpperCase() : 'P'"></span>
                            </div>
                        </template>
                        <div class="min-w-0">
                            <h3 class="text-base font-bold text-gray-900 dark:text-white leading-snug" x-text="gradingData.is_papi ? 'Riwayat Jawaban & Interpretasi PAPI Kostick Pelamar' : (gradingData.is_disc ? 'Riwayat Jawaban & Profil Kepribadian Pelamar' : 'Evaluasi & Penilaian Jawaban Pelamar')">
                                Evaluasi & Penilaian Jawaban Pelamar
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-slate-400 mt-1 flex flex-wrap items-center gap-x-2 gap-y-0.5">
                                <span>Pelamar: <span class="font-bold text-gray-800 dark:text-gray-200" x-text="gradingData.applicant_name"></span></span>
                                <span>•</span>
                                <span>Lowongan: <span class="font-medium text-indigo-600 dark:text-indigo-400" x-text="gradingData.job_title"></span></span>
                            </p>
                        </div>
                    </div>
                    <button @click="showGradingModal = false" class="text-gray-400 hover:text-gray-500 dark:hover:text-gray-300 p-1 rounded-lg hover:bg-gray-100 dark:hover:bg-slate-800 shrink-0 transition cursor-pointer">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Form Wrapping Scrollable Body & Sticky Footer -->
                <form :action="'{{ $gradeActionPrefix }}' + gradingData.id + '/grade'" method="POST" @submit="isSubmittingGrading = true" class="flex flex-col flex-1 overflow-hidden min-h-0">
                    @csrf
                    @method('PUT')

                    <!-- Scrollable Modal Body (Bisa scroll atas-bawah, tidak terpotong) -->
                    <div class="flex-1 overflow-y-auto p-4 sm:p-6 space-y-4 custom-scrollbar">

                        <!-- Double Approval Tahap 2: Status Banner -->
                        <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700/80 space-y-2.5">
                        <div class="flex items-center justify-between flex-wrap gap-2">
                            <span class="text-xs font-bold text-gray-900 dark:text-white flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>Tahap 2: Double Approval Hasil Ujian Online</span>
                            </span>
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full"
                                :class="{
                                    'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300': (gradingData.test_recruiter_approval === 'approved' && gradingData.test_admin_approval === 'approved'),
                                    'bg-sky-50 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300 border border-sky-200 dark:border-sky-800': (gradingData.test_recruiter_approval === 'approved' && gradingData.test_admin_approval !== 'approved'),
                                    'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300 border border-amber-200 dark:border-amber-800': (gradingData.test_admin_approval === 'approved' && gradingData.test_recruiter_approval !== 'approved'),
                                    'bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300': (gradingData.test_recruiter_approval === 'rejected' || gradingData.test_admin_approval === 'rejected'),
                                    'bg-gray-100 text-gray-700 dark:bg-slate-800 dark:text-slate-300': (gradingData.test_recruiter_approval === 'pending' && gradingData.test_admin_approval === 'pending')
                                }"
                                x-text="(gradingData.test_recruiter_approval === 'approved' && gradingData.test_admin_approval === 'approved') ? 'Double Approved (Lolos Ujian)' : ((gradingData.test_recruiter_approval === 'approved') ? 'Menunggu HR (Recruiter Teknis ✓)' : ((gradingData.test_admin_approval === 'approved') ? 'Menunggu Recruiter (HR ✓)' : ((gradingData.test_recruiter_approval === 'rejected' || gradingData.test_admin_approval === 'rejected') ? 'Ujian Ditolak' : 'Menunggu Evaluasi')))">
                            </span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <!-- Gate 1: Recruiter Teknis -->
                            <div class="p-2.5 rounded-xl border text-xs"
                                 :class="gradingData.test_recruiter_approval === 'approved' ? 'bg-emerald-50/50 dark:bg-emerald-950/20 border-emerald-200 dark:border-emerald-800/60' : (gradingData.test_recruiter_approval === 'rejected' ? 'bg-rose-50/50 dark:bg-rose-950/20 border-rose-200 dark:border-rose-800/60' : 'bg-white dark:bg-slate-900 border-gray-200/80 dark:border-slate-800')">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-[11px] text-gray-800 dark:text-slate-200">1. Recruiter Teknis (Esai & KKM)</span>
                                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded"
                                          :class="gradingData.test_recruiter_approval === 'approved' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/60 dark:text-emerald-300' : (gradingData.test_recruiter_approval === 'rejected' ? 'bg-rose-100 text-rose-700 dark:bg-rose-900/60 dark:text-rose-300' : 'bg-amber-100 text-amber-700 dark:bg-amber-900/60 dark:text-amber-300')"
                                          x-text="gradingData.test_recruiter_approval === 'approved' ? 'Disetujui Teknis' : (gradingData.test_recruiter_approval === 'rejected' ? 'Di Bawah KKM' : 'Pending Koreksi')">
                                    </span>
                                </div>
                                <p class="text-[10px] text-gray-500 dark:text-slate-400 mt-0.5 leading-tight">"Kompetensi teknis & esai mencapai KKM"</p>
                                <template x-if="gradingData.test_recruiter_notes">
                                    <p class="italic text-[10px] text-gray-600 dark:text-slate-400 mt-1 bg-white/60 dark:bg-slate-900/40 p-1.5 rounded" x-text="'“' + gradingData.test_recruiter_notes + '”'"></p>
                                </template>
                            </div>

                            <!-- Gate 2: HR / Admin Psikotes & Kuota -->
                            <div class="p-2.5 rounded-xl border text-xs"
                                 :class="gradingData.test_admin_approval === 'approved' ? 'bg-emerald-50/50 dark:bg-emerald-950/20 border-emerald-200 dark:border-emerald-800/60' : (gradingData.test_admin_approval === 'rejected' ? 'bg-rose-50/50 dark:bg-rose-950/20 border-rose-200 dark:border-rose-800/60' : 'bg-white dark:bg-slate-900 border-gray-200/80 dark:border-slate-800')">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-[11px] text-gray-800 dark:text-slate-200">2. HR / Admin (Psikotes & Kuota)</span>
                                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded"
                                          :class="gradingData.test_admin_approval === 'approved' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/60 dark:text-emerald-300' : (gradingData.test_admin_approval === 'rejected' ? 'bg-rose-100 text-rose-700 dark:bg-rose-900/60 dark:text-rose-300' : 'bg-amber-100 text-amber-700 dark:bg-amber-900/60 dark:text-amber-300')"
                                          x-text="gradingData.test_admin_approval === 'approved' ? 'Disetujui HR' : (gradingData.test_admin_approval === 'rejected' ? 'Ditolak HR' : 'Menunggu HR')">
                                    </span>
                                </div>
                                <p class="text-[10px] text-gray-500 dark:text-slate-400 mt-0.5 leading-tight">"Analisis DISC, PAPI & kelulusan ke wawancara"</p>
                                <template x-if="gradingData.test_admin_notes">
                                    <p class="italic text-[10px] text-gray-600 dark:text-slate-400 mt-1 bg-white/60 dark:bg-slate-900/40 p-1.5 rounded" x-text="'“' + gradingData.test_admin_notes + '”'"></p>
                                </template>
                            </div>
                        </div>
                    </div>

                    @if($isAdmin)
                        <!-- KEPUTUSAN KELULUSAN UJIAN OLEH HR / ADMIN (GATE 2 - DITARUH DI ATAS AGAR MUDAH DIAKSES) -->
                        <div class="p-4 rounded-2xl bg-indigo-50/50 dark:bg-indigo-950/30 border border-indigo-200 dark:border-indigo-800/60 space-y-3.5 shadow-2xs">
                            <div class="flex items-center justify-between gap-2 flex-wrap">
                                <div class="flex items-center gap-2">
                                    <div class="w-7 h-7 rounded-lg bg-indigo-600 text-white flex items-center justify-center text-xs font-bold shrink-0">
                                        ✓
                                    </div>
                                    <div>
                                        <h4 class="text-xs font-bold text-gray-900 dark:text-white">
                                            Keputusan Kelulusan Ujian HR / Admin (Gate 2)
                                        </h4>
                                        <p class="text-[11px] text-gray-500 dark:text-slate-400">
                                            Tentukan keputusan verifikasi kelulusan ujian pelamar dan perbarui status lamaran
                                        </p>
                                    </div>
                                </div>

                                <template x-if="gradingData.applicant_email">
                                    <span class="inline-flex items-center gap-1 text-[11px] text-indigo-600 dark:text-indigo-400 font-medium bg-white dark:bg-slate-900 px-2.5 py-1 rounded-lg border border-indigo-200 dark:border-indigo-800 shadow-2xs">
                                        <svg class="w-3 h-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                        </svg>
                                        <span x-text="gradingData.applicant_email"></span>
                                    </span>
                                </template>
                            </div>

                            <!-- Ringkasan Status Rangkaian Multi-Tes -->
                            <template x-if="gradingData.multi_test_summary && (gradingData.multi_test_summary.has_failed_test || !gradingData.multi_test_summary.all_tests_completed || gradingData.multi_test_summary.has_pending_essay)">
                                <div class="p-3 rounded-xl border text-[11px] space-y-1"
                                     :class="gradingData.multi_test_summary.has_failed_test ? 'bg-rose-50/90 dark:bg-rose-950/40 border-rose-200 dark:border-rose-800/70 text-rose-800 dark:text-rose-200' : 'bg-amber-50/90 dark:bg-amber-950/40 border-amber-200 dark:border-amber-800/70 text-amber-800 dark:text-amber-200'">
                                    <template x-if="gradingData.multi_test_summary.has_failed_test">
                                        <p class="leading-relaxed">
                                            <strong class="font-bold">Perhatian Nilai Di Bawah KKM:</strong>
                                            Terdapat tes gagal KKM pada lamaran ini
                                            (<span class="font-semibold" x-text="(gradingData.multi_test_summary.failed_tests || []).map(t => t.title + ': ' + t.score + ' / KKM ' + t.passing_score).join(', ')"></span>).
                                            Persetujuan Normal tidak otomatis meloloskan ke Lolos Ujian; gunakan <strong>Tolak Hasil Ujian</strong> atau <strong>Admin Override</strong> jika tetap meloloskan.
                                        </p>
                                    </template>
                                    <template x-if="!gradingData.multi_test_summary.all_tests_completed">
                                        <p class="leading-relaxed">
                                            <strong class="font-bold">Rangkaian Tes Belum Lengkap:</strong>
                                            Baru <span x-text="gradingData.multi_test_summary.completed_count"></span> dari <span x-text="gradingData.multi_test_summary.total_required"></span> tes selesai
                                            <span x-show="(gradingData.multi_test_summary.missing_test_titles || []).length > 0">
                                                (belum dikerjakan: <span class="font-semibold" x-text="(gradingData.multi_test_summary.missing_test_titles || []).join(', ')"></span>)
                                            </span>.
                                        </p>
                                    </template>
                                    <template x-if="gradingData.multi_test_summary.has_pending_essay">
                                        <p class="leading-relaxed">
                                            <strong class="font-bold">Menunggu Koreksi Esai:</strong>
                                            Masih terdapat jawaban esai pada lamaran ini yang belum dinilai.
                                        </p>
                                    </template>
                                </div>
                            </template>

                            <!-- Pilihan Keputusan Double Approval HR -->
                            <div class="space-y-2 pt-1">
                                <label class="block text-[11px] font-bold text-gray-700 dark:text-slate-300">
                                    Pilih Keputusan Verifikasi HR:
                                </label>
                                <input type="hidden" name="test_decision" :value="gradingData.test_decision">

                                <div class="space-y-2">
                                    <!-- Opsi 1: Setujui HR (Normal Double Approval) -->
                                    <button type="button" 
                                        @click="gradingData.test_decision = 'approved'; if (gradingData.test_recruiter_approval === 'approved' && (!gradingData.multi_test_summary || (!gradingData.multi_test_summary.has_failed_test && gradingData.multi_test_summary.all_tests_completed && !gradingData.multi_test_summary.has_pending_essay))) { gradingData.application_status = 'Shortlisted'; applyTemplate('Shortlisted'); }"
                                        :class="gradingData.test_decision === 'approved' ? 'border-emerald-500 bg-emerald-50/80 dark:bg-emerald-950/40 text-emerald-900 dark:text-emerald-200 ring-2 ring-emerald-500/20' : 'border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-gray-700 dark:text-slate-300 hover:border-emerald-300'"
                                        class="w-full p-2.5 rounded-xl border text-left transition flex items-start justify-between cursor-pointer">
                                        <div>
                                            <span class="font-bold text-xs flex items-center gap-1.5 text-emerald-600 dark:text-emerald-400">
                                                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                                </svg>
                                                Persetujuan HR (Normal Double Approval)
                                            </span>
                                            <p class="text-[10px] text-gray-500 dark:text-slate-400 mt-0.5">
                                                Setujui profil karakter & hasil tes. Jika Recruiter Teknis sudah setuju esai ≥ KKM, status otomatis menjadi <strong>Lolos Ujian (Siap Wawancara)</strong>.
                                            </p>
                                        </div>
                                        <span class="w-3.5 h-3.5 mt-0.5 rounded-full border shrink-0 flex items-center justify-center" :class="gradingData.test_decision === 'approved' ? 'border-emerald-500 bg-emerald-500' : 'border-gray-300 dark:border-slate-600'">
                                            <span x-show="gradingData.test_decision === 'approved'" class="w-1.5 h-1.5 rounded-full bg-white"></span>
                                        </span>
                                    </button>

                                    <!-- Opsi 2: Admin Override / Hak Veto -->
                                    <button type="button" 
                                        @click="gradingData.test_decision = 'override_shortlisted'; gradingData.application_status = 'Shortlisted'; applyTemplate('Shortlisted');"
                                        :class="gradingData.test_decision === 'override_shortlisted' ? 'border-amber-500 bg-amber-50/80 dark:bg-amber-950/40 text-amber-900 dark:text-amber-200 ring-2 ring-amber-500/20' : 'border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-gray-700 dark:text-slate-300 hover:border-amber-300'"
                                        class="w-full p-2.5 rounded-xl border text-left transition flex items-start justify-between cursor-pointer">
                                        <div>
                                            <span class="font-bold text-xs flex items-center gap-1.5 text-amber-600 dark:text-amber-400">
                                                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                                </svg>
                                                Admin Override / Hak Veto (Loloskan Langsung)
                                            </span>
                                            <p class="text-[10px] text-gray-500 dark:text-slate-400 mt-0.5">
                                                Bypass koreksi recruiter & seketika nyatakan pelamar lolos ujian <strong>(Lolos Ujian / Siap Wawancara)</strong>.
                                            </p>
                                        </div>
                                        <span class="w-3.5 h-3.5 mt-0.5 rounded-full border shrink-0 flex items-center justify-center" :class="gradingData.test_decision === 'override_shortlisted' ? 'border-amber-500 bg-amber-500' : 'border-gray-300 dark:border-slate-600'">
                                            <span x-show="gradingData.test_decision === 'override_shortlisted'" class="w-1.5 h-1.5 rounded-full bg-white"></span>
                                        </span>
                                    </button>

                                    <!-- Opsi 3: Tolak Hasil Ujian -->
                                    <button type="button" 
                                        @click="gradingData.test_decision = 'rejected'; gradingData.application_status = 'Rejected'; applyTemplate('Rejected');"
                                        :class="gradingData.test_decision === 'rejected' ? 'border-rose-500 bg-rose-50/80 dark:bg-rose-950/40 text-rose-900 dark:text-rose-200 ring-2 ring-rose-500/20' : 'border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-gray-700 dark:text-slate-300 hover:border-rose-300'"
                                        class="w-full p-2.5 rounded-xl border text-left transition flex items-start justify-between cursor-pointer">
                                        <div>
                                            <span class="font-bold text-xs flex items-center gap-1.5 text-rose-600 dark:text-rose-400">
                                                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
                                                </svg>
                                                Tolak Hasil Ujian (Reject)
                                            </span>
                                            <p class="text-[10px] text-gray-500 dark:text-slate-400 mt-0.5">
                                                Hasil evaluasi tidak memenuhi kualifikasi lowongan (status langsung <strong>Rejected</strong>).
                                            </p>
                                        </div>
                                        <span class="w-3.5 h-3.5 mt-0.5 rounded-full border shrink-0 flex items-center justify-center" :class="gradingData.test_decision === 'rejected' ? 'border-rose-500 bg-rose-500' : 'border-gray-300 dark:border-slate-600'">
                                            <span x-show="gradingData.test_decision === 'rejected'" class="w-1.5 h-1.5 rounded-full bg-white"></span>
                                        </span>
                                    </button>
                                </div>
                            </div>

                            <!-- Feedback & Status Override -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                                <div>
                                    <label for="eval_app_status" class="block text-[11px] font-bold text-gray-700 dark:text-slate-300 mb-1">
                                        Status Lamaran yang Diterapkan:
                                    </label>
                                    <select name="application_status" id="eval_app_status" x-model="gradingData.application_status" @change="onStatusChange($event.target.value)" class="w-full px-3 py-2 text-xs rounded-xl bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white font-medium focus:ring-2 focus:ring-indigo-500 focus:outline-none transition">
                                        <option value="Reviewed">Lolos Berkas</option>
                                        <option value="Shortlisted">Lolos Ujian</option>
                                        <option value="Interview">Wawancara</option>
                                        <option value="Accepted">Diterima</option>
                                        <option value="Rejected">Ditolak</option>
                                    </select>
                                </div>

                                <div>
                                    <div class="flex items-center justify-between mb-1">
                                        <label for="eval_app_notes" class="block text-[11px] font-bold text-gray-700 dark:text-slate-300">
                                            Catatan Evaluasi HR:
                                        </label>
                                        <button type="button" @click="applyTemplate()" class="text-[10px] text-indigo-600 dark:text-indigo-400 hover:underline flex items-center gap-0.5">
                                            <span>Terapkan Pesan Template</span>
                                        </button>
                                    </div>
                                    <textarea name="application_notes" id="eval_app_notes" rows="2" x-model="gradingData.application_notes" placeholder="Tambahkan catatan hasil tes untuk pelamar ini..." class="w-full px-3 py-2 text-xs rounded-xl bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white placeholder-gray-400 focus:ring-2 focus:ring-indigo-500 focus:outline-none transition leading-relaxed"></textarea>
                                </div>
                            </div>

                            <!-- Opsi Kirim Email Notifikasi Otomatis -->
                            <div class="p-3 rounded-xl bg-white dark:bg-slate-900 border border-indigo-100 dark:border-indigo-900/60 shadow-2xs">
                                <label class="flex items-start gap-2.5 cursor-pointer select-none">
                                    <input type="hidden" name="send_email" value="0">
                                    <input type="checkbox" name="send_email" value="1" x-model="gradingData.send_email" class="w-4 h-4 mt-0.5 text-indigo-600 rounded border-gray-300 dark:border-slate-600 focus:ring-indigo-500 transition">
                                    <div class="space-y-0.5">
                                        <span class="text-xs font-semibold text-gray-900 dark:text-white flex items-center gap-1.5">
                                            <svg class="w-3.5 h-3.5 text-indigo-600 dark:text-indigo-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                            </svg>
                                            <span>Kirim notifikasi email otomatis ke pelamar</span>
                                        </span>
                                        <p class="text-[11px] text-gray-500 dark:text-slate-400 leading-tight">
                                            Pelamar akan menerima email resmi berisi pembaruan status kelulusan tes dan instruksi langkah berikutnya.
                                        </p>
                                    </div>
                                </label>
                            </div>
                        </div>
                    @else
                        <!-- KETERANGAN KHUSUS RECRUITER DEPARTEMEN (GATE 1) -->
                        <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 space-y-2.5">
                            <div class="flex items-center gap-2.5">
                                <div class="w-7 h-7 rounded-lg bg-emerald-600 text-white flex items-center justify-center text-xs font-bold shrink-0">
                                    📝
                                </div>
                                <div>
                                    <h4 class="text-xs font-bold text-gray-900 dark:text-white">
                                        Koreksi Esai & Persetujuan Teknis (Recruiter - Gate 1)
                                    </h4>
                                    <p class="text-[11px] text-gray-500 dark:text-slate-400 leading-relaxed">
                                        Recruiter berwenang menilai jawaban esai teknis. Jika total nilai mencapai atau melampaui KKM, sistem akan <strong>otomatis mencatat persetujuan teknis Anda</strong> dan meneruskan kandidat ke tahap evaluasi psikotes & kuota oleh HR/Admin (Double Approval).
                                    </p>
                                </div>
                            </div>
                        </div>
                        <input type="hidden" name="send_email" value="0">
                    @endif

                    <!-- DISC Personality Analysis Report (If DISC Result exists) -->
                    <template x-if="gradingData.disc_result">
                        <div class="my-4 p-5 rounded-2xl bg-purple-50/50 dark:bg-purple-950/20 border border-purple-200 dark:border-purple-800 space-y-4">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-3 border-b border-purple-200 dark:border-purple-800/80 gap-3">
                                <div>
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-purple-600 text-white uppercase tracking-wider">
                                        Hasil Profil DISC Pelamar
                                    </span>
                                    <h4 class="text-sm font-bold text-gray-900 dark:text-white mt-1" x-text="gradingData.disc_result.disc_profile ? (gradingData.disc_result.disc_profile.pattern_code + ' - ' + gradingData.disc_result.disc_profile.title) : 'Tipe Kepribadian DISC'"></h4>
                                </div>
                                <div class="flex items-center gap-2">
                                    <a :href="'{{ $gradeActionPrefix }}' + gradingData.id + '/disc-pdf'" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-purple-100/80 hover:bg-purple-200 dark:bg-purple-900/60 dark:hover:bg-purple-800 text-purple-900 dark:text-purple-200 border border-purple-200 dark:border-purple-700 rounded-xl text-xs font-semibold shadow-2xs transition-all">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        <span>Preview PDF</span>
                                    </a>
                                    <a :href="'{{ $gradeActionPrefix }}' + gradingData.id + '/disc-pdf?download=1'" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-purple-600 hover:bg-purple-500 text-white rounded-xl text-xs font-semibold shadow-sm shadow-purple-500/20 transition-all">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                        </svg>
                                        <span>Download PDF</span>
                                    </a>
                                </div>
                            </div>

                            <!-- DISC Score Table -->
                            <div class="overflow-x-auto rounded-xl border border-purple-200 dark:border-purple-800/80 shadow-2xs">
                                <table class="w-full text-xs text-center border-collapse bg-white dark:bg-slate-900">
                                    <thead>
                                        <tr class="bg-purple-600 text-white font-bold text-[11px]">
                                            <th class="py-2 px-3 text-left">Line / Dimensi</th>
                                            <th class="py-2 px-2">D</th>
                                            <th class="py-2 px-2">I</th>
                                            <th class="py-2 px-2">S</th>
                                            <th class="py-2 px-2">C</th>
                                            <th class="py-2 px-2">*</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-purple-100 dark:divide-purple-900/40 text-[11px] font-medium">
                                        <tr>
                                            <td class="py-1.5 px-3 text-left font-bold text-gray-700 dark:text-slate-300">1 (MOST - Public Self)</td>
                                            <td class="py-1.5 px-2 font-bold" x-text="gradingData.disc_result.line_1_scores?.raw?.D ?? 0"></td>
                                            <td class="py-1.5 px-2 font-bold" x-text="gradingData.disc_result.line_1_scores?.raw?.I ?? 0"></td>
                                            <td class="py-1.5 px-2 font-bold" x-text="gradingData.disc_result.line_1_scores?.raw?.S ?? 0"></td>
                                            <td class="py-1.5 px-2 font-bold" x-text="gradingData.disc_result.line_1_scores?.raw?.C ?? 0"></td>
                                            <td class="py-1.5 px-2 text-gray-400" x-text="gradingData.disc_result.line_1_scores?.raw?.['*'] ?? 0"></td>
                                        </tr>
                                        <tr>
                                            <td class="py-1.5 px-3 text-left font-bold text-gray-700 dark:text-slate-300">2 (LEAST - Core Self)</td>
                                            <td class="py-1.5 px-2 font-bold" x-text="gradingData.disc_result.line_2_scores?.raw?.D ?? 0"></td>
                                            <td class="py-1.5 px-2 font-bold" x-text="gradingData.disc_result.line_2_scores?.raw?.I ?? 0"></td>
                                            <td class="py-1.5 px-2 font-bold" x-text="gradingData.disc_result.line_2_scores?.raw?.S ?? 0"></td>
                                            <td class="py-1.5 px-2 font-bold" x-text="gradingData.disc_result.line_2_scores?.raw?.C ?? 0"></td>
                                            <td class="py-1.5 px-2 text-gray-400" x-text="gradingData.disc_result.line_2_scores?.raw?.['*'] ?? 0"></td>
                                        </tr>
                                        <tr class="bg-purple-50/60 dark:bg-purple-950/40 font-bold">
                                            <td class="py-1.5 px-3 text-left text-purple-700 dark:text-purple-300">3 (CHANGE - Perceived Self)</td>
                                            <td class="py-1.5 px-2" x-text="gradingData.disc_result.line_3_scores?.raw?.D ?? 0"></td>
                                            <td class="py-1.5 px-2" x-text="gradingData.disc_result.line_3_scores?.raw?.I ?? 0"></td>
                                            <td class="py-1.5 px-2" x-text="gradingData.disc_result.line_3_scores?.raw?.S ?? 0"></td>
                                            <td class="py-1.5 px-2" x-text="gradingData.disc_result.line_3_scores?.raw?.C ?? 0"></td>
                                            <td class="py-1.5 px-2 text-gray-400">-</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <!-- 3 Graph SVG Visualization Cards for Admin -->
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <!-- Graph 1: MOST -->
                                <div class="p-3 rounded-xl bg-white dark:bg-slate-900 border border-rose-200 dark:border-rose-900/60 text-center space-y-2">
                                    <span class="text-[10px] font-bold text-rose-600 uppercase">Graph 1 (MOST) - Mask / Public</span>
                                    <div class="bg-rose-50/40 dark:bg-slate-950/40 rounded-lg p-1.5 border border-rose-100 dark:border-rose-950">
                                        <svg viewBox="0 0 220 160" class="w-full h-36">
                                            <!-- Grid Lines -->
                                            <line x1="20" y1="15" x2="205" y2="15" stroke="#f43f5e" stroke-dasharray="2" stroke-opacity="0.3" />
                                            <text x="5" y="18" fill="#9ca3af" font-size="8" font-family="monospace">+8</text>

                                            <line x1="20" y1="80" x2="205" y2="80" stroke="#f43f5e" stroke-width="1.5" stroke-opacity="0.8" />
                                            <text x="5" y="83" fill="#f43f5e" font-size="9" font-weight="bold" font-family="monospace">0</text>

                                            <line x1="20" y1="145" x2="205" y2="145" stroke="#f43f5e" stroke-dasharray="2" stroke-opacity="0.3" />
                                            <text x="5" y="148" fill="#9ca3af" font-size="8" font-family="monospace">-8</text>

                                            <!-- Axes & Labels -->
                                            <line x1="35" y1="10" x2="35" y2="148" stroke="#cbd5e1" stroke-dasharray="2" stroke-opacity="0.4" />
                                            <text x="35" y="157" fill="#64748b" font-size="9" font-weight="bold" text-anchor="middle">D</text>

                                            <line x1="85" y1="10" x2="85" y2="148" stroke="#cbd5e1" stroke-dasharray="2" stroke-opacity="0.4" />
                                            <text x="85" y="157" fill="#64748b" font-size="9" font-weight="bold" text-anchor="middle">I</text>

                                            <line x1="135" y1="10" x2="135" y2="148" stroke="#cbd5e1" stroke-dasharray="2" stroke-opacity="0.4" />
                                            <text x="135" y="157" fill="#64748b" font-size="9" font-weight="bold" text-anchor="middle">S</text>

                                            <line x1="185" y1="10" x2="185" y2="148" stroke="#cbd5e1" stroke-dasharray="2" stroke-opacity="0.4" />
                                            <text x="185" y="157" fill="#64748b" font-size="9" font-weight="bold" text-anchor="middle">C</text>

                                            <!-- Polyline -->
                                            <polyline fill="none" stroke="#e11d48" stroke-width="2.2" :points="getPolyline(gradingData.disc_result.line_1_scores?.converted)" stroke-linecap="round" stroke-linejoin="round" />

                                            <!-- Value Labels -->
                                            <text x="35" :y="calcY(gradingData.disc_result.line_1_scores?.converted?.D) - 5" fill="#be123c" font-size="8" font-weight="bold" text-anchor="middle" x-text="parseFloat(gradingData.disc_result.line_1_scores?.converted?.D || 0).toFixed(1)"></text>
                                            <text x="85" :y="calcY(gradingData.disc_result.line_1_scores?.converted?.I) - 5" fill="#be123c" font-size="8" font-weight="bold" text-anchor="middle" x-text="parseFloat(gradingData.disc_result.line_1_scores?.converted?.I || 0).toFixed(1)"></text>
                                            <text x="135" :y="calcY(gradingData.disc_result.line_1_scores?.converted?.S) - 5" fill="#be123c" font-size="8" font-weight="bold" text-anchor="middle" x-text="parseFloat(gradingData.disc_result.line_1_scores?.converted?.S || 0).toFixed(1)"></text>
                                            <text x="185" :y="calcY(gradingData.disc_result.line_1_scores?.converted?.C) - 5" fill="#be123c" font-size="8" font-weight="bold" text-anchor="middle" x-text="parseFloat(gradingData.disc_result.line_1_scores?.converted?.C || 0).toFixed(1)"></text>
                                        </svg>
                                    </div>
                                </div>

                                <!-- Graph 2: LEAST -->
                                <div class="p-3 rounded-xl bg-white dark:bg-slate-900 border border-amber-200 dark:border-amber-900/60 text-center space-y-2">
                                    <span class="text-[10px] font-bold text-amber-600 uppercase">Graph 2 (LEAST) - Core / Private</span>
                                    <div class="bg-amber-50/40 dark:bg-slate-950/40 rounded-lg p-1.5 border border-amber-100 dark:border-amber-950">
                                        <svg viewBox="0 0 220 160" class="w-full h-36">
                                            <!-- Grid Lines -->
                                            <line x1="20" y1="15" x2="205" y2="15" stroke="#f59e0b" stroke-dasharray="2" stroke-opacity="0.3" />
                                            <text x="5" y="18" fill="#9ca3af" font-size="8" font-family="monospace">+8</text>

                                            <line x1="20" y1="80" x2="205" y2="80" stroke="#f59e0b" stroke-width="1.5" stroke-opacity="0.8" />
                                            <text x="5" y="83" fill="#f59e0b" font-size="9" font-weight="bold" font-family="monospace">0</text>

                                            <line x1="20" y1="145" x2="205" y2="145" stroke="#f59e0b" stroke-dasharray="2" stroke-opacity="0.3" />
                                            <text x="5" y="148" fill="#9ca3af" font-size="8" font-family="monospace">-8</text>

                                            <!-- Axes & Labels -->
                                            <line x1="35" y1="10" x2="35" y2="148" stroke="#cbd5e1" stroke-dasharray="2" stroke-opacity="0.4" />
                                            <text x="35" y="157" fill="#64748b" font-size="9" font-weight="bold" text-anchor="middle">D</text>

                                            <line x1="85" y1="10" x2="85" y2="148" stroke="#cbd5e1" stroke-dasharray="2" stroke-opacity="0.4" />
                                            <text x="85" y="157" fill="#64748b" font-size="9" font-weight="bold" text-anchor="middle">I</text>

                                            <line x1="135" y1="10" x2="135" y2="148" stroke="#cbd5e1" stroke-dasharray="2" stroke-opacity="0.4" />
                                            <text x="135" y="157" fill="#64748b" font-size="9" font-weight="bold" text-anchor="middle">S</text>

                                            <line x1="185" y1="10" x2="185" y2="148" stroke="#cbd5e1" stroke-dasharray="2" stroke-opacity="0.4" />
                                            <text x="185" y="157" fill="#64748b" font-size="9" font-weight="bold" text-anchor="middle">C</text>

                                            <!-- Polyline -->
                                            <polyline fill="none" stroke="#d97706" stroke-width="2.2" :points="getPolyline(gradingData.disc_result.line_2_scores?.converted)" stroke-linecap="round" stroke-linejoin="round" />

                                            <!-- Value Labels -->
                                            <text x="35" :y="calcY(gradingData.disc_result.line_2_scores?.converted?.D) - 5" fill="#b45309" font-size="8" font-weight="bold" text-anchor="middle" x-text="parseFloat(gradingData.disc_result.line_2_scores?.converted?.D || 0).toFixed(1)"></text>
                                            <text x="85" :y="calcY(gradingData.disc_result.line_2_scores?.converted?.I) - 5" fill="#b45309" font-size="8" font-weight="bold" text-anchor="middle" x-text="parseFloat(gradingData.disc_result.line_2_scores?.converted?.I || 0).toFixed(1)"></text>
                                            <text x="135" :y="calcY(gradingData.disc_result.line_2_scores?.converted?.S) - 5" fill="#b45309" font-size="8" font-weight="bold" text-anchor="middle" x-text="parseFloat(gradingData.disc_result.line_2_scores?.converted?.S || 0).toFixed(1)"></text>
                                            <text x="185" :y="calcY(gradingData.disc_result.line_2_scores?.converted?.C) - 5" fill="#b45309" font-size="8" font-weight="bold" text-anchor="middle" x-text="parseFloat(gradingData.disc_result.line_2_scores?.converted?.C || 0).toFixed(1)"></text>
                                        </svg>
                                    </div>
                                </div>

                                <!-- Graph 3: CHANGE -->
                                <div class="p-3 rounded-xl bg-white dark:bg-slate-900 border border-indigo-200 dark:border-indigo-900/60 text-center space-y-2">
                                    <span class="text-[10px] font-bold text-indigo-600 uppercase">Graph 3 (CHANGE) - Mirror / Perceived</span>
                                    <div class="bg-indigo-50/40 dark:bg-slate-950/40 rounded-lg p-1.5 border border-indigo-100 dark:border-indigo-950">
                                        <svg viewBox="0 0 220 160" class="w-full h-36">
                                            <!-- Grid Lines -->
                                            <line x1="20" y1="15" x2="205" y2="15" stroke="#6366f1" stroke-dasharray="2" stroke-opacity="0.3" />
                                            <text x="5" y="18" fill="#9ca3af" font-size="8" font-family="monospace">+8</text>

                                            <line x1="20" y1="80" x2="205" y2="80" stroke="#6366f1" stroke-width="1.5" stroke-opacity="0.8" />
                                            <text x="5" y="83" fill="#6366f1" font-size="9" font-weight="bold" font-family="monospace">0</text>

                                            <line x1="20" y1="145" x2="205" y2="145" stroke="#6366f1" stroke-dasharray="2" stroke-opacity="0.3" />
                                            <text x="5" y="148" fill="#9ca3af" font-size="8" font-family="monospace">-8</text>

                                            <!-- Axes & Labels -->
                                            <line x1="35" y1="10" x2="35" y2="148" stroke="#cbd5e1" stroke-dasharray="2" stroke-opacity="0.4" />
                                            <text x="35" y="157" fill="#64748b" font-size="9" font-weight="bold" text-anchor="middle">D</text>

                                            <line x1="85" y1="10" x2="85" y2="148" stroke="#cbd5e1" stroke-dasharray="2" stroke-opacity="0.4" />
                                            <text x="85" y="157" fill="#64748b" font-size="9" font-weight="bold" text-anchor="middle">I</text>

                                            <line x1="135" y1="10" x2="135" y2="148" stroke="#cbd5e1" stroke-dasharray="2" stroke-opacity="0.4" />
                                            <text x="135" y="157" fill="#64748b" font-size="9" font-weight="bold" text-anchor="middle">S</text>

                                            <line x1="185" y1="10" x2="185" y2="148" stroke="#cbd5e1" stroke-dasharray="2" stroke-opacity="0.4" />
                                            <text x="185" y="157" fill="#64748b" font-size="9" font-weight="bold" text-anchor="middle">C</text>

                                            <!-- Polyline -->
                                            <polyline fill="none" stroke="#4f46e5" stroke-width="2.2" :points="getPolyline(gradingData.disc_result.line_3_scores?.converted)" stroke-linecap="round" stroke-linejoin="round" />

                                            <!-- Value Labels -->
                                            <text x="35" :y="calcY(gradingData.disc_result.line_3_scores?.converted?.D) - 5" fill="#4338ca" font-size="8" font-weight="bold" text-anchor="middle" x-text="parseFloat(gradingData.disc_result.line_3_scores?.converted?.D || 0).toFixed(1)"></text>
                                            <text x="85" :y="calcY(gradingData.disc_result.line_3_scores?.converted?.I) - 5" fill="#4338ca" font-size="8" font-weight="bold" text-anchor="middle" x-text="parseFloat(gradingData.disc_result.line_3_scores?.converted?.I || 0).toFixed(1)"></text>
                                            <text x="135" :y="calcY(gradingData.disc_result.line_3_scores?.converted?.S) - 5" fill="#4338ca" font-size="8" font-weight="bold" text-anchor="middle" x-text="parseFloat(gradingData.disc_result.line_3_scores?.converted?.S || 0).toFixed(1)"></text>
                                            <text x="185" :y="calcY(gradingData.disc_result.line_3_scores?.converted?.C) - 5" fill="#4338ca" font-size="8" font-weight="bold" text-anchor="middle" x-text="parseFloat(gradingData.disc_result.line_3_scores?.converted?.C || 0).toFixed(1)"></text>
                                        </svg>
                                    </div>
                                </div>
                            </div>

                            <!-- Description (High Contrast Premium Card) -->
                            <template x-if="gradingData.disc_result.disc_profile">
                                <div class="p-4 rounded-xl bg-gradient-to-br from-slate-900 via-indigo-950 to-blue-950 text-white border border-indigo-500/40 shadow-md text-xs space-y-1.5">
                                    <div class="flex items-center gap-2 pb-1.5 border-b border-indigo-800/60">
                                        <span class="p-1 rounded bg-indigo-600 text-white text-[10px]">📖</span>
                                        <span class="text-[10px] font-black text-indigo-300 uppercase tracking-wider">Deskripsi Kepribadian:</span>
                                    </div>
                                    <p class="text-indigo-100/90 leading-relaxed font-normal pt-0.5" x-text="gradingData.disc_result.disc_profile.general_description || 'Analisis kepribadian pelamar berhasil dibentuk.'"></p>
                                </div>
                            </template>

                            <!-- Suitable Jobs Recommendation (Standar Internasional) -->
                            <template x-if="gradingData.disc_result.disc_profile && gradingData.disc_result.disc_profile.suitable_jobs">
                                <div class="rounded-xl overflow-hidden border border-amber-400/70 dark:border-amber-500/50 shadow-sm text-xs">
                                    <div class="bg-gradient-to-r from-amber-400 via-amber-300 to-yellow-400 dark:from-amber-500 dark:via-amber-400 dark:to-yellow-500 py-1.5 px-3 text-center">
                                        <h5 class="text-xs font-black text-gray-950 uppercase tracking-wide flex items-center justify-center gap-1.5">
                                            <svg class="w-3.5 h-3.5 text-gray-950" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                            </svg>
                                            <span>Profesi yang cocok :</span>
                                        </h5>
                                    </div>
                                    <div class="p-3 bg-white dark:bg-slate-900 text-gray-800 dark:text-slate-100 font-medium leading-relaxed text-center" x-text="gradingData.disc_result.disc_profile.suitable_jobs"></div>
                                </div>
                            </template>
                        </div>
                    </template>

                    <!-- Banner jika DISC tapi belum ada profil -->
                    <template x-if="gradingData.is_disc && !gradingData.disc_result">
                        <div class="my-4 p-4 rounded-xl bg-amber-50/80 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/80 text-amber-800 dark:text-amber-300 text-xs flex items-start gap-3">
                            <svg class="w-5 h-5 text-amber-600 dark:text-amber-400 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                            <div>
                                <p class="font-bold text-amber-900 dark:text-amber-200">Hasil Analisis Profil Belum Terbentuk</p>
                                <p class="mt-0.5 text-amber-700 dark:text-amber-300">
                                    Tes ini merupakan Tes Kepribadian (DISC) tanpa penilaian skor/angka. Hasil profil kepribadian belum terbentuk karena butir jawaban soal tidak lengkap atau tidak tersimpan pada sesi ujian ini.
                                </p>
                            </div>
                        </div>
                    </template>

                    <!-- ===== PAPI KOSTICK RESULT BLOCK (Khusus Pelamar) ===== -->
                    <template x-if="gradingData.is_papi && gradingData.papi_result">
                        <div class="my-4 space-y-6">

                            <!-- Header PAPI & Validitas -->
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-3 border-b border-gray-200 dark:border-slate-700 gap-3">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-amber-500 text-white uppercase tracking-wider">
                                            Hasil PAPI Kostick Pelamar
                                        </span>
                                        <template x-if="gradingData.papi_result.is_valid">
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-900/50 text-emerald-700 dark:text-emerald-300 text-[11px] font-bold border border-emerald-200 dark:border-emerald-800">
                                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                                Valid (Total Atas & Bawah = 45)
                                            </span>
                                        </template>
                                        <template x-if="!gradingData.papi_result.is_valid">
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-rose-100 dark:bg-rose-900/50 text-rose-700 dark:text-rose-300 text-[11px] font-bold border border-rose-200 dark:border-rose-800">
                                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                                                Perlu Cek (Atas: <span x-text="gradingData.papi_result.role_score"></span>, Bawah: <span x-text="gradingData.papi_result.need_score"></span>)
                                            </span>
                                        </template>
                                    </div>
                                    <h4 class="text-base font-bold text-gray-900 dark:text-white mt-1">
                                        Lembar Evaluasi Profil Kepribadian PAPI Kostick
                                    </h4>
                                </div>
                                <div class="flex items-center gap-2">
                                    <a :href="'{{ $gradeActionPrefix }}' + gradingData.id + '/papi-pdf'"
                                        target="_blank"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-amber-100/80 hover:bg-amber-200 dark:bg-amber-900/60 dark:hover:bg-amber-800 text-amber-900 dark:text-amber-200 border border-amber-200 dark:border-amber-700 rounded-xl text-xs font-semibold shadow-2xs transition-all">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        <span>Buka Lembar PDF PAPI</span>
                                    </a>
                                    <a :href="'{{ $gradeActionPrefix }}' + gradingData.id + '/papi-pdf?download=1'"
                                        class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-amber-600 hover:bg-amber-500 text-white rounded-xl text-xs font-semibold shadow-sm transition-all">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                        </svg>
                                        <span>Unduh PDF</span>
                                    </a>
                                </div>
                            </div>

                            <!-- Info Biodata Peserta -->
                            <template x-if="gradingData.participant_name">
                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                                    <div class="p-2.5 rounded-xl bg-amber-50/60 dark:bg-amber-950/30 border border-amber-200/80 dark:border-amber-900/60">
                                        <span class="block text-[10px] text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-0.5">Nama</span>
                                        <span class="font-bold text-gray-900 dark:text-white" x-text="gradingData.participant_name || '-'"></span>
                                    </div>
                                    <div class="p-2.5 rounded-xl bg-amber-50/60 dark:bg-amber-950/30 border border-amber-200/80 dark:border-amber-900/60">
                                        <span class="block text-[10px] text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-0.5">Usia</span>
                                        <span class="font-bold text-gray-900 dark:text-white" x-text="(gradingData.participant_age ? gradingData.participant_age + ' Tahun' : '-')"></span>
                                    </div>
                                    <div class="p-2.5 rounded-xl bg-amber-50/60 dark:bg-amber-950/30 border border-amber-200/80 dark:border-amber-900/60">
                                        <span class="block text-[10px] text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-0.5">Jenis Kelamin</span>
                                        <span class="font-bold text-gray-900 dark:text-white" x-text="gradingData.participant_gender === 'male' ? 'Laki-laki' : (gradingData.participant_gender === 'female' ? 'Perempuan' : '-')"></span>
                                    </div>
                                    <div class="p-2.5 rounded-xl bg-amber-50/60 dark:bg-amber-950/30 border border-amber-200/80 dark:border-amber-900/60">
                                        <span class="block text-[10px] text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-0.5">Tanggal Tes</span>
                                        <span class="font-bold text-gray-900 dark:text-white" x-text="formatTanggalTes(gradingData.test_date)"></span>
                                    </div>
                                </div>
                            </template>

                            <!-- 1. LEMBAR JAWABAN (RIWAYAT JAWABAN 90 BUTIR) -->
                            <div>
                                <div class="flex items-center justify-between mb-2">
                                    <h5 class="text-xs font-bold text-gray-800 dark:text-slate-100 flex items-center gap-1.5 uppercase tracking-wide">
                                        <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                                        Riwayat Jawaban (Lembar Jawaban PAPI Kostick)
                                    </h5>
                                    <span class="text-[11px] text-gray-400">90 Butir Soal (Pilihan a/b)</span>
                                </div>
                                <div class="overflow-x-auto rounded-lg border border-gray-400 dark:border-slate-600 shadow-xs inline-block min-w-full">
                                    <table class="w-full text-xs border-collapse">
                                        <tbody>
                                            <template x-for="(row, ri) in getPapiSheetRows()" :key="ri">
                                                <tr>
                                                    <template x-for="(cell, ci) in row" :key="ci">
                                                        <td :class="cell.isNum ? 'bg-amber-100 dark:bg-amber-950/70 text-gray-900 dark:text-amber-100 font-bold' : 'bg-white dark:bg-slate-900 text-gray-800 dark:text-slate-200 font-semibold'"
                                                            class="text-center border border-gray-400 dark:border-slate-600 py-1.5 px-2 text-xs w-9 sm:w-10"
                                                            x-text="cell.text"></td>
                                                    </template>
                                                </tr>
                                            </template>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- 2. TABEL INTERPRETASI (20 FAKTOR KEPRIBADIAN) -->
                            <div>
                                <div class="flex items-center justify-between mb-2">
                                    <h5 class="text-xs font-bold text-gray-800 dark:text-slate-100 flex items-center gap-1.5 uppercase tracking-wide">
                                        <span class="w-2 h-2 rounded-full bg-cyan-500"></span>
                                        Tabel Interpretasi Hasil PAPI Kostick
                                    </h5>
                                    <span class="text-[11px] text-gray-400">20 Faktor Kepribadian</span>
                                </div>
                                <div class="overflow-x-auto rounded-lg border border-gray-400 dark:border-slate-600 shadow-xs">
                                    <table class="w-full text-xs border-collapse">
                                        <thead>
                                            <tr class="bg-amber-200 dark:bg-amber-900/60 text-gray-900 dark:text-amber-100 font-bold">
                                                <th class="py-2 px-3 text-center border border-gray-400 dark:border-slate-600 w-28 uppercase">ASPEK</th>
                                                <th class="py-2 px-3 text-center border border-gray-400 dark:border-slate-600 uppercase">FAKTOR</th>
                                                <th class="py-2 px-2 text-center border border-gray-400 dark:border-slate-600 w-16 uppercase">FAKTOR</th>
                                                <th class="py-2 px-2 text-center border border-gray-400 dark:border-slate-600 w-14 uppercase">NILAI</th>
                                                <th class="py-2 px-3 text-center border border-gray-400 dark:border-slate-600 uppercase">INTERPRETASI</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($papiAspects as $aspectGroup)
                                                @foreach ($aspectGroup['factors'] as $fIndex => $f)
                                                    <tr class="hover:bg-gray-50/50 dark:hover:bg-slate-800/40 transition">
                                                        @if ($fIndex === 0)
                                                            <td rowspan="{{ count($aspectGroup['factors']) }}"
                                                                class="bg-cyan-200 dark:bg-cyan-950/70 text-gray-900 dark:text-cyan-200 font-bold text-center border border-gray-400 dark:border-slate-600 py-2 px-3 text-xs align-middle">
                                                                {{ $aspectGroup['name'] }}
                                                            </td>
                                                        @endif
                                                        <td class="bg-white dark:bg-slate-900 text-gray-800 dark:text-slate-200 border border-gray-400 dark:border-slate-600 py-1.5 px-3 text-xs">
                                                            {{ $f['name'] }}
                                                        </td>
                                                        <td class="bg-yellow-200 dark:bg-yellow-500/30 text-gray-900 dark:text-yellow-200 font-bold text-center border border-gray-400 dark:border-slate-600 py-1.5 px-2 text-xs w-16">
                                                            {{ $f['code'] }}
                                                        </td>
                                                        <td class="bg-white dark:bg-slate-900 text-gray-900 dark:text-white font-bold text-center border border-gray-400 dark:border-slate-600 py-1.5 px-2 text-xs w-14"
                                                            x-text="getPapiScore('{{ $f['code'] }}')">
                                                        </td>
                                                        <td class="bg-white dark:bg-slate-900 text-gray-700 dark:text-slate-300 border border-gray-400 dark:border-slate-600 py-1.5 px-3 text-xs leading-relaxed"
                                                            x-text="getPapiInterpretation('{{ $f['code'] }}')">
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>

                                <!-- Total Atas & Total Bawah Box -->
                                <div class="mt-4 flex flex-col gap-1 max-w-sm">
                                    <table class="border-collapse text-xs">
                                        <tbody>
                                            <tr>
                                                <td class="bg-amber-200 dark:bg-amber-900/60 text-gray-900 dark:text-amber-100 font-bold py-1.5 px-4 border border-gray-400 dark:border-slate-600 text-right w-36">
                                                    Total Atas
                                                </td>
                                                <td class="bg-cyan-100 dark:bg-cyan-950/60 text-gray-900 dark:text-cyan-200 font-extrabold py-1.5 px-3 border border-gray-400 dark:border-slate-600 text-center w-14"
                                                    x-text="(gradingData.papi_result && gradingData.papi_result.role_score) !== undefined ? gradingData.papi_result.role_score : 0">
                                                </td>
                                                <td class="py-1.5 px-3 font-bold text-rose-600 dark:text-rose-400 text-xs">
                                                    (Harus 45)
                                                </td>
                                            </tr>
                                            <tr>
                                                <td class="bg-amber-200 dark:bg-amber-900/60 text-gray-900 dark:text-amber-100 font-bold py-1.5 px-4 border border-gray-400 dark:border-slate-600 text-right w-36">
                                                    Total Bawah
                                                </td>
                                                <td class="bg-cyan-100 dark:bg-cyan-950/60 text-gray-900 dark:text-cyan-200 font-extrabold py-1.5 px-3 border border-gray-400 dark:border-slate-600 text-center w-14"
                                                    x-text="(gradingData.papi_result && gradingData.papi_result.need_score) !== undefined ? gradingData.papi_result.need_score : 0">
                                                </td>
                                                <td class="py-1.5 px-3 font-bold text-rose-600 dark:text-rose-400 text-xs">
                                                    (Harus 45)
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                        </div>
                    </template>

                    <!-- Banner jika PAPI tapi belum ada hasil -->
                    <template x-if="gradingData.is_papi && !gradingData.papi_result">
                        <div class="my-4 p-4 rounded-xl bg-amber-50/80 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/80 text-amber-800 dark:text-amber-300 text-xs flex items-start gap-3">
                            <svg class="w-5 h-5 text-amber-600 dark:text-amber-400 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                            <div>
                                <p class="font-bold text-amber-900 dark:text-amber-200">Hasil PAPI Kostick Belum Terbentuk</p>
                                <p class="mt-0.5 text-amber-700 dark:text-amber-300">
                                    Tes ini merupakan Tes Kepribadian PAPI Kostick, namun hasil interpretasi belum tersedia. Pastikan pelamar telah menyelesaikan seluruh 90 butir soal.
                                </p>
                            </div>
                        </div>
                    </template>

                    <!-- Score Card Header (Untuk Tes Objektif / Essay Non-DISC / Non-PAPI) -->
                    <template x-if="!gradingData.disc_result && !gradingData.is_disc && !gradingData.is_papi">
                        <div class="my-4 space-y-3">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3.5 rounded-2xl bg-indigo-50/50 dark:bg-indigo-950/20 border border-indigo-200/80 dark:border-indigo-800/60">
                                <div>
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-indigo-600 text-white uppercase tracking-wider">
                                        Laporan Hasil Tes
                                    </span>
                                    <h4 class="text-sm font-bold text-gray-900 dark:text-white mt-1" x-text="gradingData.test_title || 'Tes Kompetensi'"></h4>
                                </div>
                                <div class="flex items-center gap-2">
                                    <a :href="'{{ $gradeActionPrefix }}' + gradingData.id + '/result-pdf'" target="_blank"
                                       class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-indigo-100/80 hover:bg-indigo-200 dark:bg-indigo-900/60 dark:hover:bg-indigo-800 text-indigo-900 dark:text-indigo-200 border border-indigo-200 dark:border-indigo-700 rounded-xl text-xs font-semibold shadow-2xs transition-all">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        <span>Preview PDF</span>
                                    </a>
                                    <a :href="'{{ $gradeActionPrefix }}' + gradingData.id + '/result-pdf?download=1'"
                                       class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-indigo-600 hover:bg-indigo-500 text-white rounded-xl text-xs font-semibold shadow-sm shadow-indigo-500/20 transition-all">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                        </svg>
                                        <span>Unduh PDF</span>
                                    </a>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                                <div class="p-3 rounded-xl bg-indigo-50/60 dark:bg-indigo-950/40 border border-indigo-200 dark:border-indigo-800">
                                    <span class="block text-[10px] font-semibold text-indigo-600 dark:text-indigo-400 uppercase">Skor Pilihan Ganda</span>
                                    <span class="text-base font-extrabold text-indigo-900 dark:text-indigo-200" x-text="gradingData.objective_score"></span>
                                </div>
                                <div class="p-3 rounded-xl bg-amber-50/60 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800">
                                    <span class="block text-[10px] font-semibold text-amber-600 dark:text-amber-400 uppercase">Skor Essay</span>
                                    <span class="text-base font-extrabold text-amber-900 dark:text-amber-200" x-text="gradingData.essay_score"></span>
                                </div>
                                <div class="p-3 rounded-xl bg-emerald-50/60 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800">
                                    <span class="block text-[10px] font-semibold text-emerald-600 dark:text-emerald-400 uppercase">Total Skor Akhir</span>
                                    <span class="text-base font-extrabold text-emerald-900 dark:text-emerald-200" x-text="gradingData.total_score"></span>
                                </div>
                                <div class="p-3 rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700">
                                    <span class="block text-[10px] font-semibold text-gray-500 uppercase">KKM Minimum</span>
                                    <span class="text-base font-extrabold text-gray-800 dark:text-slate-200" x-text="gradingData.passing_score + '%'"></span>
                                </div>
                            </div>
                        </div>
                    </template>

                    <!-- Analisis Nilai per Aspek -->
                    <template x-if="gradingData.aspect_evaluation && gradingData.aspect_evaluation.aspects && gradingData.aspect_evaluation.aspects.length > 0">
                        <div class="my-4 p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 space-y-3">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1 pb-2 border-b border-slate-200 dark:border-slate-700">
                                <div>
                                    <h4 class="text-xs font-bold text-gray-900 dark:text-white uppercase tracking-wider">Analisis Nilai per Aspek</h4>
                                    <p class="text-[10px] text-gray-500 dark:text-slate-400 mt-0.5">Garis vertikal menandai acuan 60%. Etika &amp; Integritas wajib minimal 70.</p>
                                </div>
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full shrink-0"
                                      :class="gradingData.aspect_evaluation.failed_ethics ? 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300' : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'"
                                      x-text="gradingData.aspect_evaluation.failed_ethics ? 'Gagal Gerbang Etika' : 'Gerbang Etika Terpenuhi'"></span>
                            </div>

                            <div class="overflow-x-auto">
                                <table class="w-full text-xs border-collapse">
                                    <thead>
                                        <tr class="text-[10px] uppercase tracking-wider text-gray-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-700">
                                            <th class="py-1.5 pr-2 text-left font-bold">Aspek</th>
                                            <th class="py-1.5 px-2 text-center font-bold w-16">Poin</th>
                                            <th class="py-1.5 px-2 text-left font-bold">Capaian</th>
                                            <th class="py-1.5 px-2 text-right font-bold w-14">Nilai</th>
                                            <th class="py-1.5 pl-2 text-left font-bold">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-200/70 dark:divide-slate-700/60">
                                        <template x-for="aspect in gradingData.aspect_evaluation.aspects" :key="aspect.name">
                                            <tr>
                                                <td class="py-2 pr-2 font-bold text-gray-800 dark:text-slate-200" x-text="aspect.name"></td>
                                                <td class="py-2 px-2 text-center font-semibold text-gray-600 dark:text-slate-400" x-text="aspect.poin_str"></td>
                                                <td class="py-2 px-2">
                                                    <div class="relative h-2 w-full rounded-full bg-gray-200 dark:bg-slate-700 overflow-hidden">
                                                        <div class="absolute inset-y-0 left-[60%] w-px bg-slate-500/70 dark:bg-slate-300/70 z-10"></div>
                                                        <div class="h-2 rounded-full"
                                                             :class="aspect.status_type === 'danger' ? 'bg-rose-500' : (aspect.status_type === 'warning' ? 'bg-amber-500' : 'bg-emerald-500')"
                                                             :style="'width: ' + Math.min(100, aspect.score) + '%'"></div>
                                                    </div>
                                                </td>
                                                <td class="py-2 px-2 text-right font-extrabold"
                                                    :class="aspect.status_type === 'danger' ? 'text-rose-600 dark:text-rose-400' : (aspect.status_type === 'warning' ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400')"
                                                    x-text="aspect.score"></td>
                                                <td class="py-2 pl-2">
                                                    <span class="inline-block px-2 py-0.5 rounded-md text-[10px] font-bold"
                                                          :class="aspect.status_type === 'danger' ? 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300' : (aspect.status_type === 'warning' ? 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300' : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300')"
                                                          x-text="aspect.status"></span>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>

                            <template x-if="gradingData.aspect_evaluation.summary">
                                <p class="text-[11px] text-amber-800 dark:text-amber-300 bg-amber-50/70 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/60 rounded-xl px-3 py-2 leading-relaxed" x-text="gradingData.aspect_evaluation.summary"></p>
                            </template>

                            <p class="text-[10px] italic text-gray-500 dark:text-slate-400 leading-relaxed">
                                Syarat lulus: skor total di atas 60 dan nilai Etika &amp; Integritas minimal 70. Aspek lain di bawah 50 ditandai untuk digali saat wawancara (tidak menggugurkan).
                            </p>
                        </div>
                    </template>

                    <!-- Daftar Butir Soal & Penilaian Jawaban -->
                    <template x-if="!gradingData.is_papi">
                        <div class="space-y-4">
                                <template x-if="getGroupedQuestions().length === 0">
                                    <div class="py-10 text-center text-gray-400 dark:text-slate-500 bg-gray-50/50 dark:bg-slate-800/30 rounded-2xl border border-dashed border-gray-200 dark:border-slate-700/60">
                                        <svg class="w-8 h-8 mx-auto text-gray-300 dark:text-slate-600 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                        <p class="text-xs font-medium text-gray-600 dark:text-slate-400">Tidak ada data jawaban yang tersimpan untuk sesi pengerjaan ujian ini.</p>
                                        <p class="text-[11px] text-gray-400 dark:text-slate-500 mt-0.5">Kandidat mungkin menyelesaikan ujian sebelum butir soal diisi atau durasi waktu habis.</p>
                                    </div>
                                </template>
                                <template x-for="(item, index) in getGroupedQuestions()" :key="item.question_id || index">
                                    <div class="p-4 rounded-xl border transition" :class="item.question_type === 'essay' ? 'bg-amber-50/30 dark:bg-amber-950/20 border-amber-200 dark:border-amber-800/60' : (item.question_type === 'disc' || item.most_answer || item.least_answer ? 'bg-purple-50/40 dark:bg-purple-950/20 border-purple-200 dark:border-purple-800/60' : 'bg-gray-50/50 dark:bg-slate-800/40 border-gray-200 dark:border-slate-700')">
                                        
                                        <div class="flex items-start justify-between gap-3 mb-2">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="w-6 h-6 rounded-lg bg-gray-200 dark:bg-slate-700 text-gray-700 dark:text-slate-300 font-bold text-xs flex items-center justify-center shrink-0" x-text="index + 1"></span>
                                                
                                                <template x-if="item.question_type === 'multiple_choice'">
                                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-100 text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300">
                                                        Pilihan Ganda
                                                    </span>
                                                </template>
                                                <template x-if="item.question_type === 'essay'">
                                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-300">
                                                        Essay / Uraian
                                                    </span>
                                                </template>
                                                <template x-if="item.question_type === 'disc' || item.most_answer || item.least_answer">
                                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-purple-100 text-purple-700 dark:bg-purple-950 dark:text-purple-300">
                                                        Nomor DISC (P & K)
                                                    </span>
                                                </template>

                                                <!-- Topik / Sub-Kategori Soal FAT jika ada -->
                                                <template x-if="getSubCategory(item)">
                                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800" x-text="getSubCategory(item)"></span>
                                                </template>

                                                <template x-if="item.question_type !== 'disc' && !item.most_answer && !item.least_answer">
                                                    <span class="text-xs font-bold text-gray-500 dark:text-slate-400" x-text="'(Bobot Max: ' + (item.points || 1) + ' Poin)'"></span>
                                                </template>
                                            </div>

                                            <!-- Reviewer badge if already reviewed -->
                                            <template x-if="item.single_answer && item.single_answer.reviewer">
                                                <span class="text-[11px] font-semibold text-emerald-600 dark:text-emerald-400 flex items-center gap-1 shrink-0">
                                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                                    </svg>
                                                    Dinilai oleh: <span x-text="item.single_answer.reviewer.name"></span>
                                                </span>
                                            </template>
                                        </div>

                                        <!-- Pertanyaan & Lampiran Kasus -->
                                        <div class="mb-3 space-y-2">
                                            <p class="text-xs font-bold text-gray-900 dark:text-white leading-relaxed whitespace-pre-line" x-text="item.question ? cleanQuestionText(item.question.question) : ('Nomor Soal ' + (index + 1))"></p>

                                            <!-- Gambar Soal (jika ada) -->
                                            <template x-if="item.question && item.question.image_path">
                                                <div class="mt-2 mb-2">
                                                    <img :src="item.question.image_path.startsWith('http') ? item.question.image_path : ('/storage/' + item.question.image_path)" alt="Lampiran Soal" class="max-h-60 rounded-lg border border-gray-200 dark:border-slate-700 shadow-xs object-contain">
                                                </div>
                                            </template>

                                            <!-- Lampiran Tabel Dokumen Kasus FAT (jika ada) -->
                                            <template x-if="getDocument(item)">
                                                <div class="my-2.5 p-3 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs overflow-x-auto shadow-2xs">
                                                    <div class="flex items-center justify-between pb-2 mb-2 border-b border-slate-200 dark:border-slate-700">
                                                        <div>
                                                            <template x-if="getDocument(item).from">
                                                                <p class="text-[10px] text-gray-500 dark:text-slate-400" x-text="getDocument(item).from"></p>
                                                            </template>
                                                            <h5 class="text-xs font-bold text-gray-800 dark:text-slate-200 uppercase tracking-wider" x-text="getDocument(item).title || 'DOKUMEN KASUS / SOAL'"></h5>
                                                        </div>
                                                    </div>
                                                    <table class="w-full text-left border-collapse text-[11px]">
                                                        <template x-if="getDocument(item).cols && getDocument(item).cols.length">
                                                            <thead>
                                                                <tr class="border-b border-slate-200 dark:border-slate-700 bg-gray-50 dark:bg-slate-800 font-semibold text-gray-700 dark:text-slate-300">
                                                                    <template x-for="(col, cIdx) in getDocument(item).cols" :key="cIdx">
                                                                        <th class="p-1.5" :class="getDocument(item).al && getDocument(item).al[cIdx] === 'r' ? 'text-right' : 'text-left'" x-text="col"></th>
                                                                    </template>
                                                                </tr>
                                                            </thead>
                                                        </template>
                                                        <tbody>
                                                            <template x-for="(row, rIdx) in (getDocument(item).rows || [])" :key="rIdx">
                                                                <tr class="border-b border-slate-100 dark:border-slate-800/60 text-gray-800 dark:text-slate-200">
                                                                    <template x-for="(cell, cellIdx) in row" :key="cellIdx">
                                                                        <td class="p-1.5" :class="getDocument(item).al && getDocument(item).al[cellIdx] === 'r' ? 'text-right font-mono' : 'text-left'" x-text="cell"></td>
                                                                    </template>
                                                                </tr>
                                                            </template>
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </template>
                                        </div>

                                        <!-- 1. Tipe Pilihan Ganda Display (Langsung Seluruh Opsi & Pembahasan) -->
                                        <template x-if="item.question_type === 'multiple_choice'">
                                            <div class="space-y-2.5">
                                                <!-- Status & Nilai Ringkas -->
                                                <div class="flex items-center justify-between px-3 py-2 rounded-xl border text-xs"
                                                    :class="getQualityBoxClass(item)">
                                                    <div class="flex items-center gap-2">
                                                        <template x-if="getAnswerQuality(item) === 'best'">
                                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold" :class="getQualityBadgeClass(item)">
                                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                                                </svg>
                                                                <span>Jawaban Terbaik (<span x-text="parseFloat(item.single_answer?.score) || 0"></span> Poin)</span>
                                                            </span>
                                                        </template>
                                                        <template x-if="getAnswerQuality(item) === 'partial'">
                                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold" :class="getQualityBadgeClass(item)">
                                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v4m0 4h.01M10.29 3.86l-8.3 14.39A1 1 0 002.83 20h18.34a1 1 0 00.86-1.75l-8.3-14.39a1 1 0 00-1.72 0z" />
                                                                </svg>
                                                                <span>Cukup Baik (<span x-text="parseFloat(item.single_answer?.score) || 0"></span> Poin)</span>
                                                            </span>
                                                        </template>
                                                        <template x-if="getAnswerQuality(item) === 'wrong' || getAnswerQuality(item) === 'empty'">
                                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold" :class="getQualityBadgeClass(item)">
                                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
                                                                </svg>
                                                                <span x-text="getAnswerQuality(item) === 'wrong' ? 'Kurang Tepat / Salah (0 Poin)' : 'Tidak Dijawab Pelamar'"></span>
                                                            </span>
                                                        </template>
                                                    </div>
                                                    <div class="flex items-center gap-1 font-bold text-xs">
                                                        <span class="text-gray-500 dark:text-slate-400 font-normal">Nilai Otomatis:</span>
                                                        <span class="font-extrabold" :class="getQualityScoreClass(item)" x-text="(item.single_answer ? item.single_answer.score || 0 : 0) + ' Poin'"></span>
                                                    </div>
                                                </div>

                                                <!-- Seluruh Opsi Pilihan (A - D) Langsung Tampil -->
                                                <div class="space-y-1.5">
                                                    <template x-for="(opt, optIdx) in (item.question?.options || [])" :key="opt.id || optIdx">
                                                        <div class="flex items-start justify-between gap-2.5 p-2.5 rounded-xl border text-xs transition"
                                                            :class="opt.is_correct ? 'bg-emerald-50/70 dark:bg-emerald-950/40 border-emerald-400 dark:border-emerald-700 text-emerald-950 dark:text-emerald-100 ring-1 ring-emerald-400/40' : (item.single_answer?.option_id === opt.id ? ((getOptionWeight(item, opt.id) || 0) > 0 ? 'bg-amber-50/70 dark:bg-amber-950/40 border-amber-400 dark:border-amber-700 text-amber-950 dark:text-amber-100 ring-1 ring-amber-400/40' : 'bg-rose-50/70 dark:bg-rose-950/40 border-rose-400 dark:border-rose-700 text-rose-950 dark:text-rose-100 ring-1 ring-rose-400/40') : 'bg-white dark:bg-slate-900 border-gray-200 dark:border-slate-800 text-gray-700 dark:text-slate-300')">
                                                            <div class="flex items-start gap-2.5 min-w-0">
                                                                <span class="w-5 h-5 rounded-md flex items-center justify-center text-[10px] font-bold shrink-0 mt-0.5"
                                                                    :class="opt.is_correct ? 'bg-emerald-600 text-white' : (item.single_answer?.option_id === opt.id ? ((getOptionWeight(item, opt.id) || 0) > 0 ? 'bg-amber-500 text-white' : 'bg-rose-600 text-white') : 'bg-gray-200 dark:bg-slate-800 text-gray-700 dark:text-slate-300')"
                                                                    x-text="['A', 'B', 'C', 'D', 'E'][optIdx] || (optIdx + 1)"></span>
                                                                <span class="text-xs leading-relaxed font-medium" x-text="opt.option_text"></span>
                                                            </div>
                                                            <div class="shrink-0 flex items-center gap-1.5 text-[10px] font-bold">
                                                                <template x-if="opt.is_correct && item.single_answer?.option_id === opt.id">
                                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-emerald-600 text-white shadow-xs">
                                                                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                                                                        Pilihan Pelamar (Terbaik ✓)
                                                                    </span>
                                                                </template>
                                                                <template x-if="opt.is_correct && item.single_answer?.option_id !== opt.id">
                                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-emerald-100 dark:bg-emerald-900/70 text-emerald-800 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-700">
                                                                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                                                                        Kunci Jawaban Benar
                                                                    </span>
                                                                </template>
                                                                <template x-if="!opt.is_correct && item.single_answer?.option_id === opt.id && (getOptionWeight(item, opt.id) || 0) > 0">
                                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-amber-500 text-white shadow-xs">
                                                                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v4m0 4h.01M10.29 3.86l-8.3 14.39A1 1 0 002.83 20h18.34a1 1 0 00.86-1.75l-8.3-14.39a1 1 0 00-1.72 0z" /></svg>
                                                                        Pilihan Pelamar (Cukup Baik)
                                                                    </span>
                                                                </template>
                                                                <template x-if="!opt.is_correct && item.single_answer?.option_id === opt.id && !((getOptionWeight(item, opt.id) || 0) > 0)">
                                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-rose-600 text-white shadow-xs">
                                                                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" /></svg>
                                                                        Pilihan Pelamar (Salah ✕)
                                                                    </span>
                                                                </template>
                                                            </div>
                                                        </div>
                                                    </template>
                                                </div>

                                                <!-- Kotak Penjelasan / Pembahasan Langsung (Selalu Terbuka) -->
                                                <template x-if="getExplanation(item)">
                                                    <div class="p-3.5 rounded-xl bg-indigo-50/70 dark:bg-slate-900/90 border border-indigo-200/90 dark:border-indigo-900/70 text-xs space-y-1.5 shadow-2xs">
                                                        <div class="flex items-center justify-between text-indigo-900 dark:text-indigo-300 font-bold border-b border-indigo-100 dark:border-indigo-950/80 pb-2">
                                                            <span class="flex items-center gap-1.5 text-xs">
                                                                <span class="text-base">💡</span>
                                                                <span>Pembahasan & Penjelasan Soal:</span>
                                                            </span>
                                                            <template x-if="getAnswerQuality(item) === 'best'">
                                                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-md bg-emerald-100 text-emerald-800 dark:bg-emerald-950/70 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                                                                    ✓ Pemahaman Tepat
                                                                </span>
                                                            </template>
                                                            <template x-if="getAnswerQuality(item) === 'partial'">
                                                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-md bg-amber-100 text-amber-800 dark:bg-amber-950/70 dark:text-amber-300 border border-amber-200 dark:border-amber-800">
                                                                    ⚠ Cukup Baik
                                                                </span>
                                                            </template>
                                                            <template x-if="getAnswerQuality(item) === 'wrong' || getAnswerQuality(item) === 'empty'">
                                                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-md bg-rose-100 text-rose-800 dark:bg-rose-950/70 dark:text-rose-300 border border-rose-200 dark:border-rose-800">
                                                                    ✕ Perlu Evaluasi
                                                                </span>
                                                            </template>
                                                        </div>
                                                        <p class="text-gray-800 dark:text-slate-200 whitespace-pre-line leading-relaxed text-[11px] font-medium" x-text="getExplanation(item)"></p>
                                                        <template x-if="getReference(item)">
                                                            <div class="pt-1.5 border-t border-indigo-100 dark:border-indigo-950/80 flex items-center gap-1 text-[10px] text-indigo-700 dark:text-indigo-400 font-semibold">
                                                                <span>📚 Rujukan / Dasar:</span>
                                                                <span class="italic font-normal text-gray-700 dark:text-slate-300" x-text="getReference(item)"></span>
                                                            </div>
                                                        </template>
                                                    </div>
                                                </template>

                                                <!-- Fallback Penjelasan Ringkas jika Soal tidak memiliki metadata.explanation khusus -->
                                                <template x-if="!getExplanation(item)">
                                                    <div class="p-3 rounded-xl border text-[11px] leading-relaxed flex items-start gap-2 shadow-2xs"
                                                        :class="getAnswerQuality(item) === 'best' ? 'bg-emerald-50/40 dark:bg-emerald-950/20 border-emerald-200/60 dark:border-emerald-900/40 text-emerald-800 dark:text-emerald-300' : (getAnswerQuality(item) === 'partial' ? 'bg-amber-50/40 dark:bg-amber-950/20 border-amber-200/60 dark:border-amber-900/40 text-amber-800 dark:text-amber-300' : 'bg-rose-50/40 dark:bg-rose-950/20 border-rose-200/60 dark:border-rose-900/40 text-rose-800 dark:text-rose-300')">
                                                        <span class="text-xs">💡</span>
                                                        <div>
                                                            <template x-if="getAnswerQuality(item) === 'best'">
                                                                <span><strong>Penjelasan:</strong> Jawaban yang dipilih oleh pelamar sudah tepat dan sesuai dengan kunci jawaban sistem.</span>
                                                            </template>
                                                            <template x-if="getAnswerQuality(item) === 'partial'">
                                                                <span><strong>Penjelasan:</strong> Jawaban pelamar cukup baik: arahnya sudah benar, tetapi belum mencapai respons terbaik. Kunci jawaban terbaik adalah <strong x-text="getCorrectOption(item) ? ('\"' + getCorrectOption(item).option_text + '\"') : 'pilihan yang ditetapkan sistem'"></strong>.</span>
                                                            </template>
                                                            <template x-if="getAnswerQuality(item) === 'wrong' || getAnswerQuality(item) === 'empty'">
                                                                <span><strong>Penjelasan:</strong> Jawaban pelamar keliru. Kunci jawaban yang tepat adalah <strong x-text="getCorrectOption(item) ? ('\"' + getCorrectOption(item).option_text + '\"') : 'pilihan yang ditetapkan sistem'"></strong>.</span>
                                                            </template>
                                                        </div>
                                                    </div>
                                                </template>
                                            </div>
                                        </template>

                                        <!-- 2. Tipe DISC (1 Soal = P dan K) -->
                                        <template x-if="item.question_type === 'disc' || item.most_answer || item.least_answer">
                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                                <!-- Paling Sesuai (P) -->
                                                <div class="p-3 rounded-xl bg-white dark:bg-slate-900 border-2 border-emerald-300 dark:border-emerald-700/70 shadow-2xs space-y-1">
                                                    <div class="flex items-center justify-between">
                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-emerald-100 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300 font-extrabold text-[10px]">
                                                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                                            P (Paling Sesuai / Most)
                                                        </span>
                                                        <span class="text-[10px] font-bold text-gray-500 dark:text-slate-400" x-text="item.most_answer?.option?.most_tag || item.most_answer?.option?.attribute_tag ? 'Dimensi: ' + (item.most_answer?.option?.most_tag || item.most_answer?.option?.attribute_tag) : ''"></span>
                                                    </div>
                                                    <p class="font-bold text-gray-800 dark:text-slate-100 text-xs pt-1" x-text="item.most_answer?.option ? item.most_answer.option.option_text : '(Tidak Dipilih)'"></p>
                                                </div>

                                                <!-- Kurang Sesuai (K) -->
                                                <div class="p-3 rounded-xl bg-white dark:bg-slate-900 border-2 border-rose-300 dark:border-rose-700/70 shadow-2xs space-y-1">
                                                    <div class="flex items-center justify-between">
                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-rose-100 dark:bg-rose-950/60 text-rose-800 dark:text-rose-300 font-extrabold text-[10px]">
                                                            <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                                                            K (Kurang Sesuai / Least)
                                                        </span>
                                                        <span class="text-[10px] font-bold text-gray-500 dark:text-slate-400" x-text="item.least_answer?.option?.least_tag || item.least_answer?.option?.attribute_tag ? 'Dimensi: ' + (item.least_answer?.option?.least_tag || item.least_answer?.option?.attribute_tag) : ''"></span>
                                                    </div>
                                                    <p class="font-bold text-gray-800 dark:text-slate-100 text-xs pt-1" x-text="item.least_answer?.option ? item.least_answer.option.option_text : '(Tidak Dipilih)'"></p>
                                                </div>
                                            </div>
                                        </template>

                                        <!-- 3. Tipe Essay Grading Box -->
                                        <template x-if="item.question_type === 'essay' && item.single_answer">
                                            <div class="space-y-3">
                                                <div class="p-3 rounded-lg bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs">
                                                    <span class="block text-[11px] font-semibold text-gray-400 uppercase mb-1">Jawaban Teks Pelamar:</span>
                                                    <p class="font-medium text-gray-800 dark:text-slate-200 whitespace-pre-line" x-text="item.single_answer.essay_answer ? (item.single_answer.essay_answer.replace(/\[Tautan Lampiran\/Video\]:\s*https?:\/\/[^\s]+/gi, '').trim() || (item.single_answer.essay_answer.match(/https?:\/\/[^\s]+/i) ? '(Tautan terlampir di bawah)' : '(Pelamar tidak mengisikan jawaban teks)')) : '(Pelamar tidak mengisikan jawaban teks)'"></p>
                                                </div>

                                                <!-- Tautan Terdeteksi (Google Drive / Video dll) -->
                                                <template x-if="item.single_answer.essay_answer && item.single_answer.essay_answer.match(/https?:\/\/[^\s]+/i)">
                                                    <div class="space-y-2 pt-0.5">
                                                        <template x-for="url in (item.single_answer.essay_answer.match(/https?:\/\/[^\s]+/g) || [])" :key="url">
                                                            <div class="flex items-center justify-between p-3 rounded-xl bg-indigo-50/70 dark:bg-indigo-950/40 border border-indigo-200/80 dark:border-indigo-800/60 shadow-2xs transition">
                                                                <div class="flex items-center gap-3 min-w-0">
                                                                    <div class="w-8 h-8 rounded-lg bg-indigo-100 dark:bg-indigo-900/40 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                                                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" />
                                                                        </svg>
                                                                    </div>
                                                                    <div class="min-w-0 truncate">
                                                                        <div class="flex items-center gap-2">
                                                                            <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full"
                                                                                :class="url.includes('drive.google.com') ? 'bg-amber-100 dark:bg-amber-900/60 text-amber-800 dark:text-amber-300' : (url.includes('youtube.com') || url.includes('youtu.be') ? 'bg-rose-100 dark:bg-rose-900/60 text-rose-800 dark:text-rose-300' : 'bg-indigo-100 dark:bg-indigo-900/60 text-indigo-800 dark:text-indigo-300')"
                                                                                x-text="url.includes('drive.google.com') ? 'Tautan Google Drive' : (url.includes('youtube.com') || url.includes('youtu.be') ? 'Tautan YouTube' : 'Tautan Terdeteksi')"></span>
                                                                        </div>
                                                                        <span class="text-[11px] text-gray-500 dark:text-slate-400 font-mono truncate block mt-0.5" x-text="url"></span>
                                                                    </div>
                                                                </div>
                                                                <a :href="url" target="_blank"
                                                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-500 rounded-lg shadow-sm transition shrink-0 ml-3">
                                                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                                                    </svg>
                                                                    <span>Buka Tautan</span>
                                                                </a>
                                                            </div>
                                                        </template>
                                                    </div>
                                                </template>

                                                <!-- Lampiran File Pelamar (Local Storage) -->
                                                <template x-if="item.single_answer.attachment_url">
                                                    <div class="flex items-center justify-between p-3 rounded-lg bg-indigo-50/70 dark:bg-indigo-950/40 border border-indigo-200 dark:border-indigo-800/60 text-xs">
                                                        <div class="flex items-center gap-2.5 min-w-0">
                                                            <div class="w-8 h-8 rounded-lg bg-indigo-600/10 dark:bg-indigo-500/20 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                                                                </svg>
                                                            </div>
                                                            <div class="truncate">
                                                                <span class="block font-semibold text-indigo-900 dark:text-indigo-200 truncate" x-text="item.single_answer.attachment_name || 'Lampiran File Jawaban'"></span>
                                                                <span class="text-[10px] text-gray-500 dark:text-slate-400" x-text="(item.single_answer.attachment_size ? (item.single_answer.attachment_size >= 1048576 ? (item.single_answer.attachment_size / 1048576).toFixed(2) + ' MB • ' : Math.round(item.single_answer.attachment_size / 1024) + ' KB • ') : '') + 'Lampiran Tersimpan'"></span>
                                                            </div>
                                                        </div>
                                                        <a :href="item.single_answer.attachment_url" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-500 rounded-lg shadow-sm transition shrink-0 ml-2">
                                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                                            </svg>
                                                            <span>Buka / Unduh File</span>
                                                        </a>
                                                    </div>
                                                </template>

                                                <div class="flex items-center justify-between bg-amber-100/50 dark:bg-amber-950/40 p-3 rounded-lg border border-amber-200 dark:border-amber-800/80">
                                                    <label :for="'score_' + item.single_answer.id" class="text-xs font-bold text-amber-900 dark:text-amber-200">
                                                        Beri Nilai Skor (Max: <span x-text="item.points || 1"></span>):
                                                    </label>
                                                    <div class="flex items-center gap-2">
                                                        <input type="number" step="0.5" min="0" :max="item.points || 1" :name="'essay_scores[' + item.single_answer.id + ']'" :id="'score_' + item.single_answer.id" :value="item.single_answer.score !== null ? item.single_answer.score : ''" required placeholder="0" class="w-24 px-3 py-1 text-xs rounded-lg bg-white dark:bg-slate-900 border border-amber-300 dark:border-amber-700 text-gray-900 dark:text-white font-bold text-center focus:ring-2 focus:ring-amber-500 focus:outline-none">
                                                        <span class="text-xs font-semibold text-amber-800 dark:text-amber-300">Poin</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </template>

                                    </div>
                                </template>
                            </div>
                        </template>

                    </div>
                    <!-- End Scrollable Modal Body -->

                    <!-- Sticky Modal Footer (Selalu terlihat, tidak terpotong) -->
                    <div class="shrink-0 flex flex-col sm:flex-row items-stretch sm:items-center justify-end gap-3 px-4 sm:px-6 py-3.5 border-t border-gray-100 dark:border-slate-800 bg-gray-50/95 dark:bg-slate-900/95">
                        <button type="button" @click="showGradingModal = false" class="px-4 py-2.5 text-xs font-semibold text-gray-700 dark:text-slate-200 bg-white hover:bg-gray-100 dark:bg-slate-800 dark:hover:bg-slate-700 border border-gray-200 dark:border-slate-700 rounded-xl transition cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" :disabled="isSubmittingGrading" class="px-5 py-2.5 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-500 rounded-xl shadow-md shadow-indigo-500/20 transition flex items-center justify-center gap-2 disabled:opacity-60 disabled:cursor-not-allowed cursor-pointer">
                            <svg x-show="isSubmittingGrading" class="animate-spin w-3.5 h-3.5 text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span x-text="isSubmittingGrading ? 'Menyimpan...' : ('{{ $isAdmin ? 'Simpan Evaluasi & Perbarui Status' : 'Simpan Nilai Koreksi Esai' }}')"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @include('livewire.admin.partials.extend-test-deadline-modal')
    @include('livewire.admin.partials.reset-test-attempt-modal')

</div>
