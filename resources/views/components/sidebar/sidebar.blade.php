@if (auth()->check() &&
        (in_array(strtolower(auth()->user()->role?->name ?? ''), ['admin', 'superadmin', 'recruiter']) ||
            in_array(auth()->user()->role_id, [1, 2]) ||
            (bool) auth()->user()->is_recruiter))
    @php
        $isAdmin =
            auth()->user()->role_id == 1 ||
            strtolower(auth()->user()->role?->name ?? '') === 'admin' ||
            strtolower(auth()->user()->role?->name ?? '') === 'superadmin';
        $isEmployeeUser = auth()->user()->role_id == 4 || strtolower(auth()->user()->role?->name ?? '') === 'employee';
    @endphp
    <!-- Off-canvas / Mobile backdrop -->
    <div x-show="sidebarOpen" x-transition:enter="transition-opacity ease-linear duration-300"
        x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-linear duration-300" x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0" @click="sidebarOpen = false"
        class="fixed inset-0 z-40 bg-gray-900/50 dark:bg-gray-950/80 backdrop-blur-sm lg:hidden" x-cloak></div>

    <!-- Main Sidebar Container -->
    <aside x-cloak :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
        class="fixed top-0 left-0 z-50 h-screen w-64 bg-white dark:bg-[#0D1527] border-r border-gray-200 dark:border-[#1D2E54] text-gray-700 dark:text-gray-300 transition-transform duration-300 ease-in-out flex flex-col justify-between shadow-xl">

        <!-- Top Section: Brand Header & Navigation -->
        <div class="flex-1 overflow-y-auto px-4 py-5 custom-scrollbar">

            <!-- Brand Logo Header -->
            <div class="flex items-center justify-between pb-5 mb-3 px-2">
                <a href="{{ $isAdmin ? route('admin.dashboard') : route('recruiter.dashboard') }}"
                    class="flex items-center gap-3 group">
                    <img src="{{ asset('images/mikaaaa.png') }}" alt="Logo MIKA"
                        class="h-8 w-auto object-contain rounded-lg group-hover:scale-105 transition-transform duration-200">
                    <div>
                        <span
                            class="block font-bold text-lg tracking-tight text-gray-900 dark:text-white group-hover:text-emerald-600 dark:group-hover:text-[#93F514] transition-colors">{{ __('E-Recruitment') }}</span>
                        <span
                            class="block text-[10px] font-semibold tracking-widest text-emerald-600 dark:text-[#93F514] uppercase">
                            {{ $isAdmin ? __('Panel Admin') : __('Panel Recruiter') }}
                        </span>
                    </div>
                </a>

                <!-- Mobile Close Button -->
                <button @click="sidebarOpen = false"
                    class="lg:hidden p-1.5 rounded-lg text-gray-400 hover:text-gray-600 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-gray-700">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Navigation Sections -->
            <nav class="space-y-6">

                <!-- Section 1: Dashboard -->
                <div>
                    <div
                        class="px-3 mb-2 text-[11px] font-bold tracking-wider text-gray-400 dark:text-gray-500 uppercase">
                        Menu Utama
                    </div>
                    <div class="space-y-1">
                        <x-sidebar.single-nav-link :href="$isAdmin ? route('admin.dashboard') : route('recruiter.dashboard')" :active="request()->routeIs('admin.dashboard') || request()->routeIs('recruiter.dashboard')" title="Ringkasan statistik & aktivitas">
                            <x-slot:icon>
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                                </svg>
                            </x-slot:icon>
                            Dashboard
                        </x-sidebar.single-nav-link>
                    </div>
                </div>

                @if ($isAdmin)
                    <!-- Section 3: Perusahaan & Divisi (Admin Only) -->
                    <div>
                        <div
                            class="px-3 mb-2 text-[11px] font-bold tracking-wider text-gray-400 dark:text-gray-500 uppercase">
                            Data Master
                        </div>
                        <div class="space-y-1">
                            <x-sidebar.nested-nav-link title="Perusahaan" tooltip="Menu profil perusahaan, departemen & posisi" :active="request()->routeIs('admin.company*') ||
                                request()->routeIs('admin.department*') ||
                                request()->routeIs('admin.position*')">
                                <x-slot:icon>
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                        stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                             d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21M3 3h12m-.75 4.5H21m-3.75 3.75h.008v.008h-.008v-.008Zm0 3h.008v.008h-.008v-.008Zm0 3h.008v.008h-.008v-.008Z" />
                                    </svg>
                                </x-slot:icon>

                                <a href="{{ route('admin.company') }}"
                                    title="Informasi & identitas perusahaan"
                                    class="block px-3 py-2 text-xs font-medium {{ request()->routeIs('admin.company*') ? 'text-emerald-700 dark:text-[#93F514] font-semibold bg-emerald-50 dark:bg-[#93F514]/10' : 'text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-gray-700/60' }} rounded-lg transition-colors">
                                    Profil Perusahaan
                                </a>
                                <a href="{{ route('admin.department') }}"
                                    title="Daftar divisi & departemen"
                                    class="block px-3 py-2 text-xs font-medium {{ request()->routeIs('admin.department*') ? 'text-emerald-700 dark:text-[#93F514] font-semibold bg-emerald-50 dark:bg-[#93F514]/10' : 'text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-gray-700/60' }} rounded-lg transition-colors">
                                    Departemen
                                </a>
                                <a href="{{ route('admin.position') }}"
                                    title="Daftar formasi & jabatan"
                                    class="block px-3 py-2 text-xs font-medium {{ request()->routeIs('admin.position*') ? 'text-emerald-700 dark:text-[#93F514] font-semibold bg-emerald-50 dark:bg-[#93F514]/10' : 'text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-gray-700/60' }} rounded-lg transition-colors">
                                    Posisi
                                </a>
                            </x-sidebar.nested-nav-link>

                            <!-- Konten Beranda: pengaturan tampilan landing page -->
                            <x-sidebar.nested-nav-link title="Konten Beranda" tooltip="Kelola teks, kartu & alur pendaftaran di halaman beranda" :active="request()->routeIs('admin.showcase*') ||
                                request()->routeIs('admin.career-track*') ||
                                request()->routeIs('admin.hero*') ||
                                request()->routeIs('admin.registration-flow*')">
                                <x-slot:icon>
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                        stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M3.75 5.25h16.5A1.5 1.5 0 0121.75 6.75v10.5a1.5 1.5 0 01-1.5 1.5H3.75a1.5 1.5 0 01-1.5-1.5V6.75a1.5 1.5 0 011.5-1.5zM3.75 6.75l8.25 6 8.25-6" />
                                    </svg>
                                </x-slot:icon>
                                <a href="{{ route('admin.showcase') }}"
                                    title="Dokumentasi acara & kegiatan slider beranda"
                                    class="block px-3 py-2 text-xs font-medium {{ request()->routeIs('admin.showcase*') ? 'text-emerald-700 dark:text-[#93F514] font-semibold bg-emerald-50 dark:bg-[#93F514]/10' : 'text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-gray-700/60' }} rounded-lg transition-colors">
                                    Showcase & Acara
                                </a>
                                <a href="{{ route('admin.career-track') }}"
                                    title="Manajemen 4 kartu pilihan jalur karir beranda"
                                    class="block px-3 py-2 text-xs font-medium {{ request()->routeIs('admin.career-track*') ? 'text-emerald-700 dark:text-[#93F514] font-semibold bg-emerald-50 dark:bg-[#93F514]/10' : 'text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-gray-700/60' }} rounded-lg transition-colors">
                                    Pilihan Jalur Karir
                                </a>
                                <a href="{{ route('admin.hero') }}"
                                    title="Pengaturan teks headline, slogan & background hero beranda"
                                    class="block px-3 py-2 text-xs font-medium {{ request()->routeIs('admin.hero*') ? 'text-emerald-700 dark:text-[#93F514] font-semibold bg-emerald-50 dark:bg-[#93F514]/10' : 'text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-gray-700/60' }} rounded-lg transition-colors">
                                    Hero Beranda
                                </a>
                                <a href="{{ route('admin.registration-flow') }}"
                                    title="Kelola tahapan alur pendaftaran & seleksi di beranda"
                                    class="block px-3 py-2 text-xs font-medium {{ request()->routeIs('admin.registration-flow*') ? 'text-emerald-700 dark:text-[#93F514] font-semibold bg-emerald-50 dark:bg-[#93F514]/10' : 'text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-gray-700/60' }} rounded-lg transition-colors">
                                    Alur Pendaftaran
                                </a>
                            </x-sidebar.nested-nav-link>

                            <x-sidebar.nested-nav-link title="Kualifikasi" tooltip="Menu pendidikan & jurusan" :active="request()->routeIs('admin.degree*') || request()->routeIs('admin.major*')">
                                <x-slot:icon>
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                        stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M4.26 10.147a60.438 60.438 0 0 0-.491 6.347A48.62 48.62 0 0 1 12 20.904a48.62 48.62 0 0 1 8.232-4.41 60.46 60.46 0 0 0-.491-6.347m-15.482 0a50.636 50.636 0 0 0-2.658-.813A59.906 59.906 0 0 1 12 3.493a59.903 59.903 0 0 1 10.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.717 50.717 0 0 1 12 13.489a50.702 50.702 0 0 1 7.74-3.342M6.75 15a.75.75 0 1 0 0-1.5.75.75 0 0 0 0 1.5Zm0 0v-3.675A55.378 55.378 0 0 1 12 8.443m-7 4.5v-3.675" />
                                    </svg>
                                </x-slot:icon>
                                <a href="{{ route('admin.degree') }}"
                                    title="Jenjang pendidikan kualifikasi"
                                    class="block px-3 py-2 text-xs font-medium {{ request()->routeIs('admin.degree*') ? 'text-emerald-700 dark:text-[#93F514] font-semibold bg-emerald-50 dark:bg-[#93F514]/10' : 'text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-gray-700/60' }} rounded-lg transition-colors">
                                    Tingkat Pendidikan
                                </a>
                                <a href="{{ route('admin.major') }}"
                                    title="Daftar program studi & jurusan"
                                    class="block px-3 py-2 text-xs font-medium {{ request()->routeIs('admin.major*') ? 'text-emerald-700 dark:text-[#93F514] font-semibold bg-emerald-50 dark:bg-[#93F514]/10' : 'text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-gray-700/60' }} rounded-lg transition-colors">
                                    Jurusan
                                </a>
                            </x-sidebar.nested-nav-link>

                            <x-sidebar.nested-nav-link title="Soal" tooltip="Menu kategori & bank soal" :active="request()->routeIs('admin.test_category*') ||
                                request()->routeIs('admin.question_bank*')">
                                <x-slot:icon>
                                    <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none"
                                        viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25ZM6.75 12h.008v.008H6.75V12Zm0 3h.008v.008H6.75V15Zm0 3h.008v.008H6.75V18Z" />
                                    </svg>
                                </x-slot:icon>
                                <a href="{{ route('admin.test_category') }}"
                                    title="Kategori materi ujian tes"
                                    class="block px-3 py-2 text-xs font-medium {{ request()->routeIs('admin.test_category*') ? 'text-emerald-700 dark:text-[#93F514] font-semibold bg-emerald-50 dark:bg-[#93F514]/10' : 'text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-gray-700/60' }} rounded-lg transition-colors">
                                    Kategori
                                </a>
                                <a href="{{ route('admin.question_bank') }}"
                                    title="Kumpulan soal - soal tes"
                                    class="block px-3 py-2 text-xs font-medium {{ request()->routeIs('admin.question_bank*') ? 'text-emerald-700 dark:text-[#93F514] font-semibold bg-emerald-50 dark:bg-[#93F514]/10' : 'text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-gray-700/60' }} rounded-lg transition-colors">
                                    Bank Soal
                                </a>
                            </x-sidebar.nested-nav-link>

                            <x-sidebar.nested-nav-link title="Hak Akses" tooltip="Menu pengguna & hak akses" :active="request()->routeIs('admin.user*') || request()->routeIs('admin.role*') || request()->routeIs('admin.passkey*')">
                                <x-slot:icon>
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                    </svg>
                                </x-slot:icon>

                                <a href="{{ route('admin.user') }}"
                                    title="Mengatur hak akses pengguna "
                                    class="block px-3 py-2 text-xs font-medium {{ request()->routeIs('admin.user*') ? 'text-emerald-700 dark:text-[#93F514] font-semibold bg-emerald-50 dark:bg-[#93F514]/10' : 'text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-gray-700/60' }} rounded-lg transition-colors">
                                    Kelola Pengguna
                                </a>
                                <a href="{{ route('admin.role') }}"
                                    title="Daftar role tersedia"
                                    class="block px-3 py-2 text-xs font-medium {{ request()->routeIs('admin.role*') ? 'text-emerald-700 dark:text-[#93F514] font-semibold bg-emerald-50 dark:bg-[#93F514]/10' : 'text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-gray-700/60' }} rounded-lg transition-colors">
                                    Kelola Role
                                </a>
                                <a href="{{ route('admin.passkey') }}"
                                    title="Pengaturan passkey pendaftaran karyawan"
                                    class="block px-3 py-2 text-xs font-medium {{ request()->routeIs('admin.passkey*') ? 'text-emerald-700 dark:text-[#93F514] font-semibold bg-emerald-50 dark:bg-[#93F514]/10' : 'text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-gray-700/60' }} rounded-lg transition-colors">
                                    Passkey Karyawan
                                </a>
                            </x-sidebar.nested-nav-link>

                            <x-sidebar.single-nav-link :href="route('admin.message_template')" :active="request()->routeIs('admin.message_template*')" title="Data Master Template Pesan Pelamar">
                                <x-slot:icon>
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
                                    </svg>
                                </x-slot:icon>
                                Template Pesan
                            </x-sidebar.single-nav-link>
                        </div>
                    </div>
                @endif

                <!-- Section 2: Manajemen rekrutmen -->
                <div>
                    <div
                        class="px-3 mb-2 text-[11px] font-bold tracking-wider text-gray-400 dark:text-gray-500 uppercase">
                        Rekrutmen
                    </div>
                    <div class="space-y-1">
                        <x-sidebar.nested-nav-link title="Data Rekrutmen" tooltip="Menu seleksi & pelamar kerja" :active="request()->routeIs('admin.job*') ||
                            request()->routeIs('admin.application*') ||
                            request()->routeIs('recruiter.application*') ||
                            request()->routeIs('admin.candidate*') ||
                            request()->routeIs('recruiter.candidate*') ||
                            request()->routeIs('admin.test*') ||
                            request()->routeIs('admin.test_evaluation*') ||
                            request()->routeIs('recruiter.test_evaluation*') ||
                            request()->routeIs('admin.interview_schedule*') ||
                            request()->routeIs('recruiter.interview_schedule*')">
                            <x-slot:icon>
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                </svg>

                            </x-slot:icon>

                            <a href="{{ $isAdmin ? route('admin.candidate') : route('recruiter.candidate') }}"
                                title="Data yang telah buat akun (kandidat)"
                                class="block px-3 py-2 text-xs font-medium {{ request()->routeIs('admin.candidate') || request()->routeIs('recruiter.candidate') ? 'text-emerald-700 dark:text-[#93F514] font-semibold bg-emerald-50 dark:bg-[#93F514]/10' : 'text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-gray-700/60' }} rounded-lg transition-colors">
                                Kandidat
                            </a>

                            @if ($isAdmin)
                                <a href="{{ route('admin.job') }}"
                                    title="Daftar lowongan pekerjaan"
                                    class="block px-3 py-2 text-xs font-medium {{ request()->routeIs('admin.job') ? 'text-emerald-700 dark:text-[#93F514] font-semibold bg-emerald-50 dark:bg-[#93F514]/10' : 'text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-gray-700/60' }} rounded-lg transition-colors">
                                    Lowongan Kerja
                                </a>
                            @endif

                            <a href="{{ $isAdmin ? route('admin.application') : route('recruiter.application') }}"
                                title="Lamaran masuk & status seleksi"
                                class="block px-3 py-2 text-xs font-medium {{ request()->routeIs('admin.application') || request()->routeIs('recruiter.application') ? 'text-emerald-700 dark:text-[#93F514] font-semibold bg-emerald-50 dark:bg-[#93F514]/10' : 'text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-gray-700/60' }} rounded-lg transition-colors">
                                Pelamar
                            </a>

                            @if ($isAdmin)
                                <a href="{{ route('admin.test') }}"
                                    title="Paket & jadwal tes peserta"
                                    class="block px-3 py-2 text-xs font-medium {{ request()->routeIs('admin.test') ? 'text-emerald-700 dark:text-[#93F514] font-semibold bg-emerald-50 dark:bg-[#93F514]/10' : 'text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-gray-700/60' }} rounded-lg transition-colors">
                                    Paket Ujian Tes
                                </a>
                            @endif

                            <a href="{{ $isAdmin ? route('admin.test_evaluation') : route('recruiter.test_evaluation') }}"
                                title="Hasil nilai & evaluasi tes"
                                class="block px-3 py-2 text-xs font-medium {{ request()->routeIs('admin.test_evaluation*') || request()->routeIs('recruiter.test_evaluation*') ? 'text-emerald-700 dark:text-[#93F514] font-semibold bg-emerald-50 dark:bg-[#93F514]/10' : 'text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-gray-700/60' }} rounded-lg transition-colors">
                                Evaluasi & Nilai Ujian
                            </a>

                            <a href="{{ $isAdmin ? route('admin.interview_schedule') : route('recruiter.interview_schedule') }}"
                                title="Mengatur jadwal interview pelamar"
                                class="block px-3 py-2 text-xs font-medium {{ request()->routeIs('admin.interview_schedule*') || request()->routeIs('recruiter.interview_schedule*') ? 'text-emerald-700 dark:text-[#93F514] font-semibold bg-emerald-50 dark:bg-[#93F514]/10' : 'text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-gray-700/60' }} rounded-lg transition-colors">
                                Jadwal Wawancara
                            </a>
                        </x-sidebar.nested-nav-link>

                        <x-sidebar.nested-nav-link title="Offering Letter" tooltip="Menu offering letter & template dokumen" :active="request()->routeIs('admin.offering_letter*') ||
                            request()->routeIs('recruiter.offering_letter*')">
                            <x-slot:icon>
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                            </x-slot:icon>

                            <a href="{{ $isAdmin ? route('admin.offering_letter') : route('recruiter.offering_letter') }}"
                                title="Mengelola Offering Letter pelamar yang lolos wawancara"
                                class="flex items-center justify-between px-3 py-2 text-xs font-medium {{ request()->routeIs('admin.offering_letter') || request()->routeIs('recruiter.offering_letter') ? 'text-emerald-700 dark:text-[#93F514] font-semibold bg-emerald-50 dark:bg-[#93F514]/10' : 'text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-gray-700/60' }} rounded-lg transition-colors">
                                <span>Daftar Offering Letter</span>
                                @php
                                    $pendingOfferingCount = \App\Models\OfferingLetter::where('status', 'sent')->count();
                                @endphp
                                @if ($pendingOfferingCount > 0)
                                    <span class="ml-2 px-1.5 py-0.5 text-[10px] font-semibold rounded-full bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300">
                                        {{ $pendingOfferingCount }}
                                    </span>
                                @endif
                            </a>

                            <a href="{{ $isAdmin ? route('admin.offering_letter_template') : route('recruiter.offering_letter_template') }}"
                                title="Mengelola template dokumen Offering Letter (DOCX-like)"
                                class="block px-3 py-2 text-xs leading-snug font-medium {{ request()->routeIs('admin.offering_letter_template*') || request()->routeIs('recruiter.offering_letter_template*') ? 'text-emerald-700 dark:text-[#93F514] font-semibold bg-emerald-50 dark:bg-[#93F514]/10' : 'text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-gray-700/60' }} rounded-lg transition-colors">
                                Template Offering Letter
                            </a>
                        </x-sidebar.nested-nav-link>
                    </div>
                </div>

                @if ($isAdmin)
                    <!-- Section 3: Asesmen Karyawan (Internal) -->
                    <div>
                        <div
                            class="px-3 mb-2 text-[11px] font-bold tracking-wider text-gray-400 dark:text-gray-500 uppercase">
                            Asesmen Karyawan
                        </div>
                        <div class="space-y-1">
                            <x-sidebar.nested-nav-link title="Asesmen Internal" tooltip="Menu asesmen & evaluasi karyawan" :active="request()->routeIs('admin.employee_test') ||
                                request()->routeIs('admin.employee_test.*') ||
                                request()->routeIs('admin.employee_test_evaluation*') ||
                                request()->routeIs('admin.employee*')">
                                <x-slot:icon>
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                                    </svg>
                                </x-slot:icon>

                                <a href="{{ route('admin.employee_test') }}"
                                    title="Paket tes asesmen karyawan"
                                    class="block px-3 py-2 text-xs font-medium {{ request()->routeIs('admin.employee_test') || request()->routeIs('admin.employee_test.*') ? 'text-emerald-700 dark:text-[#93F514] font-semibold bg-emerald-50 dark:bg-[#93F514]/10' : 'text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-gray-700/60' }} rounded-lg transition-colors">
                                    Paket Asesmen Karyawan
                                </a>

                                <a href="{{ route('admin.employee_test_evaluation') }}"
                                    title="Nilai asesmen & evaluasi karyawan"
                                    class="block px-3 py-2 text-xs font-medium {{ request()->routeIs('admin.employee_test_evaluation*') ? 'text-emerald-700 dark:text-[#93F514] font-semibold bg-emerald-50 dark:bg-[#93F514]/10' : 'text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-gray-700/60' }} rounded-lg transition-colors">
                                    Hasil & Evaluasi Karyawan
                                </a>

                                <a href="{{ route('admin.employee') }}"
                                    title="Data pegawai & profil karyawan"
                                    class="block px-3 py-2 text-xs font-medium {{ request()->routeIs('admin.employee') ? 'text-emerald-700 dark:text-[#93F514] font-semibold bg-emerald-50 dark:bg-[#93F514]/10' : 'text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-gray-700/60' }} rounded-lg transition-colors">
                                    Data Karyawan
                                </a>
                            </x-sidebar.nested-nav-link>
                        </div>
                    </div>
                @endif

            </nav>
        </div>

        @if ($isEmployeeUser)
            <!-- Back to Employee Portal Button -->
            <div class="p-3 border-t border-gray-200 dark:border-[#1D2E54] bg-emerald-50/40 dark:bg-[#14203A]">
                <a href="{{ route('employee.dashboard') }}"
                   class="flex items-center justify-center gap-2 w-full px-3 py-2 text-xs font-bold text-emerald-700 dark:text-[#93F514] bg-white dark:bg-[#0D1527] hover:bg-emerald-50 dark:hover:bg-[#1A2A4C] rounded-xl transition-all border border-emerald-200 dark:border-[#1D2E54] shadow-xs">
                    <svg class="w-4 h-4 text-emerald-600 dark:text-[#93F514]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    <span>Beralih ke Portal Karyawan</span>
                </a>
            </div>
        @endif

    </aside>
@endif
