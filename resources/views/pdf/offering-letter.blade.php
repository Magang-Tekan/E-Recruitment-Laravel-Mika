<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Offering Letter - {{ $offeringLetter->letter_number }}</title>
@if (empty($offeringLetter->rendered_content))
    <style>
        @page {
            size: {{ $cssPageSize ?? '210mm 297mm' }};
            margin: 11mm 15mm 14mm 15mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 8.5pt;
            line-height: 1.42;
            color: #000000;
            background-color: #FFFFFF;
            margin: 0;
            padding: 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            border-spacing: 0;
        }

        p {
            margin: 0 0 6px 0;
        }

        /* Fixed Running Footer */
        .pdf-footer {
            position: fixed;
            bottom: -9mm;
            left: 0;
            right: 0;
            border-top: 1px solid #E2E8F0;
            padding-top: 4px;
            font-size: 6.8pt;
            color: #000000;
        }

        .pdf-footer-left {
            text-align: left;
        }

        .pdf-footer-right {
            text-align: right;
            font-family: 'DejaVu Sans Mono', monospace;
        }

        .page-num:after {
            content: counter(page);
        }

        /* Compact Corporate Letterhead (Kop Surat) */
        .letterhead-table {
            width: 100%;
            margin-bottom: 6px;
        }

        .brand-cell {
            width: 60%;
            vertical-align: middle;
            padding-right: 10px;
        }

        .brand-logo-cell {
            width: 1%;
            white-space: nowrap;
            vertical-align: middle;
            padding-right: 10px;
        }

        .company-logo {
            max-height: 46px;
            max-width: 130px;
            width: auto;
            height: auto;
            display: block;
        }

        .company-name {
            font-size: 11pt;
            font-weight: bold;
            color: #000000;
            letter-spacing: -0.2px;
            margin: 0;
            line-height: 1.2;
        }

        .company-contact {
            font-size: 6.8pt;
            color: #000000;
            line-height: 1.3;
            margin: 2px 0 0 0;
        }

        .doc-meta-cell {
            width: 40%;
            vertical-align: middle;
            text-align: right;
        }

        .doc-title {
            font-family: 'DejaVu Serif', serif;
            font-size: 13pt;
            font-weight: bold;
            color: #000000;
            line-height: 1.1;
            margin: 0 0 3px 0;
        }

        .doc-meta-line {
            font-size: 7.3pt;
            color: #000000;
            margin: 0 0 3px 0;
        }

        .doc-number {
            font-family: 'DejaVu Sans Mono', monospace;
            font-size: 7.5pt;
            font-weight: bold;
            color: #000000;
        }

        .status-tag {
            display: inline-block;
            padding: 1.5px 6px;
            font-size: 6.5pt;
            font-weight: bold;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            border-radius: 2px;
        }

        .status-accepted,
        .status-sent,
        .status-rejected,
        .status-neutral {
            background-color: #F8FAFC;
            color: #000000;
            border: 1px solid #000000;
        }

        /* Header Rule */
        .rule-table {
            width: 100%;
            margin-bottom: 10px;
        }

        .rule-accent {
            width: 64px;
            height: 2px;
            background-color: #000000;
            font-size: 1px;
            line-height: 1px;
        }

        .rule-main {
            height: 1.2px;
            background-color: #000000;
            font-size: 1px;
            line-height: 1px;
        }

        /* Compact 2-Column Addressee & Subject Strip */
        .correspondence-table {
            width: 100%;
            margin-bottom: 9px;
            background-color: #F8FAFC;
            border-left: 2.5px solid #000000;
        }

        .correspondence-table td {
            padding: 6px 10px;
            vertical-align: top;
        }

        .corr-left {
            width: 60%;
        }

        .corr-right {
            width: 40%;
            text-align: right;
            border-left: 1px solid #CBD5E1;
        }

        .corr-label {
            font-size: 6.8pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #000000;
            margin-bottom: 1px;
        }

        .addressee-name {
            font-size: 9.8pt;
            font-weight: bold;
            color: #000000;
            margin-bottom: 1px;
        }

        .addressee-meta {
            font-size: 7.3pt;
            color: #000000;
            margin: 0;
        }

        .subject-title {
            font-size: 8.2pt;
            font-weight: bold;
            color: #000000;
            margin-bottom: 1px;
        }

        .opening-copy {
            font-size: 8.5pt;
            color: #000000;
            margin-bottom: 9px;
            text-align: justify;
        }

        /* Executive 3-Column Highlights Band */
        .highlights-band {
            width: 100%;
            background-color: #F8FAFC;
            border-top: 2px solid #000000;
            border-bottom: 1px solid #CBD5E1;
            margin-bottom: 9px;
            page-break-inside: avoid;
        }

        .highlights-band td {
            width: 33.33%;
            padding: 7px 10px;
            vertical-align: top;
            border-right: 1px solid #E2E8F0;
        }

        .highlights-band td.last-col {
            border-right: none;
        }

        .hl-label {
            font-size: 6.6pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #000000;
            margin-bottom: 2px;
        }

        .hl-value {
            font-size: 9.2pt;
            font-weight: bold;
            color: #000000;
            line-height: 1.25;
        }

        .hl-value-accent {
            color: #000000;
            font-size: 9.6pt;
        }

        .hl-sub {
            font-size: 7pt;
            color: #000000;
            margin-top: 1px;
        }

        /* Section Title */
        .section-heading {
            font-size: 7.5pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.7px;
            color: #000000;
            border-bottom: 1px solid #000000;
            padding-bottom: 3px;
            margin: 8px 0 5px 0;
        }

        /* Hairline Details Table */
        .details-table {
            width: 100%;
            margin-bottom: 7px;
        }

        .details-table tr {
            page-break-inside: avoid;
        }

        .details-table td {
            padding: 4px 3px;
            border-bottom: 1px solid #E2E8F0;
            vertical-align: top;
            font-size: 8.2pt;
        }

        .details-label {
            width: 28%;
            color: #000000;
            font-weight: bold;
        }

        .details-val {
            width: 72%;
            color: #000000;
        }

        .deadline-text {
            font-weight: bold;
            color: #000000;
        }

        /* Notes Callout */
        .memo-block {
            margin: 6px 0 8px 0;
            padding: 5px 9px;
            background-color: #F8FAFC;
            border-left: 2.5px solid #000000;
            page-break-inside: avoid;
        }

        .memo-title {
            font-size: 7pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #000000;
            margin-bottom: 2px;
        }

        .memo-body {
            font-size: 8pt;
            color: #000000;
            line-height: 1.4;
        }

        /* Rejection Notice */
        .rejection-block {
            margin: 6px 0 8px 0;
            padding: 5px 9px;
            background-color: #F8FAFC;
            border-left: 2.5px solid #000000;
            page-break-inside: avoid;
        }

        .rejection-title {
            font-size: 7pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #000000;
            margin-bottom: 2px;
        }

        .rejection-body {
            font-size: 8pt;
            color: #000000;
            line-height: 1.4;
        }

        /* Checklist Section */
        .checklist-section {
            margin: 7px 0 8px 0;
            page-break-inside: avoid;
        }

        .checklist-table {
            width: 100%;
        }

        .checklist-table td {
            padding: 4.5px 2px;
            border-bottom: 1px solid #E2E8F0;
            vertical-align: middle;
            font-size: 8pt;
            line-height: 1.35;
            color: #000000;
        }

        .chk-box-cell {
            width: 20px;
            padding-top: 6px;
            padding-bottom: 3px;
        }

        .chk-icon {
            width: 14px;
            height: 14px;
            display: block;
        }

        /* Closing & Signatures */
        .closing-copy {
            font-size: 8.2pt;
            color: #000000;
            margin: 6px 0 9px 0;
        }

        .signatures-section {
            margin-top: 6px;
            page-break-inside: avoid;
        }

        .signatures-table {
            width: 100%;
        }

        .signatures-table td.sig-col {
            width: 47.5%;
            vertical-align: top;
            padding: 7px 10px;
            border: 1px solid #CBD5E1;
            background-color: #FFFFFF;
        }

        .signatures-table td.sig-spacer {
            width: 5%;
        }

        .sig-role {
            font-size: 6.8pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #000000;
            margin-bottom: 1px;
        }

        .sig-org {
            font-size: 8.2pt;
            font-weight: bold;
            color: #000000;
            margin-bottom: 5px;
        }

        .sig-canvas {
            height: 46px;
            border-bottom: 1px solid #CBD5E1;
            margin-bottom: 4px;
            text-align: center;
            vertical-align: middle;
        }

        .sig-img {
            max-height: 54px;
            max-width: 220px;
            width: auto;
            margin-top: -4px;
        }

        .electronic-seal {
            display: inline-block;
            margin-top: 4px;
            padding: 4px 8px;
            border: 1px solid #CBD5E1;
            background-color: #F8FAFC;
            text-align: left;
        }

        .seal-title {
            font-size: 6.6pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #000000;
            margin: 0 0 1px 0;
        }

        .seal-sub {
            font-family: 'DejaVu Sans Mono', monospace;
            font-size: 6.4pt;
            color: #000000;
            margin: 0;
        }

        .sig-placeholder-line {
            padding-top: 15px;
            font-size: 7.2pt;
            color: #000000;
        }

        .sig-person {
            font-size: 8.4pt;
            font-weight: bold;
            color: #000000;
            margin: 0;
        }

        .sig-caption {
            font-size: 6.9pt;
            color: #000000;
            margin: 1px 0 0 0;
        }

        /* Electronic Audit Trail */
        .audit-trail {
            margin-top: 7px;
            padding: 5px 8px;
            background-color: #F8FAFC;
            border: 1px solid #CBD5E1;
            font-size: 6.9pt;
            color: #000000;
            page-break-inside: avoid;
        }

        .audit-mono {
            font-family: 'DejaVu Sans Mono', monospace;
            color: #000000;
        }
    </style>
@endif
</head>
<body>
@if (!empty($offeringLetter->rendered_content))
    @php
        $tpl = $offeringLetter->template;
        $tplSettings = $tpl?->settings ?? [];
        $tplPageWidth = (float) ($paperWidthCm ?? ($tplSettings['pageWidthCm'] ?? 21));
        $tplPageHeight = (float) ($paperHeightCm ?? ($tplSettings['pageHeightCm'] ?? 29.7));
        if (strtolower((string) ($orientation ?? ($tplSettings['orientation'] ?? 'portrait'))) === 'landscape' && $tplPageWidth < $tplPageHeight) {
            [$tplPageWidth, $tplPageHeight] = [$tplPageHeight, $tplPageWidth];
        }
        $resolvedCssPageSize = $cssPageSize ?? (($tplPageWidth * 10) . 'mm ' . ($tplPageHeight * 10) . 'mm');
        $tplMarginTop = (float) ($tplSettings['marginTop'] ?? 2.54);
        $tplMarginBottom = (float) ($tplSettings['marginBottom'] ?? 2.54);
        $tplMarginLeft = (float) ($tplSettings['marginLeft'] ?? 2.54);
        $tplMarginRight = (float) ($tplSettings['marginRight'] ?? 2.54);
        $tplLineSpacing = $tplSettings['lineSpacing'] ?? '1.15';
        // DomPDF multiplies unitless line-height by DejaVu Sans's natural height ratio (1.2804x font-size)
        // rather than font-size itself. Compensate so 10pt DejaVu Sans matches 11pt web editor line step.
        $tplPdfLineHeight = round(max(0.75, ((float) $tplLineSpacing * 11) / (10 * 1.2804)), 3);
        $tplPageNumberPos = $tplSettings['pageNumberPos'] ?? 'none';

        $resolveLocalImgs = function (?string $html): string {
            if (empty($html)) {
                return '';
            }
            return preg_replace_callback('/src=(["\'])(\/[^"\']+)\1/i', function ($m) {
                $rel = ltrim($m[2], '/');
                if (\Illuminate\Support\Str::startsWith($rel, 'storage/')) {
                    $p = storage_path('app/public/' . substr($rel, 8));
                    if (is_file($p)) return 'src="' . $p . '"';
                }
                $pub = public_path($rel);
                if (is_file($pub)) return 'src="' . $pub . '"';
                return $m[0];
            }, $html) ?? $html;
        };

        $estimateImgHeightCm = function (string $html, float $widthCm): float {
            if (preg_match('/src="([^"]+)"/i', $html, $m) && is_file($m[1])) {
                $info = @getimagesize($m[1]);
                if ($info && !empty($info[0]) && !empty($info[1])) {
                    return round($widthCm * ($info[1] / $info[0]), 2);
                }
            }
            return 0.0;
        };

        $tplHeaderHtml = (!empty($tplSettings['showHeader']) && !empty($tpl?->header_html)) ? $resolveLocalImgs($tpl->header_html) : '';
        $tplFooterHtml = (!empty($tplSettings['showFooter']) && !empty($tpl?->footer_html)) ? $resolveLocalImgs($tpl->footer_html) : '';
        $tplBodyHtml = $resolveLocalImgs($offeringLetter->rendered_content);
        // Remove editor placeholder red text color in final PDF
        $tplBodyHtml = preg_replace(
            '/color:\s*(?:#dc2626|rgb\(\s*220,\s*38,\s*38\s*\))\s*;?/i',
            'color: #111827;',
            $tplBodyHtml
        ) ?? $tplBodyHtml;
        // Preserve empty paragraphs created in TipTap so DomPDF does not collapse blank lines
        $tplBodyHtml = preg_replace('/<p(\b[^>]*)>\s*<\/p>/i', '<p$1>&nbsp;</p>', $tplBodyHtml) ?? $tplBodyHtml;

        $headerImgH = $tplHeaderHtml ? $estimateImgHeightCm($tplHeaderHtml, $tplPageWidth) : 0.0;
        $footerImgH = $tplFooterHtml ? $estimateImgHeightCm($tplFooterHtml, $tplPageWidth) : 0.0;

        $effTop = $tplMarginTop;
        if ($tplHeaderHtml || $tplPageNumberPos === 'top') {
            $reservedTop = $headerImgH > 0 ? $headerImgH : ($tplHeaderHtml ? 3.5 : 0.8);
            if ($tplPageNumberPos === 'top') $reservedTop += 0.55;
            $effTop = max($tplMarginTop, round($reservedTop + 0.15, 2));
        }

        $effBottom = $tplMarginBottom;
        if ($tplFooterHtml || $tplPageNumberPos === 'bottom') {
            $reservedBottom = $footerImgH > 0 ? $footerImgH : ($tplFooterHtml ? 2.4 : 0.8);
            if ($tplPageNumberPos === 'bottom') $reservedBottom += 0.55;
            $effBottom = max($tplMarginBottom, round($reservedBottom + 0.2, 2));
        }

        $tplAdminSig = \App\Models\OfferingLetter::resolvePublicStorageFilePath($offeringLetter->admin_signature_path);
        $tplCandidateSig = \App\Models\OfferingLetter::resolvePublicStorageFilePath($offeringLetter->signature_path);

        // Inject signatures directly into template signature slots.
        // Supports both the structured 3-row table (data-sig-row="space") and legacy 1-row (_____) blocks,
        // keeping identical fixed height on both left (HRD) and right (candidate) columns.
        $sigMatchIdx = 0;
        $sigSlotCount = 0;
        $adminSigInjected = false;
        $candidateSigInjected = false;
        $handledStructuredSigGrid = false;
        $renderSigSpan = fn (?string $sigPath): string => $sigPath
            ? '<span style="display: block; height: 115px; padding: 2px 0; text-align: center; line-height: 115px;"><img src="' . $sigPath . '" style="height: 105px; max-height: 115px; max-width: 280px; width: auto; display: inline-block; vertical-align: middle;"></span>'
            : '<span style="display: block; height: 115px; padding: 2px 0; text-align: center; line-height: 115px;">&nbsp;</span>';

        if (preg_match('/<tr\b[^>]*data-sig-row="space"[^>]*>/i', $tplBodyHtml)) {
            $handledStructuredSigGrid = true;
            $tplBodyHtml = preg_replace_callback(
                '/(<tr\b[^>]*data-sig-row="space"[^>]*>)(.*?)(<\/tr>)/is',
                function ($rowMatch) use (&$sigSlotCount, &$adminSigInjected, &$candidateSigInjected, $tplAdminSig, $tplCandidateSig) {
                    $cellIdx = 0;
                    $cellsHtml = preg_replace_callback(
                        '/(<td\b[^>]*>)(.*?)(<\/td>)/is',
                        function ($cellMatch) use (&$cellIdx, &$sigSlotCount, &$adminSigInjected, &$candidateSigInjected, $tplAdminSig, $tplCandidateSig) {
                            $idx = $cellIdx++;
                            $sigSlotCount++;
                            $sigPath = $idx === 0 ? $tplAdminSig : ($idx === 1 ? $tplCandidateSig : null);
                            if ($sigPath) {
                                if ($idx === 0) $adminSigInjected = true;
                                else $candidateSigInjected = true;
                                $img = '<img src="' . $sigPath . '" style="height: 105px; max-height: 115px; max-width: 280px; width: auto; display: block; margin: 0 auto;">';
                                return $cellMatch[1] . $img . $cellMatch[3];
                            }
                            return $cellMatch[1] . '<p style="text-align: center;">&nbsp;</p>' . $cellMatch[3];
                        },
                        $rowMatch[2]
                    ) ?? $rowMatch[2];
                    return $rowMatch[1] . $cellsHtml . $rowMatch[3];
                },
                $tplBodyHtml,
                1
            ) ?? $tplBodyHtml;
        }

        if (! $handledStructuredSigGrid) {
            $wsNbsp = '(?:\s|&nbsp;|\x{00A0})*';
            $blankP = '<p\b[^>]*>(?:\s|<br\s*\/?>|&nbsp;|\x{00A0}|<\/?(?:span|strong|b|em|u)\b[^>]*>)*<\/p>' . $wsNbsp;
            $sigSlotPattern = '/(?:'
                . '(?:<br\s*\/?>' . $wsNbsp . ')*(<\/p>\s*)(?:' . $blankP . ')+(<p\b[^>]*>)(?:\s|<br\s*\/?>|&nbsp;|\x{00A0})*'
                . '|'
                . '(?:<br\s*\/?>' . $wsNbsp . '){2,}'
                . ')((?:<(?:strong|b|span|u|em)\b[^>]*>' . $wsNbsp . ')*_{5,})/iu';

            $tplBodyHtml = preg_replace_callback(
                $sigSlotPattern,
                function ($m) use (&$sigMatchIdx, &$sigSlotCount, &$adminSigInjected, &$candidateSigInjected, $tplAdminSig, $tplCandidateSig, $renderSigSpan) {
                    $idx = $sigMatchIdx++;
                    if ($idx > 1) {
                        return $m[0];
                    }
                    $sigSlotCount++;
                    $sigPath = $idx === 0 ? $tplAdminSig : $tplCandidateSig;
                    if ($sigPath) {
                        if ($idx === 0) $adminSigInjected = true;
                        else $candidateSigInjected = true;
                    }
                    return ($m[1] ?? '') . ($m[2] ?? '') . $renderSigSpan($sigPath) . $m[3];
                },
                $tplBodyHtml
            ) ?? $tplBodyHtml;

            // Fallback if a signature line (_____) has no preceding blank <p> or double <br>
            if (($tplAdminSig && ! $adminSigInjected) || ($tplCandidateSig && ! $candidateSigInjected)) {
                $fallbackUnderlineIdx = 0;
                $tplBodyHtml = preg_replace_callback(
                    '/((?:<(?:strong|b|span|u|em)\b[^>]*>\s*)*_{5,})/iu',
                    function ($m) use (&$fallbackUnderlineIdx, &$sigSlotCount, &$adminSigInjected, &$candidateSigInjected, $tplAdminSig, $tplCandidateSig, $renderSigSpan) {
                        $idx = $fallbackUnderlineIdx++;
                        if ($idx === 0 && ! $adminSigInjected) {
                            $sigSlotCount++;
                            if ($tplAdminSig) $adminSigInjected = true;
                            return $renderSigSpan($tplAdminSig) . $m[1];
                        }
                        if ($idx === 1 && ! $candidateSigInjected) {
                            $sigSlotCount++;
                            if ($tplCandidateSig) $candidateSigInjected = true;
                            return $renderSigSpan($tplCandidateSig) . $m[1];
                        }
                        return $m[0];
                    },
                    $tplBodyHtml
                ) ?? $tplBodyHtml;
            }
        }

        $showFallbackSigStrip = ($tplAdminSig && ! $adminSigInjected) || ($tplCandidateSig && ! $candidateSigInjected);
    @endphp
    <style>
        @page {
            size: {{ $resolvedCssPageSize }};
            margin: {{ $effTop }}cm {{ $tplMarginRight }}cm {{ $effBottom }}cm {{ $tplMarginLeft }}cm;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 10pt;
            line-height: {{ $tplPdfLineHeight }};
            color: #111827;
            margin: 0;
            padding: 0;
        }
        .tpl-body {
            line-height: {{ $tplPdfLineHeight }};
        }
        .tpl-header {
            position: fixed;
            top: -{{ $effTop }}cm;
            left: -{{ $tplMarginLeft }}cm;
            right: -{{ $tplMarginRight }}cm;
        }
        .tpl-footer {
            position: fixed;
            bottom: -{{ $effBottom }}cm;
            left: -{{ $tplMarginLeft }}cm;
            right: -{{ $tplMarginRight }}cm;
        }
        .tpl-header p, .tpl-footer p { margin: 0; }
        .tpl-header img, .tpl-footer img { width: 100%; height: auto; display: block; }
        .tpl-page-num {
            font-size: 8pt;
            color: #6b7280;
            text-align: right;
            line-height: 1.2;
        }
        .tpl-page-num-val:after { content: counter(page); }
        .tpl-body h1 { font-size: 19pt; font-weight: bold; line-height: 1.079; margin: 9pt 0; }
        .tpl-body h2 { font-size: 14pt; font-weight: bold; line-height: 1.15; margin: 7.8pt 0; }
        .tpl-body h3 { font-size: 12pt; font-weight: bold; line-height: 1.098; margin: 6pt 0; }
        .tpl-body p { margin: 4.8pt 0; }
        .tpl-body ul { list-style-type: disc; padding-left: 18pt; margin: 6pt 0; }
        .tpl-body ol { list-style-type: decimal; padding-left: 18pt; margin: 6pt 0; }
        .tpl-body li p { margin: 0.6pt 0; }
        .tpl-body table { border-collapse: collapse; width: 100%; margin: 7.8pt 0; }
        .tpl-body td, .tpl-body th { border: 1px solid #cbd5e1; padding: 4pt 8pt; vertical-align: top; }
        .tpl-body td p, .tpl-body th p { margin: 0; }
        .tpl-body th { background-color: #f8fafc; font-weight: bold; }
        .tpl-body table[data-sig-grid] { width: 100%; table-layout: fixed; border-collapse: collapse; margin-top: 15pt; page-break-inside: avoid; }
        .tpl-body table[data-sig-grid] td, .tpl-body table[data-sig-grid] th { border: none !important; padding: 4pt 10pt !important; background: transparent !important; width: 50%; text-align: center !important; vertical-align: top; }
        .tpl-body table[data-sig-grid] tr[data-sig-row="header"] td { vertical-align: top; padding-bottom: 4pt !important; }
        .tpl-body table[data-sig-grid] tr[data-sig-row="space"] td { height: 115px; vertical-align: middle !important; text-align: center !important; padding: 2px 10pt !important; }
        .tpl-body table[data-sig-grid] tr[data-sig-row="space"] td img { height: 105px; max-height: 115px; max-width: 280px; width: auto; display: block; margin: 0 auto; }
        .tpl-body table[data-sig-grid] tr[data-sig-row="name"] td { vertical-align: top; padding-top: 4pt !important; }
        .tpl-body table[data-sig-grid] tr[data-sig-row="name"] td p { width: 78%; margin: 0 auto !important; border-top: 1px solid #111827; padding-top: 5pt; text-align: center; }
        .tpl-body img { max-width: 100%; height: auto; }
        .tpl-body a { color: #2563eb; text-decoration: underline; }
        .tpl-body hr { border: 0; border-top: 1px solid #cbd5e1; margin: 9pt 0; }
        .tpl-body .page-break,
        .tpl-body [data-page-break] {
            page-break-before: always;
            height: 0;
            margin: 0;
            padding: 0;
            border: 0;
        }
        .tpl-sig-strip {
            margin-top: 16pt;
            page-break-inside: avoid;
            border-top: 1px solid #e2e8f0;
            padding-top: 10pt;
            font-size: 8.5pt;
        }
    </style>

    @if ($tplHeaderHtml || $tplPageNumberPos === 'top')
        <div class="tpl-header">
            @if ($tplPageNumberPos === 'top')
                <div class="tpl-page-num" style="padding: 0.15cm {{ $tplMarginRight }}cm 0.05cm {{ $tplMarginLeft }}cm;">Halaman <span class="tpl-page-num-val"></span></div>
            @endif
            @if ($tplHeaderHtml)
                {!! $tplHeaderHtml !!}
            @endif
        </div>
    @endif

    @if ($tplFooterHtml || $tplPageNumberPos === 'bottom')
        <div class="tpl-footer">
            @if ($tplPageNumberPos === 'bottom')
                <div class="tpl-page-num" style="padding: 0 {{ $tplMarginRight }}cm 0.12cm {{ $tplMarginLeft }}cm;">Halaman <span class="tpl-page-num-val"></span></div>
            @endif
            @if ($tplFooterHtml)
                {!! $tplFooterHtml !!}
            @endif
        </div>
    @endif

    <div class="tpl-body">
        {!! $tplBodyHtml !!}
    </div>

    @if ($showFallbackSigStrip)
        <table class="tpl-sig-strip" style="width: 100%; border-collapse: collapse;">
            <tr>
                <td style="width: 50%; vertical-align: top; padding-right: 12pt;">
                    <p style="margin: 0 0 4pt 0; font-weight: bold;">Tanda Tangan Perusahaan</p>
                    @if ($tplAdminSig)
                        <img src="{{ $tplAdminSig }}" style="max-height: 90pt; max-width: 200pt; width: auto; margin-bottom: 4pt;">
                    @else
                        <div style="height: 90pt;"></div>
                    @endif
                    <p style="margin: 0; font-weight: bold;">{{ $offeringLetter->creator?->name ?? 'HR / Management' }}</p>
                </td>
                <td style="width: 50%; vertical-align: top; padding-left: 12pt;">
                    <p style="margin: 0 0 4pt 0; font-weight: bold;">Tanda Tangan Kandidat</p>
                    @if ($tplCandidateSig)
                        <img src="{{ $tplCandidateSig }}" style="max-height: 90pt; max-width: 200pt; width: auto; margin-bottom: 4pt;">
                    @else
                        <div style="height: 90pt;"></div>
                    @endif
                    <p style="margin: 0; font-weight: bold;">{{ $offeringLetter->jobApplication?->applicantProfile?->full_name ?? $offeringLetter->jobApplication?->user?->name ?? 'Kandidat' }}</p>
                    @if ($offeringLetter->signed_at)
                        <p style="margin: 2pt 0 0 0; font-size: 7.5pt; color: #6b7280;">Ditandatangani pada {{ $offeringLetter->signed_at->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y, H:i') }} WIB</p>
                    @endif
                </td>
            </tr>
        </table>
    @endif
@else
    @php
        $application = $offeringLetter->jobApplication;
        $job = $application?->job;
        $company = $job?->company;
        $applicantProfile = $application?->applicantProfile;
        $candidateUser = $application?->user;

        $companyName = $company?->name ?? config('app.name', 'MIKA CAREER');
        $companyAddress = $company?->formatted_address;
        $companyHeaderMeta = array_filter([
            $companyAddress ?: null,
            $company?->phone ? 'Telp: ' . $company->phone : null,
            $company?->email ? $company->email : null,
        ]);

        // Resolve local company logo safely for DomPDF
        $logoLocalPath = null;
        if (!empty($company?->logo) && !\Illuminate\Support\Str::startsWith($company->logo, ['http://', 'https://', '//'])) {
            $cleanLogo = ltrim($company->logo, '/');
            if (\Illuminate\Support\Str::startsWith($cleanLogo, 'storage/')) {
                $cleanLogo = substr($cleanLogo, 8);
            }
            $storageCandidate = storage_path('app/public/' . $cleanLogo);
            $publicCandidate = public_path($cleanLogo);
            if (is_file($storageCandidate)) {
                $logoLocalPath = $storageCandidate;
            } elseif (is_file($publicCandidate)) {
                $logoLocalPath = $publicCandidate;
            }
        }
        if (!$logoLocalPath && is_file(public_path('images/mikaaaa.png'))) {
            $logoLocalPath = public_path('images/mikaaaa.png');
        }

        // Resolve candidate data
        $candidateName = $applicantProfile?->full_name ?: ($candidateUser?->name ?? 'Kandidat');
        $candidateContactParts = array_filter([
            $candidateUser?->email,
            $applicantProfile?->phone,
        ]);
        $candidateLocationText = $applicantProfile?->formatted_location ?: $applicantProfile?->city;

        // Resolve signature images safely (supports real storage and faked test disk)
        $signatureLocalPath = \App\Models\OfferingLetter::resolvePublicStorageFilePath($offeringLetter->signature_path);
        $adminSignatureLocalPath = \App\Models\OfferingLetter::resolvePublicStorageFilePath($offeringLetter->admin_signature_path);

        // Formatted dates & numbers
        $issuedDateText = ($offeringLetter->created_at ?? now())
            ->copy()
            ->timezone('Asia/Jakarta')
            ->locale('id')
            ->translatedFormat('d F Y');

        $joinDateText = $offeringLetter->join_date
            ? $offeringLetter->join_date->copy()->locale('id')->translatedFormat('d F Y')
            : '-';

        $joinDayText = $offeringLetter->join_date
            ? $offeringLetter->join_date->copy()->locale('id')->translatedFormat('l')
            : '';

        $contractEndDateText = ($offeringLetter->effective_employee_type !== 'permanent' && $offeringLetter->contract_end_date)
            ? $offeringLetter->contract_end_date->copy()->locale('id')->translatedFormat('d F Y')
            : null;
        $contractDurationLabel = $offeringLetter->contract_duration_label;
        $employeeTypeLabel = $offeringLetter->employee_type_label;
        $jobEmploymentType = trim((string) ($job?->employment_type ?? ''));

        $expiredAtText = $offeringLetter->expired_at
            ? $offeringLetter->expired_at->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y, H:i') . ' WIB'
            : '-';

        $signedAtText = $offeringLetter->signed_at
            ? $offeringLetter->signed_at->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y, H:i:s') . ' WIB'
            : null;

        $salaryText = 'Rp ' . number_format((int) $offeringLetter->salary_amount, 0, ',', '.');

        // Status badge class & label
        $effectiveStatus = $offeringLetter->isExpired() ? 'expired' : $offeringLetter->status;
        $statusClass = match ($effectiveStatus) {
            'accepted' => 'status-accepted',
            'sent' => 'status-sent',
            'rejected' => 'status-rejected',
            default => 'status-neutral',
        };
        $statusText = match ($effectiveStatus) {
            'accepted' => 'Diterima & Ditandatangani',
            'sent' => 'Menunggu Konfirmasi',
            'rejected' => 'Ditolak',
            'expired' => 'Kedaluwarsa',
            'draft' => 'Draft',
            default => ucfirst((string) $effectiveStatus),
        };

        $benefitsText = trim((string) ($offeringLetter->benefits ?? ''));
        $notesText = trim((string) ($offeringLetter->notes ?? ''));
        $rejectionText = trim((string) ($offeringLetter->rejection_reason ?? ''));
        $issuerCity = $company?->city ? ucwords(strtolower(trim($company->city))) : null;

        // Crisp vector checkboxes for DomPDF (prevents font baseline misalignment)
        $checkedBoxSvg = 'data:image/svg+xml;base64,' . base64_encode(
            '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 14 14">'
            . '<rect x="0.8" y="0.8" width="12.4" height="12.4" rx="1.8" fill="#FFFFFF" stroke="#000000" stroke-width="1.3"/>'
            . '<path d="M3.3 7.2 L5.9 9.8 L10.7 4.2" fill="none" stroke="#000000" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>'
            . '</svg>'
        );
        $uncheckedBoxSvg = 'data:image/svg+xml;base64,' . base64_encode(
            '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 14 14">'
            . '<rect x="0.8" y="0.8" width="12.4" height="12.4" rx="1.8" fill="#FFFFFF" stroke="#000000" stroke-width="1.3"/>'
            . '</svg>'
        );
    @endphp

    <!-- Fixed Print Footer -->
    <div class="pdf-footer">
        <table>
            <tr>
                <td class="pdf-footer-left">
                    {{ $companyName }} | Dokumen Resmi Penawaran Kerja (Rahasia)
                </td>
                <td class="pdf-footer-right">
                    Ref: {{ $offeringLetter->letter_number }} | Hal. <span class="page-num"></span>
                </td>
            </tr>
        </table>
    </div>

    <!-- Simple Compact Corporate Letterhead -->
    <table class="letterhead-table">
        <tr>
            <td class="brand-cell">
                <table>
                    <tr>
                        @if ($logoLocalPath)
                            <td class="brand-logo-cell">
                                <img src="{{ $logoLocalPath }}" alt="{{ $companyName }}" class="company-logo">
                            </td>
                        @endif
                        <td style="vertical-align: middle;">
                            <p class="company-name">{{ $companyName }}</p>
                            @if (!empty($companyHeaderMeta))
                                <p class="company-contact">{{ implode(' | ', $companyHeaderMeta) }}</p>
                            @endif
                        </td>
                    </tr>
                </table>
            </td>
            <td class="doc-meta-cell">
                <h1 class="doc-title">Offering Letter</h1>
                <p class="doc-meta-line">
                    <span class="doc-number">{{ $offeringLetter->letter_number }}</span> &ndash; {{ $issuedDateText }}
                </p>
                <span class="status-tag {{ $statusClass }}">{{ $statusText }}</span>
            </td>
        </tr>
    </table>

    <!-- Two-Tone Header Divider -->
    <table class="rule-table">
        <tr>
            <td class="rule-accent"></td>
            <td class="rule-main"></td>
        </tr>
    </table>

    <!-- 2-Column Addressee & Correspondence Strip -->
    <table class="correspondence-table">
        <tr>
            <td class="corr-left">
                <div class="corr-label">Kepada Yth.</div>
                <div class="addressee-name">{{ $candidateName }}</div>
                @if (!empty($candidateContactParts))
                    <p class="addressee-meta">{{ implode(' | ', $candidateContactParts) }}</p>
                @endif
                @if (!empty($candidateLocationText))
                    <p class="addressee-meta">{{ $candidateLocationText }}</p>
                @endif
            </td>
            <td class="corr-right">
                <div class="corr-label">Perihal &amp; Sifat Surat</div>
                <div class="subject-title">Penawaran Kerja: {{ $offeringLetter->position_title }}</div>
                <p class="addressee-meta">Pribadi dan Rahasia (Confidential)</p>
            </td>
        </tr>
    </table>

    <p class="opening-copy">
        Berdasarkan hasil rangkaian proses seleksi administrasi, tes dan wawancara yang telah Anda jalani bersama tim rekrutmen
        <strong>{{ $companyName }}</strong>, kami dengan senang hati menyampaikan penawaran kerja resmi kepada Anda
        untuk bergabung pada posisi <strong>{{ $offeringLetter->position_title }}</strong> dengan ketentuan sebagai berikut.
    </p>

    <!-- 3-Column Executive Key Terms Band -->
    <table class="highlights-band">
        <tr>
            <td>
                <div class="hl-label">Posisi / Jabatan</div>
                <div class="hl-value">{{ $offeringLetter->position_title }}</div>
                @if (!empty($offeringLetter->department))
                    <div class="hl-sub">Dept. {{ $offeringLetter->department }}</div>
                @endif
            </td>
            <td>
                <div class="hl-label">Gaji Pokok</div>
                <div class="hl-value hl-value-accent">{{ $salaryText }}</div>
                <div class="hl-sub">per bulan</div>
            </td>
            <td class="last-col">
                <div class="hl-label">Tanggal Mulai Kerja</div>
                <div class="hl-value">{{ $joinDateText }}</div>
                @if ($contractEndDateText)
                    <div class="hl-sub">s/d {{ $contractEndDateText }}</div>
                @elseif ($joinDayText !== '')
                    <div class="hl-sub">{{ $joinDayText }}</div>
                @endif
            </td>
        </tr>
    </table>

    <!-- Detailed Offer Specifications (No Redundant Fields) -->
    <div class="section-heading">Rincian Ketentuan Penawaran</div>
    <table class="details-table">
        <tr>
            <td class="details-label">Status Kepegawaian</td>
            <td class="details-val">
                {{ $employeeTypeLabel }}@if ($jobEmploymentType !== '') ({{ $jobEmploymentType }})@endif
            </td>
        </tr>
        @if ($contractEndDateText)
            <tr>
                <td class="details-label">Masa Kontrak / Periode</td>
                <td class="details-val">
                    {{ $joinDateText }} s/d {{ $contractEndDateText }}@if ($contractDurationLabel) ({{ $contractDurationLabel }})@endif
                </td>
            </tr>
        @endif
        <tr>
            <td class="details-label">Lokasi Penempatan</td>
            <td class="details-val">{{ $offeringLetter->work_location ?: '-' }}</td>
        </tr>
        <tr>
            <td class="details-label">Batas Waktu Konfirmasi</td>
            <td class="details-val deadline-text">{{ $expiredAtText }}</td>
        </tr>
        @if ($benefitsText !== '')
            <tr>
                <td class="details-label">Tunjangan &amp; Benefit</td>
                <td class="details-val">{!! nl2br(e($benefitsText)) !!}</td>
            </tr>
        @endif
    </table>

    @if ($notesText !== '')
        <div class="memo-block">
            <div class="memo-title">Catatan Tambahan dari Tim HR</div>
            <div class="memo-body">{!! nl2br(e($notesText)) !!}</div>
        </div>
    @endif

    @if ($effectiveStatus === 'rejected' && $rejectionText !== '')
        <div class="rejection-block">
            <div class="rejection-title">Alasan Penolakan / Catatan Kandidat</div>
            <div class="rejection-body">{!! nl2br(e($rejectionText)) !!}</div>
        </div>
    @endif

    <!-- Applicant Confirmation Checklist -->
    @if (!empty($offeringLetter->checklist_items))
        <div class="checklist-section">
            <div class="section-heading">Pernyataan &amp; Konfirmasi Persetujuan Pelamar</div>
            <table class="checklist-table">
                @foreach ($offeringLetter->checklist_items as $item)
                    @php $isAgreed = !empty($item['agreed']); @endphp
                    <tr>
                        <td class="chk-box-cell">
                            <img src="{{ $isAgreed ? $checkedBoxSvg : $uncheckedBoxSvg }}" alt="{{ $isAgreed ? 'Disetujui' : 'Belum disetujui' }}" class="chk-icon">
                        </td>
                        <td>{{ $item['question'] ?? '' }}</td>
                    </tr>
                @endforeach
            </table>
        </div>
    @endif

    <!-- Closing & Signatures -->
    <div class="signatures-section">
        <p class="closing-copy">
            @if ($effectiveStatus === 'accepted')
                Dokumen penawaran kerja ini telah disetujui dan ditandatangani secara elektronik oleh pelamar.
                Selamat bergabung dan kami menantikan kontribusi Anda bersama <strong>{{ $companyName }}</strong>.
            @elseif ($effectiveStatus === 'rejected')
                Dokumen penawaran kerja ini berstatus ditolak oleh kandidat dan disimpan sebagai catatan arsip rekrutmen
                <strong>{{ $companyName }}</strong>.
            @else
                Apabila Anda menyetujui seluruh ketentuan di atas, silakan melakukan konfirmasi persetujuan dan membubuhkan
                tanda tangan digital melalui portal pelamar paling lambat pada <strong>{{ $expiredAtText }}</strong>.
            @endif
        </p>

        <table class="signatures-table">
            <tr>
                <td class="sig-col">
                    <div class="sig-role">Pihak Perusahaan</div>
                    <div class="sig-org">{{ $companyName }}</div>
                    <div class="sig-canvas">
                        @if ($adminSignatureLocalPath)
                            <img src="{{ $adminSignatureLocalPath }}" class="sig-img" alt="Tanda Tangan Perusahaan">
                        @else
                            <div class="electronic-seal">
                                <p class="seal-title">Otorisasi Elektronik Resmi</p>
                                <p class="seal-sub">Ref: {{ $offeringLetter->letter_number }} | {{ $issuedDateText }}</p>
                            </div>
                        @endif
                    </div>
                    <p class="sig-person">{{ $offeringLetter->creator->name ?? 'Tim HR' }}</p>
                    <p class="sig-caption">
                        HRD / Manajemen{{ $issuerCity ? ' (' . $issuerCity . ')' : '' }}
                    </p>
                </td>
                <td class="sig-spacer"></td>
                <td class="sig-col">
                    <div class="sig-role">Pihak Pelamar (Menyetujui)</div>
                    <div class="sig-org">{{ $offeringLetter->position_title }}</div>
                    <div class="sig-canvas">
                        @if ($signatureLocalPath)
                            <img src="{{ $signatureLocalPath }}" class="sig-img" alt="Tanda Tangan Pelamar">
                        @else
                            <div class="sig-placeholder-line">Menunggu tanda tangan pelamar</div>
                        @endif
                    </div>
                    <p class="sig-person">{{ $candidateName }}</p>
                    <p class="sig-caption">
                        @if ($signedAtText)
                            Ditandatangani pada {{ $signedAtText }}
                        @else
                            Kandidat Terpilih
                        @endif
                    </p>
                </td>
            </tr>
        </table>
    </div>

    @if ($signedAtText)
        <div class="audit-trail">
            <strong>Verifikasi Tanda Tangan Elektronik:</strong>
            Dokumen <span class="audit-mono">{{ $offeringLetter->letter_number }}</span> disetujui secara elektronik oleh
            <strong>{{ $candidateName }}</strong> pada <span class="audit-mono">{{ $signedAtText }}</span>
            @if (!empty($offeringLetter->signed_ip))
                (IP: <span class="audit-mono">{{ $offeringLetter->signed_ip }}</span>).
            @endif
        </div>
    @endif
@endif
</body>
</html>
