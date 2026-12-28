import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);
ScrollTrigger.config({ ignoreMobileResize: true });

let aboutCtx = null;
let aboutMM = null;
let refreshTimer = null;
let loadRefreshHandler = null;
let splitBackups = [];

function splitTextIntoWords(container, wordClass = 'about-hw') {
    if (!container || container.dataset.hwSplit === '1') {
        return container ? Array.from(container.querySelectorAll(`.${wordClass}`)) : [];
    }
    splitBackups.push({ el: container, html: container.innerHTML });
    container.dataset.hwSplit = '1';

    const walker = document.createTreeWalker(container, NodeFilter.SHOW_TEXT, {
        acceptNode(node) {
            return node.nodeValue && node.nodeValue.trim().length > 0
                ? NodeFilter.FILTER_ACCEPT
                : NodeFilter.FILTER_REJECT;
        },
    });

    const textNodes = [];
    while (walker.nextNode()) {
        textNodes.push(walker.currentNode);
    }

    textNodes.forEach((node) => {
        const frag = document.createDocumentFragment();
        const parts = node.nodeValue.split(/(\s+)/);
        parts.forEach((part) => {
            if (!part) return;
            if (/^\s+$/.test(part)) {
                frag.appendChild(document.createTextNode(part));
            } else {
                const span = document.createElement('span');
                span.className = wordClass;
                span.textContent = part;
                frag.appendChild(span);
            }
        });
        node.parentNode?.replaceChild(frag, node);
    });

    return Array.from(container.querySelectorAll(`.${wordClass}`));
}

function restoreSplitWords() {
    splitBackups.forEach(({ el, html }) => {
        if (el) {
            el.innerHTML = html;
            delete el.dataset.hwSplit;
        }
    });
    splitBackups = [];
}

function setActiveMikaStep(root, activeIndex) {
    const cards = root.querySelectorAll('.about-mika-step-card');
    const indicators = root.querySelectorAll('.about-mika-indicator');
    const counter = root.querySelector('#about-mika-counter');

    cards.forEach((card, idx) => {
        card.classList.toggle('is-step-active', idx === activeIndex);
    });

    indicators.forEach((btn, idx) => {
        btn.classList.toggle('is-active', idx === activeIndex);
        btn.setAttribute('aria-current', idx === activeIndex ? 'step' : 'false');
    });

    if (counter) {
        counter.textContent = `0${activeIndex + 1} / 0${cards.length}`;
    }
}

function bindMikaIndicatorClicks(root) {
    const indicators = root.querySelectorAll('.about-mika-indicator');
    const cards = root.querySelectorAll('.about-mika-step-card');
    const handlers = [];

    indicators.forEach((btn, idx) => {
        const handler = () => {
            const target = cards[idx];
            if (!target) return;
            target.scrollIntoView({ behavior: 'smooth', block: 'center' });
        };
        btn.addEventListener('click', handler);
        handlers.push({ btn, handler });
    });

    return () => {
        handlers.forEach(({ btn, handler }) => btn.removeEventListener('click', handler));
    };
}

function destroyAboutScroll() {
    if (refreshTimer) {
        clearTimeout(refreshTimer);
        refreshTimer = null;
    }
    if (loadRefreshHandler) {
        window.removeEventListener('load', loadRefreshHandler);
        loadRefreshHandler = null;
    }
    if (typeof window.__aboutMikaCleanup === 'function') {
        window.__aboutMikaCleanup();
        window.__aboutMikaCleanup = null;
    }
    if (aboutMM) {
        aboutMM.revert();
        aboutMM = null;
    }
    if (aboutCtx) {
        aboutCtx.revert();
        aboutCtx = null;
    }
    ScrollTrigger.getAll().forEach((trigger) => trigger.kill());
    document.querySelectorAll('[data-gsap-bound]').forEach((el) => delete el.dataset.gsapBound);
    document.querySelectorAll('.about-misi-card.is-misi-active').forEach((el) => el.classList.remove('is-misi-active'));
    restoreSplitWords();
}

function initAboutScroll() {
    const root = document.getElementById('about-scroll-root');
    if (!root) {
        destroyAboutScroll();
        return;
    }

    // Pastikan tidak ada duplikasi animasi / trigger
    destroyAboutScroll();

    // Klik indikator huruf M-I-K-A untuk lompat halus ke kartu terkait
    window.__aboutMikaCleanup = bindMikaIndicatorClicks(root);
    setActiveMikaStep(root, 0);

    aboutMM = gsap.matchMedia();

    // ------------------------------------------------------------------
    // Aksesibilitas: prefers-reduced-motion: reduce
    // ------------------------------------------------------------------
    aboutMM.add('(prefers-reduced-motion: reduce)', () => {
        const allAnimated = root.querySelectorAll(
            '[data-about-parallax-layer], [data-about-parallax-img], .about-hero-mask-line, .about-hero-intro, .about-hero-copy, .about-hero-collage, .about-profile-reveal, .about-profile-card, .about-stat-item, .about-visi-col, .about-misi-col, .about-visi-scrub, .about-visi-accent-line, .about-visi-icon, .about-misi-icon, .about-misi-card, .about-mika-step-card, .about-unit-card, .about-contact-card, .about-cta-scrub, .about-scrub-heading, .about-hw, .visi-word'
        );
        gsap.set(allAnimated, { clearProps: 'transform,opacity,clipPath' });
        root.querySelectorAll('.about-misi-card.is-misi-active').forEach((el) => el.classList.remove('is-misi-active'));
        setActiveMikaStep(root, 0);
    });

    // ------------------------------------------------------------------
    // DESKTOP (min-width: 1024px): Animasi Unik Bergaya Apple per Section
    // ------------------------------------------------------------------
    aboutMM.add('(min-width: 1024px) and (prefers-reduced-motion: no-preference)', () => {
        aboutCtx = gsap.context(() => {
            let collageObserver = null;

            // 1. HERO SECTION — Cinematic Depth & Masked Reveal
            const heroSection = root.querySelector('#about-hero-section');
            if (heroSection) {
                // On-load masked heading reveal
                const maskLines = heroSection.querySelectorAll('.about-hero-mask-line');
                if (maskLines.length) {
                    gsap.fromTo(
                        maskLines,
                        { yPercent: 112, clipPath: 'inset(0% 0% 100% 0%)', opacity: 0 },
                        {
                            yPercent: 0,
                            clipPath: 'inset(0% 0% 0% 0%)',
                            opacity: 1,
                            duration: 0.95,
                            stagger: 0.14,
                            ease: 'power3.out',
                            clearProps: 'clipPath',
                        }
                    );
                }

                const heroIntros = heroSection.querySelectorAll('.about-hero-intro');
                if (heroIntros.length) {
                    gsap.fromTo(
                        heroIntros,
                        { y: 20, opacity: 0 },
                        {
                            y: 0,
                            opacity: 1,
                            duration: 0.75,
                            stagger: 0.09,
                            delay: 0.25,
                            ease: 'power3.out',
                        }
                    );
                }

                // On-scroll hero copy rise & fade
                const heroCopy = heroSection.querySelector('.about-hero-copy');
                if (heroCopy) {
                    gsap.to(heroCopy, {
                        y: -56,
                        opacity: 0.12,
                        ease: 'none',
                        scrollTrigger: {
                            trigger: heroSection,
                            start: 'top top',
                            end: 'bottom 22%',
                            scrub: 1,
                        },
                    });
                }

                // On-scroll visual hero subtle zoom-out (scale: 1.08 -> 1.0)
                const heroCollage = heroSection.querySelector('.about-hero-collage');
                if (heroCollage) {
                    gsap.fromTo(
                        heroCollage,
                        { scale: 1.08, yPercent: 0 },
                        {
                            scale: 1.0,
                            yPercent: 9,
                            ease: 'none',
                            scrollTrigger: {
                                trigger: heroSection,
                                start: 'top top',
                                end: 'bottom top',
                                scrub: 1,
                            },
                        }
                    );
                }

                // Multi-depth parallax layer & inner-image zoom pada kolase foto
                const bindParallaxNodes = (scope) => {
                    const layers = scope.querySelectorAll('[data-about-parallax-layer]:not([data-gsap-bound])');
                    layers.forEach((layer) => {
                        layer.dataset.gsapBound = '1';
                        const depth = parseFloat(layer.dataset.aboutParallaxLayer || '0');
                        gsap.to(layer, {
                            y: depth,
                            ease: 'none',
                            scrollTrigger: {
                                trigger: heroSection,
                                start: 'top top',
                                end: 'bottom top',
                                scrub: 1,
                            },
                        });
                    });

                    const imgs = scope.querySelectorAll('[data-about-parallax-img]:not([data-gsap-bound])');
                    imgs.forEach((img) => {
                        img.dataset.gsapBound = '1';
                        const container = img.closest('[data-about-parallax-wrap]') || img.parentElement;
                        gsap.fromTo(
                            img,
                            { scale: 1.12, yPercent: -6 },
                            {
                                scale: 1.0,
                                yPercent: 6,
                                ease: 'none',
                                scrollTrigger: {
                                    trigger: container,
                                    start: 'top bottom',
                                    end: 'bottom top',
                                    scrub: true,
                                },
                            }
                        );
                    });
                };

                bindParallaxNodes(root);

                collageObserver = new MutationObserver(() => {
                    if (aboutCtx) {
                        aboutCtx.add(() => bindParallaxNodes(heroSection));
                        ScrollTrigger.refresh();
                    }
                    if (heroSection.querySelector('[data-about-parallax-layer]')) {
                        collageObserver.disconnect();
                    }
                });
                if (!heroSection.querySelector('[data-about-parallax-layer]')) {
                    collageObserver.observe(heroSection, { childList: true, subtree: true });
                }
            }

            // Inner-image zoom untuk foto/gambar di luar hero (bila ada)
            root.querySelectorAll('[data-about-parallax-img]:not([data-gsap-bound])').forEach((img) => {
                img.dataset.gsapBound = '1';
                const container = img.closest('[data-about-parallax-wrap]') || img.parentElement;
                gsap.fromTo(
                    img,
                    { scale: 1.12, yPercent: -6 },
                    {
                        scale: 1.0,
                        yPercent: 6,
                        ease: 'none',
                        scrollTrigger: {
                            trigger: container,
                            start: 'top bottom',
                            end: 'bottom top',
                            scrub: true,
                        },
                    }
                );
            });

            // Heading reveal umum (di luar MIKA)
            root.querySelectorAll('.about-scrub-heading').forEach((heading) => {
                gsap.fromTo(
                    heading,
                    { y: 28, opacity: 0 },
                    {
                        y: 0,
                        opacity: 1,
                        duration: 0.8,
                        ease: 'power3.out',
                        scrollTrigger: {
                            trigger: heading,
                            start: 'top 86%',
                            toggleActions: 'play none none reverse',
                        },
                    }
                );
            });

            // 2. PROFIL PERUSAHAAN — Apple Scroll Text-Highlight Scrubbing & 4. Precision Count-Up KPIs
            const profileSection = root.querySelector('#about-profile-section');
            if (profileSection) {
                const highlightContainer = profileSection.querySelector('.about-highlight-text');
                if (highlightContainer) {
                    const words = splitTextIntoWords(highlightContainer);
                    if (words.length) {
                        gsap.set(words, { opacity: 0.2 });
                        gsap.to(words, {
                            opacity: 1,
                            ease: 'none',
                            stagger: 0.08,
                            scrollTrigger: {
                                trigger: highlightContainer,
                                start: 'top 82%',
                                end: 'bottom 46%',
                                scrub: 0.6,
                            },
                        });
                    }
                }

                const profileItems = profileSection.querySelectorAll('.about-profile-reveal');
                if (profileItems.length) {
                    gsap.fromTo(
                        profileItems,
                        { y: 26, opacity: 0 },
                        {
                            y: 0,
                            opacity: 1,
                            duration: 0.75,
                            stagger: 0.1,
                            ease: 'power3.out',
                            scrollTrigger: {
                                trigger: profileSection,
                                start: 'top 80%',
                                toggleActions: 'play none none reverse',
                            },
                        }
                    );
                }

                const profileCard = profileSection.querySelector('.about-profile-card');
                if (profileCard) {
                    gsap.fromTo(
                        profileCard,
                        { y: 36, scale: 0.96, opacity: 0.88 },
                        {
                            y: -22,
                            scale: 1,
                            opacity: 1,
                            ease: 'none',
                            scrollTrigger: {
                                trigger: profileSection,
                                start: 'top bottom',
                                end: 'bottom top',
                                scrub: 0.8,
                            },
                        }
                    );
                }

                // Precision Count-Up & Scale-in pada baris angka KPI
                const statItems = profileSection.querySelectorAll('.about-stat-item');
                if (statItems.length) {
                    gsap.fromTo(
                        statItems,
                        { scale: 0.95, opacity: 0.35 },
                        {
                            scale: 1,
                            opacity: 1,
                            duration: 0.6,
                            stagger: 0.08,
                            ease: 'power2.out',
                            scrollTrigger: {
                                trigger: profileCard || profileSection,
                                start: 'top 84%',
                                toggleActions: 'play none none reverse',
                            },
                        }
                    );
                }

                profileSection.querySelectorAll('[data-about-count]').forEach((statCounter) => {
                    const targetVal = parseInt(statCounter.dataset.aboutCount || '0', 10);
                    const startVal = parseInt(statCounter.dataset.aboutStart || '0', 10);
                    const suffix = statCounter.dataset.aboutSuffix || '';
                    const counterObj = { val: startVal };
                    gsap.to(counterObj, {
                        val: targetVal,
                        duration: 1.35,
                        ease: 'power2.out',
                        scrollTrigger: {
                            trigger: statCounter,
                            start: 'top 88%',
                            toggleActions: 'play none none reverse',
                        },
                        onUpdate: () => {
                            statCounter.textContent = `${Math.round(counterObj.val)}${suffix}`;
                        },
                    });
                });
            }

            // 3. VISI & MISI — Sticky Visi + Scroll-Scrubbed Misi Cards (01–03)
            const vmSection = root.querySelector('#about-visi-misi-section');
            if (vmSection) {
                // Scroll-scrubbed word-by-word reveal untuk Teks Kutipan Visi
                const visiQuote = vmSection.querySelector('.about-visi-quote-text');
                const visiWords = visiQuote ? splitTextIntoWords(visiQuote, 'visi-word') : [];
                if (visiWords.length) {
                    gsap.set(visiWords, { opacity: 0.05, y: 6 });
                    gsap.to(visiWords, {
                        opacity: 1,
                        y: 0,
                        ease: 'none',
                        stagger: 0.08,
                        scrollTrigger: {
                            trigger: vmSection,
                            start: 'top 78%',
                            end: 'center 42%',
                            scrub: 0.8,
                        },
                    });
                }

                // Garis vertikal hijau tua di kiri teks Visi memanjang seirama kemunculan teks
                const accentLine = vmSection.querySelector('.about-visi-accent-line');
                if (accentLine) {
                    gsap.set(accentLine, { scaleY: 0, transformOrigin: 'top center' });
                    gsap.to(accentLine, {
                        scaleY: 1,
                        ease: 'none',
                        scrollTrigger: {
                            trigger: vmSection,
                            start: 'top 78%',
                            end: 'center 42%',
                            scrub: 0.8,
                        },
                    });
                }

                // Scroll-Scrubbed Entrance & Depth + Active Card Focus untuk kartu Misi (01–03)
                const misiCards = vmSection.querySelectorAll('.about-misi-card');
                misiCards.forEach((card) => {
                    gsap.fromTo(
                        card,
                        { opacity: 0.25, y: 36, scale: 0.96 },
                        {
                            opacity: 1,
                            y: 0,
                            scale: 1,
                            ease: 'none',
                            scrollTrigger: {
                                trigger: card,
                                start: 'top 88%',
                                end: 'top 52%',
                                scrub: 0.8,
                            },
                        }
                    );

                    ScrollTrigger.create({
                        trigger: card,
                        start: 'top 64%',
                        end: 'bottom 36%',
                        onToggle: (self) => {
                            card.classList.toggle('is-misi-active', self.isActive);
                        },
                    });
                });

                const visiIcons = vmSection.querySelectorAll('.about-visi-icon');
                if (visiIcons.length) {
                    gsap.fromTo(
                        visiIcons,
                        { scale: 0.88, opacity: 0 },
                        {
                            scale: 1,
                            opacity: 1,
                            duration: 0.6,
                            stagger: 0.08,
                            ease: 'power2.out',
                            scrollTrigger: {
                                trigger: vmSection,
                                start: 'top 68%',
                                toggleActions: 'play none none reverse',
                            },
                        }
                    );
                }

                const quoteMark = vmSection.querySelector('.about-visi-watermark');
                if (quoteMark) {
                    gsap.fromTo(
                        quoteMark,
                        { yPercent: -16 },
                        {
                            yPercent: 16,
                            ease: 'none',
                            scrollTrigger: {
                                trigger: vmSection,
                                start: 'top bottom',
                                end: 'bottom top',
                                scrub: true,
                            },
                        }
                    );
                }
            }

            // 6. CORE VALUES (MIKA) — Fixed Multi-Depth Parallax & Smooth Sticky Scrollytelling
            const mikaSection = root.querySelector('#about-mika-section');
            const mikaList = root.querySelector('#about-mika-steps');
            const mikaCards = Array.from(root.querySelectorAll('.about-mika-step-card'));
            const mikaProgressFill = root.querySelector('.about-mika-progress-fill');

            if (mikaSection && mikaList && mikaCards.length) {
                const syncActiveMikaFromViewport = () => {
                    const anchorY = window.innerHeight * 0.45;
                    let closestIdx = 0;
                    let closestDist = Infinity;

                    mikaCards.forEach((card, idx) => {
                        const rect = card.getBoundingClientRect();
                        const centerY = rect.top + rect.height / 2;
                        const dist = Math.abs(centerY - anchorY);
                        if (dist < closestDist) {
                            closestDist = dist;
                            closestIdx = idx;
                        }
                    });

                    setActiveMikaStep(root, closestIdx);
                };

                // Garis progres vertikal tersinkronisasi penuh dari kartu M hingga kartu A
                if (mikaProgressFill) {
                    gsap.set(mikaProgressFill, { scaleY: 0, transformOrigin: 'top center' });
                    gsap.to(mikaProgressFill, {
                        scaleY: 1,
                        ease: 'none',
                        scrollTrigger: {
                            trigger: mikaList,
                            start: 'top 52%',
                            end: 'bottom 52%',
                            scrub: 0.5,
                        },
                    });
                }

                // Satu ScrollTrigger terpadu untuk melacak kartu aktif (anti-skip saat scroll cepat)
                ScrollTrigger.create({
                    trigger: mikaList,
                    start: 'top 80%',
                    end: 'bottom 20%',
                    onUpdate: syncActiveMikaFromViewport,
                    onEnter: syncActiveMikaFromViewport,
                    onEnterBack: syncActiveMikaFromViewport,
                });

                // Setiap kartu M-I-K-A mengangkat halus + parallax watermark huruf di dalamnya
                mikaCards.forEach((card) => {
                    gsap.fromTo(
                        card,
                        { y: 40, scale: 0.95, opacity: 0.3 },
                        {
                            y: 0,
                            scale: 1,
                            opacity: 1,
                            ease: 'none',
                            scrollTrigger: {
                                trigger: card,
                                start: 'top 90%',
                                end: 'top 48%',
                                scrub: 0.65,
                            },
                        }
                    );

                    const watermark = card.querySelector('.mika-watermark');
                    if (watermark) {
                        gsap.fromTo(
                            watermark,
                            { yPercent: -22 },
                            {
                                yPercent: 22,
                                ease: 'none',
                                scrollTrigger: {
                                    trigger: card,
                                    start: 'top bottom',
                                    end: 'bottom top',
                                    scrub: true,
                                },
                            }
                        );
                    }
                });

                syncActiveMikaFromViewport();
            }

            // 5. UNIT BISNIS & KONTAK — Staggered Wave Bento Reveal (kiri ke kanan, power2.out)
            const unitSection = root.querySelector('#about-units-section');
            const unitCards = root.querySelectorAll('.about-unit-card');
            if (unitSection && unitCards.length) {
                gsap.fromTo(
                    unitCards,
                    { x: -20, y: 28, opacity: 0 },
                    {
                        x: 0,
                        y: 0,
                        opacity: 1,
                        duration: 0.78,
                        stagger: 0.14,
                        ease: 'power2.out',
                        scrollTrigger: {
                            trigger: unitSection,
                            start: 'top 78%',
                            toggleActions: 'play none none reverse',
                        },
                    }
                );
            }

            const contactGrid = root.querySelector('#about-contact-grid');
            const contactCards = root.querySelectorAll('.about-contact-card');
            if (contactGrid && contactCards.length) {
                gsap.fromTo(
                    contactCards,
                    { x: -16, y: 22, opacity: 0 },
                    {
                        x: 0,
                        y: 0,
                        opacity: 1,
                        duration: 0.68,
                        stagger: 0.09,
                        ease: 'power2.out',
                        scrollTrigger: {
                            trigger: contactGrid,
                            start: 'top 85%',
                            toggleActions: 'play none none reverse',
                        },
                    }
                );
            }

            // 6. CTA BANNER — Apple Expanding Banner (scale 0.93 -> 1.0, scrub: 0.8)
            const ctaBanner = root.querySelector('.about-cta-scrub');
            if (ctaBanner) {
                gsap.fromTo(
                    ctaBanner,
                    { scale: 0.93, y: 28, opacity: 0.55 },
                    {
                        scale: 1,
                        y: 0,
                        opacity: 1,
                        ease: 'none',
                        scrollTrigger: {
                            trigger: ctaBanner,
                            start: 'top 95%',
                            end: 'center 58%',
                            scrub: 0.8,
                        },
                    }
                );
            }

            return () => {
                if (collageObserver) collageObserver.disconnect();
            };
        }, root);
    });

    // ------------------------------------------------------------------
    // MOBILE & TABLET (max-width: 1023px): Parallax & Scrubbing Ringan untuk Sentuh (Tanpa Pinning)
    // ------------------------------------------------------------------
    aboutMM.add('(max-width: 1023px) and (prefers-reduced-motion: no-preference)', () => {
        aboutCtx = gsap.context(() => {
            let mobileCollageObserver = null;

            // 1. HERO SECTION — Masked reveal + Parallax ringan (scrub: 0.6)
            const heroSection = root.querySelector('#about-hero-section');
            if (heroSection) {
                const maskLines = heroSection.querySelectorAll('.about-hero-mask-line');
                if (maskLines.length) {
                    gsap.fromTo(
                        maskLines,
                        { yPercent: 105, opacity: 0 },
                        {
                            yPercent: 0,
                            opacity: 1,
                            duration: 0.75,
                            stagger: 0.1,
                            ease: 'power3.out',
                        }
                    );
                }

                const heroIntros = heroSection.querySelectorAll('.about-hero-intro');
                if (heroIntros.length) {
                    gsap.fromTo(
                        heroIntros,
                        { y: 16, opacity: 0 },
                        {
                            y: 0,
                            opacity: 1,
                            duration: 0.6,
                            stagger: 0.08,
                            delay: 0.18,
                            ease: 'power2.out',
                        }
                    );
                }

                const heroCopy = heroSection.querySelector('.about-hero-copy');
                if (heroCopy) {
                    gsap.to(heroCopy, {
                        y: -24,
                        opacity: 0.35,
                        ease: 'none',
                        scrollTrigger: {
                            trigger: heroSection,
                            start: 'top top',
                            end: 'bottom 25%',
                            scrub: 0.6,
                        },
                    });
                }

                const heroCollage = heroSection.querySelector('.about-hero-collage');
                if (heroCollage) {
                    gsap.to(heroCollage, {
                        yPercent: 12,
                        ease: 'none',
                        scrollTrigger: {
                            trigger: heroSection,
                            start: 'top top',
                            end: 'bottom top',
                            scrub: 0.6,
                        },
                    });
                }

                const bindMobileParallax = (scope) => {
                    scope.querySelectorAll('[data-about-parallax-layer]:not([data-gsap-bound])').forEach((layer) => {
                        layer.dataset.gsapBound = '1';
                        const depth = parseFloat(layer.dataset.aboutParallaxLayer || '0') * 0.45;
                        gsap.to(layer, {
                            y: depth,
                            ease: 'none',
                            scrollTrigger: {
                                trigger: heroSection,
                                start: 'top top',
                                end: 'bottom top',
                                scrub: 0.6,
                            },
                        });
                    });

                    scope.querySelectorAll('[data-about-parallax-img]:not([data-gsap-bound])').forEach((img) => {
                        img.dataset.gsapBound = '1';
                        const container = img.closest('[data-about-parallax-wrap]') || img.parentElement;
                        gsap.fromTo(
                            img,
                            { yPercent: -6, scale: 1.08 },
                            {
                                yPercent: 6,
                                scale: 1.0,
                                ease: 'none',
                                scrollTrigger: {
                                    trigger: container,
                                    start: 'top bottom',
                                    end: 'bottom top',
                                    scrub: true,
                                },
                            }
                        );
                    });
                };

                bindMobileParallax(root);

                mobileCollageObserver = new MutationObserver(() => {
                    if (aboutCtx) {
                        aboutCtx.add(() => bindMobileParallax(heroSection));
                        ScrollTrigger.refresh();
                    }
                    if (heroSection.querySelector('[data-about-parallax-layer]')) {
                        mobileCollageObserver.disconnect();
                    }
                });
                if (!heroSection.querySelector('[data-about-parallax-layer]')) {
                    mobileCollageObserver.observe(heroSection, { childList: true, subtree: true });
                }
            }

            // Inner parallax gambar di luar hero (bila ada)
            root.querySelectorAll('[data-about-parallax-img]:not([data-gsap-bound])').forEach((img) => {
                img.dataset.gsapBound = '1';
                const container = img.closest('[data-about-parallax-wrap]') || img.parentElement;
                gsap.fromTo(
                    img,
                    { yPercent: -6, scale: 1.08 },
                    {
                        yPercent: 6,
                        scale: 1.0,
                        ease: 'none',
                        scrollTrigger: {
                            trigger: container,
                            start: 'top bottom',
                            end: 'bottom top',
                            scrub: true,
                        },
                    }
                );
            });

            // 2. PROFIL PERUSAHAAN — Text-highlight scrub ringan & parallax kartu
            const profileSectionMobile = root.querySelector('#about-profile-section');
            if (profileSectionMobile) {
                const highlightMobile = profileSectionMobile.querySelector('.about-highlight-text');
                if (highlightMobile) {
                    const words = splitTextIntoWords(highlightMobile, 'about-hw');
                    if (words.length) {
                        gsap.set(words, { opacity: 0.25 });
                        gsap.to(words, {
                            opacity: 1,
                            ease: 'none',
                            stagger: 0.08,
                            scrollTrigger: {
                                trigger: highlightMobile,
                                start: 'top 86%',
                                end: 'bottom 58%',
                                scrub: 0.6,
                            },
                        });
                    }
                }

                const profileCardMobile = profileSectionMobile.querySelector('.about-profile-card');
                if (profileCardMobile) {
                    gsap.fromTo(
                        profileCardMobile,
                        { y: 20, scale: 0.97 },
                        {
                            y: -12,
                            scale: 1,
                            ease: 'none',
                            scrollTrigger: {
                                trigger: profileCardMobile,
                                start: 'top bottom',
                                end: 'bottom top',
                                scrub: 0.7,
                            },
                        }
                    );
                }
            }

            // 3. VISI & MISI — Teks Visi scrub cepat & kartu Misi 01–03 scrub ringkas (tanpa sticky/pinning)
            const vmSectionMobile = root.querySelector('#about-visi-misi-section');
            if (vmSectionMobile) {
                const visiQuoteMobile = vmSectionMobile.querySelector('.about-visi-quote-text');
                const visiWordsMobile = visiQuoteMobile ? splitTextIntoWords(visiQuoteMobile, 'visi-word') : [];
                if (visiWordsMobile.length) {
                    gsap.set(visiWordsMobile, { opacity: 0.05, y: 6 });
                    gsap.to(visiWordsMobile, {
                        opacity: 1,
                        y: 0,
                        ease: 'none',
                        stagger: 0.08,
                        scrollTrigger: {
                            trigger: visiQuoteMobile,
                            start: 'top 85%',
                            end: 'bottom 55%',
                            scrub: 0.6,
                        },
                    });
                }

                const accentLineMobile = vmSectionMobile.querySelector('.about-visi-accent-line');
                if (accentLineMobile) {
                    gsap.set(accentLineMobile, { scaleY: 0, transformOrigin: 'top center' });
                    gsap.to(accentLineMobile, {
                        scaleY: 1,
                        ease: 'none',
                        scrollTrigger: {
                            trigger: visiQuoteMobile || vmSectionMobile,
                            start: 'top 85%',
                            end: 'bottom 55%',
                            scrub: 0.6,
                        },
                    });
                }

                const quoteMarkMobile = vmSectionMobile.querySelector('.about-visi-watermark');
                if (quoteMarkMobile) {
                    gsap.fromTo(
                        quoteMarkMobile,
                        { yPercent: -10 },
                        {
                            yPercent: 10,
                            ease: 'none',
                            scrollTrigger: {
                                trigger: vmSectionMobile,
                                start: 'top bottom',
                                end: 'bottom top',
                                scrub: true,
                            },
                        }
                    );
                }

                // Kartu Misi (01–03): scroll-scrubbed entrance + sorotan fokus halus
                vmSectionMobile.querySelectorAll('.about-misi-card').forEach((card) => {
                    gsap.fromTo(
                        card,
                        { opacity: 0.25, y: 24, scale: 0.97 },
                        {
                            opacity: 1,
                            y: 0,
                            scale: 1,
                            ease: 'none',
                            scrollTrigger: {
                                trigger: card,
                                start: 'top 88%',
                                end: 'top 56%',
                                scrub: 0.6,
                            },
                        }
                    );

                    ScrollTrigger.create({
                        trigger: card,
                        start: 'top 66%',
                        end: 'bottom 34%',
                        onToggle: (self) => {
                            card.classList.toggle('is-misi-active', self.isActive);
                        },
                    });
                });
            }

            // 4. NILAI PERUSAHAAN (MIKA) — Scroll-scrubbed & watermark parallax ringan tanpa pinning/sticky
            const mikaCardsMobile = Array.from(root.querySelectorAll('.about-mika-step-card'));
            mikaCardsMobile.forEach((card) => {
                gsap.fromTo(
                    card,
                    { opacity: 0.3, y: 24, scale: 0.97 },
                    {
                        opacity: 1,
                        y: 0,
                        scale: 1,
                        ease: 'none',
                        scrollTrigger: {
                            trigger: card,
                            start: 'top 90%',
                            end: 'top 58%',
                            scrub: 0.6,
                        },
                    }
                );

                const watermarkMobile = card.querySelector('.mika-watermark');
                if (watermarkMobile) {
                    gsap.fromTo(
                        watermarkMobile,
                        { yPercent: -14 },
                        {
                            yPercent: 14,
                            ease: 'none',
                            scrollTrigger: {
                                trigger: card,
                                start: 'top bottom',
                                end: 'bottom top',
                                scrub: true,
                            },
                        }
                    );
                }

                ScrollTrigger.create({
                    trigger: card,
                    start: 'top 66%',
                    end: 'bottom 34%',
                    onToggle: (self) => {
                        card.classList.toggle('is-step-active', self.isActive);
                    },
                });
            });

            // 5. Heading, Unit Bisnis, Kontak & elemen reveal ringan
            const revealTargets = root.querySelectorAll(
                '.about-scrub-heading, .about-profile-reveal, .about-unit-card, .about-contact-card'
            );
            revealTargets.forEach((el) => {
                gsap.fromTo(
                    el,
                    { y: 18, opacity: 0 },
                    {
                        y: 0,
                        opacity: 1,
                        duration: 0.55,
                        ease: 'power2.out',
                        scrollTrigger: {
                            trigger: el,
                            start: 'top 92%',
                            toggleActions: 'play none none none',
                        },
                    }
                );
            });

            // 6. CTA BANNER — Expanding scrub ringan di mobile
            const ctaMobile = root.querySelector('.about-cta-scrub');
            if (ctaMobile) {
                gsap.fromTo(
                    ctaMobile,
                    { scale: 0.95, y: 18, opacity: 0.55 },
                    {
                        scale: 1,
                        y: 0,
                        opacity: 1,
                        ease: 'none',
                        scrollTrigger: {
                            trigger: ctaMobile,
                            start: 'top 94%',
                            end: 'center 62%',
                            scrub: 0.6,
                        },
                    }
                );
            }

            // Count-up KPI ringan pada mobile
            root.querySelectorAll('[data-about-count]').forEach((statCounter) => {
                const targetVal = parseInt(statCounter.dataset.aboutCount || '0', 10);
                const startVal = parseInt(statCounter.dataset.aboutStart || '0', 10);
                const suffix = statCounter.dataset.aboutSuffix || '';
                const counterObj = { val: startVal };
                gsap.to(counterObj, {
                    val: targetVal,
                    duration: 1.15,
                    ease: 'power2.out',
                    scrollTrigger: {
                        trigger: statCounter,
                        start: 'top 92%',
                        toggleActions: 'play none none none',
                    },
                    onUpdate: () => {
                        statCounter.textContent = `${Math.round(counterObj.val)}${suffix}`;
                    },
                });
            });

            return () => {
                if (mobileCollageObserver) mobileCollageObserver.disconnect();
            };
        }, root);
    });

    // Segarkan posisi ScrollTrigger setelah animate-page-fade selesai & gambar termuat
    refreshTimer = setTimeout(() => {
        ScrollTrigger.refresh();
    }, 650);

    loadRefreshHandler = () => ScrollTrigger.refresh();
    window.addEventListener('load', loadRefreshHandler, { once: true });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAboutScroll);
} else {
    initAboutScroll();
}

document.addEventListener('livewire:navigated', initAboutScroll);
document.addEventListener('livewire:navigating', destroyAboutScroll);
