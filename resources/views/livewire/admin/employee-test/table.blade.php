<div class="space-y-6" x-data="{ 
    showCreateModal: {{ $errors->any() && !old('is_edit') ? 'true' : 'false' }},
    showEditModal: {{ $errors->any() && old('is_edit') ? 'true' : 'false' }},
    showDeleteModal: false,
    showDetailModal: false,

    isSubmittingCreate: false,
    isSubmittingEdit: false,
    isSubmittingDelete: false,

    createCategoryId: '{{ old('category_id', '') }}',
    createTitle: '{{ old('title', '') }}',
    createIsActive: {{ old('is_active', '1') ? 'true' : 'false' }},
    createEnabledPackages: {{ json_encode(array_map('strval', old('enabled_packages', ['1', '2', '3', '4']))) }},
    createSelectedQuestions: [],
    createTargetScope: '{{ old('target_scope', old('department_ids') ? 'specific' : 'all') }}',
    createSelectedCompany: '',
    createSelectedDepartments: {{ json_encode(array_map('strval', old('department_ids', []))) }},

    editData: {
        id: '{{ old('id', '') }}',
        target_scope: 'all',
        selected_company: '',
        department_ids: [],
        target_employee_type: '{{ old('target_employee_type', 'all') }}',
        category_id: '{{ old('category_id', '') }}',
        title: '{{ old('title', '') }}',
        duration_minutes: '{{ old('duration_minutes', '60') }}',
        passing_score: '{{ old('passing_score', '70') }}',
        total_questions: '{{ old('total_questions', '10') }}',
        is_random: {{ old('is_random') ? 'true' : 'false' }},
        is_active: {{ old('is_active', '1') ? 'true' : 'false' }},
        require_session_token: {{ old('require_session_token') ? 'true' : 'false' }},
        session_token_ttl_minutes: '{{ old('session_token_ttl_minutes', '15') }}',
        enabled_packages: {{ json_encode(array_map('strval', old('enabled_packages', ['1', '2', '3', '4']))) }},
        selected_questions: []
    },

    deleteData: {
        id: '',
        title: '',
        attempts_count: 0
    },
    forceDeleteConfirmed: false,

    detailData: {
        id: '',
        departments: [],
        department_name: '',
        target_employee_type: 'all',
        category_name: '',
        title: '',
        duration_minutes: 0,
        passing_score: 0,
        total_questions: 0,
        is_random: false,
        questions: []
    },

    categoriesMap: {{ json_encode($categories->pluck('name', 'id')) }},
    testsById: {{ json_encode($testsById) }},
    isDiscCategory(catId) {
        let name = this.categoriesMap[catId] || '';
        return name.toLowerCase().includes('disc');
    },
    isFatCategory(catId) {
        let name = this.categoriesMap[catId] || '';
        return name.toLowerCase().includes('fat');
    },
    isFatConfig(catId, title) {
        return this.isFatCategory(catId) || String(title || '').toLowerCase().includes('fat');
    },

    openEditModal(id) {
        let test = this.testsById[id];
        if (!test) return;
        let qIds = [];
        if (test.questions) {
            qIds = test.questions.map(q => q.id.toString());
        }

        let deptIds = [];
        if (test.departments && test.departments.length > 0) {
            deptIds = test.departments.map(d => d.id.toString());
        } else if (test.department_id) {
            deptIds = [test.department_id.toString()];
        }

        let dur = test.duration_minutes ?? 60;
        let pScore = test.passing_score ?? 60;
        let tQuestions = test.total_questions ?? (qIds.length || 10);
        let enabledPkgs = (Array.isArray(test.enabled_packages) && test.enabled_packages.length > 0)
            ? test.enabled_packages.map(String)
            : ['1', '2', '3', '4'];

        this.editData = {
            id: test.id,
            target_scope: deptIds.length > 0 ? 'specific' : 'all',
            selected_company: '',
            department_ids: deptIds,
            target_employee_type: test.target_employee_type || 'all',
            category_id: test.category_id,
            title: test.title,
            duration_minutes: dur,
            passing_score: pScore,
            total_questions: tQuestions,
            is_random: Boolean(test.is_random),
            is_active: test.is_active !== false,
            require_session_token: Boolean(test.require_session_token),
            session_token_ttl_minutes: String(test.session_token_ttl_minutes || 15),
            enabled_packages: enabledPkgs,
            selected_questions: qIds
        };
        this.showEditModal = true;
    },

    openDeleteModal(id) {
        let test = this.testsById[id];
        if (!test) return;
        this.deleteData = {
            id: test.id,
            title: test.title,
            attempts_count: Number(test.attempts_count) || 0
        };
        this.forceDeleteConfirmed = false;
        this.showDeleteModal = true;
    },

    openDetailModal(id) {
        let test = this.testsById[id];
        if (!test) return;
        let depts = test.departments || [];
        if (depts.length === 0 && test.department) {
            depts = [test.department];
        }

        this.detailData = {
            id: test.id,
            departments: depts,
            department_name: depts.length > 0 
                ? depts.map(d => d.name + (d.company ? ' (' + d.company.name + ')' : '')).join(', ')
                : 'Semua Departemen (Umum)',
            target_employee_type: test.target_employee_type || 'all',
            category_name: test.category ? test.category.name : '-',
            title: test.title,
            duration_minutes: test.duration_minutes,
            passing_score: test.passing_score,
            total_questions: test.total_questions,
            is_random: Boolean(test.is_random),
            questions: test.questions || []
        };
        this.showDetailModal = true;
    }
}">

    <!-- Session Notifications -->
    @if (session('create'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)" x-transition class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-3">
                <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span class="text-xs font-semibold">{{ session('create') }}</span>
            </div>
            <button @click="show = false" class="text-emerald-500 hover:text-emerald-700 dark:hover:text-emerald-200">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    @endif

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
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)" x-transition class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-900/30 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-3">
                <svg class="w-5 h-5 text-rose-600 dark:text-rose-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                </svg>
                <span class="text-xs font-semibold">{{ session('delete') }}</span>
            </div>
            <button @click="show = false" class="text-rose-500 hover:text-rose-700 dark:hover:text-rose-200">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    @endif

    @if (session('error'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)" x-transition class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-900/30 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 flex items-center justify-between shadow-sm">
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
        
        <!-- Header & Action Row -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h3 class="text-base sm:text-lg font-bold text-gray-900 dark:text-white">Merakit Paket Asesmen Karyawan</h3>
                <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">Atur durasi, KKM, jumlah soal, opsi acak, dan rakit pertanyaan tes untuk karyawan tetap, kontrak, magang.</p>
            </div>

            <button type="button" @click="showCreateModal = true" wire:click="loadQuestionBank" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white shadow-md shadow-emerald-600/20 dark:bg-[#93F514] dark:hover:bg-[#82dc12] dark:text-black dark:shadow-[#93F514]/20 text-xs font-bold transition active:scale-95 shrink-0 cursor-pointer">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Buat Paket Asesmen</span>
            </button>
        </div>

        <!-- Filter & Search Toolbar Row -->
        <div class="pt-4 border-t border-gray-100 dark:border-slate-800 space-y-3.5">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3">
                <!-- Search Input -->
                <div class="relative lg:col-span-3">
                    <input type="text" 
                           wire:model.live.debounce.300ms="search" 
                           placeholder="Cari judul asesmen..." 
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

                <!-- Filter Departemen (Menyesuaikan dengan perusahaan yang dipilih) -->
                <div class="relative lg:col-span-3">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                        </svg>
                    </div>
                    <select wire:model.live="departmentId" class="w-full pl-9 pr-8 py-2.5 text-xs rounded-xl bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-indigo-500 focus:outline-none transition appearance-none cursor-pointer [color-scheme:light] dark:[color-scheme:dark]">
                        <option value="">{{ $companyId ? 'Semua Departemen di Perusahaan Ini' : 'Semua Departemen' }}</option>
                        <option value="all">Khusus Umum (Semua)</option>
                        @foreach ($filterDepartments as $dept)
                            <option value="{{ $dept->id }}">
                                {{ $dept->name }} @if(!$companyId && $dept->company)({{ $dept->company->name }})@endif
                            </option>
                        @endforeach
                    </select>
                    <div class="absolute inset-y-0 right-0 pr-2.5 flex items-center pointer-events-none text-gray-400">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </div>
                </div>

                <!-- Filter Kategori Soal -->
                <div class="relative lg:col-span-3">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                        </svg>
                    </div>
                    <select wire:model.live="categoryId" class="w-full pl-9 pr-8 py-2.5 text-xs rounded-xl bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-indigo-500 focus:outline-none transition appearance-none cursor-pointer [color-scheme:light] dark:[color-scheme:dark]">
                        <option value="">Semua Kategori</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                    <div class="absolute inset-y-0 right-0 pr-2.5 flex items-center pointer-events-none text-gray-400">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Toolbar Bottom Row: Quick Target Peserta Badges & Reset Button -->
            <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                    <span class="text-[11px] font-bold text-gray-400 uppercase mr-1">Sasaran:</span>
                    <button type="button" wire:click="$set('targetEmployeeType', '')" class="px-2.5 py-1 text-[11px] font-semibold rounded-lg transition cursor-pointer {{ $targetEmployeeType === '' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white dark:bg-slate-900 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-slate-700 hover:bg-gray-100 dark:hover:bg-slate-800' }}">
                        Semua
                    </button>
                    <button type="button" wire:click="$set('targetEmployeeType', 'all')" class="px-2.5 py-1 text-[11px] font-semibold rounded-lg transition cursor-pointer {{ $targetEmployeeType === 'all' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white dark:bg-slate-900 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-slate-700 hover:bg-gray-100 dark:hover:bg-slate-800' }}">
                        Umum (Semua)
                    </button>
                    <button type="button" wire:click="$set('targetEmployeeType', 'internship')" class="px-2.5 py-1 text-[11px] font-semibold rounded-lg transition cursor-pointer {{ $targetEmployeeType === 'internship' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white dark:bg-slate-900 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-slate-700 hover:bg-gray-100 dark:hover:bg-slate-800' }}">
                        Magang
                    </button>
                    <button type="button" wire:click="$set('targetEmployeeType', 'permanent')" class="px-2.5 py-1 text-[11px] font-semibold rounded-lg transition cursor-pointer {{ $targetEmployeeType === 'permanent' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white dark:bg-slate-900 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-slate-700 hover:bg-gray-100 dark:hover:bg-slate-800' }}">
                        Karyawan Tetap
                    </button>
                    <button type="button" wire:click="$set('targetEmployeeType', 'contract')" class="px-2.5 py-1 text-[11px] font-semibold rounded-lg transition cursor-pointer {{ $targetEmployeeType === 'contract' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white dark:bg-slate-900 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-slate-700 hover:bg-gray-100 dark:hover:bg-slate-800' }}">
                        Karyawan Kontrak
                    </button>
                    <button type="button" wire:click="$set('targetEmployeeType', 'probation')" class="px-2.5 py-1 text-[11px] font-semibold rounded-lg transition cursor-pointer {{ $targetEmployeeType === 'probation' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white dark:bg-slate-900 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-slate-700 hover:bg-gray-100 dark:hover:bg-slate-800' }}">
                        Probation
                    </button>

                    <span class="text-gray-300 dark:text-slate-700 mx-1">|</span>
                    <span class="text-[11px] font-bold text-gray-400 uppercase mr-1">Status:</span>
                    <button type="button" wire:click="$set('statusFilter', '')" class="px-2.5 py-1 text-[11px] font-semibold rounded-lg transition cursor-pointer {{ $statusFilter === '' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white dark:bg-slate-900 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-slate-700 hover:bg-gray-100 dark:hover:bg-slate-800' }}">
                        Semua
                    </button>
                    <button type="button" wire:click="$set('statusFilter', 'active')" class="px-2.5 py-1 text-[11px] font-semibold rounded-lg transition cursor-pointer {{ $statusFilter === 'active' ? 'bg-emerald-600 text-white shadow-xs' : 'bg-white dark:bg-slate-900 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800 hover:bg-emerald-50 dark:hover:bg-emerald-950/40' }}">
                        Aktif
                    </button>
                    <button type="button" wire:click="$set('statusFilter', 'inactive')" class="px-2.5 py-1 text-[11px] font-semibold rounded-lg transition cursor-pointer {{ $statusFilter === 'inactive' ? 'bg-rose-600 text-white shadow-xs' : 'bg-white dark:bg-slate-900 text-rose-700 dark:text-rose-400 border border-rose-200 dark:border-rose-800 hover:bg-rose-50 dark:hover:bg-rose-950/40' }}">
                        Nonaktif
                    </button>
                </div>

                @if ($search || $companyId || $departmentId || $categoryId || $targetEmployeeType || $statusFilter !== '')
                    <button type="button" wire:click="resetFilters" class="text-xs font-semibold text-rose-600 dark:text-rose-400 hover:underline inline-flex items-center gap-1 cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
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
        <x-table-loading-overlay target="search, companyId, departmentId, categoryId, targetEmployeeType, statusFilter, perPage, previousPage, nextPage, gotoPage, resetFilters, toggleActive" />

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-gray-200 dark:border-slate-800 bg-gray-50/50 dark:bg-slate-800/50 text-gray-500 dark:text-slate-400 uppercase tracking-wider font-semibold text-[11px]">
                        <th class="px-2.5 py-3 w-10 text-center">No</th>
                        <th class="px-3 py-3">Judul Paket Asesmen</th>
                        <th class="px-3 py-3">Target & Sasaran</th>
                        <th class="px-3 py-3 whitespace-nowrap">Kategori Soal</th>
                        <th class="px-3 py-3 whitespace-nowrap">Durasi & KKM</th>
                        <th class="px-3 py-3 whitespace-nowrap">Soal & Acak</th>
                        <th class="px-3 py-3 text-center whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-800/60 text-gray-700 dark:text-slate-300">
                    @forelse ($tests as $index => $t)
                        <tr wire:key="test-row-{{ $t->id }}" class="hover:bg-gray-50/80 dark:hover:bg-slate-800/40 transition-colors {{ $t->is_active === false ? 'bg-gray-50/40 dark:bg-slate-900/40' : '' }}">
                            <td class="px-2.5 py-3 text-center font-medium text-gray-500 dark:text-slate-400">
                                {{ $tests->firstItem() + $index }}
                            </td>
                            <td class="px-3 py-3 font-bold">
                                <div class="flex items-center gap-2 min-w-0">
                                    <div class="w-8 h-8 rounded-lg flex items-center justify-center font-semibold shrink-0 border {{ $t->is_active === false ? 'bg-gray-100 dark:bg-slate-800 border-gray-200 dark:border-slate-700 text-gray-400 dark:text-slate-500' : 'bg-indigo-50 dark:bg-indigo-950/50 border-indigo-200 dark:border-indigo-800 text-indigo-600 dark:text-indigo-400' }}">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                        </svg>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span class="font-bold leading-snug {{ $t->is_active === false ? 'text-gray-400 dark:text-slate-500' : 'text-gray-900 dark:text-white' }}">{{ $t->title }}</span>
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold whitespace-nowrap {{ $t->is_active !== false ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-gray-200 text-gray-600 dark:bg-slate-800 dark:text-slate-400' }}">
                                                {{ $t->is_active !== false ? 'Aktif' : 'Nonaktif' }}
                                            </span>
                                        </div>
                                        <div class="text-[11px] text-gray-400 font-normal mt-0.5 flex items-center gap-1.5 flex-wrap">
                                            <span>{{ $t->attempts_count }} Percobaan</span>
                                            @if ($t->isFatTest())
                                                @php $pkgIds = $t->enabled_packages ?: [1, 2, 3, 4]; @endphp
                                                &middot; <span class="text-amber-600 dark:text-amber-400 font-semibold">FAT: {{ count($pkgIds) === 4 ? 'Semua Paket' : 'P' . implode(', P', $pkgIds) }}</span>
                                            @endif
                                            @if ($t->require_session_token)
                                                &middot;
                                                @if ($t->hasValidSessionToken())
                                                    <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 font-semibold border border-indigo-200/80 dark:border-indigo-800/80">
                                                        Token: {{ $t->session_token }}
                                                    </span>
                                                @else
                                                    <span class="text-indigo-600 dark:text-indigo-400 font-semibold">Wajib Token</span>
                                                @endif
                                            @endif
                                            @if (($t->blocked_employees_count ?? 0) > 0)
                                                &middot; <span class="text-rose-600 dark:text-rose-400 font-semibold">{{ $t->blocked_employees_count }} Dinonaktifkan</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-3 py-3">
                                <div class="space-y-1.5">
                                    <!-- 1. Departemen -->
                                    <div>
                                        <div class="flex items-center gap-1 text-[10px] font-bold uppercase tracking-wider text-gray-400 dark:text-slate-400 mb-0.5">
                                            <svg class="w-3 h-3 text-indigo-500 dark:text-indigo-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                            </svg>
                                            <span>Departemen</span>
                                        </div>
                                        @php
                                            $deptCount = $t->departments->count();
                                        @endphp
                                        @if ($deptCount > 0)
                                            <div class="flex flex-col gap-1 w-[165px]">
                                                @foreach ($t->departments->take(2) as $d)
                                                    <span class="block w-full truncate px-2 py-0.5 rounded-lg text-[10.5px] font-semibold bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 border border-indigo-200/80 dark:border-indigo-800/80" title="{{ $d->name }} {{ $d->company ? '('.$d->company->name.')' : '' }}">
                                                        {{ $d->name }}
                                                    </span>
                                                @endforeach
                                                @if ($deptCount > 2)
                                                    <span class="inline-flex w-fit items-center px-1.5 py-0.5 rounded-lg text-[10px] font-bold bg-gray-100 dark:bg-slate-800 text-gray-600 dark:text-slate-400 border border-gray-200 dark:border-slate-700 whitespace-nowrap" title="{{ $t->departments->pluck('name')->implode(', ') }}">
                                                        +{{ $deptCount - 2 }} lainnya
                                                    </span>
                                                @endif
                                            </div>
                                        @elseif ($t->department)
                                            <span class="block w-[165px] truncate px-2 py-0.5 rounded-lg text-[10.5px] font-semibold bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 border border-indigo-200/80 dark:border-indigo-800/80" title="{{ $t->department->name }}">
                                                {{ $t->department->name }}
                                            </span>
                                        @else
                                            <span class="block w-[165px] truncate px-2 py-0.5 rounded-lg text-[10.5px] font-semibold bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-[#93F514] border border-emerald-200/80 dark:border-emerald-800/80">
                                                Semua Departemen
                                            </span>
                                        @endif
                                    </div>

                                    <!-- 2. Sasaran Peserta -->
                                    <div class="pt-1 border-t border-gray-100 dark:border-slate-800/80">
                                        <div class="flex items-center gap-1 text-[10px] font-bold uppercase tracking-wider text-gray-400 dark:text-slate-400 mb-0.5">
                                            <svg class="w-3 h-3 text-emerald-500 dark:text-[#93F514] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                            </svg>
                                            <span>Sasaran</span>
                                        </div>
                                        @if ($t->target_employee_type === 'internship')
                                            <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-lg text-[10.5px] font-bold bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-400 border border-amber-200/80 dark:border-amber-800/80 whitespace-nowrap">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                                Magang
                                            </span>
                                        @elseif ($t->target_employee_type === 'permanent')
                                            <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-lg text-[10.5px] font-semibold bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-[#93F514] border border-emerald-200/80 dark:border-emerald-800/80 whitespace-nowrap">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 dark:bg-[#93F514]"></span>
                                                Karyawan Tetap
                                            </span>
                                        @elseif ($t->target_employee_type === 'contract')
                                            <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-lg text-[10.5px] font-semibold bg-blue-50 dark:bg-blue-950/50 text-blue-700 dark:text-blue-300 border border-blue-200/80 dark:border-blue-800/80 whitespace-nowrap">
                                                <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                                                Karyawan Kontrak
                                            </span>
                                        @elseif ($t->target_employee_type === 'probation')
                                            <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-lg text-[10.5px] font-semibold bg-purple-50 dark:bg-purple-950/50 text-purple-700 dark:text-purple-300 border border-purple-200/80 dark:border-purple-800/80 whitespace-nowrap">
                                                <span class="w-1.5 h-1.5 rounded-full bg-purple-500"></span>
                                                Probation
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-lg text-[10.5px] font-medium bg-gray-50 dark:bg-slate-800/80 text-gray-600 dark:text-slate-300 border border-gray-200/80 dark:border-slate-700 whitespace-nowrap">
                                                <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span>
                                                Semua Karyawan
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-3 py-3 whitespace-nowrap">
                                <span class="inline-block max-w-[155px] truncate whitespace-nowrap px-2.5 py-1 rounded-lg text-[11px] font-medium bg-violet-50 dark:bg-violet-950/40 text-violet-700 dark:text-violet-300 border border-violet-200 dark:border-violet-800" title="{{ $t->category->name ?? '-' }}">
                                    {{ $t->category->name ?? '-' }}
                                </span>
                            </td>
                            <td class="px-3 py-3 whitespace-nowrap">
                                <div class="space-y-0.5">
                                    <div class="flex items-center gap-1 text-gray-800 dark:text-slate-200 font-semibold whitespace-nowrap">
                                        <svg class="w-3.5 h-3.5 text-amber-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        <span>{{ $t->duration_minutes }} Menit</span>
                                    </div>
                                    <div class="text-[11px] whitespace-nowrap">
                                        @if (str_contains(strtolower($t->category?->name ?? ''), 'disc'))
                                            <span class="text-purple-600 dark:text-purple-400 font-semibold">Tanpa KKM</span>
                                        @else
                                            <span class="text-emerald-600 dark:text-emerald-400 font-semibold">KKM: {{ number_format($t->passing_score, 0) }}%</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-3 py-3 whitespace-nowrap">
                                <div class="space-y-1">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-lg text-[11px] font-semibold bg-indigo-50 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800 whitespace-nowrap">
                                        {{ $t->questions_count }}/{{ $t->total_questions }} Soal
                                    </span>
                                    <div>
                                        @if ($t->is_random)
                                            <span class="inline-flex items-center gap-1 text-[11px] text-emerald-600 dark:text-emerald-400 font-medium whitespace-nowrap">
                                                <svg class="w-3 h-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                                </svg>
                                                <span>Diacak</span>
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 text-[11px] text-gray-400 font-medium whitespace-nowrap">
                                                Urutan Tetap
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-3 py-3 text-right whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1 flex-nowrap">
                                    <button type="button" wire:click="openAccessModal({{ $t->id }})"
                                        class="inline-flex items-center gap-1 px-2 py-1 rounded-lg text-[11px] font-semibold border border-indigo-200 dark:border-indigo-800/80 bg-indigo-50 dark:bg-indigo-950/40 text-indigo-700 dark:text-indigo-300 hover:bg-indigo-100 dark:hover:bg-indigo-900/50 transition-colors cursor-pointer whitespace-nowrap"
                                        title="Kelola Daftar Hadir & Token Sesi">
                                        Peserta &amp; Token
                                    </button>
                                    <button type="button" wire:click="toggleActive({{ $t->id }})" wire:loading.attr="disabled"
                                        class="inline-flex items-center justify-center w-[78px] py-1 rounded-lg text-[11px] font-semibold border transition-colors cursor-pointer whitespace-nowrap {{ $t->is_active !== false ? 'text-amber-700 bg-amber-50 hover:bg-amber-100 border-amber-200 dark:text-amber-300 dark:bg-amber-950/40 dark:border-amber-800/70' : 'text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border-emerald-200 dark:text-emerald-300 dark:bg-emerald-950/40 dark:border-emerald-800/70' }}"
                                        title="{{ $t->is_active !== false ? 'Nonaktifkan Paket Asesmen' : 'Aktifkan Paket Asesmen' }}">
                                        {{ $t->is_active !== false ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                    <x-admin.action-icon type="view" @click="openDetailModal({{ $t->id }})" title="Detail Ujian" />
                                    <x-admin.action-icon type="edit" @click="openEditModal({{ $t->id }})" wire:click="loadQuestionBank" title="Edit Ujian" />
                                    <x-admin.action-icon type="delete" @click="openDeleteModal({{ $t->id }})" title="Hapus Ujian" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-gray-400 dark:text-slate-500">
                                <div class="flex flex-col items-center justify-center gap-2">
                                    <svg class="w-10 h-10 text-gray-300 dark:text-slate-700" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                    </svg>
                                    <span class="text-sm font-medium">Belum ada paket asesmen karyawan</span>
                                    <span class="text-xs">Klik tombol "Buat Paket Asesmen" untuk merakit asesmen baru.</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($tests->hasPages() || $perPage != 10)
            <div class="px-6 py-4 border-t border-gray-200 dark:border-slate-800 flex flex-col sm:flex-row items-center justify-between gap-3">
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
                    <span class="text-xs text-gray-500 dark:text-slate-400">data per halaman</span>
                </div>
                @if ($tests->hasPages())
                    <div>
                        {{ $tests->links() }}
                    </div>
                @endif
            </div>
        @endif
    </div>

    <!-- Create Test Modal -->
    <div x-show="showCreateModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div x-show="showCreateModal" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" @click="showCreateModal = false" class="fixed inset-0 transition-opacity bg-gray-900/60 dark:bg-black/70 backdrop-blur-sm"></div>

            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

            <div x-show="showCreateModal" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100" x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100" x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" class="inline-block align-bottom bg-white dark:bg-slate-900 rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-3xl w-full border border-gray-200 dark:border-slate-800">
                
                <div class="p-6">
                    <div class="flex items-center justify-between pb-4 border-b border-gray-100 dark:border-slate-800">
                        <h3 class="text-base font-bold text-gray-900 dark:text-white">
                            Rakit Paket Asesmen Karyawan
                        </h3>
                        <button @click="showCreateModal = false" class="text-gray-400 hover:text-gray-500 dark:hover:text-gray-300">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <form action="{{ route('admin.employee_test.store') }}" method="POST" @submit="isSubmittingCreate = true" class="mt-4 space-y-4">
                        @csrf

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <!-- Target Departemen -->
                            <div class="sm:col-span-1">
                                <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1">
                                    Target Departemen
                                </label>
                                
                                <div class="flex items-center gap-3 mb-2">
                                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                        <input type="radio" name="target_scope" value="all" x-model="createTargetScope" @change="createSelectedDepartments = []" class="text-indigo-600 focus:ring-indigo-500">
                                        <span class="text-xs font-medium text-gray-700 dark:text-slate-300">Semua Departemen</span>
                                    </label>
                                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                        <input type="radio" name="target_scope" value="specific" x-model="createTargetScope" class="text-indigo-600 focus:ring-indigo-500">
                                        <span class="text-xs font-medium text-gray-700 dark:text-slate-300">Pilih Spesifik</span>
                                    </label>
                                </div>

                                <div x-show="createTargetScope === 'specific'" x-transition class="border border-gray-200 dark:border-slate-700 rounded-xl p-2.5 bg-gray-50 dark:bg-slate-800/60 space-y-2">
                                    <select x-model="createSelectedCompany" class="w-full px-2.5 py-1.5 text-xs rounded-lg bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                                        <option value="">-- Semua Perusahaan --</option>
                                        @foreach ($companies as $comp)
                                            <option value="{{ $comp->id }}">{{ $comp->name }}</option>
                                        @endforeach
                                    </select>
                                    <div class="flex items-center justify-between pb-1.5 border-b border-gray-200 dark:border-slate-700">
                                        <span class="text-[11px] font-semibold text-gray-600 dark:text-slate-400" x-text="createSelectedDepartments.length + ' dipilih'"></span>
                                        <button type="button" 
                                            @click="
                                                let allDepts = {{ json_encode($departments->map(fn($d) => ['id' => (string)$d->id, 'company_id' => (string)$d->company_id])) }};
                                                let visibleIds = allDepts.filter(d => !createSelectedCompany || d.company_id == createSelectedCompany).map(d => d.id);
                                                let allVisibleSelected = visibleIds.length > 0 && visibleIds.every(id => createSelectedDepartments.includes(id));
                                                if (allVisibleSelected) {
                                                    createSelectedDepartments = createSelectedDepartments.filter(id => !visibleIds.includes(id));
                                                } else {
                                                    createSelectedDepartments = Array.from(new Set([...createSelectedDepartments, ...visibleIds]));
                                                }
                                            " 
                                            class="text-[11px] font-semibold text-indigo-600 dark:text-indigo-400 hover:underline">
                                            <span>Pilih / Hapus Semua</span>
                                        </button>
                                    </div>
                                    <div class="max-h-36 overflow-y-auto space-y-1 pr-1">
                                        @foreach ($departments as $dept)
                                            <label x-show="!createSelectedCompany || createSelectedCompany == '{{ $dept->company_id }}'" class="flex items-center gap-2 p-1.5 rounded-lg hover:bg-white dark:hover:bg-slate-800 cursor-pointer text-xs text-gray-700 dark:text-slate-300 transition">
                                                <input type="checkbox" name="department_ids[]" value="{{ $dept->id }}" x-model="createSelectedDepartments" class="rounded text-indigo-600 focus:ring-indigo-500">
                                                <span class="truncate">{{ $dept->name }} <span class="text-[10px] text-gray-400">{{ $dept->company ? '('.$dept->company->name.')' : '' }}</span></span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>

                                <template x-if="createTargetScope === 'all'">
                                    <span class="text-[10px] text-emerald-600 dark:text-emerald-400 block mt-1 font-medium">
                                        ✓ Tes ini akan tersedia untuk seluruh departemen perusahaan.
                                    </span>
                                </template>
                                @error('department_ids')
                                    <p class="mt-1 text-[11px] text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Sasaran / Target Peserta (Magang / Tetap / Semua) -->
                            <div class="sm:col-span-1">
                                <label for="create_target_employee_type" class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1">
                                    Sasaran / Target Peserta <span class="text-rose-500">*</span>
                                </label>
                                <select name="target_employee_type" id="create_target_employee_type" required class="w-full px-3 py-2 text-xs rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-indigo-500 focus:outline-none transition">
                                    <option value="all" {{ old('target_employee_type') == 'all' ? 'selected' : '' }}>Semua (Karyawan & Magang)</option>
                                    <option value="internship" {{ old('target_employee_type') == 'internship' ? 'selected' : '' }}>Magang (Internship)</option>
                                    <option value="permanent" {{ old('target_employee_type') == 'permanent' ? 'selected' : '' }}>Karyawan Tetap</option>
                                    <option value="contract" {{ old('target_employee_type') == 'contract' ? 'selected' : '' }}>Karyawan Kontrak</option>
                                    <option value="probation" {{ old('target_employee_type') == 'probation' ? 'selected' : '' }}>Masa Percobaan (Probation)</option>
                                </select>
                                <span class="text-[10px] text-gray-400">Tentukan siapa saja yang dapat melihat dan mengerjakan tes ini</span>
                                @error('target_employee_type')
                                    <p class="mt-1 text-[11px] text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <!-- Kategori Soal -->
                            <div class="sm:col-span-2">
                                <label for="create_category_id" class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1">
                                    Kategori Soal <span class="text-rose-500">*</span>
                                </label>
                                <select name="category_id" id="create_category_id" x-model="createCategoryId" 
                                    @change="
                                        if (isDiscCategory(createCategoryId)) {
                                            $nextTick(() => {
                                                let kkmInput = document.getElementById('create_passing_score');
                                                let totalInput = document.getElementById('create_total_questions');
                                                if (kkmInput) kkmInput.value = 0;
                                                if (totalInput) totalInput.value = 24;
                                            });
                                        } else if (isFatCategory(createCategoryId)) {
                                            $nextTick(() => {
                                                let durInput = document.getElementById('create_duration');
                                                let kkmInput = document.getElementById('create_passing_score');
                                                let totalInput = document.getElementById('create_total_questions');
                                                if (durInput) durInput.value = 240;
                                                if (kkmInput) kkmInput.value = 61;
                                                if (totalInput) totalInput.value = 100;
                                            });
                                        }
                                    "
                                    required class="w-full px-3 py-2 text-xs rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-indigo-500 focus:outline-none transition">
                                    <option value="">-- Pilih Kategori Soal --</option>
                                    @foreach ($categories as $cat)
                                        <option value="{{ $cat->id }}">
                                            {{ $cat->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('category_id')
                                    <p class="mt-1 text-[11px] text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <!-- Judul Asesmen -->
                        <div>
                            <label for="create_title" class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1">
                                Judul Paket Asesmen <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" name="title" id="create_title" x-model="createTitle" required placeholder="Contoh: Evaluasi Kepribadian DISC Karyawan 2026" class="w-full px-3 py-2 text-xs rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-indigo-500 focus:outline-none transition">
                            @error('title')
                                <p class="mt-1 text-[11px] text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Parameter Ujian: Durasi, KKM, Total Soal, Acak -->
                        <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                            <div>
                                <label for="create_duration" class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1">
                                    Durasi (Menit) <span class="text-rose-500">*</span>
                                </label>
                                <input type="number" name="duration_minutes" id="create_duration" min="1" 
                                    :value="isFatCategory(createCategoryId) ? 240 : {{ old('duration_minutes', 60) }}" 
                                    required class="w-full px-3 py-2 text-xs rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-indigo-500 focus:outline-none transition">
                                <template x-if="isFatCategory(createCategoryId)">
                                    <p class="mt-1 text-[10px] text-emerald-500 font-semibold">💡 Rekomendasi FAT: 240 Menit (4 Jam)</p>
                                </template>
                                @error('duration_minutes')
                                    <p class="mt-1 text-[11px] text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="create_passing_score" class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1">
                                    Nilai KKM (%) <span class="text-rose-500">*</span>
                                </label>
                                <input type="number" step="0.01" name="passing_score" id="create_passing_score" min="0" max="100" 
                                    :value="isFatCategory(createCategoryId) ? 61 : (isDiscCategory(createCategoryId) ? 0 : {{ old('passing_score', 75) }})" 
                                    :readonly="isDiscCategory(createCategoryId)"
                                    :class="isDiscCategory(createCategoryId) ? 'opacity-60 bg-gray-200 dark:bg-slate-700/60 cursor-not-allowed font-bold' : ''"
                                    required class="w-full px-3 py-2 text-xs rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-indigo-500 focus:outline-none transition">
                                <template x-if="isFatCategory(createCategoryId)">
                                    <p class="mt-1 text-[10px] text-emerald-500 font-semibold">💡 Standar KKM FAT: 61%</p>
                                </template>
                                <template x-if="isDiscCategory(createCategoryId)">
                                    <p class="mt-1 text-[10px] text-purple-500 font-semibold">Tanpa KKM (Tes Profil)</p>
                                </template>
                                @error('passing_score')
                                    <p class="mt-1 text-[11px] text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="create_total_questions" class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1">
                                    Jumlah Soal <span class="text-rose-500">*</span>
                                </label>
                                <input type="number" name="total_questions" id="create_total_questions" min="1" 
                                    :value="isFatCategory(createCategoryId) ? 100 : (isDiscCategory(createCategoryId) ? 24 : {{ old('total_questions', 10) }})" 
                                    :readonly="isDiscCategory(createCategoryId)"
                                    :class="isDiscCategory(createCategoryId) ? 'opacity-60 bg-gray-200 dark:bg-slate-700/60 cursor-not-allowed font-bold' : ''"
                                    required class="w-full px-3 py-2 text-xs rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-indigo-500 focus:outline-none transition">
                                <template x-if="isFatCategory(createCategoryId)">
                                    <p class="mt-1 text-[10px] text-emerald-500 font-semibold">💡 Standar Paket Utama: 100 Soal</p>
                                </template>
                                <template x-if="isDiscCategory(createCategoryId)">
                                    <p class="mt-1 text-[10px] text-purple-500 font-semibold">Standar 24 Soal DISC</p>
                                </template>
                                @error('total_questions')
                                    <p class="mt-1 text-[11px] text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1">
                                    Opsi Acak Soal
                                </label>
                                <label class="flex items-center gap-2 mt-2 cursor-pointer">
                                    <input type="checkbox" name="is_random" value="1" {{ old('is_random') ? 'checked' : '' }} class="rounded text-indigo-600 focus:ring-indigo-500">
                                    <span class="text-xs text-gray-700 dark:text-slate-300 font-medium">Acak Urutan Soal</span>
                                </label>
                            </div>
                        </div>

                        @include('livewire.admin.partials.fat-packages-fields', [
                            'categoryModel' => 'createCategoryId',
                            'titleModel'    => 'createTitle',
                            'activeModel'   => 'createIsActive',
                            'packagesModel' => 'createEnabledPackages',
                        ])

                        <!-- Pengaturan Token Pengawas (Tes di Kantor) -->
                        <div class="p-3.5 rounded-xl bg-indigo-50/70 dark:bg-indigo-950/30 border border-indigo-200/80 dark:border-indigo-800/60 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <label class="flex items-start gap-2.5 cursor-pointer">
                                <input type="checkbox" name="require_session_token" value="1" {{ old('require_session_token') ? 'checked' : '' }} class="mt-0.5 rounded text-indigo-600 focus:ring-indigo-500">
                                <div>
                                    <span class="block text-xs font-bold text-gray-800 dark:text-slate-200">Wajib Token Pengawas (Tes di Kantor)</span>
                                    <span class="block text-[11px] text-gray-500 dark:text-slate-400">Peserta wajib memasukkan token sesi di awal ujian. Token otomatis kadaluarsa dalam 10–15 menit.</span>
                                </div>
                            </label>
                            <div class="shrink-0">
                                <select name="session_token_ttl_minutes" class="px-2.5 py-1.5 text-xs rounded-lg bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-800 dark:text-gray-200">
                                    <option value="10" {{ old('session_token_ttl_minutes', '15') == '10' ? 'selected' : '' }}>10 Menit</option>
                                    <option value="15" {{ old('session_token_ttl_minutes', '15') == '15' ? 'selected' : '' }}>15 Menit</option>
                                </select>
                            </div>
                        </div>

                        <!-- Question Picker Section -->
                        <div class="space-y-3 pt-3 border-t border-gray-100 dark:border-slate-800">
                            <div class="flex items-center justify-between">
                                <div>
                                    <label class="block text-xs font-bold text-gray-800 dark:text-slate-200">
                                        Pilih Pertanyaan dari Bank Soal
                                    </label>
                                    <p class="text-[11px] text-gray-500 dark:text-slate-400">Centang soal-soal yang ingin disertakan ke dalam paket asesmen ini.</p>
                                </div>
                                <div class="flex items-center gap-3">
                                    <button type="button" 
                                        @click="
                                            let availableIds = {{ json_encode($allQuestions->map(fn($q) => ['id' => (string)$q->id, 'category_id' => (string)$q->category_id])) }}.filter(q => !createCategoryId || q.category_id == createCategoryId).map(q => q.id);
                                            let allSelected = availableIds.every(id => createSelectedQuestions.includes(id));
                                            if (allSelected) {
                                                createSelectedQuestions = createSelectedQuestions.filter(id => !availableIds.includes(id));
                                            } else {
                                                createSelectedQuestions = Array.from(new Set([...createSelectedQuestions, ...availableIds]));
                                            }
                                        " 
                                        class="text-xs font-semibold text-indigo-600 dark:text-indigo-400 hover:underline">
                                        Pilih Semua
                                    </button>
                                    <span class="text-xs font-semibold text-indigo-600 dark:text-indigo-400" x-text="createSelectedQuestions.length + ' Soal Dipilih'"></span>
                                </div>
                            </div>

                            <div class="max-h-60 overflow-y-auto border border-gray-200 dark:border-slate-700 rounded-xl divide-y divide-gray-100 dark:divide-slate-800">
                                @forelse ($allQuestions as $q)
                                    <label x-show="!createCategoryId || createCategoryId == '{{ $q->category_id }}'" class="flex items-start gap-3 p-3 hover:bg-gray-50 dark:hover:bg-slate-800/60 cursor-pointer transition">
                                        <input type="checkbox" name="selected_questions[]" value="{{ $q->id }}" x-model="createSelectedQuestions" class="mt-0.5 rounded text-indigo-600 focus:ring-indigo-500">
                                        <div class="flex-1 text-xs">
                                            <div class="flex items-center gap-2 mb-1">
                                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-gray-100 dark:bg-slate-700 text-gray-700 dark:text-slate-300">
                                                    {{ $q->category->name ?? '-' }}
                                                </span>
                                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-indigo-50 dark:bg-indigo-950 text-indigo-700 dark:text-indigo-300">
                                                    {{ $q->question_type === 'multiple_choice' ? 'Pilihan Ganda' : 'Essay' }}
                                                </span>
                                                <span class="text-[10px] font-bold text-emerald-600 dark:text-emerald-400">
                                                    {{ $q->points }} Poin
                                                </span>
                                            </div>
                                            <p class="font-medium text-gray-800 dark:text-slate-200 line-clamp-2">{{ $q->question }}</p>
                                        </div>
                                    </label>
                                @empty
                                    <div class="p-4 text-center text-xs text-gray-400">
                                        Belum ada soal pada Bank Soal. Silakan buat soal terlebih dahulu di menu Bank Soal.
                                    </div>
                                @endforelse
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100 dark:border-slate-800">
                            <button type="button" @click="showCreateModal = false" class="px-4 py-2 text-xs font-semibold text-gray-600 dark:text-slate-400 hover:bg-gray-100 dark:hover:bg-slate-800 rounded-xl transition">
                                Batal
                            </button>
                            <button type="submit" :disabled="isSubmittingCreate" class="px-4 py-2 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-500 shadow-md shadow-emerald-600/20 dark:bg-[#93F514] dark:hover:bg-[#82dc12] dark:text-black dark:shadow-[#93F514]/20 rounded-xl transition flex items-center justify-center gap-2 cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
                                <svg x-show="isSubmittingCreate" class="animate-spin w-3.5 h-3.5 text-white dark:text-black" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <span x-text="isSubmittingCreate ? 'Menyimpan...' : 'Simpan Paket Asesmen'"></span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Test Modal -->
    <div x-show="showEditModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div x-show="showEditModal" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" @click="showEditModal = false" class="fixed inset-0 transition-opacity bg-gray-900/60 dark:bg-black/70 backdrop-blur-sm"></div>

            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

            <div x-show="showEditModal" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100" x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100" x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" class="inline-block align-bottom bg-white dark:bg-slate-900 rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-3xl w-full border border-gray-200 dark:border-slate-800">
                
                <div class="p-6">
                    <div class="flex items-center justify-between pb-4 border-b border-gray-100 dark:border-slate-800">
                        <h3 class="text-base font-bold text-gray-900 dark:text-white">
                            Edit Paket Asesmen Karyawan
                        </h3>
                        <button @click="showEditModal = false" class="text-gray-400 hover:text-gray-500 dark:hover:text-gray-300">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <form :action="'{{ url('admin/employee-tests') }}/' + editData.id" method="POST" @submit="isSubmittingEdit = true" class="mt-4 space-y-4">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="is_edit" value="1">

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <!-- Target Departemen -->
                            <div class="sm:col-span-1">
                                <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1">
                                    Target Departemen
                                </label>
                                
                                <div class="flex items-center gap-3 mb-2">
                                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                        <input type="radio" name="target_scope" value="all" x-model="editData.target_scope" @change="editData.department_ids = []" class="text-indigo-600 focus:ring-indigo-500">
                                        <span class="text-xs font-medium text-gray-700 dark:text-slate-300">Semua Departemen</span>
                                    </label>
                                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                        <input type="radio" name="target_scope" value="specific" x-model="editData.target_scope" class="text-indigo-600 focus:ring-indigo-500">
                                        <span class="text-xs font-medium text-gray-700 dark:text-slate-300">Pilih Spesifik</span>
                                    </label>
                                </div>

                                <div x-show="editData.target_scope === 'specific'" x-transition class="border border-gray-200 dark:border-slate-700 rounded-xl p-2.5 bg-gray-50 dark:bg-slate-800/60 space-y-2">
                                    <select x-model="editData.selected_company" class="w-full px-2.5 py-1.5 text-xs rounded-lg bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                                        <option value="">-- Semua Perusahaan --</option>
                                        @foreach ($companies as $comp)
                                            <option value="{{ $comp->id }}">{{ $comp->name }}</option>
                                        @endforeach
                                    </select>
                                    <div class="flex items-center justify-between pb-1.5 border-b border-gray-200 dark:border-slate-700">
                                        <span class="text-[11px] font-semibold text-gray-600 dark:text-slate-400" x-text="editData.department_ids.length + ' dipilih'"></span>
                                        <button type="button" 
                                            @click="
                                                let allDepts = {{ json_encode($departments->map(fn($d) => ['id' => (string)$d->id, 'company_id' => (string)$d->company_id])) }};
                                                let visibleIds = allDepts.filter(d => !editData.selected_company || d.company_id == editData.selected_company).map(d => d.id);
                                                let allVisibleSelected = visibleIds.length > 0 && visibleIds.every(id => editData.department_ids.includes(id));
                                                if (allVisibleSelected) {
                                                    editData.department_ids = editData.department_ids.filter(id => !visibleIds.includes(id));
                                                } else {
                                                    editData.department_ids = Array.from(new Set([...editData.department_ids, ...visibleIds]));
                                                }
                                            " 
                                            class="text-[11px] font-semibold text-indigo-600 dark:text-indigo-400 hover:underline">
                                            <span>Pilih / Hapus Semua</span>
                                        </button>
                                    </div>
                                    <div class="max-h-36 overflow-y-auto space-y-1 pr-1">
                                        @foreach ($departments as $dept)
                                            <label x-show="!editData.selected_company || editData.selected_company == '{{ $dept->company_id }}'" class="flex items-center gap-2 p-1.5 rounded-lg hover:bg-white dark:hover:bg-slate-800 cursor-pointer text-xs text-gray-700 dark:text-slate-300 transition">
                                                <input type="checkbox" name="department_ids[]" value="{{ $dept->id }}" x-model="editData.department_ids" class="rounded text-indigo-600 focus:ring-indigo-500">
                                                <span class="truncate">{{ $dept->name }} <span class="text-[10px] text-gray-400">{{ $dept->company ? '('.$dept->company->name.')' : '' }}</span></span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>

                                <template x-if="editData.target_scope === 'all'">
                                    <span class="text-[10px] text-emerald-600 dark:text-emerald-400 block mt-1 font-medium">
                                        ✓ Tes ini akan tersedia untuk seluruh departemen perusahaan.
                                    </span>
                                </template>
                                @error('department_ids')
                                    <p class="mt-1 text-[11px] text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Sasaran / Target Peserta -->
                            <div class="sm:col-span-1">
                                <label for="edit_target_employee_type" class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1">
                                    Sasaran / Target Peserta <span class="text-rose-500">*</span>
                                </label>
                                <select name="target_employee_type" id="edit_target_employee_type" x-model="editData.target_employee_type" required class="w-full px-3 py-2 text-xs rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-indigo-500 focus:outline-none transition">
                                    <option value="all">Semua (Karyawan & Magang)</option>
                                    <option value="internship">Magang (Internship)</option>
                                    <option value="permanent">Karyawan Tetap</option>
                                    <option value="contract">Karyawan Kontrak</option>
                                    <option value="probation">Masa Percobaan (Probation)</option>
                                </select>
                                <span class="text-[10px] text-gray-400">Tentukan siapa saja yang dapat melihat dan mengerjakan tes ini</span>
                                @error('target_employee_type')
                                    <p class="mt-1 text-[11px] text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <!-- Kategori Soal -->
                            <div class="sm:col-span-2">
                                <label for="edit_category_id" class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1">
                                    Kategori Soal <span class="text-rose-500">*</span>
                                </label>
                                <select name="category_id" id="edit_category_id" x-model="editData.category_id" 
                                    @change="
                                        if (isDiscCategory(editData.category_id)) {
                                            editData.passing_score = 0;
                                            editData.total_questions = 24;
                                        } else if (isFatCategory(editData.category_id)) {
                                            editData.duration_minutes = 240;
                                            editData.passing_score = 61;
                                            editData.total_questions = 100;
                                        }
                                    "
                                    required class="w-full px-3 py-2 text-xs rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-indigo-500 focus:outline-none transition">
                                    <option value="">-- Pilih Kategori Soal --</option>
                                    @foreach ($categories as $cat)
                                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                                @error('category_id')
                                    <p class="mt-1 text-[11px] text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <!-- Judul Asesmen -->
                        <div>
                            <label for="edit_title" class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1">
                                Judul Paket Asesmen <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" name="title" id="edit_title" x-model="editData.title" required placeholder="Contoh: Evaluasi Kepribadian DISC Karyawan 2026" class="w-full px-3 py-2 text-xs rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-indigo-500 focus:outline-none transition">
                            @error('title')
                                <p class="mt-1 text-[11px] text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Parameter Ujian -->
                        <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                            <div>
                                <label for="edit_duration" class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1">
                                    Durasi (Menit) <span class="text-rose-500">*</span>
                                </label>
                                <input type="number" name="duration_minutes" id="edit_duration" min="1" x-model="editData.duration_minutes" 
                                    required class="w-full px-3 py-2 text-xs rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-indigo-500 focus:outline-none transition">
                                <template x-if="isFatCategory(editData.category_id)">
                                    <p class="mt-1 text-[10px] text-emerald-500 font-semibold">💡 Standar FAT: 240 Menit (4 Jam)</p>
                                </template>
                                @error('duration_minutes')
                                    <p class="mt-1 text-[11px] text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="edit_passing_score" class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1">
                                    Nilai KKM (%) <span class="text-rose-500">*</span>
                                </label>
                                <input type="number" step="0.01" name="passing_score" id="edit_passing_score" min="0" max="100" 
                                    x-model="editData.passing_score" 
                                    :readonly="isDiscCategory(editData.category_id)"
                                    :class="isDiscCategory(editData.category_id) ? 'opacity-60 bg-gray-200 dark:bg-slate-700/60 cursor-not-allowed font-bold' : ''"
                                    required class="w-full px-3 py-2 text-xs rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-indigo-500 focus:outline-none transition">
                                <template x-if="isFatCategory(editData.category_id)">
                                    <p class="mt-1 text-[10px] text-emerald-500 font-semibold">💡 Standar FAT: KKM 61% (Min. 61 Benar)</p>
                                </template>
                                <template x-if="isDiscCategory(editData.category_id)">
                                    <p class="mt-1 text-[10px] text-purple-500 font-semibold">Tanpa KKM (Tes Profil)</p>
                                </template>
                                @error('passing_score')
                                    <p class="mt-1 text-[11px] text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="edit_total_questions" class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1">
                                    Jumlah Soal <span class="text-rose-500">*</span>
                                </label>
                                <input type="number" name="total_questions" id="edit_total_questions" min="1" 
                                    x-model="editData.total_questions" 
                                    :readonly="isDiscCategory(editData.category_id)"
                                    :class="isDiscCategory(editData.category_id) ? 'opacity-60 bg-gray-200 dark:bg-slate-700/60 cursor-not-allowed font-bold' : ''"
                                    required class="w-full px-3 py-2 text-xs rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-indigo-500 focus:outline-none transition">
                                <template x-if="isFatCategory(editData.category_id)">
                                    <p class="mt-1 text-[10px] text-emerald-500 font-semibold">💡 Standar Paket Utama: 100 Soal</p>
                                </template>
                                <template x-if="isDiscCategory(editData.category_id)">
                                    <p class="mt-1 text-[10px] text-purple-500 font-semibold">Standar 24 Soal DISC</p>
                                </template>
                                @error('total_questions')
                                    <p class="mt-1 text-[11px] text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1">
                                    Opsi Acak Soal
                                </label>
                                <label class="flex items-center gap-2 mt-2 cursor-pointer">
                                    <input type="checkbox" name="is_random" value="1" x-model="editData.is_random" class="rounded text-indigo-600 focus:ring-indigo-500">
                                    <span class="text-xs text-gray-700 dark:text-slate-300 font-medium">Acak Urutan Soal</span>
                                </label>
                            </div>
                        </div>

                        @include('livewire.admin.partials.fat-packages-fields', [
                            'categoryModel' => 'editData.category_id',
                            'titleModel'    => 'editData.title',
                            'activeModel'   => 'editData.is_active',
                            'packagesModel' => 'editData.enabled_packages',
                        ])

                        <!-- Pengaturan Token Pengawas (Tes di Kantor) -->
                        <div class="p-3.5 rounded-xl bg-indigo-50/70 dark:bg-indigo-950/30 border border-indigo-200/80 dark:border-indigo-800/60 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <label class="flex items-start gap-2.5 cursor-pointer">
                                <input type="checkbox" name="require_session_token" value="1" x-model="editData.require_session_token" class="mt-0.5 rounded text-indigo-600 focus:ring-indigo-500">
                                <div>
                                    <span class="block text-xs font-bold text-gray-800 dark:text-slate-200">Wajib Token Pengawas (Tes di Kantor)</span>
                                    <span class="block text-[11px] text-gray-500 dark:text-slate-400">Peserta wajib memasukkan token sesi di awal ujian. Token otomatis kadaluarsa dalam 10–15 menit.</span>
                                </div>
                            </label>
                            <div class="shrink-0">
                                <select name="session_token_ttl_minutes" x-model="editData.session_token_ttl_minutes" class="px-2.5 py-1.5 text-xs rounded-lg bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-800 dark:text-gray-200">
                                    <option value="10">10 Menit</option>
                                    <option value="15">15 Menit</option>
                                </select>
                            </div>
                        </div>

                        <!-- Question Picker Section -->
                        <div class="space-y-3 pt-3 border-t border-gray-100 dark:border-slate-800">
                            <div class="flex items-center justify-between">
                                <div>
                                    <label class="block text-xs font-bold text-gray-800 dark:text-slate-200">
                                        Kelola Pertanyaan Terikat
                                    </label>
                                    <p class="text-[11px] text-gray-500 dark:text-slate-400">Centang untuk menambahkan atau melepaskan soal dari paket asesmen ini.</p>
                                </div>
                                <div class="flex items-center gap-3">
                                    <button type="button" 
                                        @click="
                                            let availableIds = {{ json_encode($allQuestions->map(fn($q) => ['id' => (string)$q->id, 'category_id' => (string)$q->category_id])) }}.filter(q => !editData.category_id || q.category_id == editData.category_id).map(q => q.id);
                                            let allSelected = availableIds.every(id => editData.selected_questions.includes(id));
                                            if (allSelected) {
                                                editData.selected_questions = editData.selected_questions.filter(id => !availableIds.includes(id));
                                            } else {
                                                editData.selected_questions = Array.from(new Set([...editData.selected_questions, ...availableIds]));
                                            }
                                        " 
                                        class="text-xs font-semibold text-indigo-600 dark:text-indigo-400 hover:underline">
                                        Pilih Semua
                                    </button>
                                    <span class="text-xs font-semibold text-indigo-600 dark:text-indigo-400" x-text="editData.selected_questions.length + ' Soal Terikat'"></span>
                                </div>
                            </div>

                            <div class="max-h-60 overflow-y-auto border border-gray-200 dark:border-slate-700 rounded-xl divide-y divide-gray-100 dark:divide-slate-800">
                                @forelse ($allQuestions as $q)
                                    <label x-show="!editData.category_id || editData.category_id == '{{ $q->category_id }}'" class="flex items-start gap-3 p-3 hover:bg-gray-50 dark:hover:bg-slate-800/60 cursor-pointer transition">
                                        <input type="checkbox" name="selected_questions[]" value="{{ $q->id }}" x-model="editData.selected_questions" class="mt-0.5 rounded text-indigo-600 focus:ring-indigo-500">
                                        <div class="flex-1 text-xs">
                                            <div class="flex items-center gap-2 mb-1">
                                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-gray-100 dark:bg-slate-700 text-gray-700 dark:text-slate-300">
                                                    {{ $q->category->name ?? '-' }}
                                                </span>
                                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-indigo-50 dark:bg-indigo-950 text-indigo-700 dark:text-indigo-300">
                                                    {{ $q->question_type === 'multiple_choice' ? 'Pilihan Ganda' : 'Essay' }}
                                                </span>
                                                <span class="text-[10px] font-bold text-emerald-600 dark:text-emerald-400">
                                                    {{ $q->points }} Poin
                                                </span>
                                            </div>
                                            <p class="font-medium text-gray-800 dark:text-slate-200 line-clamp-2">{{ $q->question }}</p>
                                        </div>
                                    </label>
                                @empty
                                    <div class="p-4 text-center text-xs text-gray-400">
                                        Belum ada soal pada Bank Soal.
                                    </div>
                                @endforelse
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100 dark:border-slate-800">
                            <button type="button" @click="showEditModal = false" class="px-4 py-2 text-xs font-semibold text-gray-600 dark:text-slate-400 hover:bg-gray-100 dark:hover:bg-slate-800 rounded-xl transition">
                                Batal
                            </button>
                            <button type="submit" :disabled="isSubmittingEdit" class="px-4 py-2 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-500 shadow-md shadow-emerald-600/20 dark:bg-[#93F514] dark:hover:bg-[#82dc12] dark:text-black dark:shadow-[#93F514]/20 rounded-xl transition flex items-center justify-center gap-2 cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
                                <svg x-show="isSubmittingEdit" class="animate-spin w-3.5 h-3.5 text-white dark:text-black" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <span x-text="isSubmittingEdit ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Detail Test Modal -->
    <div x-show="showDetailModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div x-show="showDetailModal" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" @click="showDetailModal = false" class="fixed inset-0 transition-opacity bg-gray-900/60 dark:bg-black/70 backdrop-blur-sm"></div>

            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

            <div x-show="showDetailModal" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100" x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100" x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" class="inline-block align-bottom bg-white dark:bg-slate-900 rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-2xl w-full border border-gray-200 dark:border-slate-800">
                
                <div class="p-6 space-y-4">
                    <div class="flex items-center justify-between pb-4 border-b border-gray-100 dark:border-slate-800">
                        <div>
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-indigo-50 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800" x-text="detailData.category_name"></span>
                            <h3 class="text-base font-bold text-gray-900 dark:text-white mt-1" x-text="detailData.title"></h3>
                        </div>
                        <button @click="showDetailModal = false" class="text-gray-400 hover:text-gray-500 dark:hover:text-gray-300">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <!-- Parameter Badges -->
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div class="col-span-2 sm:col-span-4 p-3 rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700">
                            <span class="block text-[10px] text-gray-400 font-semibold uppercase mb-1">Target Departemen</span>
                            <template x-if="detailData.departments && detailData.departments.length > 0">
                                <div class="flex flex-wrap gap-1.5">
                                    <template x-for="dept in detailData.departments" :key="dept.id">
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800" x-text="dept.name + (dept.company ? ' (' + dept.company.name + ')' : '')"></span>
                                    </template>
                                </div>
                            </template>
                            <template x-if="!detailData.departments || detailData.departments.length === 0">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                                    Semua Departemen (Umum)
                                </span>
                            </template>
                        </div>
                        <div class="p-3 rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700">
                            <span class="block text-[10px] text-gray-400 font-semibold uppercase">Durasi Ujian</span>
                            <span class="text-xs font-bold text-amber-600 dark:text-amber-400" x-text="detailData.duration_minutes + ' Menit'"></span>
                        </div>
                        <div class="p-3 rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700">
                            <span class="block text-[10px] text-gray-400 font-semibold uppercase">Nilai KKM</span>
                            <span class="text-xs font-bold" :class="isDiscCategory(detailData.category_id) ? 'text-purple-600 dark:text-purple-400' : 'text-emerald-600 dark:text-emerald-400'" x-text="isDiscCategory(detailData.category_id) ? 'Tanpa KKM' : detailData.passing_score + '%'"></span>
                        </div>
                        <div class="p-3 rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700">
                            <span class="block text-[10px] text-gray-400 font-semibold uppercase">Opsi Acak</span>
                            <span class="text-xs font-bold" :class="detailData.is_random ? 'text-emerald-600' : 'text-gray-500'" x-text="detailData.is_random ? 'Acak Soal' : 'Urutan Tetap'"></span>
                        </div>
                        <div class="p-3 rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700">
                            <span class="block text-[10px] text-gray-400 font-semibold uppercase">Target Peserta</span>
                            <span class="text-xs font-bold text-gray-800 dark:text-slate-200 capitalize" x-text="({ all: 'Semua Karyawan & Magang', permanent: 'Karyawan Tetap', contract: 'Karyawan Kontrak', internship: 'Magang (Internship)', probation: 'Masa Percobaan (Probation)' })[detailData.target_employee_type] || detailData.target_employee_type"></span>
                        </div>
                    </div>

                    <!-- Soal Terikat List -->
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <h4 class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Daftar Soal Terikat:</h4>
                            <span class="text-xs font-bold text-indigo-600 dark:text-indigo-400" x-text="detailData.questions.length + ' Soal'"></span>
                        </div>

                        <div class="max-h-60 overflow-y-auto space-y-2">
                            <template x-for="(q, idx) in detailData.questions" :key="q.id">
                                <div class="p-3 rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 flex items-start gap-3">
                                    <span class="w-6 h-6 rounded-lg bg-indigo-100 dark:bg-indigo-950 text-indigo-700 dark:text-indigo-300 font-bold text-xs flex items-center justify-center shrink-0" x-text="idx + 1"></span>
                                    <div class="flex-1 text-xs">
                                        <p class="font-semibold text-gray-800 dark:text-slate-200" x-text="q.question"></p>
                                        <div class="flex items-center gap-2 mt-1">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-gray-200 dark:bg-slate-700 text-gray-700 dark:text-slate-300" x-text="q.question_type === 'multiple_choice' ? 'Pilihan Ganda' : 'Essay'"></span>
                                            <span class="text-[10px] font-bold text-emerald-600" x-text="q.points + ' Poin'"></span>
                                        </div>
                                    </div>
                                </div>
                            </template>
                            <template x-if="detailData.questions.length === 0">
                                <div class="p-4 text-center text-xs text-gray-400 border border-dashed border-gray-200 dark:border-slate-800 rounded-xl">
                                    Belum ada soal spesifik yang terikat. Sistem akan mengambil soal secara acak berdasarkan Kategori saat ujian dilaksanakan.
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-gray-100 dark:border-slate-800 flex justify-end">
                        <button type="button" @click="showDetailModal = false" class="px-4 py-2 text-xs font-semibold text-gray-600 dark:text-slate-400 hover:bg-gray-100 dark:hover:bg-slate-800 rounded-xl transition">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Test Modal -->
    <div x-show="showDeleteModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div x-show="showDeleteModal" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" @click="showDeleteModal = false" class="fixed inset-0 transition-opacity bg-gray-900/60 dark:bg-black/70 backdrop-blur-sm"></div>

            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

            <div x-show="showDeleteModal" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100" x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100" x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" class="inline-block align-bottom bg-white dark:bg-slate-900 rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md w-full border border-gray-200 dark:border-slate-800">
                
                <div class="p-6">
                    <div class="flex items-start gap-4">
                        <div class="w-10 h-10 rounded-full bg-rose-100 dark:bg-rose-900/40 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0 mt-0.5">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                        </div>
                        <div class="flex-1">
                            <h3 class="text-base font-bold text-gray-900 dark:text-white">
                                Hapus Paket Asesmen
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-slate-400 mt-1">
                                Apakah Anda yakin ingin menghapus paket asesmen "<span class="font-bold text-gray-800 dark:text-gray-200" x-text="deleteData.title"></span>"? Tindakan ini tidak dapat dibatalkan.
                            </p>

                            <!-- Warning jika ada riwayat pengerjaan karyawan -->
                            <template x-if="deleteData.attempts_count > 0">
                                <div class="mt-4 p-3.5 bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 rounded-xl space-y-3">
                                    <div class="flex items-start gap-2.5">
                                        <svg class="w-5 h-5 text-rose-600 dark:text-rose-400 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                        </svg>
                                        <div class="text-xs text-rose-800 dark:text-rose-300">
                                            <p class="font-bold">Perhatian: Paket Memiliki Riwayat Pengerjaan Karyawan</p>
                                            <p class="mt-1 text-[11px] leading-relaxed text-rose-700 dark:text-rose-400">
                                                Terdapat <span class="font-bold underline" x-text="deleteData.attempts_count"></span> percobaan asesmen pada paket ini. Menghapus paket ini akan <span class="font-bold underline">menghapus permanen seluruh riwayat evaluasi, nilai, dan jawaban karyawan</span> yang bersangkutan.
                                            </p>
                                        </div>
                                    </div>

                                    <label class="flex items-start gap-2.5 p-2 bg-white/60 dark:bg-slate-900/60 border border-rose-200/80 dark:border-rose-800/50 rounded-lg cursor-pointer select-none">
                                        <input type="checkbox" x-model="forceDeleteConfirmed" class="mt-0.5 rounded border-rose-300 text-rose-600 focus:ring-rose-500">
                                        <span class="text-[11px] font-semibold text-rose-900 dark:text-rose-200 leading-tight">
                                            Saya memahami risikonya dan setuju untuk menghapus paksa paket ini beserta seluruh riwayat asesmen karyawan.
                                        </span>
                                    </label>
                                </div>
                            </template>
                        </div>
                    </div>

                    <form :action="'{{ url('admin/employee-tests') }}/' + deleteData.id" method="POST" @submit="isSubmittingDelete = true" class="mt-6 flex items-center justify-end gap-3">
                        @csrf
                        @method('DELETE')

                        <template x-if="deleteData.attempts_count > 0 && forceDeleteConfirmed">
                            <input type="hidden" name="force_delete" value="1">
                        </template>

                        <button type="button" @click="showDeleteModal = false" class="px-4 py-2 text-xs font-semibold text-gray-600 dark:text-slate-400 hover:bg-gray-100 dark:hover:bg-slate-800 rounded-xl transition">
                            Batal
                        </button>
                        <button type="submit" 
                                :disabled="isSubmittingDelete || (deleteData.attempts_count > 0 && !forceDeleteConfirmed)"
                                :class="(deleteData.attempts_count > 0 && !forceDeleteConfirmed) ? 'opacity-50 cursor-not-allowed bg-gray-400 dark:bg-gray-600' : 'bg-rose-600 hover:bg-rose-500 shadow-md shadow-rose-500/20'"
                                class="px-4 py-2 text-xs font-semibold text-white rounded-xl transition flex items-center justify-center gap-2 disabled:opacity-60 disabled:cursor-not-allowed">
                            <svg x-show="isSubmittingDelete" class="animate-spin w-3.5 h-3.5 text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span x-show="!isSubmittingDelete" x-text="deleteData.attempts_count > 0 ? 'Hapus Paksa Paket' : 'Hapus Data'"></span>
                            <span x-show="isSubmittingDelete" x-cloak>Menghapus...</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Peserta & Token Sesi -->
    @if ($showAccessModal && $accessTest)
        <div class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <div wire:click="closeAccessModal" class="fixed inset-0 bg-gray-900/60 dark:bg-black/70 backdrop-blur-sm"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div class="inline-block align-bottom bg-white dark:bg-slate-900 rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-4xl w-full border border-gray-200 dark:border-slate-800">
                    <div class="p-6 space-y-5">
                        <div class="flex items-start justify-between gap-4 pb-4 border-b border-gray-100 dark:border-slate-800">
                            <div>
                                <h3 class="text-base font-bold text-gray-900 dark:text-white">
                                    Daftar Hadir &amp; Token Sesi: {{ $accessTest->title }}
                                </h3>
                                <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">
                                    Nonaktifkan peserta yang tidak hadir agar tidak dapat mengerjakan tes dari luar kantor, atau terbitkan token sesi 10–15 menit untuk pengawas.
                                </p>
                            </div>
                            <button type="button" wire:click="closeAccessModal" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 cursor-pointer">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>

                        @if (session('access_message'))
                            <div class="p-3 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-xs font-semibold text-emerald-700 dark:text-emerald-300">
                                {{ session('access_message') }}
                            </div>
                        @endif

                        <!-- Panel Token Sesi Pengawas -->
                        <div class="p-4 rounded-xl bg-indigo-50/70 dark:bg-indigo-950/30 border border-indigo-200 dark:border-indigo-800/70 flex flex-col md:flex-row md:items-center justify-between gap-4">
                            <div class="space-y-1">
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-bold text-gray-900 dark:text-white">Token Sesi Pengawas</span>
                                    @if ($accessTest->require_session_token)
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-600 text-white">Wajib Token</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-gray-200 dark:bg-slate-700 text-gray-700 dark:text-slate-300">Opsional (Tidak Wajib)</span>
                                    @endif
                                </div>
                                @if ($accessTest->hasValidSessionToken())
                                    <div class="flex items-center gap-3 pt-1">
                                        <span class="px-3 py-1 rounded-lg bg-white dark:bg-slate-900 border border-indigo-300 dark:border-indigo-700 font-mono text-lg font-black tracking-widest text-indigo-700 dark:text-indigo-300">
                                            {{ $accessTest->session_token }}
                                        </span>
                                        <span class="text-xs text-gray-600 dark:text-slate-300">
                                            Berlaku s/d <strong>{{ $accessTest->session_token_expires_at->format('H:i') }}</strong>
                                            ({{ $accessTest->session_token_expires_at->diffForHumans() }})
                                        </span>
                                    </div>
                                @else
                                    <p class="text-xs text-gray-500 dark:text-slate-400">
                                        Belum ada token aktif atau token sudah kadaluarsa.
                                    </p>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <select wire:model="tokenTtlMinutes" class="px-2.5 py-1.5 text-xs rounded-lg bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-800 dark:text-gray-200">
                                    <option value="10">10 Menit</option>
                                    <option value="15">15 Menit</option>
                                </select>
                                <button type="button" wire:click="generateToken" wire:loading.attr="disabled" wire:target="generateToken"
                                    class="min-w-[112px] px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold cursor-pointer transition disabled:opacity-60 disabled:cursor-wait inline-flex items-center justify-center gap-1.5">
                                    <svg wire:loading wire:target="generateToken" class="animate-spin w-3 h-3" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                    </svg>
                                    <span wire:loading.remove wire:target="generateToken">{{ $accessTest->hasValidSessionToken() ? 'Generate Ulang' : 'Generate Token' }}</span>
                                    <span wire:loading wire:target="generateToken">Membuat...</span>
                                </button>
                                @if ($accessTest->hasValidSessionToken())
                                    <button type="button" wire:click="revokeToken" wire:loading.attr="disabled" wire:target="revokeToken"
                                        class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800 text-xs font-semibold cursor-pointer transition disabled:opacity-60 disabled:cursor-wait">
                                        <span wire:loading.remove wire:target="revokeToken">Cabut Token</span>
                                        <span wire:loading wire:target="revokeToken">Mencabut...</span>
                                    </button>
                                @endif
                            </div>
                        </div>

                        <!-- Filter & Alasan Default -->
                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                            <div class="sm:col-span-5">
                                <input type="text" wire:model.live.debounce.300ms="accessSearch" placeholder="Cari nama, NIK, atau email karyawan..."
                                    class="w-full px-3 py-2 text-xs rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                            </div>
                            <div class="sm:col-span-3">
                                <select wire:model.live="accessFilter" class="w-full px-3 py-2 text-xs rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-800 dark:text-gray-200">
                                    <option value="all">Semua Peserta</option>
                                    <option value="present">Hadir (Aktif)</option>
                                    <option value="absent">Tidak Hadir</option>
                                    <option value="blocked">Dinonaktifkan</option>
                                </select>
                            </div>
                            <div class="sm:col-span-4">
                                <input type="text" wire:model.defer="blockReasonInput" placeholder="Alasan jika dinonaktifkan..."
                                    class="w-full px-3 py-2 text-xs rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                            </div>
                        </div>

                        <!-- Tabel Peserta -->
                        <div wire:loading.class="opacity-60" wire:target="setEmployeeAttendance,accessSearch,accessFilter" class="max-h-80 overflow-y-auto border border-gray-200 dark:border-slate-800 rounded-xl transition-opacity">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead class="bg-gray-50 dark:bg-slate-800/70 text-gray-500 dark:text-slate-400 uppercase text-[10px] font-bold sticky top-0">
                                    <tr>
                                        <th class="px-3 py-2.5">Karyawan</th>
                                        <th class="px-3 py-2.5">Status Ujian</th>
                                        <th class="px-3 py-2.5">Kehadiran / Akses</th>
                                        <th class="px-3 py-2.5 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-slate-800">
                                    @forelse ($accessEmployees as $emp)
                                        @php
                                            $rec = $accessRecords->get($emp->id);
                                            $att = $accessAttempts->get($emp->id);
                                            $isBlocked = (bool) ($rec?->is_blocked ?? false);
                                            $attStatus = $rec?->attendance_status ?? 'pending';
                                        @endphp
                                        <tr wire:key="access-emp-{{ $emp->id }}" class="hover:bg-gray-50/70 dark:hover:bg-slate-800/40">
                                            <td class="px-3 py-2.5">
                                                <div class="font-bold text-gray-900 dark:text-white">{{ $emp->emp_full_name ?? $emp->employeeProfile?->full_name ?? $emp->name }}</div>
                                                <div class="text-[11px] text-gray-500 dark:text-slate-400">
                                                    {{ $emp->emp_nik ?? $emp->employeeProfile?->nik ?? '-' }} &middot; {{ $emp->emp_department_name ?? $emp->employeeProfile?->department?->name ?? '-' }}
                                                </div>
                                            </td>
                                            <td class="px-3 py-2.5">
                                                @if ($att && in_array($att->status, ['completed', 'passed', 'failed']))
                                                    <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300 font-semibold">Selesai</span>
                                                @elseif ($att && $att->status === 'in_progress')
                                                    <span class="px-2 py-0.5 rounded bg-amber-50 text-amber-700 dark:bg-amber-950/50 dark:text-amber-300 font-semibold">Sedang Mengerjakan</span>
                                                @else
                                                    <span class="text-gray-400">Belum Mulai</span>
                                                @endif
                                            </td>
                                            <td class="px-3 py-2.5">
                                                @if ($isBlocked)
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded bg-rose-50 text-rose-700 dark:bg-rose-950/50 dark:text-rose-300 font-semibold">
                                                        Dinonaktifkan ({{ $attStatus === 'absent' ? 'Tidak Hadir' : 'Blokir' }})
                                                    </span>
                                                    @if ($rec?->block_reason)
                                                        <div class="text-[10px] text-gray-500 dark:text-slate-400 mt-0.5">{{ $rec->block_reason }}</div>
                                                    @endif
                                                @elseif ($attStatus === 'present')
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300 font-semibold">Hadir (Aktif)</span>
                                                @else
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded bg-gray-100 text-gray-600 dark:bg-slate-800 dark:text-slate-400 font-semibold">Belum Ditandai</span>
                                                @endif
                                            </td>
                                            <td class="px-3 py-2.5 text-right whitespace-nowrap">
                                                <div class="inline-flex items-center gap-1.5">
                                                    <button type="button" wire:click="setEmployeeAttendance({{ $emp->id }}, 'present')"
                                                        wire:loading.attr="disabled" wire:target="setEmployeeAttendance"
                                                        class="px-2 py-1 rounded-lg text-[11px] font-semibold bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800 cursor-pointer disabled:opacity-50 disabled:cursor-wait">
                                                        Hadir
                                                    </button>
                                                    <button type="button" wire:click="setEmployeeAttendance({{ $emp->id }}, 'absent')"
                                                        wire:loading.attr="disabled" wire:target="setEmployeeAttendance"
                                                        class="px-2 py-1 rounded-lg text-[11px] font-semibold bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800 cursor-pointer disabled:opacity-50 disabled:cursor-wait">
                                                        Tidak Hadir
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="px-4 py-8 text-center text-gray-400">
                                                Tidak ada karyawan yang sesuai filter pada sasaran tes ini.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

</div>
