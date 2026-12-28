<div x-data="{
    showRejectClientModal: false,
    isSubmittingReject: false,
    rejectReasonInput: '',
    openRejectClientModal() {
        this.isSubmittingReject = false;
        this.showRejectClientModal = true;
    },
    closeRejectClientModal() {
        if (this.isSubmittingReject) return;
        this.showRejectClientModal = false;
        if (this.$wire.showRejectModal) {
            this.$wire.set('showRejectModal', false);
        }
    },
    async submitRejectClientModal() {
        if (this.isSubmittingReject) return;
        this.isSubmittingReject = true;
        try {
            const ok = await this.$wire.rejectOfferingDirect(this.rejectReasonInput);
            if (ok) {
                this.showRejectClientModal = false;
                this.rejectReasonInput = '';
            }
        } finally {
            this.isSubmittingReject = false;
        }
    }
}">
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-5">
    <!-- Header Card -->
    <div class="relative overflow-hidden bg-white dark:bg-[#0D1527] rounded-2xl shadow-sm border border-slate-200/80 dark:border-[#1D2E54] border-l-4 border-l-emerald-600 dark:border-l-emerald-600 p-5 sm:p-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1.5">
                <a href="{{ route('profile', ['tab' => 'riwayat']) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-600 dark:text-emerald-400 hover:underline">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                    </svg>
                    <span>Kembali ke Riwayat Lamaran</span>
                </a>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Offering Letter</h1>
                    <span class="px-2.5 py-0.5 rounded-lg text-[11px] font-mono font-semibold bg-slate-100 dark:bg-[#14203A] text-slate-700 dark:text-[#93A5C9] border border-slate-200 dark:border-[#1D2E54]">
                        {{ $offeringLetter->letter_number }}
                    </span>
                </div>
                <p class="text-xs text-slate-500 dark:text-[#93A5C9] font-medium">
                    {{ $offeringLetter->jobApplication?->job?->company?->name ?? config('app.name') }} &bull; {{ $offeringLetter->position_title }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                @php
                    $statusBadge = match(true) {
                        $offeringLetter->status === 'accepted' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-700/60',
                        $offeringLetter->status === 'rejected' => 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60',
                        $offeringLetter->isExpired() || $offeringLetter->status === 'expired' => 'bg-slate-100 text-slate-600 border-slate-300 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
                        default => 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60',
                    };
                @endphp
                <span class="px-3 py-1.5 text-xs font-bold rounded-full border {{ $statusBadge }}">
                    {{ $offeringLetter->status_label }}
                </span>

                @if ($offeringLetter->status === 'accepted')
                    <a href="{{ route('offering_letter.download', ['id' => $offeringLetter->id, 'download' => 1]) }}" target="_blank"
                       class="inline-flex items-center gap-2 px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white dark:bg-emerald-700 dark:hover:bg-emerald-800 dark:text-white text-xs font-bold rounded-xl shadow-sm transition">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span>Download PDF Final</span>
                    </a>
                @endif
            </div>
        </div>
    </div>

    @if (! empty($flashSuccess))
        <div wire:key="ol-view-flash-ok-{{ hrtime(true) }}"
             x-data="{ show: true }"
             x-init="setTimeout(() => show = false, 5000)"
             x-show="show"
             x-transition.opacity.duration.300ms
             class="flex items-center justify-between gap-3 p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-700/60 text-emerald-700 dark:text-emerald-300 text-xs font-semibold shadow-xs">
            <div class="flex items-center gap-3">
                <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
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
        <div wire:key="ol-view-flash-err-{{ hrtime(true) }}"
             x-data="{ show: true }"
             x-init="setTimeout(() => show = false, 6000)"
             x-show="show"
             x-transition.opacity.duration.300ms
             class="flex items-center justify-between gap-3 p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900 text-rose-700 dark:text-rose-300 text-xs font-semibold shadow-xs">
            <div class="flex items-center gap-3">
                <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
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

    @if (!empty($offeringLetter->rendered_content))
        @php
            $tpl = $offeringLetter->template;
            $tplSettings = $tpl?->settings ?? [];
            $tplHeaderHtml = (!empty($tplSettings['showHeader']) && !empty($tpl?->header_html)) ? $tpl->header_html : '';
            $tplFooterHtml = (!empty($tplSettings['showFooter']) && !empty($tpl?->footer_html)) ? $tpl->footer_html : '';
            $tplPageWidth = (float) ($tplSettings['pageWidthCm'] ?? 21);
            $tplPageHeight = (float) ($tplSettings['pageHeightCm'] ?? 29.7);
            $tplMarginTop = (float) ($tplSettings['marginTop'] ?? 2.54);
            $tplMarginBottom = (float) ($tplSettings['marginBottom'] ?? 2.54);
            $tplMarginLeft = (float) ($tplSettings['marginLeft'] ?? 2.54);
            $tplMarginRight = (float) ($tplSettings['marginRight'] ?? 2.54);
            $tplLineSpacing = $tplSettings['lineSpacing'] ?? '1.15';
            $tplPageNumberPos = $tplSettings['pageNumberPos'] ?? 'none';
            $tplHasHeader = !empty($tplHeaderHtml) || $tplPageNumberPos === 'top';
            $tplHasFooter = !empty($tplFooterHtml) || $tplPageNumberPos === 'bottom';

            $viewAdminSigUrl = !empty($offeringLetter->admin_signature_path)
                ? asset('storage/' . ltrim($offeringLetter->admin_signature_path, '/'))
                : null;
            $viewCandidateSigUrl = !empty($offeringLetter->signature_path)
                ? asset('storage/' . ltrim($offeringLetter->signature_path, '/'))
                : null;

            // Remove editor placeholder red text color so applicant sees clean formal typography
            $viewRenderedHtml = preg_replace(
                '/color:\s*(?:#dc2626|rgb\(\s*220,\s*38,\s*38\s*\))\s*;?/i',
                'color: #111827;',
                $offeringLetter->rendered_content
            ) ?? $offeringLetter->rendered_content;
            // Preserve empty paragraphs created in TipTap so blank lines do not collapse
            $viewRenderedHtml = preg_replace('/<p(\b[^>]*)>\s*<\/p>/i', '<p$1>&nbsp;</p>', $viewRenderedHtml) ?? $viewRenderedHtml;
            $viewSigIdx = 0;
            $viewAdminInjected = false;
            $viewCandInjected = false;
            $viewHandledStructuredGrid = false;
            $renderViewSigSpan = fn (?string $sigUrl): string => $sigUrl
                ? '<span class="ol-sig-box" style="display: block; position: relative; height: 90px; padding: 4px 0; box-sizing: border-box; text-align: center; overflow: visible;"><img src="' . e($sigUrl) . '" alt="Tanda Tangan" style="position: absolute; left: 50%; top: 50%; transform: translate(-50%, -50%) scale(1.3); transform-origin: center; height: 105px; max-height: 115px; max-width: 280px; width: auto; object-fit: contain; display: block; mix-blend-mode: multiply; pointer-events: none;"></span>'
                : '<span class="ol-sig-box" style="display: block; height: 90px; padding: 4px 0; box-sizing: border-box;">&nbsp;</span>';

            if (preg_match('/<tr\b[^>]*data-sig-row="space"[^>]*>/i', $viewRenderedHtml)) {
                $viewHandledStructuredGrid = true;
                $viewRenderedHtml = preg_replace_callback(
                    '/(<tr\b[^>]*data-sig-row="space"[^>]*>)(.*?)(<\/tr>)/is',
                    function ($rowMatch) use (&$viewAdminInjected, &$viewCandInjected, $viewAdminSigUrl, $viewCandidateSigUrl) {
                        $cellIdx = 0;
                        $cellsHtml = preg_replace_callback(
                            '/(<td\b[^>]*>)(.*?)(<\/td>)/is',
                            function ($cellMatch) use (&$cellIdx, &$viewAdminInjected, &$viewCandInjected, $viewAdminSigUrl, $viewCandidateSigUrl) {
                                $idx = $cellIdx++;
                                $sigUrl = $idx === 0 ? $viewAdminSigUrl : ($idx === 1 ? $viewCandidateSigUrl : null);
                                if ($sigUrl) {
                                    if ($idx === 0) $viewAdminInjected = true;
                                    else $viewCandInjected = true;
                                    $img = '<img src="' . e($sigUrl) . '" alt="Tanda Tangan" style="height: 105px; max-height: 115px; max-width: 280px; width: auto; object-fit: contain; display: block; margin: -8px auto; transform: scale(1.3); transform-origin: center; mix-blend-mode: multiply; pointer-events: none;">';
                                    return $cellMatch[1] . $img . $cellMatch[3];
                                }
                                return $cellMatch[1] . '<p style="text-align: center;">&nbsp;</p>' . $cellMatch[3];
                            },
                            $rowMatch[2]
                        ) ?? $rowMatch[2];
                        return $rowMatch[1] . $cellsHtml . $rowMatch[3];
                    },
                    $viewRenderedHtml,
                    1
                ) ?? $viewRenderedHtml;
            }

            if (! $viewHandledStructuredGrid) {
                $wsNbsp = '(?:\s|&nbsp;|\x{00A0})*';
                $blankP = '<p\b[^>]*>(?:\s|<br\s*\/?>|&nbsp;|\x{00A0}|<\/?(?:span|strong|b|em|u)\b[^>]*>)*<\/p>' . $wsNbsp;
                $viewSigPattern = '/(?:'
                    . '(?:<br\s*\/?>' . $wsNbsp . ')*(<\/p>\s*)(?:' . $blankP . ')+(<p\b[^>]*>)(?:\s|<br\s*\/?>|&nbsp;|\x{00A0})*'
                    . '|'
                    . '(?:<br\s*\/?>' . $wsNbsp . '){2,}'
                    . ')((?:<(?:strong|b|span|u|em)\b[^>]*>' . $wsNbsp . ')*_{5,})/iu';
                $viewRenderedHtml = preg_replace_callback(
                    $viewSigPattern,
                    function ($m) use (&$viewSigIdx, &$viewAdminInjected, &$viewCandInjected, $viewAdminSigUrl, $viewCandidateSigUrl, $renderViewSigSpan) {
                        $idx = $viewSigIdx++;
                        if ($idx > 1) {
                            return $m[0];
                        }
                        $sigUrl = $idx === 0 ? $viewAdminSigUrl : $viewCandidateSigUrl;
                        if ($sigUrl) {
                            if ($idx === 0) $viewAdminInjected = true;
                            else $viewCandInjected = true;
                        }
                        return ($m[1] ?? '') . ($m[2] ?? '') . $renderViewSigSpan($sigUrl) . $m[3];
                    },
                    $viewRenderedHtml
                ) ?? $viewRenderedHtml;
                if (($viewAdminSigUrl && ! $viewAdminInjected) || ($viewCandidateSigUrl && ! $viewCandInjected)) {
                    $viewFallbackIdx = 0;
                    $viewRenderedHtml = preg_replace_callback(
                        '/((?:<(?:strong|b|span|u|em)\b[^>]*>\s*)*_{5,})/iu',
                        function ($m) use (&$viewFallbackIdx, &$viewAdminInjected, &$viewCandInjected, $viewAdminSigUrl, $viewCandidateSigUrl, $renderViewSigSpan) {
                            $idx = $viewFallbackIdx++;
                            if ($idx === 0 && ! $viewAdminInjected) {
                                if ($viewAdminSigUrl) $viewAdminInjected = true;
                                return $renderViewSigSpan($viewAdminSigUrl) . $m[1];
                            }
                            if ($idx === 1 && ! $viewCandInjected) {
                                if ($viewCandidateSigUrl) $viewCandInjected = true;
                                return $renderViewSigSpan($viewCandidateSigUrl) . $m[1];
                            }
                            return $m[0];
                        },
                        $viewRenderedHtml
                    ) ?? $viewRenderedHtml;
                }
            }
        @endphp

        <!-- Dokumen Offering Letter (1:1 sesuai Template Admin) -->
        <div class="w-full overflow-hidden" x-data="{
            pageWidthCm: @js($tplPageWidth),
            pageHeightCm: @js($tplPageHeight),
            marginTop: @js($tplMarginTop),
            marginBottom: @js($tplMarginBottom),
            marginLeft: @js($tplMarginLeft),
            marginRight: @js($tplMarginRight),
            lineSpacing: @js($tplLineSpacing),
            pageNumberPos: @js($tplPageNumberPos),
            showHeader: @js(!empty($tplHeaderHtml)),
            showFooter: @js(!empty($tplFooterHtml)),
            headerHtml: @js($tplHeaderHtml),
            footerHtml: @js($tplFooterHtml),
            headerHeightPx: 0,
            footerHeightPx: 0,
            pageCount: 1,
            pageGapCm: 0.6,
            scale: 1,
            scaledHeightPx: 0,
            _raf: null,

            cmToPx() { return 96 / 2.54; },
            effectiveMarginTopCm() {
                const base = Number(this.marginTop ?? 2.54);
                if (!this.showHeader && this.pageNumberPos !== 'top') return base;
                if (this.headerHeightPx > 0) return Math.max(base, +(this.headerHeightPx / this.cmToPx() + 0.1).toFixed(2));
                return Math.max(base, this.showHeader ? 3.7 : 1.0);
            },
            effectiveMarginBottomCm() {
                const base = Number(this.marginBottom ?? 2.54);
                if (!this.showFooter && this.pageNumberPos !== 'bottom') return base;
                if (this.footerHeightPx > 0) return Math.max(base, +(this.footerHeightPx / this.cmToPx() + 0.15).toFixed(2));
                return Math.max(base, this.showFooter ? 2.6 : 1.0);
            },
            paperStyle() {
                const w = Number(this.pageWidthCm) || 21;
                const h = Number(this.pageHeightCm) || 29.7;
                const g = Number(this.pageGapCm) || 0.6;
                const totalH = this.pageCount * h + Math.max(0, this.pageCount - 1) * g;
                return `width: ${w}cm; min-width: ${w}cm; min-height: ${totalH}cm; transform: scale(${this.scale}); transform-origin: top left;`;
            },
            bodyStyle() {
                return `padding: ${this.effectiveMarginTopCm()}cm ${this.marginRight}cm ${this.effectiveMarginBottomCm()}cm ${this.marginLeft}cm; font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; font-size: 11pt; color: #111827; line-height: ${this.lineSpacing || '1.15'};`;
            },
            extraPages() {
                if (this.pageCount <= 1) return [];
                return Array.from({ length: this.pageCount - 1 }, (_, i) => i + 2);
            },
            extraSheetStyle(pg) {
                const h = Number(this.pageHeightCm) || 29.7;
                const g = Number(this.pageGapCm) || 0.6;
                return `top: ${(pg - 1) * (h + g)}cm; height: ${h}cm;`;
            },
            updateScale() {
                const wrap = this.$refs.outerWrap;
                if (!wrap) return;
                const paperPx = (Number(this.pageWidthCm) || 21) * this.cmToPx();
                const avail = Math.max(260, wrap.clientWidth - 4);
                this.scale = Math.min(1, avail / paperPx);
                const totalH = (this.pageCount * (Number(this.pageHeightCm) || 29.7) + Math.max(0, this.pageCount - 1) * this.pageGapCm) * this.cmToPx();
                this.scaledHeightPx = Math.ceil(totalH * this.scale) + 12;
            },
            updateHeightsAndPaginate() {
                if (this.$refs.headerBox) this.headerHeightPx = this.$refs.headerBox.offsetHeight;
                if (this.$refs.footerBox) this.footerHeightPx = this.$refs.footerBox.offsetHeight;
                if (this._raf) cancelAnimationFrame(this._raf);
                this._raf = requestAnimationFrame(() => this.paginate());
            },
            paginate() {
                const stage = this.$refs.paper;
                const content = this.$refs.content;
                if (!stage || !content) return;
                const pxPerCm = this.cmToPx();
                const scale = this.scale || 1;
                const pageHPx = (Number(this.pageHeightCm) || 29.7) * pxPerCm;
                const gapPx = this.pageGapCm * pxPerCm;
                const stridePx = pageHPx + gapPx;
                const topPx = this.effectiveMarginTopCm() * pxPerCm;
                const bottomPx = this.effectiveMarginBottomCm() * pxPerCm;
                const usablePx = Math.max(40, pageHPx - topPx - bottomPx);

                const children = Array.from(content.children);
                for (const el of children) {
                    if (el.dataset.pgPushed) {
                        el.style.removeProperty('margin-top');
                        delete el.dataset.pgPushed;
                    }
                }

                const stageRect = stage.getBoundingClientRect();
                const pageBreakOffset = bottomPx + gapPx + topPx;
                let pendingBreakPage = null;
                let maxPage = 1;
                let prevBottom = null;

                for (const el of children) {
                    const rect = el.getBoundingClientRect();
                    let top = (rect.top - stageRect.top) / scale;
                    const elH = Math.max(rect.height / scale, 1);

                    if (el.hasAttribute('data-page-break')) {
                        const pg = Math.max(1, Math.floor(Math.max(0, top) / stridePx) + 1);
                        const pageStart = (pg - 1) * stridePx + topPx;
                        if (top > pageStart + 4) {
                            pendingBreakPage = pg + 1;
                            maxPage = Math.max(maxPage, pg + 1);
                        }
                        prevBottom = top + elH;
                        continue;
                    }

                    let targetTop = null;
                    if (pendingBreakPage !== null) {
                        const bt = (pendingBreakPage - 1) * stridePx + topPx;
                        if (bt > top + 0.5) targetTop = bt;
                        pendingBreakPage = null;
                    }

                    const effectiveTop = targetTop !== null ? targetTop : top;
                    const pg = Math.max(1, Math.floor(Math.max(0, effectiveTop) / stridePx) + 1);
                    const pageStart = (pg - 1) * stridePx + topPx;
                    const pageBottom = pageStart + usablePx;

                    if (effectiveTop < pageStart - 0.5) {
                        targetTop = pageStart;
                    } else if (effectiveTop + elH > pageBottom + 0.5 && (elH <= usablePx || effectiveTop > pageStart + 2)) {
                        targetTop = pageBottom + pageBreakOffset;
                    }

                    if (targetTop !== null && targetTop > top + 0.5) {
                        const exactMt = prevBottom !== null ? (targetTop - prevBottom) : (targetTop - top);
                        el.style.setProperty('margin-top', Math.max(0, exactMt).toFixed(1) + 'px', 'important');
                        el.dataset.pgPushed = '1';
                        const updatedRect = el.getBoundingClientRect();
                        top = (updatedRect.top - stageRect.top) / scale;
                    }

                    prevBottom = top + elH;
                    maxPage = Math.max(maxPage, Math.floor(Math.max(0, prevBottom - 1) / stridePx) + 1);
                }

                if (pendingBreakPage !== null) maxPage = Math.max(maxPage, pendingBreakPage);
                this.pageCount = Math.max(1, maxPage);
                this.updateScale();
            },
            init() {
                this.$nextTick(() => {
                    this.updateScale();
                    this.updateHeightsAndPaginate();
                    this.$refs.paper?.querySelectorAll('img').forEach(img => {
                        if (!img.complete) img.addEventListener('load', () => this.updateHeightsAndPaginate(), { once: true });
                    });
                    if (typeof ResizeObserver !== 'undefined') {
                        new ResizeObserver(() => this.updateScale()).observe(this.$refs.outerWrap);
                    }
                    window.addEventListener('resize', () => this.updateScale());
                });
            }
        }" x-ref="outerWrap">
            <div class="mx-auto relative" :style="'width: ' + Math.round(pageWidthCm * cmToPx() * scale) + 'px; height: ' + scaledHeightPx + 'px;'">
                <div x-ref="paper" :style="paperStyle()" class="relative ol-applicant-doc offering-paper">
                    {{-- Page 1 sheet --}}
                    <div class="offering-page absolute left-0 right-0 top-0 bg-white shadow-md rounded-sm border border-slate-200"
                         :style="'height: ' + pageHeightCm + 'cm;'">
                        @if ($tplHasHeader)
                            <div x-ref="headerBox" class="ol-hf-header" style="position: absolute; top: 0; left: 0; right: 0; padding: 0;">
                                @if ($tplPageNumberPos === 'top')
                                    <div style="padding: 0.15cm {{ $tplMarginRight }}cm 0.05cm {{ $tplMarginLeft }}cm;" class="ol-hf-page-num">Halaman 1</div>
                                @endif
                                @if (!empty($tplHeaderHtml))
                                    <div class="ol-hf-content">{!! $tplHeaderHtml !!}</div>
                                @endif
                            </div>
                        @endif
                        @if ($tplHasFooter)
                            <div x-ref="footerBox" class="ol-hf-footer" style="position: absolute; bottom: 0; left: 0; right: 0; padding: 0;">
                                @if ($tplPageNumberPos === 'bottom')
                                    <div style="padding: 0 {{ $tplMarginRight }}cm 0.12cm {{ $tplMarginLeft }}cm;" class="ol-hf-page-num">Halaman 1</div>
                                @endif
                                @if (!empty($tplFooterHtml))
                                    <div class="ol-hf-content">{!! $tplFooterHtml !!}</div>
                                @endif
                            </div>
                        @endif
                    </div>

                    {{-- Additional pages (2..N) --}}
                    <template x-for="pg in extraPages()" :key="'ol-pg-' + pg">
                        <div class="offering-page absolute left-0 right-0 bg-white shadow-md rounded-sm border border-slate-200"
                             :style="extraSheetStyle(pg)">
                            @if ($tplHasHeader)
                                <div class="ol-hf-header" style="position: absolute; top: 0; left: 0; right: 0; padding: 0;">
                                    @if ($tplPageNumberPos === 'top')
                                        <div style="padding: 0.15cm {{ $tplMarginRight }}cm 0.05cm {{ $tplMarginLeft }}cm;" class="ol-hf-page-num" x-text="'Halaman ' + pg"></div>
                                    @endif
                                    @if (!empty($tplHeaderHtml))
                                        <div class="ol-hf-content">{!! $tplHeaderHtml !!}</div>
                                    @endif
                                </div>
                            @endif
                            @if ($tplHasFooter)
                                <div class="ol-hf-footer" style="position: absolute; bottom: 0; left: 0; right: 0; padding: 0;">
                                    @if ($tplPageNumberPos === 'bottom')
                                        <div style="padding: 0 {{ $tplMarginRight }}cm 0.12cm {{ $tplMarginLeft }}cm;" class="ol-hf-page-num" x-text="'Halaman ' + pg"></div>
                                    @endif
                                    @if (!empty($tplFooterHtml))
                                        <div class="ol-hf-content">{!! $tplFooterHtml !!}</div>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </template>

                    {{-- Body Content --}}
                    <div :style="bodyStyle()" class="relative z-10 box-border">
                        <div x-ref="content" class="ol-doc-body">
                            {!! $viewRenderedHtml !!}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <style>
            .ol-applicant-doc {
                color: #0f172a;
            }
            .ol-applicant-doc .ol-hf-content p { margin: 0; }
            .ol-applicant-doc .ol-hf-content img { width: 100%; max-width: 100%; height: auto; display: block; filter: none !important; }
            .ol-applicant-doc .ol-hf-page-num {
                font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
                font-size: 8.5pt;
                color: #6b7280;
                text-align: right;
                line-height: 1.2;
            }
            .ol-applicant-doc .ol-doc-body { background-color: #ffffff; color: #0f172a; }
            .ol-applicant-doc .ol-doc-body h1 { font-size: 1.75rem; font-weight: 700; line-height: 1.25; margin: 0.75rem 0; }
            .ol-applicant-doc .ol-doc-body h2 { font-size: 1.375rem; font-weight: 700; line-height: 1.25; margin: 0.65rem 0; }
            .ol-applicant-doc .ol-doc-body h3 { font-size: 1.125rem; font-weight: 600; line-height: 1.25; margin: 0.5rem 0; }
            .ol-applicant-doc .ol-doc-body p { margin: 0.4rem 0; }
            .ol-applicant-doc .ol-doc-body ul { list-style-type: disc; padding-left: 1.5rem; margin: 0.5rem 0; }
            .ol-applicant-doc .ol-doc-body ol { list-style-type: decimal; padding-left: 1.5rem; margin: 0.5rem 0; }
            .ol-applicant-doc .ol-doc-body li p { margin: 0.1rem 0; }
            .ol-applicant-doc .ol-doc-body table { border-collapse: collapse; width: 100%; margin: 0.65rem 0; background-color: #ffffff !important; }
            .ol-applicant-doc .ol-doc-body td, .ol-applicant-doc .ol-doc-body th { border: 1px solid #cbd5e1; padding: 5px 10px; vertical-align: top; color: #0f172a; background-color: #ffffff; }
            .ol-applicant-doc .ol-doc-body td p, .ol-applicant-doc .ol-doc-body th p { margin: 0; }
            .ol-applicant-doc .ol-doc-body th { background-color: #f8fafc; font-weight: 600; }
            .ol-applicant-doc .ol-doc-body table[data-sig-grid] { width: 100%; table-layout: fixed; border-collapse: separate; border-spacing: 12px 0; margin-top: 1.25rem; background-color: #ffffff !important; }
            .ol-applicant-doc .ol-doc-body table[data-sig-grid] td, .ol-applicant-doc .ol-doc-body table[data-sig-grid] th { border: none !important; padding: 6px 12px !important; background-color: #ffffff !important; color: #0f172a !important; width: 50%; text-align: center !important; vertical-align: top; }
            .ol-applicant-doc .ol-doc-body table[data-sig-grid] tr[data-sig-row="header"] td { vertical-align: top; padding-bottom: 6px !important; color: #0f172a !important; }
            .ol-applicant-doc .ol-doc-body table[data-sig-grid] tr[data-sig-row="space"] td { height: 96px; vertical-align: middle !important; text-align: center !important; padding: 6px 12px !important; overflow: visible; background-color: #ffffff !important; border: 1px solid #cbd5e1 !important; border-radius: 6px; }
            .ol-applicant-doc .ol-doc-body table[data-sig-grid] tr[data-sig-row="space"] td img { height: 105px; max-height: 115px; max-width: 280px; width: auto; object-fit: contain; display: block; margin: -8px auto; transform: scale(1.3); transform-origin: center; mix-blend-mode: multiply; filter: none !important; }
            .ol-applicant-doc .ol-doc-body table[data-sig-grid] tr[data-sig-row="name"] td { vertical-align: top; padding-top: 8px !important; color: #0f172a !important; }
            .ol-applicant-doc .ol-doc-body table[data-sig-grid] tr[data-sig-row="name"] td p { width: 82%; margin: 0 auto !important; border-top: 1px solid #0f172a; padding-top: 6px; text-align: center; color: #0f172a !important; }
            .ol-applicant-doc .ol-doc-body img { max-width: 100%; height: auto; filter: none !important; }
            .ol-applicant-doc .ol-doc-body a { color: #2563eb; text-decoration: underline; cursor: pointer; }
            .ol-applicant-doc .ol-doc-body a:hover { color: #1d4ed8; }
            .ol-applicant-doc .ol-doc-body hr { border: 0; border-top: 1px solid #cbd5e1; margin: 0.75rem 0; }
            .ol-applicant-doc .ol-doc-body .page-break,
            .ol-applicant-doc .ol-doc-body [data-page-break] {
                height: 0;
                margin: 0;
                padding: 0;
                border: 0;
                visibility: hidden;
            }
        </style>
    @else
        <!-- Bagian 1: Ringkasan Penawaran Kerja -->
        <div class="bg-white dark:bg-[#0D1527] rounded-2xl border border-slate-200/80 dark:border-[#1D2E54] p-5 sm:p-6 shadow-sm space-y-5">
        <div class="flex items-start gap-3 border-b border-slate-100 dark:border-[#1D2E54] pb-4">
            <span class="w-6 h-6 rounded-lg bg-emerald-50 dark:bg-[#14203A] border border-emerald-200 dark:border-[#1D2E54] text-emerald-700 dark:text-emerald-400 text-xs font-extrabold flex items-center justify-center shrink-0 mt-0.5">1</span>
            <div>
                <h2 class="text-base sm:text-lg font-bold text-slate-900 dark:text-white leading-snug">Ringkasan Penawaran Kerja</h2>
                <p class="text-xs text-slate-500 dark:text-[#93A5C9] mt-0.5">Harap periksa seluruh rincian posisi, kompensasi, dan jadwal mulai kerja Anda di bawah ini.</p>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
            <div class="p-3.5 rounded-xl bg-slate-50/80 dark:bg-[#14203A]/70 border border-slate-200/70 dark:border-[#1D2E54]">
                <p class="text-[10.5px] font-bold uppercase tracking-wider text-slate-400 dark:text-[#93A5C9]">Posisi / Jabatan</p>
                <p class="text-sm font-bold text-slate-900 dark:text-white mt-1">{{ $offeringLetter->position_title }}</p>
            </div>
            <div class="p-3.5 rounded-xl bg-slate-50/80 dark:bg-[#14203A]/70 border border-slate-200/70 dark:border-[#1D2E54]">
                <p class="text-[10.5px] font-bold uppercase tracking-wider text-slate-400 dark:text-[#93A5C9]">Departemen</p>
                <p class="text-sm font-bold text-slate-900 dark:text-white mt-1">{{ $offeringLetter->department ?: '-' }}</p>
            </div>
            <div class="p-3.5 rounded-xl bg-emerald-50/80 dark:bg-emerald-950/30 border border-emerald-200/80 dark:border-emerald-800/50">
                <p class="text-[10.5px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-300">Gaji Pokok</p>
                <p class="text-sm font-extrabold text-emerald-700 dark:text-emerald-400 mt-1">Rp {{ number_format($offeringLetter->salary_amount, 0, ',', '.') }} / bulan</p>
            </div>
            <div class="p-3.5 rounded-xl bg-slate-50/80 dark:bg-[#14203A]/70 border border-slate-200/70 dark:border-[#1D2E54]">
                <p class="text-[10.5px] font-bold uppercase tracking-wider text-slate-400 dark:text-[#93A5C9]">Status Hubungan Kerja</p>
                <p class="text-sm font-bold text-slate-900 dark:text-white mt-1">{{ $offeringLetter->employee_type_label }}</p>
            </div>
            <div class="p-3.5 rounded-xl bg-slate-50/80 dark:bg-[#14203A]/70 border border-slate-200/70 dark:border-[#1D2E54]">
                <p class="text-[10.5px] font-bold uppercase tracking-wider text-slate-400 dark:text-[#93A5C9]">Tanggal Mulai Kerja</p>
                <p class="text-sm font-bold text-slate-900 dark:text-white mt-1">{{ $offeringLetter->join_date->copy()->locale('id')->translatedFormat('d F Y') }}</p>
            </div>
            @if ($offeringLetter->effective_employee_type !== 'permanent' && $offeringLetter->contract_end_date)
                <div class="p-3.5 rounded-xl bg-slate-50/80 dark:bg-[#14203A]/70 border border-slate-200/70 dark:border-[#1D2E54]">
                    <p class="text-[10.5px] font-bold uppercase tracking-wider text-slate-400 dark:text-[#93A5C9]">Berakhir Kontrak / Periode</p>
                    <p class="text-sm font-bold text-slate-900 dark:text-white mt-1">
                        {{ $offeringLetter->contract_end_date->copy()->locale('id')->translatedFormat('d F Y') }}
                        @if ($offeringLetter->contract_duration_label)
                            <span class="text-xs font-normal text-slate-500 dark:text-[#93A5C9]">({{ $offeringLetter->contract_duration_label }})</span>
                        @endif
                    </p>
                </div>
            @endif
            <div class="p-3.5 rounded-xl bg-slate-50/80 dark:bg-[#14203A]/70 border border-slate-200/70 dark:border-[#1D2E54]">
                <p class="text-[10.5px] font-bold uppercase tracking-wider text-slate-400 dark:text-[#93A5C9]">Lokasi Kerja</p>
                <p class="text-sm font-bold text-slate-900 dark:text-white mt-1">{{ $offeringLetter->work_location ?: '-' }}</p>
            </div>
            <div class="p-3.5 rounded-xl bg-rose-50/70 dark:bg-rose-950/20 border border-rose-200/80 dark:border-rose-900/50">
                <p class="text-[10.5px] font-bold uppercase tracking-wider text-rose-600 dark:text-rose-400">Batas Waktu Konfirmasi</p>
                <p class="text-sm font-bold text-rose-700 dark:text-rose-300 mt-1">{{ $offeringLetter->expired_at->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y, H:i') }} WIB</p>
            </div>
        </div>

        @if ($offeringLetter->benefits || $offeringLetter->notes)
            <div class="grid grid-cols-1 {{ $offeringLetter->benefits && $offeringLetter->notes ? 'sm:grid-cols-2' : '' }} gap-3.5 pt-1">
                @if ($offeringLetter->benefits)
                    <div class="p-4 rounded-xl bg-slate-50/80 dark:bg-[#14203A]/50 border border-slate-200/70 dark:border-[#1D2E54]">
                        <p class="text-[10.5px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-300 mb-1.5">Tunjangan &amp; Benefit</p>
                        <p class="text-xs text-slate-700 dark:text-[#93A5C9] whitespace-pre-line leading-relaxed">{{ $offeringLetter->benefits }}</p>
                    </div>
                @endif
                @if ($offeringLetter->notes)
                    <div class="p-4 rounded-xl bg-amber-50/50 dark:bg-amber-950/20 border border-amber-200/60 dark:border-amber-900/40">
                        <p class="text-[10.5px] font-bold uppercase tracking-wider text-amber-700 dark:text-amber-300 mb-1.5">Catatan Tambahan</p>
                        <p class="text-xs text-slate-700 dark:text-[#93A5C9] whitespace-pre-line leading-relaxed">{{ $offeringLetter->notes }}</p>
                    </div>
                @endif
            </div>
        @endif
        @if ($offeringLetter->admin_signature_path)
            <div class="p-4 rounded-xl bg-slate-50/80 dark:bg-[#14203A]/50 border border-slate-200/70 dark:border-[#1D2E54] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <p class="text-[10.5px] font-bold uppercase tracking-wider text-slate-400 dark:text-[#93A5C9]">Diterbitkan &amp; Ditandatangani Oleh</p>
                    <p class="text-sm font-bold text-slate-900 dark:text-white mt-0.5">{{ $offeringLetter->creator?->name ?? 'Tim HR' }}</p>
                    <p class="text-[11px] text-slate-500 dark:text-[#93A5C9]">HRD / Manajemen &bull; {{ $offeringLetter->jobApplication?->job?->company?->name ?? config('app.name') }}</p>
                </div>
                <img src="{{ asset('storage/' . ltrim($offeringLetter->admin_signature_path, '/')) }}" alt="Tanda Tangan Perusahaan" class="h-24 bg-white rounded-xl border border-slate-300 p-2 self-start sm:self-center">
            </div>
        @endif
    </div>

    @endif

    @if ($offeringLetter->status === 'sent' && !$offeringLetter->isExpired())
        <!-- Bagian 2 & 3: Form Persetujuan & Tanda Tangan Digital -->
        <div class="bg-white dark:bg-[#0D1527] rounded-2xl border border-slate-200/80 dark:border-[#1D2E54] shadow-sm overflow-hidden">
            <div class="p-5 sm:p-6 space-y-6">
                <!-- Bagian 2: Konfirmasi Persetujuan -->
                @php
                    $totalChecklist = count($offeringLetter->checklist_items ?? []);
                @endphp
                <div class="space-y-3.5"
                     x-data="{
                        agreed: $wire.entangle('agreedItems'),
                        total: {{ $totalChecklist }},
                        get checkedCount() {
                            return Object.values(this.agreed || {}).filter(Boolean).length;
                        }
                     }">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-slate-100 dark:border-[#1D2E54]">
                        <div class="flex items-start gap-3">
                            <span class="w-6 h-6 rounded-lg bg-emerald-50 dark:bg-[#14203A] border border-emerald-200 dark:border-[#1D2E54] text-emerald-700 dark:text-emerald-400 text-xs font-extrabold flex items-center justify-center shrink-0 mt-0.5">2</span>
                            <div>
                                <h2 class="text-base sm:text-lg font-bold text-slate-900 dark:text-white leading-snug">Konfirmasi Persetujuan</h2>
                                <p class="text-xs text-slate-500 dark:text-[#93A5C9] mt-0.5">Baca dan centang seluruh poin persetujuan di bawah ini sebelum menandatangani.</p>
                            </div>
                        </div>
                        <span class="self-start sm:self-auto px-2.5 py-1 rounded-lg text-[11px] font-bold border transition-colors duration-75"
                              :class="checkedCount === total && total > 0 ? 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-700/60' : 'bg-slate-50 text-slate-600 border-slate-200 dark:bg-[#14203A] dark:text-[#93A5C9] dark:border-[#1D2E54]'"
                              x-text="checkedCount + ' / ' + total + ' disetujui'">
                            0 / {{ $totalChecklist }} disetujui
                        </span>
                    </div>

                    <div class="space-y-2.5">
                        @foreach ($offeringLetter->checklist_items ?? [] as $idx => $item)
                            <label wire:key="ol-chk-{{ $idx }}"
                                   class="flex items-center gap-3 p-3.5 rounded-xl border cursor-pointer transition-colors duration-75"
                                   :class="agreed[{{ $idx }}] ? 'border-emerald-300 dark:border-emerald-700/70 bg-emerald-50/50 dark:bg-emerald-950/20' : 'border-slate-200 dark:border-[#1D2E54] bg-slate-50/60 dark:bg-[#14203A]/40 hover:bg-slate-100/70 dark:hover:bg-[#14203A]'">
                                <input type="checkbox" x-model="agreed[{{ $idx }}]"
                                       class="w-4 h-4 rounded border-slate-300 dark:border-slate-600 text-emerald-600 focus:ring-emerald-500 cursor-pointer shrink-0">
                                <span class="text-xs sm:text-sm font-medium text-slate-800 dark:text-slate-200 leading-snug">{{ $item['question'] ?? '' }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('checklist')
                        <p class="text-xs text-rose-500 font-semibold">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Bagian 3: Tanda Tangan Digital -->
                <div class="space-y-4 pt-5 border-t border-slate-100 dark:border-[#1D2E54]">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-start gap-3">
                            <span class="w-6 h-6 rounded-lg bg-emerald-50 dark:bg-[#14203A] border border-emerald-200 dark:border-[#1D2E54] text-emerald-700 dark:text-emerald-400 text-xs font-extrabold flex items-center justify-center shrink-0 mt-0.5">3</span>
                            <div>
                                <h2 class="text-base sm:text-lg font-bold text-slate-900 dark:text-white leading-snug">Tanda Tangan Digital</h2>
                                <p class="text-xs text-slate-500 dark:text-[#93A5C9] mt-0.5">Gambar tanda tangan Anda pada kanvas di bawah atau unggah foto tanda tangan.</p>
                            </div>
                        </div>

                        <div class="inline-flex rounded-xl bg-slate-100 dark:bg-[#14203A] p-1 text-xs font-semibold border border-slate-200 dark:border-[#1D2E54] self-start sm:self-auto shrink-0">
                            <button type="button" wire:click="$set('signatureMode', 'draw')"
                                    class="px-3.5 py-1.5 rounded-lg transition cursor-pointer {{ $signatureMode === 'draw' ? 'bg-white dark:bg-[#0D1527] text-slate-900 dark:text-white shadow-xs' : 'text-slate-500 dark:text-[#93A5C9]' }}">
                                Gambar TTD
                            </button>
                            <button type="button" wire:click="$set('signatureMode', 'upload')"
                                    class="px-3.5 py-1.5 rounded-lg transition cursor-pointer {{ $signatureMode === 'upload' ? 'bg-white dark:bg-[#0D1527] text-slate-900 dark:text-white shadow-xs' : 'text-slate-500 dark:text-[#93A5C9]' }}">
                                Upload Foto TTD
                            </button>
                        </div>
                    </div>

                    @if ($signatureMode === 'draw')
                        <div wire:key="sig-mode-draw" wire:ignore x-data="{
                            pad: null,
                            loadError: false,
                            init() {
                                const setupPad = () => {
                                    const canvas = this.$refs.canvas;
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
                                        $wire.set('signatureData', this.pad.toDataURL('image/png'), false);
                                    });
                                };

                                if (typeof window.SignaturePad !== 'undefined') {
                                    this.$nextTick(() => setupPad());
                                    return;
                                }

                                let script = document.getElementById('signature-pad-cdn');
                                if (!script) {
                                    script = document.createElement('script');
                                    script.id = 'signature-pad-cdn';
                                    script.src = 'https://cdn.jsdelivr.net/npm/signature_pad@4.1.7/dist/signature_pad.umd.min.js';
                                    script.async = true;
                                    script.onload = () => this.$nextTick(() => setupPad());
                                    script.onerror = () => { this.loadError = true; };
                                    document.head.appendChild(script);
                                } else {
                                    script.addEventListener('load', () => this.$nextTick(() => setupPad()));
                                }
                            },
                            clear() {
                                if (this.pad) this.pad.clear();
                                $wire.set('signatureData', '', false);
                            }
                        }" class="space-y-2.5">
                            <div class="relative border-2 border-dashed border-slate-300 rounded-2xl bg-white overflow-hidden">
                                <canvas x-ref="canvas"
                                        style="cursor: url(&quot;data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='24' height='24' viewBox='0 0 24 24'%3E%3Cpath d='M3 21l3.75-.75L20.5 6.5a2.12 2.12 0 0 0-3-3L3.75 17.25L3 21z' fill='%230f172a' stroke='%23ffffff' stroke-width='1.6' stroke-linejoin='round'/%3E%3C/svg%3E&quot;) 3 21, default;"
                                        class="w-full h-52 sm:h-60 touch-none block"></canvas>
                                <div class="pointer-events-none absolute bottom-2.5 left-3.5 text-[10px] font-medium text-slate-400">
                                    Goreskan tanda tangan Anda di area ini
                                </div>
                            </div>
                            <template x-if="loadError">
                                <p class="text-xs text-amber-600">Gagal memuat kanvas tanda tangan. Silakan gunakan tab "Upload Foto TTD".</p>
                            </template>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[11px] text-slate-400 dark:text-[#93A5C9]">Pastikan tanda tangan jelas sebelum mengirim.</span>
                                <button type="button" @click="clear()" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-[#14203A] hover:text-rose-600 transition cursor-pointer">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                    <span>Hapus / Ulangi TTD</span>
                                </button>
                            </div>
                        </div>
                    @else
                        <div wire:key="sig-mode-upload" class="space-y-3 p-4 rounded-2xl border-2 border-dashed border-slate-300 dark:border-[#1D2E54] bg-slate-50/50 dark:bg-[#14203A]/40">
                            <input type="file" wire:model="signatureUpload" accept="image/png,image/jpeg,.png,.jpg,.jpeg"
                                   class="block w-full text-xs text-slate-500 dark:text-[#93A5C9] file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-600 file:text-white hover:file:bg-emerald-500 cursor-pointer">
                            <p class="text-[11px] text-slate-400 dark:text-[#93A5C9]">Format yang didukung: PNG, JPG, JPEG (maks. 2 MB).</p>

                            <div wire:loading wire:target="signatureUpload" class="flex items-center gap-2 text-xs font-semibold text-emerald-600 dark:text-emerald-400">
                                <svg class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <span>Mengunggah foto tanda tangan...</span>
                            </div>

                            @if ($signatureUpload && ! $errors->has('signatureUpload'))
                                @php
                                    $previewUrl = null;
                                    try {
                                        if (method_exists($signatureUpload, 'isPreviewable') && $signatureUpload->isPreviewable()) {
                                            $previewUrl = $signatureUpload->temporaryUrl();
                                        }
                                    } catch (\Throwable $e) {
                                        $previewUrl = null;
                                    }
                                @endphp
                                <div class="flex items-center gap-3 pt-1">
                                    @if ($previewUrl)
                                        <img src="{{ $previewUrl }}" alt="Preview TTD" class="h-24 border border-slate-300 rounded-xl p-1.5 bg-white">
                                    @endif
                                    <div class="text-xs space-y-1">
                                        <p class="font-semibold text-emerald-700 dark:text-emerald-400">Foto TTD siap dikirim</p>
                                        <button type="button" wire:click="$set('signatureUpload', null)" class="text-[11px] font-semibold text-rose-600 dark:text-rose-400 hover:underline cursor-pointer">
                                            Hapus &amp; Pilih Ulang
                                        </button>
                                    </div>
                                </div>
                            @endif
                            @error('signatureUpload') <p class="text-xs text-rose-500 font-medium">{{ $message }}</p> @enderror
                        </div>
                    @endif

                    @error('signature')
                        <p class="text-xs text-rose-500 font-semibold">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Action Footer -->
            <div class="px-5 sm:px-6 py-4 bg-slate-50/80 dark:bg-[#14203A]/50 border-t border-slate-200/80 dark:border-[#1D2E54] flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-between gap-3">
                <button type="button" @click="openRejectClientModal()"
                        class="px-4 py-2.5 text-xs font-bold rounded-xl border border-rose-300 dark:border-rose-800/60 bg-white dark:bg-[#0D1527] text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/30 transition cursor-pointer">
                    Tolak Penawaran
                </button>
                <button type="button" wire:click="acceptAndSign" wire:loading.attr="disabled"
                        class="px-6 py-2.5 text-xs font-bold rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white dark:bg-emerald-700 dark:hover:bg-emerald-800 dark:text-white shadow-md shadow-emerald-600/20 dark:shadow-emerald-950/40 disabled:opacity-60 transition cursor-pointer">
                    <span wire:loading.remove wire:target="acceptAndSign">Terima &amp; Kirim Tanda Tangan</span>
                    <span wire:loading wire:target="acceptAndSign">Menyimpan Tanda Tangan...</span>
                </button>
            </div>
        </div>
    @elseif ($offeringLetter->status === 'accepted')
        <div class="bg-emerald-50/70 dark:bg-emerald-950/20 border border-emerald-200 dark:border-emerald-800/60 rounded-2xl p-5 sm:p-6 space-y-3">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-emerald-100 dark:bg-emerald-900/50 text-emerald-600 dark:text-emerald-300 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-sm sm:text-base font-bold text-emerald-800 dark:text-emerald-300">Offering Letter Telah Ditandatangani</h3>
                    <p class="text-xs text-emerald-700 dark:text-emerald-300">
                        Ditandatangani pada {{ $offeringLetter->signed_at?->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y, H:i') }} WIB.
                    </p>
                </div>
            </div>
            @if ($offeringLetter->signature_path)
                <div class="h-32 bg-white rounded-xl border border-slate-300 overflow-hidden inline-flex items-center justify-center px-4 py-2">
                    <img src="{{ asset('storage/' . $offeringLetter->signature_path) }}" alt="Tanda Tangan Anda" class="h-full w-auto object-contain scale-125">
                </div>
            @endif
        </div>
    @elseif ($offeringLetter->status === 'rejected')
        <div class="bg-rose-50 dark:bg-rose-950/20 border border-rose-200 dark:border-rose-900/60 rounded-2xl p-5 sm:p-6 space-y-2">
            <h3 class="text-sm sm:text-base font-bold text-rose-800 dark:text-rose-300">Offering Letter Ditolak</h3>
            <p class="text-xs sm:text-sm text-rose-700 dark:text-rose-400">Alasan: {{ $offeringLetter->rejection_reason }}</p>
        </div>
    @else
        <div class="bg-slate-100 dark:bg-[#14203A] border border-slate-200 dark:border-[#1D2E54] rounded-2xl p-5 sm:p-6">
            <p class="text-xs sm:text-sm font-medium text-slate-600 dark:text-[#93A5C9]">Offering Letter ini telah kedaluwarsa atau belum dikirim.</p>
        </div>
    @endif
</div>

<!-- Reject Modal (Instant Alpine + Click Outside Close, Outside space-y-5) -->
<div x-show="showRejectClientModal || $wire.showRejectModal"
     style="display: none;"
     @click.self="closeRejectClientModal()"
     @keydown.escape.window="if (showRejectClientModal || $wire.showRejectModal) closeRejectClientModal()"
     class="fixed inset-0 !mt-0 z-[100] flex items-center justify-center bg-slate-950/60 backdrop-blur-xs p-4"
     role="dialog"
     aria-modal="true"
     aria-labelledby="modal-title-reject-ol">
    <div class="bg-white dark:bg-[#0D1527] border border-slate-200 dark:border-[#1D2E54] rounded-2xl max-w-md w-full overflow-hidden shadow-2xl">
        <div class="px-6 pt-5 pb-4 border-b border-slate-100 dark:border-[#1D2E54] flex items-center justify-between">
            <div>
                <h3 class="text-base font-bold text-slate-900 dark:text-white" id="modal-title-reject-ol">Tolak Penawaran</h3>
                <p class="text-xs text-slate-500 dark:text-[#93A5C9] mt-0.5">{{ $offeringLetter->letter_number }}</p>
            </div>
            <button type="button" @click="closeRejectClientModal()" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer">&times;</button>
        </div>

        <div class="p-6 space-y-3">
            <p class="text-xs text-slate-500 dark:text-[#93A5C9] leading-relaxed">
                Mohon berikan alasan penolakan atau catatan negosiasi agar tim HR dapat menindaklanjuti.
            </p>
            <textarea x-model="rejectReasonInput" rows="3"
                class="w-full rounded-xl bg-slate-50 dark:bg-[#14203A] border border-slate-300 dark:border-[#1D2E54] text-slate-900 dark:text-white text-xs p-3 focus:ring-2 focus:ring-rose-500 focus:outline-none resize-none"
                placeholder="Contoh: Gaji belum sesuai ekspektasi atau sudah menerima tawaran lain..."></textarea>
            @error('rejectionReason')
                <p class="text-xs text-rose-500 font-medium">{{ $message }}</p>
            @enderror
        </div>

        <div class="px-6 py-4 bg-slate-50 dark:bg-[#14203A]/50 border-t border-slate-200/80 dark:border-[#1D2E54] flex justify-end gap-2">
            <button type="button" @click="closeRejectClientModal()" :disabled="isSubmittingReject"
                class="px-4 py-2 text-xs font-semibold rounded-xl border border-slate-300 dark:border-[#1D2E54] bg-white dark:bg-[#0D1527] text-slate-700 dark:text-slate-300 cursor-pointer disabled:opacity-60">
                Batal
            </button>
            <button type="button" @click="submitRejectClientModal()" :disabled="isSubmittingReject"
                class="px-4 py-2 text-xs font-bold rounded-xl bg-rose-600 hover:bg-rose-500 text-white cursor-pointer disabled:opacity-60"
                x-text="isSubmittingReject ? 'Mengirim...' : 'Kirim Penolakan'">
                Kirim Penolakan
            </button>
        </div>
    </div>
</div>
</div>
