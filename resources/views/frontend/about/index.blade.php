@extends('frontend.layouts.app')

@section('title', __('Tentang Kami') . ' - Mika Career')

@section('content')
    <style>
        /* Hero Masked Line Reveal */
        .about-hero-mask {
            display: block;
            overflow: hidden;
        }
        .about-hero-mask-line {
            display: inline-block;
            will-change: transform, opacity;
        }

        /* Apple Scroll Text-Highlight Scrubbing words */
        .about-hw {
            display: inline;
            will-change: opacity;
        }
        .visi-word {
            display: inline-block;
            will-change: transform, opacity;
        }

        /* Visi & Misi Counter-Parallax & Active Focus */
        .about-visi-accent-line {
            transform-origin: top center;
            will-change: transform, opacity;
        }
        .about-visi-icon,
        .about-misi-icon {
            will-change: transform, opacity;
        }
        .about-misi-card {
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }
        @media (min-width: 1024px) {
            .about-misi-card {
                will-change: transform, opacity;
            }
        }
        .about-misi-card.is-misi-active {
            border-color: rgba(107, 189, 8, 0.55) !important;
            box-shadow: 0 12px 30px -10px rgba(0, 0, 0, 0.6), 0 0 0 1px rgba(45, 107, 0, 0.35);
        }
        .about-misi-card.is-misi-active .about-misi-icon {
            background-color: #2D6B00 !important;
            border-color: #3D7A00 !important;
            color: #ffffff !important;
            transform: scale(1.06);
        }
        .about-misi-card.is-misi-active .about-misi-number {
            color: #6bbd08 !important;
        }
        html.light-mode .about-misi-card.is-misi-active {
            border-color: rgba(45, 107, 0, 0.42) !important;
            box-shadow: 0 10px 26px -6px rgba(45, 107, 0, 0.16), 0 2px 6px rgba(45, 107, 0, 0.06) !important;
        }
        html.light-mode .about-misi-card.is-misi-active .about-misi-icon {
            background-color: #2D6B00 !important;
            border-color: #2D6B00 !important;
            color: #ffffff !important;
            transform: scale(1.06);
        }
        html.light-mode .about-misi-card.is-misi-active .about-misi-number {
            color: #1a4d00 !important;
        }

        /* Sticky MIKA Progress Track & Step Indicators — Scoped to /tentang-kami */
        .about-mika-progress-track {
            background-color: rgba(147, 245, 20, 0.16);
        }
        .about-mika-progress-fill {
            background: linear-gradient(180deg, #93F514 0%, #10b981 100%);
            transform-origin: top center;
            will-change: transform;
        }
        html.light-mode .about-mika-progress-track {
            background-color: rgba(26, 77, 0, 0.14);
        }
        html.light-mode .about-mika-progress-fill {
            background: linear-gradient(180deg, #1a4d00 0%, #10b981 100%);
        }

        .about-mika-indicator {
            border: 1px solid rgba(147, 245, 20, 0.28);
            background-color: rgba(6, 21, 6, 0.72);
            color: #9ca3af;
            transition: background-color 0.25s ease, color 0.25s ease, border-color 0.25s ease, transform 0.25s ease;
        }
        .about-mika-indicator:hover {
            border-color: rgba(147, 245, 20, 0.7);
            color: #EEEEEE;
        }
        .about-mika-indicator.is-active {
            background-color: #93F514;
            border-color: #93F514;
            color: #000000;
            transform: scale(1.06);
            box-shadow: 0 6px 18px rgba(147, 245, 20, 0.28);
        }
        html.light-mode .about-mika-indicator {
            border-color: rgba(26, 77, 0, 0.22);
            background-color: #FFFFFF;
            color: #4b5563;
        }
        html.light-mode .about-mika-indicator:hover {
            border-color: #1a4d00;
            color: #111827;
        }
        html.light-mode .about-mika-indicator.is-active {
            background-color: #1a4d00;
            border-color: #1a4d00;
            color: #FFFFFF;
            box-shadow: 0 6px 16px rgba(26, 77, 0, 0.22);
        }

        /* Highlighted Active Card in Sticky Scrollytelling */
        .about-mika-step-card {
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }
        @media (min-width: 1024px) {
            .about-mika-step-card,
            .about-mika-step-card .mika-watermark {
                will-change: transform, opacity;
            }
        }
        .about-mika-step-card.is-step-active {
            border-color: #93F514 !important;
            box-shadow: 0 22px 48px -18px rgba(0, 0, 0, 0.75), 0 0 0 1px rgba(147, 245, 20, 0.28);
        }
        .about-mika-step-card.is-step-active .mika-letter-box {
            background-color: #93F514 !important;
            color: #000000 !important;
        }
        .about-mika-step-card.is-step-active .mika-watermark {
            color: rgba(147, 245, 20, 0.14) !important;
        }
        html.light-mode .about-mika-step-card.is-step-active {
            border-color: #1a4d00 !important;
            box-shadow: 0 20px 44px -18px rgba(26, 77, 0, 0.22), 0 0 0 1px rgba(26, 77, 0, 0.18) !important;
        }
        html.light-mode .about-mika-step-card.is-step-active .mika-letter-box {
            background-color: #1a4d00 !important;
            color: #FFFFFF !important;
        }
        html.light-mode .about-mika-step-card.is-step-active .mika-watermark {
            color: rgba(26, 77, 0, 0.09) !important;
        }
        html.light-mode .about-mika-counter-label {
            color: #1a4d00 !important;
        }
        html.light-mode .about-mika-sticky-desc {
            color: #4b5563 !important;
        }

        /* GPU hint only on Desktop to keep mid-range mobile GPUs light */
        @media (min-width: 1024px) {
            .about-hero-copy,
            .about-hero-collage,
            .about-profile-card,
            .about-visi-scrub,
            .about-unit-card,
            .about-cta-scrub,
            [data-about-parallax-layer],
            [data-about-parallax-img] {
                will-change: transform, opacity;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .about-hero-copy,
            .about-hero-collage,
            .about-profile-card,
            .about-visi-scrub,
            .about-mika-step-card,
            .about-unit-card,
            .about-cta-scrub,
            [data-about-parallax-layer],
            [data-about-parallax-img] {
                will-change: auto !important;
            }
        }
    </style>

    <div id="about-scroll-root" class="relative overflow-x-clip">

        <!-- ==================== HERO SECTION (SPLIT LAYOUT WITH DYNAMIC PHOTO COLLAGE) ==================== -->
        <section id="about-hero-section" class="relative min-h-[70vh] lg:min-h-[82vh] flex items-center pt-16 pb-20 px-4 sm:px-6 lg:px-8 bg-[#040804] overflow-hidden"
            x-data="{
                currentSlide: 0,
                slides: {{ !empty($showcases) && count($showcases) > 0 ? Js::from($showcases) : '[]' }},
                autoplayTimer: null,
                duration: 4500,
                init() {
                    this.startAutoplay();
                },
                startAutoplay() {
                    this.stopAutoplay();
                    this.autoplayTimer = setInterval(() => {
                        this.currentSlide = (this.currentSlide + 1) % this.slides.length;
                    }, this.duration);
                },
                stopAutoplay() {
                    if (this.autoplayTimer) clearInterval(this.autoplayTimer);
                },
                goTo(index) {
                    this.currentSlide = index;
                    this.startAutoplay();
                },
                next() {
                    this.currentSlide = (this.currentSlide + 1) % this.slides.length;
                    this.startAutoplay();
                },
                prev() {
                    this.currentSlide = (this.currentSlide - 1 + this.slides.length) % this.slides.length;
                    this.startAutoplay();
                }
            }"
            @mouseenter="stopAutoplay()"
            @mouseleave="startAutoplay()">

            <div class="relative max-w-7xl mx-auto w-full z-10">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-14 items-center">

                    <!-- Left Column: Staggered Dynamic Photo Collage & Floating Badge -->
                    <div class="about-hero-collage lg:col-span-6 relative flex items-center justify-center lg:justify-start py-4 lg:py-0 order-2 lg:order-1">
                        <div class="relative w-full max-w-[540px] h-[310px] sm:h-[400px]">

                            <template x-for="(slide, index) in slides" :key="index">
                                <div x-show="currentSlide === index"
                                    x-transition:enter="transition ease-out duration-700"
                                    x-transition:enter-start="opacity-0 scale-95 translate-x-4"
                                    x-transition:enter-end="opacity-100 scale-100 translate-x-0"
                                    x-transition:leave="transition ease-in duration-500 absolute inset-0"
                                    x-transition:leave-start="opacity-100 scale-100"
                                    x-transition:leave-end="opacity-0 scale-95 -translate-x-4"
                                    class="w-full h-full relative">

                                    <!-- Main Large Photo (Left Background Layer) -->
                                    <div data-about-parallax-layer="-18" data-about-parallax-wrap class="absolute left-0 top-6 w-[56%] sm:w-[58%] h-[260px] sm:h-[310px] rounded-2xl sm:rounded-3xl overflow-hidden shadow-xl shadow-black/25 dark:shadow-black/60 group">
                                        <div class="w-full h-full transition-transform duration-500 group-hover:scale-105">
                                            <img data-about-parallax-img :src="slide.img1" alt="{{ __('Dokumentasi Perusahaan') }}"
                                                class="w-full h-full object-cover object-center filter brightness-95">
                                        </div>
                                    </div>

                                    <!-- Top-Right Secondary Photo Layer -->
                                    <div data-about-parallax-layer="26" data-about-parallax-wrap class="absolute right-0 top-0 w-[48%] sm:w-[50%] h-[200px] sm:h-[235px] rounded-2xl sm:rounded-3xl overflow-hidden shadow-xl shadow-black/30 dark:shadow-black/70 group z-10">
                                        <div class="w-full h-full transition-transform duration-500 group-hover:scale-105">
                                            <img data-about-parallax-img :src="slide.img2" alt="{{ __('Dokumentasi Aktivitas') }}"
                                                class="w-full h-full object-cover object-center filter brightness-95">
                                        </div>
                                    </div>

                                    <!-- Bottom Center/Right Overlapping Tertiary Photo -->
                                    <div data-about-parallax-layer="-32" data-about-parallax-wrap class="absolute left-[35%] sm:left-[32%] bottom-0 w-[50%] sm:w-[52%] h-[190px] sm:h-[220px] rounded-2xl sm:rounded-3xl overflow-hidden shadow-2xl shadow-black/35 dark:shadow-black/80 group z-20">
                                        <div class="w-full h-full transition-transform duration-500 group-hover:scale-105">
                                            <img data-about-parallax-img :src="slide.img3" alt="{{ __('Dokumentasi Event') }}"
                                                class="w-full h-full object-cover object-center filter brightness-95">
                                        </div>
                                    </div>

                                    <!-- Floating Glass Badge (Bottom Right) -->
                                    <div data-about-parallax-layer="-44" class="absolute right-1 sm:-right-3 bottom-2 z-30 transform hover:scale-105 transition-transform">
                                        <div class="about-hero-badge px-3.5 py-2 sm:px-4 sm:py-2.5 rounded-xl sm:rounded-2xl bg-[#061806]/90 border border-[#93F514]/50 shadow-lg shadow-black/80 backdrop-blur-md flex items-center">
                                            <div>
                                                <div class="about-hero-badge-title text-[11px] sm:text-xs font-bold tracking-wider text-[#93F514] leading-none"
                                                    x-text="slide.badgeTitle"></div>
                                                <div class="about-hero-badge-sub text-[10px] text-gray-300 font-medium mt-0.5 leading-none"
                                                    x-text="slide.badgeSub"></div>
                                            </div>
                                        </div>
                                    </div>

                                </div>
                            </template>

                            <!-- Slide Prev/Next Arrows overlay for easy control -->
                            <div class="absolute -bottom-10 left-0 z-30 flex items-center gap-2">
                                <button @click="prev()" aria-label="{{ __('Previous') }}"
                                    class="w-8 h-8 rounded-lg bg-[#061506] hover:bg-[#93F514] text-gray-300 hover:text-black border border-[#93F514]/40 transition-all flex items-center justify-center cursor-pointer shadow-md">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7" />
                                    </svg>
                                </button>
                                <button @click="next()" aria-label="{{ __('Next') }}"
                                    class="w-8 h-8 rounded-lg bg-[#061506] hover:bg-[#93F514] text-gray-300 hover:text-black border border-[#93F514]/40 transition-all flex items-center justify-center cursor-pointer shadow-md">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7" />
                                    </svg>
                                </button>
                            </div>

                        </div>
                    </div>

                    <!-- Right Column: Typography & Content -->
                    <div class="about-hero-copy lg:col-span-6 space-y-6 text-left order-1 lg:order-2">
                        <!-- Main Heading (Masked Reveal) -->
                        <h1 class="text-[26px] sm:text-4xl lg:text-5xl xl:text-6xl font-extrabold tracking-tight text-[#EEEEEE] leading-[1.15]">
                            <span class="about-hero-mask">
                                <span class="about-hero-mask-line">{{ __('Mengenal Lebih Dekat') }}</span>
                            </span>
                            <span class="about-hero-mask mt-0.5">
                                <span class="about-hero-mask-line text-[#93F514]">
                                    {{ $company->name ?? 'PT Mitra Karya Analitika' }}
                                </span>
                            </span>
                        </h1>

                        <!-- Tagline Quote -->
                        <p class="about-hero-intro text-base sm:text-lg lg:text-xl text-gray-200 font-medium italic leading-relaxed">
                            &ldquo;{{ $company->tagline ? __($company->tagline) : 'The Best Choice for Your Business Partner' }}&rdquo;
                        </p>

                        <!-- Subtitle -->
                        <p class="about-hero-intro text-xs sm:text-sm md:text-base text-gray-300 leading-relaxed max-w-xl">
                            {{ __('Mitra terpercaya di Indonesia dalam penyediaan instrumen laboratorium modern, keselamatan kerja (HSE), dan teknologi pemantauan lingkungan sejak 2014.') }}
                        </p>

                        <!-- Action Buttons & Quick Nav -->
                        <div class="about-hero-intro pt-2 flex flex-wrap items-center gap-3.5">
                            <a href="{{ route('jobs.index') }}" class="about-hero-btn-primary inline-flex items-center gap-2 px-6 py-3 rounded-2xl bg-black dark:bg-[#93F514] text-white dark:text-black hover:bg-zinc-800 dark:hover:bg-[#a6ff2e] font-extrabold text-xs sm:text-sm tracking-wide shadow-md shadow-black/25 hover:scale-[1.02] transition-all duration-200">
                                <span>{{ __('Lihat Lowongan Karir') }}</span>
                                <svg class="w-4 h-4 text-white dark:text-black" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                </svg>
                            </a>
                            <a href="#meet-the-group" class="inline-flex items-center gap-2 px-5 py-3 rounded-2xl bg-[#061506] hover:bg-[#092209] text-[#EEEEEE] hover:text-[#93F514] border border-[#93F514]/40 font-bold text-xs sm:text-sm transition-all duration-200 shadow-sm">
                                <span>{{ __('Ekosistem Grup') }}</span>
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                                </svg>
                            </a>
                        </div>

                        <!-- Slide Navigation Dots (Controls) -->
                        <div class="about-hero-intro pt-4 flex items-center gap-2.5">
                            <span class="text-xs text-gray-400 font-semibold mr-1 about-doc-label">{{ __('Dokumentasi:') }}</span>
                            <template x-for="(slide, index) in slides" :key="index">
                                <button @click="goTo(index)"
                                    :class="currentSlide === index ? 'w-8 bg-[#1a4d00] dark:bg-[#93F514] shadow-sm about-dot-active' : 'w-2.5 bg-white/25 hover:bg-white/45 border border-white/10 about-dot-inactive'"
                                    class="h-2 rounded-full transition-all duration-300 cursor-pointer"
                                    :aria-label="'Slide ' + (index + 1)">
                                </button>
                            </template>
                        </div>
                    </div>

                </div>
            </div>
        </section>


        <!-- ==================== PROFIL SINGKAT & CERITA PERJALANAN ==================== -->
        <section id="about-profile-section" class="relative py-20 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
                <!-- Left Narrative Column (7 cols) -->
                <div class="lg:col-span-7 space-y-6">
                    <div class="about-profile-reveal inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-[#93F514]/15 border border-[#93F514]/40 text-[#93F514] text-xs font-bold uppercase tracking-wider">
                        {{ __('Profil & Eksistensi Perusahaan') }}
                    </div>

                    <h2 class="about-profile-reveal text-2xl sm:text-4xl font-extrabold text-[#EEEEEE] leading-tight">
                        {{ __('Solusi Presisi untuk') }} <span class="text-[#93F514]">{{ __('Laboratorium, HSE, & Lingkungan') }}</span>
                    </h2>

                    <div class="about-highlight-text text-sm sm:text-base text-gray-300 leading-relaxed space-y-4">
                        @if($company->about)
                            <p class="text-justify">
                                {{ $company->localized_about ?? __(trim($company->about)) }}
                            </p>
                        @else
                            <p class="text-justify">
                                <strong>{{ $company->name ?? 'PT Mitra Karya Analitika' }} (MIKA)</strong> {{ __('didirikan sejak tahun 2014 di Kota Semarang, Jawa Tengah. Berawal dari komitmen tinggi untuk mendukung kemajuan riset, industri, dan keberlanjutan lingkungan hidup di Indonesia, kami bertumbuh menjadi penyedia solusi instrumen analitika dan keselamatan terpercaya.') }}
                            </p>
                            <p class="text-justify">
                                {{ __('Selama lebih dari 10 tahun perjalanan, kami secara konsisten menyuplai instrumen laboratorium mutakhir, alat pelindung diri (HSE), hingga peralatan pemantauan kualitas lingkungan hidup kepada ratusan mitra bisnis di seluruh nusantara.') }}
                            </p>
                        @endif
                    </div>

                    <!-- Bullet Highlights -->
                    <div class="about-profile-reveal grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                        <div class="flex items-start gap-3 p-3.5 rounded-2xl bg-[#061506] border border-[#93F514]/25">
                            <div class="w-8 h-8 rounded-xl bg-[#93F514]/15 text-[#93F514] flex items-center justify-center shrink-0 mt-0.5">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                </svg>
                            </div>
                            <div>
                                <h4 class="text-sm font-bold text-[#EEEEEE]">{{ __('Kualitas Internasional') }}</h4>
                                <p class="text-xs text-gray-400 mt-0.5">{{ __('Produk berstandar mutu tinggi dari manufaktur teruji.') }}</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-3 p-3.5 rounded-2xl bg-[#061506] border border-[#93F514]/25">
                            <div class="w-8 h-8 rounded-xl bg-[#93F514]/15 text-[#93F514] flex items-center justify-center shrink-0 mt-0.5">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                </svg>
                            </div>
                            <div>
                                <h4 class="text-sm font-bold text-[#EEEEEE]">{{ __('Dukungan Purna Jual') }}</h4>
                                <p class="text-xs text-gray-400 mt-0.5">{{ __('Layanan teknis, garansi resmi, dan pendampingan ahli.') }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Visual Column (5 cols) -->
                <div class="lg:col-span-5 about-profile-card">
                    <div class="relative rounded-3xl bg-gradient-to-b from-[#071a07] via-[#051105] to-[#040804] border border-[#93F514]/40 p-8 shadow-2xl shadow-black/60 overflow-hidden">

                        <!-- Brand Logo Presentation -->
                        <div class="flex items-center gap-4 pb-6 border-b border-[#93F514]/20">
                            @if($company->logo_url)
                                <div class="w-16 h-16 rounded-2xl bg-white p-2.5 flex items-center justify-center border border-[#93F514]/30 shadow-md shrink-0">
                                    <img src="{{ $company->logo_url }}" alt="{{ $company->name }}" class="w-full h-full object-contain">
                                </div>
                            @else
                                <div class="w-16 h-16 rounded-2xl bg-[#93F514]/20 border border-[#93F514]/40 flex items-center justify-center text-[#93F514] font-black text-2xl shrink-0">
                                    M
                                </div>
                            @endif
                            <div>
                                <h3 class="text-lg font-bold text-[#EEEEEE]">{{ $company->name ?? 'PT Mitra Karya Analitika' }}</h3>
                                <p class="text-xs text-[#93F514] font-semibold tracking-wide">Business Partner of Excellence</p>
                            </div>
                        </div>

                        <!-- Highlights List (Precision Count-Up KPIs) -->
                        <div class="py-6 space-y-4 text-xs text-gray-300">
                            <div class="about-stat-item flex items-center justify-between py-2 border-b border-white/5">
                                <span class="text-gray-400">{{ __('Tahun Pendirian:') }}</span>
                                <span class="font-bold text-[#EEEEEE] tabular-nums" data-about-count="2014" data-about-start="1995" data-about-suffix="">2014</span>
                            </div>
                            <div class="about-stat-item flex items-center justify-between py-2 border-b border-white/5">
                                <span class="text-gray-400">{{ __('Pengalaman:') }}</span>
                                <span class="font-bold text-[#93F514] tabular-nums"><span data-about-count="10" data-about-start="0" data-about-suffix="+">10+</span> {{ __('Tahun Berkelanjutan') }}</span>
                            </div>
                            <div class="about-stat-item flex items-center justify-between py-2 border-b border-white/5">
                                <span class="text-gray-400">{{ __('Fokus Utama:') }}</span>
                                <span class="font-bold text-[#EEEEEE]">Lab, HSE & Environmental</span>
                            </div>
                            {{-- <div class="flex items-center justify-between py-2 border-b border-white/5">
                                <span class="text-gray-400">Status Operasional:</span>
                                <span class="inline-flex items-center gap-1.5 font-bold text-emerald-400">
                                    <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                                    Aktif & Berkembang
                                </span>
                            </div> --}}
                            @if(isset($totalJobsCount) && $totalJobsCount > 0)
                                <div class="about-stat-item flex items-center justify-between pt-2">
                                    <span class="text-gray-400">{{ __('Peluang Karir:') }}</span>
                                    <a href="{{ route('jobs.index') }}" class="font-bold text-[#93F514] hover:underline inline-flex items-center gap-1 group">
                                        <span class="tabular-nums"><span data-about-count="{{ $totalJobsCount }}" data-about-start="0" data-about-suffix="">{{ $totalJobsCount }}</span> {{ __('Lowongan Terbuka') }}</span>
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-3.5 h-3.5 shrink-0 transition-transform group-hover:translate-x-0.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                                        </svg>
                                    </a>
                                </div>
                            @endif
                        </div>

                        <!-- Action Button inside Card -->
                        <div class="pt-4 border-t border-[#93F514]/20">
                            <a href="{{ route('jobs.index') }}" class="about-card-btn-primary w-full inline-flex items-center justify-center gap-2 px-5 py-3 rounded-2xl bg-black dark:bg-[#93F514] text-white dark:text-black hover:bg-zinc-800 dark:hover:bg-[#a6ff2e] font-extrabold text-xs sm:text-sm tracking-wide shadow-md shadow-black/25 hover:scale-[1.02] transition-all duration-200">
                                <span>{{ __('Bergabung Bersama Kami') }}</span>
                                <svg class="w-4 h-4 text-white dark:text-black" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                </svg>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </section>


        <!-- ==================== VISI & MISI (STICKY VISI + SCROLL-SCRUBBED MISI) ==================== -->
        <section id="about-visi-misi-section" class="relative py-20 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto border-t border-[#2D6B00]/20 dark:border-[#2D6B00]/40">
            <div class="text-center max-w-3xl mx-auto mb-16 about-scrub-heading">
                <h2 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-[#EEEEEE]">
                    {{ __('Visi &') }} <span class="text-[#2D6B00] dark:text-[#6bbd08]">{{ __('Misi Kami') }}</span>
                </h2>
                <p class="mt-3 text-sm sm:text-base text-gray-300">
                    {{ __('Arah tujuan jangka panjang dan komitmen berkesinambungan yang memandu setiap langkah operasional kami.') }}
                </p>
            </div>

            @php
                $missionsList = $company->missions;
                if (empty($missionsList) || !is_array($missionsList)) {
                    $missionsList = [
                        __('Menyediakan instrumen laboratorium, alat pelindung keselamatan kerja (HSE), dan sistem monitoring lingkungan berkualitas tinggi berstandar internasional.'),
                        __('Memberikan layanan purna jual, kalibrasi, konsultasi teknis terpadu, dan dukungan profesional yang responsif demi kepuasan mitra bisnis.'),
                        __('Membangun ekosistem kemitraan strategis yang berkelanjutan bersama industri manufaktur, institusi riset, akademisi, dan instansi pemerintah di seluruh Indonesia.'),
                    ];
                }
            @endphp

            <div class="about-vm-split grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-start">
                <!-- Left Column: Visi Card (Sticky on Desktop) -->
                <div class="lg:col-span-6 about-visi-col lg:sticky lg:top-28 lg:self-start flex">
                    <div class="about-visi-scrub relative w-full rounded-3xl bg-gradient-to-br from-[#061806] via-[#041004] to-[#020702] border border-[#2D6B00]/45 hover:border-[#3D7A00] p-6 sm:p-10 shadow-2xl shadow-black/60 overflow-hidden transition-colors duration-300 visi-card flex flex-col justify-between">
                        <span class="about-visi-watermark absolute -right-4 -bottom-10 text-[160px] font-serif font-black text-[#2D6B00]/15 pointer-events-none select-none leading-none">&ldquo;</span>

                        <div class="relative z-10">
                            <!-- Top Badge & Context -->
                            <div class="flex items-center justify-between gap-4 mb-6">
                                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-[#EAF8DA] border border-[#2D6B00]/30 text-[#2D6B00] dark:bg-[#122607] dark:border-[#3D7A00]/70 dark:text-[#6bbd08] text-xs font-bold uppercase tracking-wider shadow-sm visi-badge">
                                    <span>{{ __('Visi Perusahaan') }}</span>
                                </div>
                                <span class="text-xs text-gray-400 font-semibold tracking-wide hidden sm:inline-block">{{ __('Arah Strategis') }}</span>
                            </div>

                            <!-- Vision Quote Statement with animated accent line -->
                            <blockquote class="relative pl-6 sm:pl-7 my-4">
                                <span class="about-visi-accent-line absolute left-0 top-0 bottom-0 w-1 rounded-full bg-[#2D6B00] dark:bg-[#6bbd08]" aria-hidden="true"></span>
                                <p class="about-visi-quote-text text-xl sm:text-2xl lg:text-[26px] font-extrabold text-[#EEEEEE] leading-snug sm:leading-relaxed tracking-tight">
                                    &ldquo;{{ $company->vision ? __(trim($company->vision)) : __('Menjadi mitra bisnis terdepan, terpercaya, dan menjadi pilihan utama di Indonesia dalam penyediaan solusi komprehensif peralatan laboratorium, perlindungan keselamatan kerja, dan teknologi pemantauan lingkungan.') }}&rdquo;
                                </p>
                            </blockquote>
                        </div>

                        <!-- 3 Strategic Focus Pillars Beneath Vision -->
                        <div class="relative z-10 mt-8 pt-6 border-t border-[#2D6B00]/20 dark:border-[#2D6B00]/40 grid grid-cols-1 gap-3">
                            <!-- Pillar 1: Laboratory -->
                            <div class="flex items-center gap-3.5 p-3.5 rounded-2xl bg-[#030d03]/80 border border-[#2D6B00]/35 hover:border-[#3D7A00]/70 transition visi-pillar-card">
                                <div class="about-visi-icon w-9 h-9 rounded-xl bg-[#EAF8DA] border border-[#2D6B00]/30 text-[#2D6B00] dark:bg-[#122607] dark:border-[#3D7A00]/70 dark:text-[#6bbd08] flex items-center justify-center shrink-0 shadow-sm">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" />
                                    </svg>
                                </div>
                                <div>
                                    <h5 class="text-xs sm:text-sm font-bold text-[#EEEEEE]">{{ __('Solusi Laboratorium') }}</h5>
                                    <p class="text-[11px] text-gray-400">{{ __('Presisi & Teruji Mutu') }}</p>
                                </div>
                            </div>

                            <!-- Pillar 2: HSE -->
                            <div class="flex items-center gap-3.5 p-3.5 rounded-2xl bg-[#030d03]/80 border border-[#2D6B00]/35 hover:border-[#3D7A00]/70 transition visi-pillar-card">
                                <div class="about-visi-icon w-9 h-9 rounded-xl bg-[#EAF8DA] border border-[#2D6B00]/30 text-[#2D6B00] dark:bg-[#122607] dark:border-[#3D7A00]/70 dark:text-[#6bbd08] flex items-center justify-center shrink-0 shadow-sm">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                    </svg>
                                </div>
                                <div>
                                    <h5 class="text-xs sm:text-sm font-bold text-[#EEEEEE]">{{ __('Keselamatan Kerja (HSE)') }}</h5>
                                    <p class="text-[11px] text-gray-400">{{ __('Proteksi Standar Internasional') }}</p>
                                </div>
                            </div>

                            <!-- Pillar 3: Environmental -->
                            <div class="flex items-center gap-3.5 p-3.5 rounded-2xl bg-[#030d03]/80 border border-[#2D6B00]/35 hover:border-[#3D7A00]/70 transition visi-pillar-card">
                                <div class="about-visi-icon w-9 h-9 rounded-xl bg-[#EAF8DA] border border-[#2D6B00]/30 text-[#2D6B00] dark:bg-[#122607] dark:border-[#3D7A00]/70 dark:text-[#6bbd08] flex items-center justify-center shrink-0 shadow-sm">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </div>
                                <div>
                                    <h5 class="text-xs sm:text-sm font-bold text-[#EEEEEE]">{{ __('Monitoring Lingkungan') }}</h5>
                                    <p class="text-[11px] text-gray-400">{{ __('Solusi Berkelanjutan') }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Misi Stacked Cards (Scroll-Scrubbed & Active Focus) -->
                <div class="lg:col-span-6 about-misi-col flex flex-col gap-5 justify-between">
                    <h3 class="text-base font-bold text-slate-800 dark:text-gray-300 flex items-center gap-2 lg:mb-0 -mb-1">
                        {{ __('Poin Misi Berkelanjutan') }}
                    </h3>

                    <div class="about-misi-grid flex flex-col gap-6 lg:gap-7 flex-1 justify-between">
                        @foreach($missionsList as $index => $mission)
                            <div class="about-misi-card relative rounded-3xl bg-gradient-to-b from-[#061506] to-[#030803] border border-[#2D6B00]/45 hover:border-[#3D7A00] p-6 sm:p-7 flex flex-col justify-between misi-card">
                                <div>
                                    <div class="flex items-center justify-between mb-4">
                                        <span class="about-misi-number text-2xl sm:text-3xl font-black text-[#2D6B00] dark:text-[#6bbd08] tracking-tight transition-colors duration-300">0{{ $index + 1 }}</span>
                                        <div class="about-misi-icon w-10 h-10 rounded-xl bg-[#EAF8DA] border border-[#2D6B00]/30 text-[#2D6B00] dark:bg-[#122607] dark:border-[#3D7A00]/70 dark:text-[#6bbd08] flex items-center justify-center transition-all duration-300">
                                            @if($index === 0)
                                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" />
                                                </svg>
                                            @elseif($index === 1)
                                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                                </svg>
                                            @else
                                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                                                </svg>
                                            @endif
                                        </div>
                                    </div>
                                    <p class="text-sm text-gray-200 leading-relaxed">
                                        {{ __(trim($mission)) }}
                                    </p>
                                </div>
                                <div class="mt-5 pt-3 border-t border-[#2D6B00]/15 dark:border-[#2D6B00]/35 flex items-center gap-2 text-xs text-[#2D6B00] dark:text-[#6bbd08] font-semibold">
                                    <span>{{ __('Misi Berkelanjutan') }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>


        <!-- ==================== CORE VALUES (MIKA) — STICKY SCROLLYTELLING ==================== -->
        <section id="about-mika-section" class="relative py-20 lg:py-28 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto border-t border-[#93F514]/20">
            @php
                $coreValuesList = $company->core_values;
                if (empty($coreValuesList) || !is_array($coreValuesList)) {
                    $coreValuesList = [
                        [
                            'code' => 'M',
                            'title' => 'Menghargai',
                            'subtitle' => 'Respect',
                            'description' => 'Menjunjung tinggi rasa hormat, menghargai keberagaman pandangan, serta membina komunikasi kerja yang inklusif dan harmonis bagi seluruh insan perusahaan dan mitra.',
                        ],
                        [
                            'code' => 'I',
                            'title' => 'Integritas',
                            'subtitle' => 'Integrity',
                            'description' => 'Berpikir, berkata, dan bertindak secara jujur, adil, transparan, serta berpegang teguh pada prinsip moral dan kode etik bisnis profesional tanpa kompromi.',
                        ],
                        [
                            'code' => 'K',
                            'title' => 'Komitmen',
                            'subtitle' => 'Commitment',
                            'description' => 'Berdedikasi tinggi untuk memberikan pelayanan berkualitas terbaik, menepati janji kesepakatan, dan terus berinovasi menjawab kebutuhan industri secara berkesinambungan.',
                        ],
                        [
                            'code' => 'A',
                            'title' => 'Akuntabel',
                            'subtitle' => 'Accountable',
                            'description' => 'Bertanggung jawab penuh atas setiap keputusan, tindakan, dan hasil kerja demi menjaga kepercayaan mitra serta pemangku kepentingan secara transparan.',
                        ],
                    ];
                }
            @endphp

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-14 items-start">
                <!-- Left Sticky Column (5 cols on Desktop) -->
                <div class="lg:col-span-5 lg:sticky lg:top-28 lg:self-start space-y-6">
                    <div class="about-scrub-heading space-y-4">
                        <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-[#93F514]/15 border border-[#93F514]/40 text-[#93F514] text-xs font-bold uppercase tracking-wider">
                            {{ __('Budaya Perusahaan') }}
                        </div>

                        <h2 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-[#EEEEEE] leading-tight">
                            {{ __('Nilai Perusahaan') }} <span class="text-[#93F514]">(MIKA)</span>
                        </h2>

                        <p class="about-mika-sticky-desc text-sm sm:text-base text-gray-300 leading-relaxed max-w-md">
                            {{ __('Empat pilar integritas yang menjadi kompas perilaku, etika bisnis, dan budaya kerja seluruh insan PT Mitra Karya Analitika.') }}
                        </p>
                    </div>

                    <!-- Interactive M-I-K-A Step Indicator & Counter -->
                    <div class="hidden lg:block pt-2 space-y-4">
                        <div class="flex items-center justify-between max-w-xs">
                            <div class="flex items-center gap-2">
                                @foreach($coreValuesList as $i => $val)
                                    @php
                                        $indLetter = $val['code'] ?? substr($val['title'] ?? 'M', 0, 1);
                                    @endphp
                                    <button type="button"
                                        class="about-mika-indicator w-10 h-10 rounded-xl font-black text-base flex items-center justify-center cursor-pointer {{ $i === 0 ? 'is-active' : '' }}"
                                        aria-label="{{ __('Lihat nilai') }} {{ $val['title'] ?? $indLetter }}">
                                        {{ $indLetter }}
                                    </button>
                                @endforeach
                            </div>
                            <span id="about-mika-counter" class="about-mika-counter-label text-xs font-mono font-bold text-[#93F514] tracking-wider">
                                01 / 0{{ count($coreValuesList) }}
                            </span>
                        </div>

                        <!-- Vertical Scroll-Scrubbed Progress Line -->
                        <div class="flex items-center gap-3">
                            <div class="about-mika-progress-track relative w-1 h-28 rounded-full overflow-hidden">
                                <div class="about-mika-progress-fill w-full h-full rounded-full"></div>
                            </div>
                            <p class="text-[11px] font-semibold uppercase tracking-widest text-gray-400 leading-relaxed">
                                {{ __('Gulir untuk menjelajahi keempat pilar') }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Right Scrollytelling Cards Column (7 cols on Desktop) -->
                <div id="about-mika-steps" class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-1 gap-6 lg:gap-10">
                    @foreach($coreValuesList as $i => $val)
                        @php
                            $codeLetter = $val['code'] ?? substr($val['title'] ?? 'M', 0, 1);
                            $isLetterI = ($codeLetter === 'I');

                            $isEn = app()->getLocale() === 'en';
                            $rawTitle = trim($val['title'] ?? '');
                            $rawSub = trim($val['subtitle'] ?? '');

                            if ($isEn) {
                                $cardTitle = !empty($rawSub) ? __($rawSub) : __($rawTitle);
                                $cardSubtitle = $rawTitle;
                            } else {
                                $cardTitle = $rawTitle;
                                $cardSubtitle = $rawSub;
                            }
                        @endphp
                        <div class="about-mika-step-card group relative rounded-3xl bg-gradient-to-b from-[#061506] via-[#040e04] to-[#020602] border border-[#93F514]/30 hover:border-[#93F514] p-7 lg:p-9 flex flex-col justify-between overflow-hidden mika-card {{ $i === 0 ? 'is-step-active' : '' }}">
                            <!-- Glowing letter background watermark (same font family) -->
                            <span class="absolute {{ $isLetterI ? 'right-4 sm:right-6 -bottom-6' : '-right-4 -bottom-6' }} text-8xl lg:text-9xl font-black text-[#93F514]/5 group-hover:text-[#93F514]/15 transition-colors duration-300 pointer-events-none select-none mika-watermark">
                                {{ $codeLetter }}
                            </span>

                            <div>
                                <!-- Header Icon & Letter Pill (same font family for all M-I-K-A) -->
                                <div class="flex items-center justify-between mb-6">
                                    <div class="w-14 h-14 rounded-2xl bg-[#93F514]/15 border border-[#93F514]/40 flex items-center justify-center text-[#93F514] font-black text-3xl group-hover:bg-[#93F514] group-hover:text-black transition-colors duration-300 shadow-sm mika-letter-box">
                                        <span class="leading-none {{ $isLetterI ? 'scale-y-110 tracking-wider' : '' }}">
                                            {{ $codeLetter }}
                                        </span>
                                    </div>
                                    <span class="text-xs font-semibold uppercase tracking-widest text-gray-400 group-hover:text-[#93F514] transition-colors">
                                        {{ __('Pilar') }} {{ $i + 1 }}
                                    </span>
                                </div>

                                <!-- Title & Subtitle (Flipped dynamically on EN/ID) -->
                                <h3 class="text-xl lg:text-2xl font-extrabold text-[#EEEEEE] group-hover:text-[#93F514] transition-colors">
                                    {{ $cardTitle }}
                                </h3>
                                @if(!empty($cardSubtitle))
                                    <span class="inline-block text-xs font-semibold text-[#5FE6B6] mb-3 mika-subtitle">
                                        {{ $cardSubtitle }}
                                    </span>
                                @endif

                                <!-- Description -->
                                <p class="text-xs sm:text-sm lg:text-base text-gray-300 leading-relaxed relative z-10">
                                    {{ __(trim($val['description'] ?? '')) }}
                                </p>
                            </div>

                            <!-- Card Footer -->
                            <div class="mt-8 pt-4 border-t border-[#93F514]/15 flex items-center justify-between gap-2 relative z-10">
                                <span class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">{{ __('Nilai Inti MIKA') }}</span>
                                <span class="text-[11px] font-mono font-bold text-[#93F514]/70">0{{ $i + 1 }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>


        <!-- ==================== UNIT BISNIS & FOKUS LAYANAN ==================== -->
        <section id="about-units-section" class="relative py-20 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto border-t border-[#93F514]/20">
            <div class="text-center max-w-3xl mx-auto mb-16 about-scrub-heading">
                {{-- <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-[#93F514]/15 border border-[#93F514]/40 text-[#93F514] text-xs font-bold uppercase tracking-wider mb-4">
                    Bidang Keahlian
                </div> --}}
                <h2 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-[#EEEEEE]">
                    {{ __('Unit Bisnis &') }} <span class="text-[#93F514]">{{ __('Fokus Layanan') }}</span>
                </h2>
                <p class="mt-3 text-sm sm:text-base text-gray-300">
                    {{ __('Tiga spesialisasi utama yang menjadi keunggulan komparatif kami dalam melayani berbagai sektor industri di Indonesia.') }}
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <!-- Unit 1: Laboratory -->
                <div class="about-unit-card rounded-3xl bg-gradient-to-b from-[#061506] to-[#030803] border border-[#93F514]/30 hover:border-[#93F514] p-8 transition-colors duration-300 hover:shadow-2xl hover:shadow-black/60 flex flex-col justify-between">
                    <div>
                        <div class="w-14 h-14 rounded-2xl bg-[#93F514]/15 border border-[#93F514]/40 flex items-center justify-center text-[#93F514] mb-6">
                            <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" />
                            </svg>
                        </div>
                        <h3 class="text-xl font-extrabold text-[#EEEEEE] mb-2">Laboratory Solutions</h3>
                        <p class="text-xs sm:text-sm text-gray-300 leading-relaxed mb-6">
                            {{ __('Penyediaan instrumen laboratorium umum dan analitika presisi tinggi untuk riset universitas, quality control (QC) industri, dan pengujian ilmiah.') }}
                        </p>
                        <ul class="space-y-2.5 text-xs text-gray-300">
                            <li class="flex items-center gap-2">
                                <svg class="w-4 h-4 text-[#93F514] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                <span>{{ __('Alat Analitika & Spektrofotometer') }}</span>
                            </li>
                            <li class="flex items-center gap-2">
                                <svg class="w-4 h-4 text-[#93F514] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                <span>{{ __('Glassware, Reagen & Chemical Supplies') }}</span>
                            </li>
                            <li class="flex items-center gap-2">
                                <svg class="w-4 h-4 text-[#93F514] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                <span>{{ __('Jasa Kalibrasi & Pemeliharaan Rutin') }}</span>
                            </li>
                        </ul>
                    </div>
                    <div class="mt-8 pt-4 border-t border-[#93F514]/15 text-xs font-semibold text-[#93F514]">
                        {{ __('Sektor Riset & Pengujian Mutu') }}
                    </div>
                </div>

                <!-- Unit 2: HSE -->
                <div class="about-unit-card rounded-3xl bg-gradient-to-b from-[#061506] to-[#030803] border border-[#93F514]/30 hover:border-[#93F514] p-8 transition-colors duration-300 hover:shadow-2xl hover:shadow-black/60 flex flex-col justify-between">
                    <div>
                        <div class="w-14 h-14 rounded-2xl bg-[#93F514]/15 border border-[#93F514]/40 flex items-center justify-center text-[#93F514] mb-6">
                            <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                            </svg>
                        </div>
                        <h3 class="text-xl font-extrabold text-[#EEEEEE] mb-2">Health & Safety (HSE)</h3>
                        <p class="text-xs sm:text-sm text-gray-300 leading-relaxed mb-6">
                            {{ __('Perlindungan total bagi tenaga kerja dengan standar K3 ketat untuk industri pertambangan, manufaktur, konstruksi, dan oil & gas.') }}
                        </p>
                        <ul class="space-y-2.5 text-xs text-gray-300">
                            <li class="flex items-center gap-2">
                                <svg class="w-4 h-4 text-[#93F514] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                <span>{{ __('Alat Pelindung Diri (APD) Bersertifikat') }}</span>
                            </li>
                            <li class="flex items-center gap-2">
                                <svg class="w-4 h-4 text-[#93F514] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                <span>{{ __('Detektor Gas Portabel & Tetap') }}</span>
                            </li>
                            <li class="flex items-center gap-2">
                                <svg class="w-4 h-4 text-[#93F514] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                <span>{{ __('Perlengkapan Darurat & Safety Shower') }}</span>
                            </li>
                        </ul>
                    </div>
                    <div class="mt-8 pt-4 border-t border-[#93F514]/15 text-xs font-semibold text-[#93F514]">
                        {{ __('Standar Keselamatan Kerja K3') }}
                    </div>
                </div>

                <!-- Unit 3: Environmental -->
                <div class="about-unit-card rounded-3xl bg-gradient-to-b from-[#061506] to-[#030803] border border-[#93F514]/30 hover:border-[#93F514] p-8 transition-colors duration-300 hover:shadow-2xl hover:shadow-black/60 flex flex-col justify-between">
                    <div>
                        <div class="w-14 h-14 rounded-2xl bg-[#93F514]/15 border border-[#93F514]/40 flex items-center justify-center text-[#93F514] mb-6">
                            <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <h3 class="text-xl font-extrabold text-[#EEEEEE] mb-2">Environmental Solutions</h3>
                        <p class="text-xs sm:text-sm text-gray-300 leading-relaxed mb-6">
                            {{ __('Solusi pengawasan kualitas lingkungan untuk kepatuhan regulasi baku mutu lingkungan hidup, emisi, dan konservasi sumber daya alam.') }}
                        </p>
                        <ul class="space-y-2.5 text-xs text-gray-300">
                            <li class="flex items-center gap-2">
                                <svg class="w-4 h-4 text-[#93F514] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                <span>{{ __('Alat Uji & Sampling Kualitas Air Limbah') }}</span>
                            </li>
                            <li class="flex items-center gap-2">
                                <svg class="w-4 h-4 text-[#93F514] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                <span>{{ __('Stasiun Pemantau Kualitas Udara Ambien') }}</span>
                            </li>
                            <li class="flex items-center gap-2">
                                <svg class="w-4 h-4 text-[#93F514] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                <span>{{ __('Instrumen Meteorologi & Pengukuran Tanah') }}</span>
                            </li>
                        </ul>
                    </div>
                    <div class="mt-8 pt-4 border-t border-[#93F514]/15 text-xs font-semibold text-[#93F514]">
                        {{ __('Kepatuhan Regulasi & Lingkungan') }}
                    </div>
                </div>
            </div>
        </section>


        <!-- ==================== MEET THE GROUP (EKOSISTEM GRUP PERUSAHAAN) ==================== -->
        @include('frontend.components.meet-the-group', ['groupCompanies' => $groupCompanies])


        <!-- ==================== KONTAK & ALAMAT SECTION ==================== -->
        <section class="relative py-20 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto border-t border-[#93F514]/20">
            <div class="text-center max-w-3xl mx-auto mb-16 about-scrub-heading">
                {{-- <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-[#93F514]/15 border border-[#93F514]/40 text-[#93F514] text-xs font-bold uppercase tracking-wider mb-4">
                    Hubungi & Kunjungi Kami
                </div> --}}
                <h2 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-[#EEEEEE]">
                    {{ __('Informasi') }} <span class="text-[#93F514]">{{ __('Kontak & Alamat') }}</span>
                </h2>
                <p class="mt-3 text-sm sm:text-base text-gray-300">
                    {{ __('Kami siap melayani kebutuhan konsultasi, penawaran produk, dan kerjasama bisnis Anda.') }}
                </p>
            </div>

            <div id="about-contact-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <!-- Alamat Card -->
                <div class="about-contact-card rounded-3xl bg-gradient-to-b from-[#061506] to-[#030803] border border-[#93F514]/30 p-6 flex flex-col justify-between hover:border-[#93F514] transition-colors">
                    <div>
                        <div class="w-12 h-12 rounded-2xl bg-[#93F514]/15 border border-[#93F514]/30 flex items-center justify-center text-[#93F514] mb-4">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </div>
                        <h4 class="text-base font-bold text-[#EEEEEE] mb-2">{{ __('Kantor Pusat') }}</h4>
                        <p class="text-xs text-gray-300 leading-relaxed">
                            {{ $company->formatted_address ?: 'Jl. Klipang Ruko Amsterdam No.9D, Sendangmulyo, Kec. Tembalang, Kota Semarang, Jawa Tengah 50272' }}
                        </p>
                    </div>
                    <div class="mt-6 pt-3 border-t border-[#93F514]/15">
                        <a href="https://maps.google.com/?q={{ urlencode($company->formatted_address ?: 'Jl. Klipang Ruko Amsterdam No.9D Semarang') }}" target="_blank" rel="noopener noreferrer" class="text-xs font-bold text-[#93F514] hover:underline inline-flex items-center gap-1 group">
                            <span>{{ __('Buka di Google Maps') }}</span>
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-3.5 h-3.5 shrink-0 transition-transform group-hover:translate-x-0.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                            </svg>
                        </a>
                    </div>
                </div>

                <!-- Email Card -->
                <div class="about-contact-card rounded-3xl bg-gradient-to-b from-[#061506] to-[#030803] border border-[#93F514]/30 p-6 flex flex-col justify-between hover:border-[#93F514] transition-colors">
                    <div>
                        <div class="w-12 h-12 rounded-2xl bg-[#93F514]/15 border border-[#93F514]/30 flex items-center justify-center text-[#93F514] mb-4">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <h4 class="text-base font-bold text-[#EEEEEE] mb-2">{{ __('Email Resmi') }}</h4>
                        <p class="text-xs text-gray-300 leading-relaxed">
                            {{ __('Kirimkan pertanyaan, inquiry penawaran harga, atau kerjasama via email resmi kami.') }}
                        </p>
                    </div>
                    <div class="mt-6 pt-3 border-t border-[#93F514]/15">
                        <a href="mailto:{{ $company->email ?? 'info@mikacares.co.id' }}" class="text-xs font-bold text-[#93F514] hover:underline inline-flex items-center gap-1 group max-w-full">
                            <span class="truncate">{{ $company->email ?? 'info@mikacares.co.id' }}</span>
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-3.5 h-3.5 shrink-0 transition-transform group-hover:translate-x-0.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                            </svg>
                        </a>
                    </div>
                </div>

                <!-- WhatsApp Card -->
                <div class="about-contact-card rounded-3xl bg-gradient-to-b from-[#061506] to-[#030803] border border-[#93F514]/30 p-6 flex flex-col justify-between hover:border-[#93F514] transition-colors">
                    <div>
                        <div class="w-12 h-12 rounded-2xl bg-[#93F514]/15 border border-[#93F514]/30 flex items-center justify-center text-[#93F514] mb-4">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                            </svg>
                        </div>
                        <h4 class="text-base font-bold text-[#EEEEEE] mb-2">{{ __('WhatsApp Resmi') }}</h4>
                        <p class="text-xs text-gray-300 leading-relaxed">
                            {{ __('Respon cepat untuk konsultasi pengadaan barang dan layanan teknis.') }}
                        </p>
                    </div>
                    <div class="mt-6 pt-3 border-t border-[#93F514]/15">
                        <a href="{{ $company->whatsapp_url ?? 'https://wa.me/6281807701210' }}" target="_blank" rel="noopener noreferrer" class="text-xs font-bold text-[#93F514] hover:underline inline-flex items-center gap-1 group">
                            <span>{{ __('Chat WhatsApp') }}</span>
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-3.5 h-3.5 shrink-0 transition-transform group-hover:translate-x-0.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                            </svg>
                        </a>
                    </div>
                </div>

                <!-- Website Card -->
                <div class="about-contact-card rounded-3xl bg-gradient-to-b from-[#061506] to-[#030803] border border-[#93F514]/30 p-6 flex flex-col justify-between hover:border-[#93F514] transition-colors">
                    <div>
                        <div class="w-12 h-12 rounded-2xl bg-[#93F514]/15 border border-[#93F514]/30 flex items-center justify-center text-[#93F514] mb-4">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9" />
                            </svg>
                        </div>
                        <h4 class="text-base font-bold text-[#EEEEEE] mb-2">{{ __('Website Resmi') }}</h4>
                        <p class="text-xs text-gray-300 leading-relaxed">
                            {{ __('Jelajahi portofolio produk, sertifikasi, dan katalog lengkap perusahaan kami.') }}
                        </p>
                    </div>
                    <div class="mt-6 pt-3 border-t border-[#93F514]/15">
                        <a href="{{ $company->website ?? 'https://mikacares.co.id/' }}" target="_blank" rel="noopener noreferrer" class="text-xs font-bold text-[#93F514] hover:underline inline-flex items-center gap-1 group">
                            <span class="truncate">{{ preg_replace('#^https?://#', '', rtrim($company->website ?? 'mikacares.co.id', '/')) }}</span>
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-3.5 h-3.5 shrink-0 transition-transform group-hover:translate-x-0.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                            </svg>
                        </a>
                    </div>
                </div>
            </div>
        </section>


        <!-- ==================== RECRUITMENT CTA BANNER (MATCHES HOME: WHITE IN LIGHT MODE, LIME IN DARK MODE) ==================== -->
        <section class="about-cta-scrub py-14 sm:py-20 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto">
            <div class="cta-banner relative rounded-3xl bg-white dark:bg-[#93F514] border border-gray-200 dark:border-black/10 p-8 sm:p-12 text-center flex flex-col items-center justify-center shadow-lg shadow-black/5 dark:shadow-xl dark:shadow-black/20 transition-colors duration-300">
                <h2 class="text-2xl sm:text-3xl lg:text-4xl font-black uppercase text-gray-900 dark:text-black tracking-tight leading-tight max-w-3xl">
                    {{ __('Ingin Menjadi Bagian dari') }} {{ __('Keluarga Besar MIKA?') }}
                </h2>
                <p class="mt-2.5 text-xs sm:text-sm text-gray-600 dark:text-black/85 font-medium max-w-xl leading-relaxed">
                    {{ __('Kami senantiasa mencari talenta berintegritas tinggi, profesional, dan bersemangat untuk tumbuh bersama. Temukan posisi yang selaras dengan aspirasi Anda.') }}
                </p>

                <div class="mt-6 flex flex-col sm:flex-row items-center justify-center gap-3 w-full sm:w-auto">
                    <a href="{{ route('jobs.index') }}"
                        class="cta-btn-primary w-full sm:w-auto px-8 py-3 rounded-full bg-black dark:bg-black text-white dark:text-[#93F514] font-extrabold text-xs sm:text-sm shadow-md hover:bg-zinc-800 dark:hover:bg-[#151d15] transition-all duration-200 text-center">
                        {{ __('Lihat Lowongan Kerja Aktif') }}
                    </a>
                    @guest
                        <a href="{{ route('register') }}"
                            class="cta-btn-secondary w-full sm:w-auto px-7 py-3 rounded-full border-2 border-black text-black hover:bg-black hover:text-white dark:hover:bg-black/10 dark:hover:text-black font-bold text-xs sm:text-sm transition-all duration-200 text-center">
                            {{ __('Buat Akun Pelamar') }}
                        </a>
                    @else
                        @php
                            $isAdminOrRecruiter =
                                auth()->user()->role_id == 1 ||
                                auth()->user()->role_id == 2 ||
                                in_array(strtolower(auth()->user()->role?->name ?? ''), [
                                    'admin',
                                    'superadmin',
                                    'recruiter',
                                ]);
                            $dashRoute = $isAdminOrRecruiter
                                ? (auth()->user()->role_id == 2 ||
                                strtolower(auth()->user()->role?->name ?? '') === 'recruiter'
                                    ? route('recruiter.dashboard')
                                    : route('admin.dashboard'))
                                : route('profile');
                        @endphp
                        <a href="{{ $dashRoute }}"
                            class="cta-btn-secondary w-full sm:w-auto px-7 py-3 rounded-full border-2 border-black text-black hover:bg-black hover:text-white dark:hover:bg-black/10 dark:hover:text-black font-bold text-xs sm:text-sm transition-all duration-200 text-center">
                            {{ $isAdminOrRecruiter ? __('Panel Dashboard') : __('Profil Pelamar') }}
                        </a>
                    @endguest
                </div>
            </div>
        </section>

    </div>
@endsection

@push('scripts')
    @vite(['resources/js/tentang-kami-scroll.js'])
@endpush
