import { Editor, Extension, Mark, Node } from '@tiptap/core';
import { Plugin, PluginKey } from '@tiptap/pm/state';
import { Decoration, DecorationSet } from '@tiptap/pm/view';
import StarterKit from '@tiptap/starter-kit';
import Underline from '@tiptap/extension-underline';
import TextAlign from '@tiptap/extension-text-align';
import { Table } from '@tiptap/extension-table';
import TableRow from '@tiptap/extension-table-row';
import TableCell from '@tiptap/extension-table-cell';
import TableHeader from '@tiptap/extension-table-header';
import Link from '@tiptap/extension-link';
import Image from '@tiptap/extension-image';
import { TextStyle } from '@tiptap/extension-text-style';
import FontFamily from '@tiptap/extension-font-family';
import Color from '@tiptap/extension-color';
import Highlight from '@tiptap/extension-highlight';

const FontSize = Mark.create({
    name: 'fontSize',
    addAttributes() {
        return {
            size: {
                default: null,
                parseHTML: element => element.style.fontSize || null,
                renderHTML: attributes => {
                    if (!attributes.size) return {};
                    return { style: `font-size: ${attributes.size} !important;` };
                },
            },
        };
    },
    parseHTML() {
        return [{ style: 'font-size' }];
    },
    renderHTML({ HTMLAttributes }) {
        return ['span', HTMLAttributes, 0];
    },
    addCommands() {
        return {
            setFontSize: size => ({ commands }) => {
                return commands.setMark(this.name, { size });
            },
            unsetFontSize: () => ({ commands }) => {
                return commands.unsetMark(this.name);
            },
        };
    },
});

const paginationPluginKey = new PluginKey('paginationSpacer');

const PaginationSpacer = Extension.create({
    name: 'paginationSpacer',
    addProseMirrorPlugins() {
        return [
            new Plugin({
                key: paginationPluginKey,
                state: {
                    init() {
                        return DecorationSet.empty;
                    },
                    apply(tr, prevSet) {
                        const meta = tr.getMeta(paginationPluginKey);
                        if (meta && Array.isArray(meta.spacers)) {
                            const decos = [];
                            const docSize = tr.doc.content.size;
                            for (const sp of meta.spacers) {
                                if (sp.pos >= 0 && sp.pos <= docSize && sp.height > 0.5) {
                                    const h = sp.height;
                                    decos.push(
                                        Decoration.widget(
                                            sp.pos,
                                            () => {
                                                const el = document.createElement('div');
                                                el.className = 'ol-page-spacer';
                                                el.setAttribute('contenteditable', 'false');
                                                el.setAttribute('aria-hidden', 'true');
                                                el.style.cssText = `display:block;height:${h}px;margin:0;padding:0;border:0;pointer-events:none;user-select:none;`;
                                                return el;
                                            },
                                            {
                                                side: -1,
                                                ignoreSelection: true,
                                                key: `pg-sp-${sp.pos}-${Math.round(h)}`,
                                            }
                                        )
                                    );
                                }
                            }
                            return DecorationSet.create(tr.doc, decos);
                        }
                        if (tr.docChanged) {
                            return prevSet.map(tr.mapping, tr.doc);
                        }
                        return prevSet;
                    },
                },
                props: {
                    decorations(state) {
                        return this.getState(state);
                    },
                },
            }),
        ];
    },
});

const PageBreak = Node.create({
    name: 'pageBreak',
    group: 'block',
    atom: true,
    selectable: true,
    parseHTML() {
        return [{ tag: 'div[data-page-break]' }];
    },
    renderHTML() {
        return ['div', { 'data-page-break': '', class: 'page-break' }];
    },
    addCommands() {
        return {
            insertPageBreak: () => ({ chain }) => {
                return chain().insertContent([{ type: this.name }, { type: 'paragraph' }]).focus().run();
            },
        };
    },
    addKeyboardShortcuts() {
        return {
            'Mod-Enter': () => this.editor.commands.insertPageBreak(),
        };
    },
});

function extractHeadings(editor) {
    const headings = [];
    editor.state.doc.descendants((node, pos) => {
        if (node.type.name === 'heading') {
            headings.push({
                level: node.attrs.level,
                text: node.textContent || 'Untitled Heading',
                pos,
            });
        }
    });
    return headings;
}

window.getCompanyHeaderHtml = () => `<img src="/images/offering-header.png" style="width:100%;height:auto;display:block;">`;

window.getCompanyFooterHtml = () => `<img src="/images/offering-footer.png" style="width:100%;height:auto;display:block;">`;

window.printOfferingDocument = function ({
    title,
    pageWidthCm,
    pageHeightCm,
    marginTop,
    marginRight,
    marginBottom,
    marginLeft,
    effectiveMarginTopCm,
    effectiveMarginBottomCm,
    lineSpacing,
    headerHtml,
    bodyHtml,
    footerHtml,
    pageNumberPos = 'none',
    pageCount = 1,
}) {
    const hasContent = (html) => {
        if (!html) return false;
        const stripped = html.replace(/<[^>]*>/g, '').replace(/&nbsp;/g, ' ').trim();
        return stripped.length > 0 || /<img\b/i.test(html);
    };

    const safeHeader = hasContent(headerHtml) ? headerHtml : '';
    const safeFooter = hasContent(footerHtml) ? footerHtml : '';

    const padTop = typeof effectiveMarginTopCm === 'number'
        ? effectiveMarginTopCm
        : Math.max(marginTop, safeHeader ? 3.7 : 0);
    const padBottom = typeof effectiveMarginBottomCm === 'number'
        ? effectiveMarginBottomCm
        : Math.max(marginBottom, safeFooter ? 2.6 : 0);

    const showStaticPageNum = pageCount <= 1;
    const headerSpaceCm = (safeHeader || (pageNumberPos === 'top' && showStaticPageNum)) ? padTop : marginTop;
    const footerSpaceCm = (safeFooter || (pageNumberPos === 'bottom' && showStaticPageNum)) ? padBottom : marginBottom;

    const normalizedBodyHtml = (bodyHtml || '').replace(/<p(\b[^>]*)>\s*<\/p>/gi, '<p$1>&nbsp;</p>');

    const existingFrame = document.getElementById('offering-print-iframe');
    if (existingFrame) existingFrame.remove();

    const iframe = document.createElement('iframe');
    iframe.id = 'offering-print-iframe';
    iframe.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0;opacity:0;pointer-events:none;';
    document.body.appendChild(iframe);

    const w = iframe.contentWindow;
    const doc = iframe.contentDocument || w?.document;
    if (!w || !doc) return;

    const docHtml = `<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <base href="${window.location.origin}/">
    <title>${title || 'Offering Letter'}</title>
    <style>
        @page {
            size: ${pageWidthCm}cm ${pageHeightCm}cm;
            margin: 0;
        }
        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        html, body {
            margin: 0;
            padding: 0;
            background: #ffffff;
        }
        body {
            font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            font-size: 11pt;
            color: #111827;
            line-height: ${lineSpacing || '1.15'};
        }
        /* Table layout reserves exact header/footer space on EVERY printed page */
        table.print-layout {
            width: 100%;
            border-collapse: collapse;
            border: 0;
            margin: 0;
        }
        table.print-layout > thead > tr > td,
        table.print-layout > tbody > tr > td,
        table.print-layout > tfoot > tr > td {
            border: 0;
            padding: 0;
            margin: 0;
        }
        .hf-header-space {
            height: ${headerSpaceCm}cm;
        }
        .hf-footer-space {
            height: ${footerSpaceCm}cm;
        }
        .print-body {
            padding: 0 ${marginRight}cm 0 ${marginLeft}cm;
        }
        .print-body h1 { font-size: 1.75rem; font-weight: 700; line-height: 1.25; margin: 0.75rem 0; }
        .print-body h2 { font-size: 1.375rem; font-weight: 700; line-height: 1.25; margin: 0.65rem 0; }
        .print-body h3 { font-size: 1.125rem; font-weight: 600; line-height: 1.25; margin: 0.5rem 0; }
        .print-body p { margin: 0.4rem 0; }
        .print-body ul { list-style-type: disc; padding-left: 1.5rem; margin: 0.5rem 0; }
        .print-body ol { list-style-type: decimal; padding-left: 1.5rem; margin: 0.5rem 0; }
        .print-body li p { margin: 0.1rem 0; }
        .print-body table { border-collapse: collapse; width: 100%; margin: 0.65rem 0; }
        .print-body td, .print-body th { border: 1px solid #cbd5e1; padding: 5px 10px; vertical-align: top; }
        .print-body td p, .print-body th p { margin: 0; }
        .print-body th { background-color: #f8fafc; font-weight: 600; }
        .print-body table[data-sig-grid] { width: 100%; table-layout: fixed; border-collapse: collapse; margin-top: 1.25rem; }
        .print-body table[data-sig-grid] td, .print-body table[data-sig-grid] th { border: none !important; padding: 4px 12px !important; background: transparent !important; width: 50%; text-align: center !important; vertical-align: top; }
        .print-body table[data-sig-grid] tr[data-sig-row="header"] td { vertical-align: top; padding-bottom: 4px !important; }
        .print-body table[data-sig-grid] tr[data-sig-row="space"] td { height: 90px; vertical-align: middle !important; text-align: center !important; padding: 4px 12px !important; overflow: visible; }
        .print-body table[data-sig-grid] tr[data-sig-row="space"] td img { height: 105px; max-height: 115px; max-width: 280px; width: auto; object-fit: contain; display: block; margin: -8px auto; transform: scale(1.3); transform-origin: center; mix-blend-mode: multiply; }
        .print-body table[data-sig-grid] tr[data-sig-row="name"] td { vertical-align: top; padding-top: 4px !important; }
        .print-body table[data-sig-grid] tr[data-sig-row="name"] td p { width: 78%; margin: 0 auto !important; border-top: 1px solid #111827; padding-top: 6px; text-align: center; }
        .print-body img { max-width: 100%; height: auto; }
        .print-body a { color: #2563eb; text-decoration: underline; }
        .print-body hr { border: 0; border-top: 1px solid #cbd5e1; margin: 0.75rem 0; }
        .print-body .page-break,
        .print-body [data-page-break] {
            break-before: page;
            page-break-before: always;
            height: 0;
            margin: 0;
            padding: 0;
            border: 0;
            display: block;
            visibility: hidden;
        }
        .hf-header {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            padding: 0;
            z-index: 10;
            font-size: 0.75rem;
            color: #1f2937;
            background: #ffffff;
        }
        .hf-footer {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            padding: 0;
            z-index: 10;
            font-size: 0.75rem;
            color: #1f2937;
            background: #ffffff;
        }
        .hf-header p, .hf-footer p { margin: 0; }
        .hf-header img, .hf-footer img { width: 100%; max-width: 100%; height: auto; display: block; }
        .hf-page-num {
            font-size: 8.5pt;
            color: #6b7280;
            text-align: right;
            line-height: 1.2;
        }
        .hf-header .hf-page-num {
            padding: 0.15cm ${marginRight}cm 0.05cm ${marginLeft}cm;
        }
        .hf-footer .hf-page-num {
            padding: 0 ${marginRight}cm 0.12cm ${marginLeft}cm;
        }
    </style>
</head>
<body>
    ${(safeHeader || (pageNumberPos === 'top' && showStaticPageNum)) ? `<div class="hf-header">${pageNumberPos === 'top' && showStaticPageNum ? '<div class="hf-page-num">Halaman 1</div>' : ''}${safeHeader}</div>` : ''}
    ${(safeFooter || (pageNumberPos === 'bottom' && showStaticPageNum)) ? `<div class="hf-footer">${pageNumberPos === 'bottom' && showStaticPageNum ? '<div class="hf-page-num">Halaman 1</div>' : ''}${safeFooter}</div>` : ''}
    <table class="print-layout">
        <thead><tr><td><div class="hf-header-space"></div></td></tr></thead>
        <tbody><tr><td><div class="print-body">${normalizedBodyHtml}</div></td></tr></tbody>
        <tfoot><tr><td><div class="hf-footer-space"></div></td></tr></tfoot>
    </table>
</body>
</html>`;

    doc.open();
    doc.write(docHtml);
    doc.close();

    const triggerPrint = () => {
        if (iframe.dataset.printed) return;
        iframe.dataset.printed = '1';
        const cleanup = () => setTimeout(() => iframe.remove(), 300);
        w.addEventListener('afterprint', cleanup, { once: true });
        w.focus();
        w.print();
        setTimeout(() => { if (iframe.parentNode) iframe.remove(); }, 60000);
    };

    const imgs = Array.from(doc.querySelectorAll('img'));
    const pending = imgs.filter(img => !img.complete);
    if (pending.length === 0) {
        setTimeout(triggerPrint, 60);
    } else {
        let left = pending.length;
        const done = () => { if (--left <= 0) setTimeout(triggerPrint, 60); };
        pending.forEach(img => {
            img.addEventListener('load', done, { once: true });
            img.addEventListener('error', done, { once: true });
        });
        setTimeout(triggerPrint, 1500);
    }
};

window.initOfferingEditor = function ({ element, content, onUpdate, onHeadingsUpdate, onTransaction }) {
    if (element) {
        element.innerHTML = '';
    }
    const editor = new Editor({
        element,
        extensions: [
            StarterKit.configure({
                heading: {
                    levels: [1, 2, 3],
                },
            }),
            Underline,
            TextAlign.configure({
                types: ['heading', 'paragraph'],
            }),
            Table.extend({
                addAttributes() {
                    return {
                        ...this.parent?.(),
                        sigGrid: {
                            default: null,
                            parseHTML: element => element.getAttribute('data-sig-grid'),
                            renderHTML: attributes => {
                                if (!attributes.sigGrid) return {};
                                return { 'data-sig-grid': attributes.sigGrid };
                            },
                        },
                    };
                },
            }).configure({
                resizable: true,
            }),
            TableRow.extend({
                addAttributes() {
                    return {
                        ...this.parent?.(),
                        sigRow: {
                            default: null,
                            parseHTML: element => element.getAttribute('data-sig-row'),
                            renderHTML: attributes => {
                                if (!attributes.sigRow) return {};
                                return { 'data-sig-row': attributes.sigRow };
                            },
                        },
                    };
                },
            }),
            TableHeader,
            TableCell,
            Link.configure({
                openOnClick: true,
                autolink: true,
                defaultProtocol: 'https',
                HTMLAttributes: {
                    target: '_blank',
                    rel: 'noopener noreferrer',
                },
            }),
            Image,
            TextStyle,
            FontFamily,
            FontSize,
            Color,
            Highlight.configure({
                multicolor: true,
            }),
            PageBreak,
            PaginationSpacer,
        ],
        content: content || '<p></p>',
        editorProps: {
            attributes: {
                class: 'max-w-none focus:outline-none',
            },
            handleKeyDown(view, event) {
                if (event.key === 'Tab') {
                    event.preventDefault();
                    if (event.shiftKey) {
                        if (editor.isActive('listItem')) {
                            editor.chain().focus().liftListItem('listItem').run();
                        }
                    } else {
                        if (editor.isActive('listItem')) {
                            editor.chain().focus().sinkListItem('listItem').run();
                        } else {
                            editor.chain().focus().insertContent('\u00a0\u00a0\u00a0\u00a0').run();
                        }
                    }
                    return true;
                }
                if (event.key === 'Backspace') {
                    const { from, empty } = view.state.selection;
                    if (empty && from >= 4) {
                        const prevFour = view.state.doc.textBetween(from - 4, from, '\0');
                        if (prevFour === '\u00a0\u00a0\u00a0\u00a0') {
                            event.preventDefault();
                            view.dispatch(view.state.tr.delete(from - 4, from));
                            return true;
                        }
                    }
                }
                return false;
            },
        },
        onCreate({ editor }) {
            if (onHeadingsUpdate) {
                onHeadingsUpdate(extractHeadings(editor));
            }
            if (onTransaction) {
                onTransaction(editor);
            }
        },
        onTransaction({ editor }) {
            if (onTransaction) {
                onTransaction(editor);
            }
        },
        onUpdate({ editor }) {
            if (onUpdate) {
                onUpdate(editor.getHTML());
            }
            if (onHeadingsUpdate) {
                onHeadingsUpdate(extractHeadings(editor));
            }
        },
    });

    return editor;
};

// =========================================================================
// Alpine.js Component Factory: Offering Letter Template Editor
// =========================================================================
        let _tiptapEditor = null;
        let _editorGlobalCleanup = null;

        window.offeringTemplateEditor = function ({
            initialName = '',
            initialEmployeeType = '',
            initialIsActive = true,
            initialContent,
            initialHeaderHtml = '',
            initialFooterHtml = '',
            initialSettings = {},
            variables,
            createUrl = '',
            isNewTemplate = false
        }) {
            const s = initialSettings || {};
            return {
                templateName: initialName || '',
                employeeType: initialEmployeeType || '',
                isActiveFlag: Boolean(initialIsActive),
                createUrl: createUrl,
                isNewTemplate: Boolean(isNewTemplate),
                isDirty: false,
                _initialSnapshot: null,
                _bypassBeforeUnload: false,
                _pendingSaveAndLeaveUrl: '',
                showLeaveModal: false,
                pendingLeaveUrl: '',
                isSavingAndLeaving: false,
                canUndo: false,
                canRedo: false,
                paintFormatActive: false,
                copiedFormat: null,
                _ready: false,
                activeMenu: null,
                showInsertVarList: false,
                showRuler: true,
                showFindReplace: false,
                findQuery: '',
                replaceText: '',
                findMatchCount: 0,
                showWordCountModal: false,
                docStats: { words: 0, charsWithSpaces: 0, charsNoSpaces: 0, paragraphs: 0 },
                showDetectedVarsModal: false,
                detectedVars: [],
                showShortcutsModal: false,
                showVarGuideModal: false,
                nameError: '',
                headings: [],
                variables: variables,
                varSearch: '',
                content: initialContent,
                tick: 0,
                paperSize: s.paperSize || 'a4',
                paperLabel: s.paperLabel || 'A4',
                headingLabel: 'Normal text',
                fontLabel: 'Times New Roman',
                fontSize: 12,
                zoom: 100,
                textColor: '#000000',
                lineSpacing: s.lineSpacing || '1.15',
                showOutline: true,
                showTablePicker: false,
                tablePickerTop: 120,
                tablePickerLeft: 320,
                tableHoverCol: 1,
                tableHoverRow: 1,
                showLinkModal: false,
                linkTop: 120,
                linkLeft: 320,
                linkText: '',
                linkUrl: '',
                linkError: '',
                hasExistingLink: false,
                _linkRange: null,
                showPageSetup: false,
                setupTop: 120,
                setupLeft: 800,
                setupTab: 'document',
                pageWidthCm: Number(s.pageWidthCm) || 21,
                pageHeightCm: Number(s.pageHeightCm) || 29.7,
                orientation: s.orientation || 'portrait',
                marginTop: s.marginTop ?? 2.54,
                marginBottom: s.marginBottom ?? 2.54,
                marginLeft: s.marginLeft ?? 2.54,
                marginRight: s.marginRight ?? 2.54,
                showHeader: Boolean(s.showHeader),
                headerHtml: initialHeaderHtml || '',
                headerIsEmpty: !initialHeaderHtml,
                headerHeightPx: 0,
                showFooter: Boolean(s.showFooter),
                footerHtml: initialFooterHtml || '',
                footerIsEmpty: !initialFooterHtml,
                footerHeightPx: 0,
                pageCount: 1,
                pageGapCm: 0.6,
                _isPaginating: false,
                _paginateRaf: null,
                pageNumberPos: s.pageNumberPos || 'none',
                selectedHfImg: null,
                hfBarTop: 0,
                hfBarLeft: 0,
                _hfObserver: null,
                _paperObserver: null,

                cmToPx() {
                    return 96 / 2.54;
                },

                checkElEmpty(el) {
                    if (!el) return true;
                    const html = el.innerHTML || '';
                    const text = html.replace(/<[^>]*>/g, '').replace(/&nbsp;/g, ' ').trim();
                    return text.length === 0 && !/<img\b/i.test(html);
                },

                onHfInput(which) {
                    const el = which === 'header' ? this.$refs.headerEditor : this.$refs.footerEditor;
                    if (!el) return;
                    const empty = this.checkElEmpty(el);
                    if (empty && el.innerHTML !== '') {
                        el.innerHTML = '';
                    }
                    if (which === 'header') {
                        this.headerHtml = empty ? '' : el.innerHTML;
                        this.headerIsEmpty = empty;
                    } else {
                        this.footerHtml = empty ? '' : el.innerHTML;
                        this.footerIsEmpty = empty;
                    }
                    this.markDirty();
                    this.$nextTick(() => this.updateHfHeights());
                },

                normalizeHtmlForSnapshot(html) {
                    return String(html || '')
                        .replace(/<div[^>]*class="[^"]*ol-page-spacer[^"]*"[^>]*><\/div>/gi, '')
                        .replace(/<p(\b[^>]*)>(?:\s|<br\s*\/?>|&nbsp;|\u00A0)*<\/p>/gi, '<p$1></p>')
                        .replace(/\s+/g, ' ')
                        .trim();
                },

                buildSnapshot() {
                    const name = (this.$refs.nameInput ? this.$refs.nameInput.value : (this.templateName || '')).trim();
                    const rawHtml = _tiptapEditor ? _tiptapEditor.getHTML() : (this.content || '');
                    const headerHtml = this.showHeader
                        ? (this.$refs.headerEditor && !this.checkElEmpty(this.$refs.headerEditor)
                            ? this.$refs.headerEditor.innerHTML
                            : (this.headerHtml || ''))
                        : '';
                    const footerHtml = this.showFooter
                        ? (this.$refs.footerEditor && !this.checkElEmpty(this.$refs.footerEditor)
                            ? this.$refs.footerEditor.innerHTML
                            : (this.footerHtml || ''))
                        : '';
                    return JSON.stringify({
                        name,
                        employeeType: String(this.employeeType || ''),
                        isActiveFlag: Boolean(this.isActiveFlag),
                        html: this.normalizeHtmlForSnapshot(rawHtml),
                        headerHtml: this.normalizeHtmlForSnapshot(headerHtml),
                        footerHtml: this.normalizeHtmlForSnapshot(footerHtml),
                        paperSize: String(this.paperSize || 'a4'),
                        pageWidthCm: Number(this.pageWidthCm) || 21,
                        pageHeightCm: Number(this.pageHeightCm) || 29.7,
                        orientation: String(this.orientation || 'portrait'),
                        marginTop: Number(this.marginTop ?? 2.54),
                        marginBottom: Number(this.marginBottom ?? 2.54),
                        marginLeft: Number(this.marginLeft ?? 2.54),
                        marginRight: Number(this.marginRight ?? 2.54),
                        lineSpacing: String(this.lineSpacing || '1.15'),
                        showHeader: Boolean(this.showHeader),
                        showFooter: Boolean(this.showFooter),
                        pageNumberPos: String(this.pageNumberPos || 'none'),
                    });
                },

                captureInitialSnapshot() {
                    this._initialSnapshot = this.buildSnapshot();
                    this.isDirty = false;
                    this._ready = true;
                },

                hasUnsavedChanges() {
                    if (!this._ready || this._initialSnapshot === null) {
                        this.isDirty = false;
                        return false;
                    }
                    const changed = this.buildSnapshot() !== this._initialSnapshot;
                    this.isDirty = changed;
                    return changed;
                },

                markDirty() {
                    if (!this._ready) {
                        this.isDirty = false;
                        return;
                    }
                    this.hasUnsavedChanges();
                },

                toggleMenu(name) {
                    this.showInsertVarList = false;
                    this.activeMenu = this.activeMenu === name ? null : name;
                },

                hoverMenu(name) {
                    if (this.activeMenu && this.activeMenu !== name) {
                        this.showInsertVarList = false;
                        this.activeMenu = name;
                    }
                },

                openLeaveModal(url) {
                    this.pendingLeaveUrl = url || '';
                    this.isSavingAndLeaving = false;
                    this.showLeaveModal = true;
                },

                closeLeaveModal() {
                    if (this.isSavingAndLeaving) return;
                    this.showLeaveModal = false;
                    this.pendingLeaveUrl = '';
                },

                confirmLeaveWithoutSaving() {
                    const target = this.pendingLeaveUrl;
                    this._bypassBeforeUnload = true;
                    this.isDirty = false;
                    this.showLeaveModal = false;
                    this.pendingLeaveUrl = '';
                    if (target) {
                        window.location.href = target;
                    }
                },

                confirmSaveAndLeave() {
                    const currentName = (this.$refs.nameInput ? this.$refs.nameInput.value : this.templateName || '').trim();
                    if (!currentName) {
                        this.showLeaveModal = false;
                        this.pendingLeaveUrl = '';
                        this.nameError = 'Nama template offering letter wajib diisi sebelum menyimpan.';
                        this.$refs.nameInput?.focus();
                        return;
                    }
                    this.isSavingAndLeaving = true;
                    this._pendingSaveAndLeaveUrl = this.pendingLeaveUrl;
                    this.syncAndSave();
                },

                confirmLeaveIfDirty(event) {
                    if (!this.hasUnsavedChanges()) {
                        this._bypassBeforeUnload = true;
                        return;
                    }
                    event.preventDefault();
                    const href = event.currentTarget?.getAttribute('href') || '';
                    this.openLeaveModal(href);
                },

                confirmNewTemplate() {
                    if (!this.createUrl) return;
                    if (this.hasUnsavedChanges()) {
                        this.openLeaveModal(this.createUrl);
                        return;
                    }
                    this._bypassBeforeUnload = true;
                    window.location.href = this.createUrl;
                },

                exportHtml() {
                    const rawBody = _tiptapEditor ? _tiptapEditor.getHTML() : (this.content || '');
                    const safeTitle = (this.templateName || 'offering-letter-template').trim();
                    const fileName = safeTitle.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') || 'offering-letter-template';
                    const doc = `<!DOCTYPE html>\n<html lang="id">\n<head>\n<meta charset="UTF-8">\n<title>${safeTitle.replace(/</g, '&lt;')}</title>\n<style>body{font-family:system-ui,-apple-system,'Segoe UI',Roboto,sans-serif;font-size:11pt;line-height:${this.lineSpacing || '1.15'};color:#111827;max-width:21cm;margin:2cm auto;padding:0 2cm;}table{border-collapse:collapse;width:100%;}td,th{border:1px solid #cbd5e1;padding:5px 10px;vertical-align:top;}table[data-sig-grid]{width:100%;table-layout:fixed;border-collapse:collapse;margin-top:1.25rem;}table[data-sig-grid] td{border:none;width:50%;text-align:center;vertical-align:top;padding:4px 12px;}table[data-sig-grid] tr[data-sig-row="space"] td{height:90px;vertical-align:middle;padding:4px 12px;overflow:visible;}table[data-sig-grid] tr[data-sig-row="space"] td img{height:105px;max-height:115px;max-width:280px;width:auto;object-fit:contain;display:block;margin:-8px auto;transform:scale(1.3);transform-origin:center;mix-blend-mode:multiply;}table[data-sig-grid] tr[data-sig-row="name"] td p{width:78%;margin:0 auto;border-top:1px solid #111827;padding-top:6px;text-align:center;}a{color:#2563eb;text-decoration:underline;}</style>\n</head>\n<body>\n${rawBody}\n</body>\n</html>`;
                    const blob = new Blob([doc], { type: 'text/html;charset=utf-8' });
                    const url = URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = fileName + '.html';
                    document.body.appendChild(a);
                    a.click();
                    a.remove();
                    URL.revokeObjectURL(url);
                },

                selectAllContent() {
                    _tiptapEditor?.chain().focus().selectAll().run();
                },

                openFindReplace() {
                    this.showFindReplace = true;
                    this.updateFindCount();
                    this.$nextTick(() => this.$refs.findInput?.focus());
                },

                updateFindCount() {
                    const q = (this.findQuery || '').trim();
                    if (!q || !_tiptapEditor) {
                        this.findMatchCount = 0;
                        return;
                    }
                    const escaped = q.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
                    const text = _tiptapEditor.getText();
                    const matches = text.match(new RegExp(escaped, 'gi'));
                    this.findMatchCount = matches ? matches.length : 0;
                },

                replaceNext() {
                    const q = (this.findQuery || '').trim();
                    if (!q || !_tiptapEditor) return;
                    const lowerQ = q.toLowerCase();
                    let found = null;
                    _tiptapEditor.state.doc.descendants((node, pos) => {
                        if (found || !node.isText || !node.text) return;
                        const idx = node.text.toLowerCase().indexOf(lowerQ);
                        if (idx !== -1) {
                            found = { from: pos + idx, to: pos + idx + q.length };
                        }
                    });
                    if (found) {
                        _tiptapEditor.chain().focus().insertContentAt(found, this.replaceText || '').run();
                        this.markDirty();
                        this.updateFindCount();
                    }
                },

                replaceAll() {
                    const q = (this.findQuery || '').trim();
                    if (!q || !_tiptapEditor) return;
                    const lowerQ = q.toLowerCase();
                    const ranges = [];
                    _tiptapEditor.state.doc.descendants((node, pos) => {
                        if (!node.isText || !node.text) return;
                        const textLower = node.text.toLowerCase();
                        let start = 0;
                        let idx;
                        while ((idx = textLower.indexOf(lowerQ, start)) !== -1) {
                            ranges.push({ from: pos + idx, to: pos + idx + q.length });
                            start = idx + q.length;
                        }
                    });
                    if (ranges.length === 0) return;
                    const tr = _tiptapEditor.state.tr;
                    for (let i = ranges.length - 1; i >= 0; i--) {
                        tr.insertText(this.replaceText || '', ranges[i].from, ranges[i].to);
                    }
                    _tiptapEditor.view.dispatch(tr);
                    this.markDirty();
                    this.updateFindCount();
                },

                insertSignatureBlock() {
                    if (!_tiptapEditor) return;
                    const html = '<table data-sig-grid="true"><tbody>'
                        + '<tr data-sig-row="header">'
                        + '<td><p style="text-align: center;"><strong>Pihak Perusahaan,</strong><br>HRD / Management</p></td>'
                        + '<td><p style="text-align: center;"><strong>Menyetujui,</strong><br>Kandidat / Pelamar</p></td>'
                        + '</tr>'
                        + '<tr data-sig-row="space">'
                        + '<td><p style="text-align: center;">&nbsp;</p></td>'
                        + '<td><p style="text-align: center;">&nbsp;</p></td>'
                        + '</tr>'
                        + '<tr data-sig-row="name">'
                        + '<td><p style="text-align: center;"><strong>HRD <span style="color: #dc2626;">{{nama_perusahaan}}</span></strong></p></td>'
                        + '<td><p style="text-align: center;"><strong><span style="color: #dc2626;">{{nama_kandidat}}</span></strong></p></td>'
                        + '</tr>'
                        + '</tbody></table><p></p>';
                    _tiptapEditor.chain().focus().insertContent(html).run();
                    this.markDirty();
                    this.tick++;
                    this.$nextTick(() => this.schedulePaginate());
                },

                applyMarginPreset(cm) {
                    this.marginTop = cm;
                    this.marginBottom = cm;
                    this.marginLeft = cm;
                    this.marginRight = cm;
                    this.markDirty();
                    this.$nextTick(() => {
                        this.updateHfHeights();
                        this.schedulePaginate();
                    });
                },

                openWordCountModal() {
                    const text = _tiptapEditor ? _tiptapEditor.getText() : '';
                    const trimmed = text.trim();
                    const words = trimmed ? trimmed.split(/\s+/).length : 0;
                    const charsWithSpaces = text.length;
                    const charsNoSpaces = text.replace(/\s+/g, '').length;
                    let paragraphs = 0;
                    if (_tiptapEditor) {
                        _tiptapEditor.state.doc.descendants((node) => {
                            if (node.type.name === 'paragraph' && node.textContent.trim().length > 0) {
                                paragraphs++;
                            }
                        });
                    }
                    this.docStats = { words, charsWithSpaces, charsNoSpaces, paragraphs };
                    this.showWordCountModal = true;
                },

                openDetectedVarsModal() {
                    const html = _tiptapEditor ? _tiptapEditor.getHTML() : (this.content || '');
                    const matches = html.match(/\{\{\s*[a-zA-Z0-9_]+\s*\}\}/g) || [];
                    const counts = {};
                    matches.forEach((raw) => {
                        const key = raw.replace(/^\{\{\s*|\s*\}\}$/g, '');
                        counts[key] = (counts[key] || 0) + 1;
                    });
                    const labelMap = {};
                    (this.variables || []).forEach((v) => { labelMap[v.key] = v.label; });
                    this.detectedVars = Object.keys(counts).map((key) => ({
                        key,
                        count: counts[key],
                        known: Object.prototype.hasOwnProperty.call(labelMap, key),
                        label: labelMap[key] || 'Variabel kustom / tidak terdaftar',
                    }));
                    this.showDetectedVarsModal = true;
                },

                updateHfHeights() {
                    this.headerHeightPx = (this.showHeader || this.pageNumberPos === 'top') && this.$refs.headerBox ?
                        this.$refs.headerBox.offsetHeight :
                        0;
                    this.footerHeightPx = (this.showFooter || this.pageNumberPos === 'bottom') && this.$refs.footerBox ?
                        this.$refs.footerBox.offsetHeight :
                        0;
                    this.$nextTick(() => this.updatePageCount());
                },

                schedulePaginate(fromEdit = false) {
                    if (fromEdit) this._pendingScrollCursor = true;
                    if (this._paginateRaf) cancelAnimationFrame(this._paginateRaf);
                    this._paginateRaf = requestAnimationFrame(() => {
                        this._paginateRaf = null;
                        this.paginateEditor();
                    });
                },

                updatePageCount() {
                    this.schedulePaginate(false);
                },

                scrollCursorIntoViewIfNeeded() {
                    if (!_tiptapEditor || !_tiptapEditor.isFocused || !_tiptapEditor.view) return;
                    try {
                        const pos = _tiptapEditor.state.selection.head;
                        const coords = _tiptapEditor.view.coordsAtPos(pos);
                        if (!coords) return;
                        const topSafe = 145;
                        const bottomSafe = window.innerHeight - 64;
                        if (coords.bottom > bottomSafe) {
                            window.scrollBy({
                                top: coords.bottom - (window.innerHeight - 150),
                                behavior: 'smooth',
                            });
                        } else if (coords.top < topSafe) {
                            window.scrollBy({
                                top: coords.top - 165,
                                behavior: 'smooth',
                            });
                        }
                    } catch (_) {
                        // Ignore transient coords lookup errors during rapid edits
                    }
                },

                paginateEditor() {
                    if (this._isPaginating) return;
                    const stage = this.$refs.printablePaper;
                    const bodyEl = this.$refs.printableBody;
                    if (!stage || !bodyEl || !_tiptapEditor || !_tiptapEditor.view) return;

                    this._isPaginating = true;
                    const shouldScroll = Boolean(this._pendingScrollCursor);
                    this._pendingScrollCursor = false;

                    try {
                        const view = _tiptapEditor.view;
                        const doc = view.state.doc;
                        const pxPerCm = this.cmToPx();
                        const scale = (Number(this.zoom) || 100) / 100;

                        // 1. Ukur tinggi aktual dari DOM (tanpa hardcode)
                        const page1 = this.$refs.page1Sheet;
                        const pageHPx = (page1 && page1.offsetHeight > 0)
                            ? page1.offsetHeight
                            : (Number(this.pageHeightCm) || 29.7) * pxPerCm;

                        const headerEl = (this.showHeader || this.pageNumberPos === 'top') ? this.$refs.headerBox : null;
                        const footerEl = (this.showFooter || this.pageNumberPos === 'bottom') ? this.$refs.footerBox : null;
                        const actualHeaderHPx = (headerEl && headerEl.offsetHeight > 0) ? headerEl.offsetHeight : 0;
                        const actualFooterHPx = (footerEl && footerEl.offsetHeight > 0) ? footerEl.offsetHeight : 0;

                        if (actualHeaderHPx !== this.headerHeightPx) this.headerHeightPx = actualHeaderHPx;
                        if (actualFooterHPx !== this.footerHeightPx) this.footerHeightPx = actualFooterHPx;

                        const extraSheet = stage.querySelector('.page-sheet-extra');
                        const gapPx = (page1 && extraSheet && extraSheet.offsetTop > pageHPx)
                            ? (extraSheet.offsetTop - pageHPx)
                            : (Number(this.pageGapCm) || 0.6) * pxPerCm;

                        const stridePx = pageHPx + gapPx;
                        const marginTopPx = Number(this.marginTop ?? 2.54) * pxPerCm;
                        const marginBottomPx = Number(this.marginBottom ?? 2.54) * pxPerCm;
                        const topInsetPx = Math.max(marginTopPx, actualHeaderHPx > 0 ? actualHeaderHPx + 14 : 0);
                        const bottomInsetPx = Math.max(marginBottomPx, actualFooterHPx > 0 ? actualFooterHPx + 14 : 0);
                        const safetyBufferPx = 8;
                        const safeContentHeight = Math.max(40, pageHPx - topInsetPx - bottomInsetPx - safetyBufferPx);

                        const bodyPadTop = parseFloat(window.getComputedStyle(bodyEl).paddingTop) || topInsetPx;

                        // 2. Simulasikan posisi tiap blok top-level dan hitung tinggi Decoration.widget spacer
                        const spacers = [];
                        let y = bodyPadTop;
                        let prevMb = 0;
                        let isFirst = true;
                        let pendingBreakPage = null;
                        let maxPage = 1;

                        doc.forEach((node, offset) => {
                            const domNode = view.nodeDOM(offset);
                            if (!domNode || domNode.nodeType !== 1) return;

                            const rect = domNode.getBoundingClientRect();
                            const elH = Math.max(rect.height / scale, 1);
                            const cs = window.getComputedStyle(domNode);
                            const mt = parseFloat(cs.marginTop) || 0;
                            const mb = parseFloat(cs.marginBottom) || 0;

                            let top = isFirst ? (y + mt) : (y + Math.max(prevMb, mt));

                            if (node.type.name === 'pageBreak' || domNode.hasAttribute('data-page-break')) {
                                const pg = Math.max(1, Math.floor(Math.max(0, top) / stridePx) + 1);
                                const pageStart = (pg - 1) * stridePx + topInsetPx;
                                const pageBottom = (pg - 1) * stridePx + pageHPx - bottomInsetPx - safetyBufferPx;

                                if (top + elH > pageBottom) {
                                    const gapMid = (pg - 1) * stridePx + pageHPx + Math.max(0, (gapPx - elH) / 2);
                                    if (gapMid > top + 0.5) {
                                        const spacerH = Math.max(0, gapMid - y - (isFirst ? 0 : prevMb) - mt);
                                        if (spacerH > 0.5) {
                                            spacers.push({ pos: offset, height: Math.round(spacerH * 10) / 10 });
                                            top = gapMid;
                                        }
                                    }
                                }

                                if (top > pageStart + 4) {
                                    pendingBreakPage = pg + 1;
                                    maxPage = Math.max(maxPage, pg + 1);
                                }
                                y = top + elH;
                                prevMb = mb;
                                isFirst = false;
                                return;
                            }

                            let targetTop = null;
                            if (pendingBreakPage !== null) {
                                const breakTarget = (pendingBreakPage - 1) * stridePx + topInsetPx;
                                if (breakTarget > top + 0.5) {
                                    targetTop = breakTarget;
                                }
                                pendingBreakPage = null;
                            }

                            const effectiveTop = targetTop !== null ? targetTop : top;
                            const pg = Math.max(1, Math.floor(Math.max(0, effectiveTop) / stridePx) + 1);
                            const pageStart = (pg - 1) * stridePx + topInsetPx;
                            const pageBottom = (pg - 1) * stridePx + pageHPx - bottomInsetPx - safetyBufferPx;

                            if (effectiveTop < pageStart - 0.5) {
                                targetTop = pageStart;
                            } else if (effectiveTop + elH > pageBottom + 0.5) {
                                if (elH <= safeContentHeight || effectiveTop > pageStart + 2) {
                                    targetTop = pg * stridePx + topInsetPx;
                                }
                            }

                            if (targetTop !== null && targetTop > top + 0.5) {
                                const spacerH = Math.max(0, targetTop - y - (isFirst ? 0 : prevMb) - mt);
                                if (spacerH > 0.5) {
                                    spacers.push({ pos: offset, height: Math.round(spacerH * 10) / 10 });
                                    top = targetTop;
                                }
                            }

                            y = top + elH;
                            prevMb = mb;
                            isFirst = false;

                            const endPg = Math.max(1, Math.floor(Math.max(0, y - 1) / stridePx) + 1);
                            maxPage = Math.max(maxPage, endPg);
                        });

                        if (pendingBreakPage !== null) {
                            maxPage = Math.max(maxPage, pendingBreakPage);
                        }

                        // 3. Dispatch metadata-only transaction ke ProseMirror hanya bila spacer berubah
                        const sig = spacers.map(s => `${s.pos}:${s.height}`).join('|');
                        if (sig !== this._lastSpacerSig) {
                            this._lastSpacerSig = sig;
                            view.dispatch(view.state.tr.setMeta(paginationPluginKey, { spacers }));
                        }

                        this.pageCount = Math.max(1, maxPage);
                        this._lastPaginateTs = performance.now();
                    } finally {
                        this._isPaginating = false;
                    }

                    if (shouldScroll) {
                        this.$nextTick(() => this.scrollCursorIntoViewIfNeeded());
                    }
                },

                extraPages() {
                    if (this.pageCount <= 1) return [];
                    return Array.from({
                        length: this.pageCount - 1
                    }, (_, i) => i + 2);
                },

                extraSheetStyle(pg) {
                    const h = Number(this.pageHeightCm) || 29.7;
                    const g = Number(this.pageGapCm) || 0.6;
                    const topCm = (pg - 1) * (h + g);
                    return `top: ${topCm}cm; height: ${h}cm;`;
                },

                pageBreakGuides() {
                    return [];
                },

                syncPrintPageStyle() {
                    const id = 'offering-print-page-style';
                    let styleEl = document.getElementById(id);
                    if (!styleEl) {
                        styleEl = document.createElement('style');
                        styleEl.id = id;
                        document.head.appendChild(styleEl);
                    }
                    const w = Number(this.pageWidthCm) || 21;
                    const h = Number(this.pageHeightCm) || 29.7;
                    styleEl.textContent = `@media print { @page { size: ${w}cm ${h}cm; margin: 0; } }`;
                },

                selectHfImage(event) {
                    if (event.target && event.target.tagName === 'IMG') {
                        this.selectedHfImg = event.target;
                        const r = event.target.getBoundingClientRect();
                        this.hfBarTop = Math.max(10, r.top - 42);
                        this.hfBarLeft = Math.max(16, r.left);
                    } else {
                        this.selectedHfImg = null;
                    }
                },

                setHfImgSize(w) {
                    if (this.selectedHfImg) {
                        this.selectedHfImg.style.width = w;
                        this.selectedHfImg.style.height = 'auto';
                        const parent = this.selectedHfImg.closest('.hf-editable');
                        if (parent === this.$refs.headerEditor) this.onHfInput('header');
                        if (parent === this.$refs.footerEditor) this.onHfInput('footer');
                        this.$nextTick(() => this.updateHfHeights());
                    }
                },

                setHfImgAlign(align) {
                    if (!this.selectedHfImg) return;
                    this.selectedHfImg.style.display = 'block';
                    if (align === 'left') {
                        this.selectedHfImg.style.marginLeft = '0';
                        this.selectedHfImg.style.marginRight = 'auto';
                    } else if (align === 'center') {
                        this.selectedHfImg.style.marginLeft = 'auto';
                        this.selectedHfImg.style.marginRight = 'auto';
                    } else {
                        this.selectedHfImg.style.marginLeft = 'auto';
                        this.selectedHfImg.style.marginRight = '0';
                    }
                    const parent = this.selectedHfImg.closest('.hf-editable');
                    if (parent === this.$refs.headerEditor) this.onHfInput('header');
                    if (parent === this.$refs.footerEditor) this.onHfInput('footer');
                },

                removeHfImg() {
                    if (this.selectedHfImg) {
                        const parent = this.selectedHfImg.closest('.hf-editable');
                        this.selectedHfImg.remove();
                        this.selectedHfImg = null;
                        if (parent === this.$refs.headerEditor) this.onHfInput('header');
                        if (parent === this.$refs.footerEditor) this.onHfInput('footer');
                        this.$nextTick(() => this.updateHfHeights());
                    }
                },

                setPaperFormat(size, label, w, h) {
                    this.paperSize = size;
                    this.paperLabel = label;
                    if (this.orientation === 'portrait') {
                        this.pageWidthCm = w;
                        this.pageHeightCm = h;
                    } else {
                        this.pageWidthCm = h;
                        this.pageHeightCm = w;
                    }
                    this.$nextTick(() => {
                        this.updateHfHeights();
                        this.syncPrintPageStyle();
                    });
                },

                setOrientation(dir) {
                    if (this.orientation !== dir) {
                        this.orientation = dir;
                        const tmp = this.pageWidthCm;
                        this.pageWidthCm = this.pageHeightCm;
                        this.pageHeightCm = tmp;
                        this.$nextTick(() => {
                            this.updateHfHeights();
                            this.syncPrintPageStyle();
                        });
                    }
                },

                rulerStyle() {
                    const w = Number(this.pageWidthCm) || 21;
                    return `width: ${w}cm; min-width: ${w}cm;`;
                },

                rulerTicks() {
                    const max = Math.floor(Number(this.pageWidthCm) || 21);
                    return Array.from({
                        length: max + 1
                    }, (_, i) => i);
                },

                rulerHalfTicks() {
                    const max = Math.floor(Number(this.pageWidthCm) || 21);
                    return Array.from({
                        length: max
                    }, (_, i) => i + 0.5).filter(v => v < (Number(this.pageWidthCm) || 21));
                },

                paperStyle() {
                    const w = Number(this.pageWidthCm) || 21;
                    const h = Number(this.pageHeightCm) || 29.7;
                    const g = Number(this.pageGapCm) || 0.6;
                    const totalH = this.pageCount * h + Math.max(0, this.pageCount - 1) * g;
                    return `width: ${w}cm; min-width: ${w}cm; min-height: ${totalH}cm;`;
                },

                headerBoxStyle() {
                    return `position: absolute; top: 0; left: 0; right: 0; padding: 0;`;
                },

                effectiveMarginTopCm() {
                    const base = Number(this.marginTop ?? 2.54);
                    if (!this.showHeader && this.pageNumberPos !== 'top') return base;
                    if (this.headerHeightPx > 0) {
                        return Math.max(base, +(this.headerHeightPx / this.cmToPx() + 0.35).toFixed(2));
                    }
                    return Math.max(base, this.showHeader ? 3.8 : 1.0);
                },

                effectiveMarginBottomCm() {
                    const base = Number(this.marginBottom ?? 2.54);
                    if (!this.showFooter && this.pageNumberPos !== 'bottom') return base;
                    if (this.footerHeightPx > 0) {
                        return Math.max(base, +(this.footerHeightPx / this.cmToPx() + 0.35).toFixed(2));
                    }
                    return Math.max(base, this.showFooter ? 2.7 : 1.0);
                },

                editorPaddingStyle() {
                    const pt = this.effectiveMarginTopCm();
                    const pb = this.effectiveMarginBottomCm();
                    const pl = Number(this.marginLeft ?? 2.54);
                    const pr = Number(this.marginRight ?? 2.54);
                    return `padding: ${pt}cm ${pr}cm ${pb}cm ${pl}cm; font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; font-size: 11pt; color: #111827; line-height: ${this.lineSpacing || '1.15'};`;
                },

                openLinkPopover(btnEl) {
                    if (!_tiptapEditor) return;
                    const r = btnEl.getBoundingClientRect();
                    this.linkTop = r.bottom + 6;
                    this.linkLeft = Math.min(window.innerWidth - 336, Math.max(16, r.left));
                    this.linkError = '';

                    if (_tiptapEditor.isActive('link')) {
                        _tiptapEditor.chain().focus().extendMarkRange('link').run();
                    }

                    const { from, to } = _tiptapEditor.state.selection;
                    this._linkRange = { from, to };
                    this.linkText = _tiptapEditor.state.doc.textBetween(from, to, ' ');
                    this.linkUrl = _tiptapEditor.getAttributes('link').href || '';
                    this.hasExistingLink = _tiptapEditor.isActive('link');
                    this.showPageSetup = false;
                    this.showLinkModal = true;

                    this.$nextTick(() => {
                        if (this.linkText.trim()) {
                            this.$refs.linkUrlInput?.focus();
                        } else {
                            this.$refs.linkTextInput?.focus();
                        }
                    });
                },

                normalizeLinkUrl(raw) {
                    const val = (raw || '').trim();
                    if (!val) return '';
                    if (/^(javascript|data|vbscript):/i.test(val)) return null;
                    if (/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) return 'mailto:' + val;
                    if (/^(https?:\/\/|mailto:|tel:|\/|#)/i.test(val)) return val;
                    return 'https://' + val;
                },

                applyLink() {
                    if (!_tiptapEditor) return;
                    const href = this.normalizeLinkUrl(this.linkUrl);
                    if (href === null) {
                        this.linkError = 'URL tidak valid.';
                        return;
                    }
                    if (!href) {
                        this.linkError = 'Masukkan URL atau alamat email terlebih dahulu.';
                        return;
                    }

                    const displayText = this.linkText.trim() || this.linkUrl.trim();
                    const range = this._linkRange || _tiptapEditor.state.selection;
                    const chain = _tiptapEditor.chain().focus().setTextSelection(range);
                    const attrs = { href, target: '_blank', rel: 'noopener noreferrer' };

                    const selectedText = _tiptapEditor.state.doc.textBetween(range.from, range.to, ' ');
                    if (range.from === range.to || displayText !== selectedText) {
                        chain.insertContent({
                            type: 'text',
                            text: displayText,
                            marks: [{ type: 'link', attrs }],
                        }).run();
                    } else {
                        chain.setLink(attrs).run();
                    }

                    this.showLinkModal = false;
                    this.linkError = '';
                    this.tick++;
                },

                removeLink() {
                    if (!_tiptapEditor) return;
                    const range = this._linkRange || _tiptapEditor.state.selection;
                    _tiptapEditor.chain().focus().setTextSelection(range).extendMarkRange('link').unsetLink().run();
                    this.showLinkModal = false;
                    this.hasExistingLink = false;
                    this.tick++;
                },

                pasteImageInto(event, targetEl) {
                    const items = event.clipboardData?.items;
                    if (!items || !targetEl) return;
                    for (const item of items) {
                        if (item.type.startsWith('image/')) {
                            event.preventDefault();
                            const file = item.getAsFile();
                            if (file) {
                                const reader = new FileReader();
                                reader.onload = (e) => {
                                    const img =
                                        `<img src="${e.target.result}" style="width: 100%; height: auto; display: block;">`;
                                    targetEl.focus();
                                    document.execCommand('insertHTML', false, img);
                                    this.onHfInput(targetEl === this.$refs.headerEditor ? 'header' : 'footer');
                                };
                                reader.readAsDataURL(file);
                            }
                            return;
                        }
                    }
                },

                insertImageInto(event, targetEl) {
                    const file = event.target.files?.[0];
                    if (!file || !targetEl) return;
                    const reader = new FileReader();
                    reader.onload = (e) => {
                        const img = `<img src="${e.target.result}" style="width: 100%; height: auto; display: block;">`;
                        targetEl.focus();
                        document.execCommand('insertHTML', false, img);
                        this.onHfInput(targetEl === this.$refs.headerEditor ? 'header' : 'footer');
                    };
                    reader.readAsDataURL(file);
                    event.target.value = '';
                },

                insertImage(event) {
                    const file = event.target.files?.[0];
                    if (!file || !_tiptapEditor) return;
                    const reader = new FileReader();
                    reader.onload = (e) => {
                        _tiptapEditor.chain().focus().setImage({
                            src: e.target.result
                        }).run();
                    };
                    reader.readAsDataURL(file);
                    event.target.value = '';
                },

                changeFontSize(delta) {
                    this.fontSize = Math.min(72, Math.max(8, (parseInt(this.fontSize) || 12) + delta));
                    this.applyFontSize();
                },

                applyFontSize() {
                    const size = Math.min(72, Math.max(8, parseInt(this.fontSize) || 12));
                    this.fontSize = size;
                    if (_tiptapEditor) {
                        _tiptapEditor.chain().focus().setFontSize(size + 'pt').run();
                        this.tick++;
                    }
                },

                init() {
                    this.syncPrintPageStyle();

                    this.$watch('pageWidthCm', () => {
                        this.markDirty();
                        this.syncPrintPageStyle();
                        this.$nextTick(() => this.updateHfHeights());
                    });
                    this.$watch('pageHeightCm', () => {
                        this.markDirty();
                        this.syncPrintPageStyle();
                    });
                    this.$watch('marginLeft', () => { this.markDirty(); this.$nextTick(() => this.updateHfHeights()); });
                    this.$watch('marginRight', () => { this.markDirty(); this.$nextTick(() => this.updateHfHeights()); });
                    this.$watch('showHeader', () => { this.markDirty(); this.$nextTick(() => this.updateHfHeights()); });
                    this.$watch('showFooter', () => { this.markDirty(); this.$nextTick(() => this.updateHfHeights()); });
                    this.$watch('pageNumberPos', () => { this.markDirty(); this.$nextTick(() => this.updateHfHeights()); });
                    this.$watch('marginTop', () => { this.markDirty(); this.$nextTick(() => this.schedulePaginate()); });
                    this.$watch('marginBottom', () => { this.markDirty(); this.$nextTick(() => this.schedulePaginate()); });
                    this.$watch('lineSpacing', () => { this.markDirty(); this.$nextTick(() => this.schedulePaginate()); });
                    this.$watch('zoom', () => this.$nextTick(() => this.schedulePaginate()));

                    // Global keyboard shortcuts (Ctrl+S, Ctrl+P, Ctrl+H), beforeunload & saved event
                    if (typeof _editorGlobalCleanup === 'function') {
                        _editorGlobalCleanup();
                    }
                    const onKeyDown = (e) => {
                        if (e.key === 'Escape' && this.showLeaveModal) {
                            this.closeLeaveModal();
                            return;
                        }
                        if (e.key === 'Escape' && this.paintFormatActive) {
                            this.cancelPaintFormat();
                            return;
                        }
                        if ((e.ctrlKey || e.metaKey) && !e.altKey) {
                            const key = (e.key || '').toLowerCase();
                            if (key === 's') {
                                e.preventDefault();
                                this.syncAndSave();
                            } else if (key === 'p') {
                                e.preventDefault();
                                this.printDocument();
                            } else if (key === 'h') {
                                e.preventDefault();
                                this.openFindReplace();
                            }
                        }
                    };
                    const onBeforeUnload = (e) => {
                        if (!this._bypassBeforeUnload && this.hasUnsavedChanges()) {
                            e.preventDefault();
                            e.returnValue = '';
                        }
                    };
                    const onDocumentLinkClick = (e) => {
                        if (e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) {
                            return;
                        }
                        if (!this.hasUnsavedChanges()) return;
                        const link = e.target?.closest?.('a[href]');
                        if (!link) return;
                        if (link.closest('#printable-paper')) return;
                        const href = link.getAttribute('href');
                        if (!href || href.startsWith('#') || href.startsWith('javascript:') || link.target === '_blank' || link.hasAttribute('download')) {
                            return;
                        }
                        e.preventDefault();
                        this.openLeaveModal(link.href);
                    };
                    const onSaved = () => {
                        this.captureInitialSnapshot();
                        if (this._pendingSaveAndLeaveUrl) {
                            const target = this._pendingSaveAndLeaveUrl;
                            this._pendingSaveAndLeaveUrl = '';
                            this.isSavingAndLeaving = false;
                            this.showLeaveModal = false;
                            this.pendingLeaveUrl = '';
                            this._bypassBeforeUnload = true;
                            window.location.href = target;
                        }
                    };
                    window.addEventListener('keydown', onKeyDown);
                    window.addEventListener('beforeunload', onBeforeUnload);
                    document.addEventListener('click', onDocumentLinkClick);
                    window.addEventListener('offering-template-saved', onSaved);
                    _editorGlobalCleanup = () => {
                        window.removeEventListener('keydown', onKeyDown);
                        window.removeEventListener('beforeunload', onBeforeUnload);
                        document.removeEventListener('click', onDocumentLinkClick);
                        window.removeEventListener('offering-template-saved', onSaved);
                    };

                    this.$nextTick(() => {
                        if (this.$refs.headerEditor && this.headerHtml) {
                            this.$refs.headerEditor.innerHTML = this.headerHtml;
                            this.onHfInput('header');
                            this.$refs.headerEditor.querySelectorAll('img').forEach(img => {
                                if (!img.complete) img.addEventListener('load', () => this
                                    .updateHfHeights(), {
                                        once: true
                                    });
                            });
                        }
                        if (this.$refs.footerEditor && this.footerHtml) {
                            this.$refs.footerEditor.innerHTML = this.footerHtml;
                            this.onHfInput('footer');
                            this.$refs.footerEditor.querySelectorAll('img').forEach(img => {
                                if (!img.complete) img.addEventListener('load', () => this
                                    .updateHfHeights(), {
                                        once: true
                                    });
                            });
                        }

                        if (typeof ResizeObserver !== 'undefined') {
                            this._hfObserver = new ResizeObserver(() => this.updateHfHeights());
                            if (this.$refs.headerBox) this._hfObserver.observe(this.$refs.headerBox);
                            if (this.$refs.footerBox) this._hfObserver.observe(this.$refs.footerBox);

                            this._paperObserver = new ResizeObserver(() => {
                                if (!this._isPaginating && (!this._lastPaginateTs || performance.now() - this._lastPaginateTs > 48)) {
                                    this.schedulePaginate(false);
                                }
                            });
                            if (this.$refs.printableBody) this._paperObserver.observe(this.$refs.printableBody);
                        }
                        this.updateHfHeights();
                        this.schedulePaginate();
                    });

                    window._activeOfferingEditorAlpine = this;

                    const mountEditor = () => {
                        if (typeof window.initOfferingEditor === 'function') {
                            const el = this.$refs.editorElement;
                            if (!el) return;
                            // Reuse existing live TipTap instance if Livewire re-initialized Alpine after save()
                            if (_tiptapEditor && !_tiptapEditor.isDestroyed && el.contains(_tiptapEditor.view?.dom)) {
                                this.content = _tiptapEditor.getHTML();
                                this.canUndo = _tiptapEditor.can().undo();
                                this.canRedo = _tiptapEditor.can().redo();
                                this.$nextTick(() => {
                                    this.schedulePaginate();
                                    requestAnimationFrame(() => requestAnimationFrame(() => this.captureInitialSnapshot()));
                                });
                                return;
                            }
                            if (_tiptapEditor && !_tiptapEditor.isDestroyed) {
                                _tiptapEditor.destroy();
                                _tiptapEditor = null;
                            }
                            el.innerHTML = '';
                            _tiptapEditor = window.initOfferingEditor({
                                element: el,
                                content: this.content,
                                onUpdate: (html) => {
                                    const ctx = window._activeOfferingEditorAlpine;
                                    if (!ctx) return;
                                    ctx.content = html;
                                    if (ctx._ready) {
                                        ctx.markDirty();
                                    }
                                    ctx.tick++;
                                    ctx.schedulePaginate(true);
                                },
                                onTransaction: (ed) => {
                                    const ctx = window._activeOfferingEditorAlpine;
                                    if (!ctx) return;
                                    ctx.canUndo = ed.can().undo();
                                    ctx.canRedo = ed.can().redo();
                                },
                                onHeadingsUpdate: (headings) => {
                                    const ctx = window._activeOfferingEditorAlpine;
                                    if (ctx) ctx.headings = headings;
                                }
                            });
                            this.$nextTick(() => {
                                this.schedulePaginate();
                                requestAnimationFrame(() => requestAnimationFrame(() => this.captureInitialSnapshot()));
                            });
                        } else {
                            setTimeout(mountEditor, 50);
                        }
                    };
                    this.$nextTick(mountEditor);
                },

                runCmd(fn) {
                    if (_tiptapEditor) {
                        fn(_tiptapEditor);
                        this.tick++;
                    }
                },

                togglePaintFormat() {
                    if (this.paintFormatActive) {
                        this.cancelPaintFormat();
                        return;
                    }
                    if (!_tiptapEditor) return;

                    const ed = _tiptapEditor;
                    const textStyleAttrs = ed.getAttributes('textStyle') || {};
                    const fontSizeAttrs = ed.getAttributes('fontSize') || {};
                    const highlightAttrs = ed.getAttributes('highlight') || {};
                    const paragraphAttrs = ed.getAttributes('paragraph') || {};
                    const headingAttrs = ed.getAttributes('heading') || {};
                    const textAlign = headingAttrs.textAlign || paragraphAttrs.textAlign || null;

                    this.copiedFormat = {
                        bold: ed.isActive('bold'),
                        italic: ed.isActive('italic'),
                        underline: ed.isActive('underline'),
                        strike: ed.isActive('strike'),
                        color: textStyleAttrs.color || null,
                        fontFamily: textStyleAttrs.fontFamily || null,
                        fontSize: fontSizeAttrs.size || null,
                        highlight: ed.isActive('highlight') ? (highlightAttrs.color || '#fef08a') : null,
                        textAlign,
                    };
                    this.paintFormatActive = true;
                },

                cancelPaintFormat() {
                    this.paintFormatActive = false;
                    this.copiedFormat = null;
                },

                applyPaintFormatOnMouseUp() {
                    if (!this.paintFormatActive || !this.copiedFormat || !_tiptapEditor) return;
                    requestAnimationFrame(() => {
                        if (!this.paintFormatActive || !this.copiedFormat || !_tiptapEditor) return;
                        const ed = _tiptapEditor;
                        const fmt = this.copiedFormat;
                        const { from, to } = ed.state.selection;

                        let chain = ed.chain().focus();

                        if (from !== to) {
                            chain = chain.unsetAllMarks();
                            if (fmt.bold) chain = chain.setBold();
                            if (fmt.italic) chain = chain.setItalic();
                            if (fmt.underline) chain = chain.setUnderline();
                            if (fmt.strike) chain = chain.setStrike();
                            if (fmt.color) chain = chain.setColor(fmt.color);
                            if (fmt.fontFamily) chain = chain.setFontFamily(fmt.fontFamily);
                            if (fmt.fontSize) chain = chain.setFontSize(fmt.fontSize);
                            if (fmt.highlight) chain = chain.setHighlight({ color: fmt.highlight });
                        }

                        if (fmt.textAlign) {
                            chain = chain.setTextAlign(fmt.textAlign);
                        }

                        chain.run();
                        this.tick++;
                        this.cancelPaintFormat();
                    });
                },

                isActive(name, attrs = {}) {
                    void this.tick;
                    return _tiptapEditor ? _tiptapEditor.isActive(name, attrs) : false;
                },

                setHeading(val, label = 'Normal text') {
                    this.headingLabel = label;
                    if (!_tiptapEditor) return;
                    if (val === 'paragraph') {
                        _tiptapEditor.chain().focus().setParagraph().run();
                    } else {
                        _tiptapEditor.chain().focus().toggleHeading({
                            level: parseInt(val)
                        }).run();
                    }
                    this.tick++;
                },

                setFont(family, label) {
                    this.fontLabel = label;
                    if (_tiptapEditor) {
                        _tiptapEditor.chain().focus().setFontFamily(family).run();
                        this.tick++;
                    }
                },

                insertPageBreak() {
                    if (_tiptapEditor) {
                        _tiptapEditor.chain().focus().insertPageBreak().run();
                        this.tick++;
                        this.$nextTick(() => this.schedulePaginate());
                    }
                },

                openTablePopover(btnEl) {
                    const r = btnEl.getBoundingClientRect();
                    this.tablePickerTop = r.bottom + 6;
                    this.tablePickerLeft = Math.min(window.innerWidth - 260, Math.max(16, r.left));
                    this.tableHoverCol = 1;
                    this.tableHoverRow = 1;
                    this.showLinkModal = false;
                    this.showPageSetup = false;
                    this.showTablePicker = !this.showTablePicker;
                },

                insertTable(rows = 3, cols = 3) {
                    _tiptapEditor?.chain().focus().insertTable({
                        rows: Number(rows) || 3,
                        cols: Number(cols) || 3,
                        withHeaderRow: false
                    }).run();
                    this.showTablePicker = false;
                    this.tick++;
                    this.$nextTick(() => this.schedulePaginate());
                },

                formatVar(key) {
                    return '{' + '{' + key + '}' + '}';
                },

                filteredVariableGroups(query = '') {
                    const q = String(query || '').trim().toLowerCase();
                    const order = ['KANDIDAT', 'PEKERJAAN & KOMPENSASI', 'SURAT & PERUSAHAAN'];
                    const grouped = {};

                    (this.variables || []).forEach((v) => {
                        const cat = v.category || 'LAINNYA';
                        const haystack = [
                            v.label || '',
                            v.key || '',
                            this.formatVar(v.key || ''),
                            v.example || '',
                            cat,
                        ].join(' ').toLowerCase();

                        if (q && !haystack.includes(q)) return;
                        if (!grouped[cat]) grouped[cat] = [];
                        grouped[cat].push(v);
                    });

                    const keys = Object.keys(grouped).sort((a, b) => {
                        const ia = order.indexOf(a);
                        const ib = order.indexOf(b);
                        if (ia === -1 && ib === -1) return a.localeCompare(b);
                        if (ia === -1) return 1;
                        if (ib === -1) return -1;
                        return ia - ib;
                    });

                    return keys.map((category) => ({
                        category,
                        items: grouped[category],
                    }));
                },

                insertVariable(key) {
                    _tiptapEditor?.chain().focus().insertContent(
                        '<span style="color: #dc2626;">' + this.formatVar(key) + '</span> ').run();
                    this.tick++;
                },

                printDocument() {
                    this.selectedHfImg = null;
                    this.updateHfHeights();
                    const rawBody = _tiptapEditor ? _tiptapEditor.getHTML() : (this.content || '');
                    const cleanedBody = rawBody.replace(/(<p>(\s|<br\s*\/?>|&nbsp;)*<\/p>)+$/gi, '');
                    const liveHeader = this.showHeader
                        ? (this.$refs.headerEditor && !this.checkElEmpty(this.$refs.headerEditor)
                            ? this.$refs.headerEditor.innerHTML
                            : (this.headerHtml || ''))
                        : '';
                    const liveFooter = this.showFooter
                        ? (this.$refs.footerEditor && !this.checkElEmpty(this.$refs.footerEditor)
                            ? this.$refs.footerEditor.innerHTML
                            : (this.footerHtml || ''))
                        : '';

                    if (typeof window.printOfferingDocument === 'function') {
                        window.printOfferingDocument({
                            title: this.templateName || 'Offering Letter',
                            pageWidthCm: Number(this.pageWidthCm) || 21,
                            pageHeightCm: Number(this.pageHeightCm) || 29.7,
                            marginTop: Number(this.marginTop ?? 2.54),
                            marginRight: Number(this.marginRight ?? 2.54),
                            marginBottom: Number(this.marginBottom ?? 2.54),
                            marginLeft: Number(this.marginLeft ?? 2.54),
                            effectiveMarginTopCm: this.effectiveMarginTopCm(),
                            effectiveMarginBottomCm: this.effectiveMarginBottomCm(),
                            lineSpacing: this.lineSpacing || '1.15',
                            headerHtml: liveHeader,
                            bodyHtml: cleanedBody,
                            footerHtml: liveFooter,
                            pageNumberPos: this.pageNumberPos || 'none',
                            pageCount: this.pageCount || 1,
                        });
                        return;
                    }

                    this.syncPrintPageStyle();
                    this.$nextTick(() => {
                        window.print();
                    });
                },

                applyCompanyLayout() {
                    this.showHeader = true;
                    this.showFooter = true;
                    this.pageNumberPos = 'bottom';
                    this.$nextTick(() => {
                        if (this.$refs.headerEditor && typeof window.getCompanyHeaderHtml === 'function') {
                            this.$refs.headerEditor.innerHTML = window.getCompanyHeaderHtml();
                            this.onHfInput('header');
                            this.$refs.headerEditor.querySelectorAll('img').forEach(img => {
                                if (!img.complete) img.addEventListener('load', () => this
                                    .updateHfHeights(), {
                                        once: true
                                    });
                            });
                        }
                        if (this.$refs.footerEditor && typeof window.getCompanyFooterHtml === 'function') {
                            this.$refs.footerEditor.innerHTML = window.getCompanyFooterHtml();
                            this.onHfInput('footer');
                            this.$refs.footerEditor.querySelectorAll('img').forEach(img => {
                                if (!img.complete) img.addEventListener('load', () => this
                                    .updateHfHeights(), {
                                        once: true
                                    });
                            });
                        }
                        this.updateHfHeights();
                    });
                },

                applyBlankLayout() {
                    this.showHeader = false;
                    this.showFooter = false;
                    this.pageNumberPos = 'none';
                    this.selectedHfImg = null;
                    this.$nextTick(() => this.updateHfHeights());
                },

                collectPayload() {
                    const rawContent = _tiptapEditor ? _tiptapEditor.getHTML() : this.content;
                    const cleanedContent = (rawContent || '').replace(/(<p>(\s|<br\s*\/?>|&nbsp;)*<\/p>)+$/gi, '');
                    const headerHtml = this.$refs.headerEditor ?
                        (this.checkElEmpty(this.$refs.headerEditor) ? '' : this.$refs.headerEditor.innerHTML) :
                        (this.headerHtml || '');
                    const footerHtml = this.$refs.footerEditor ?
                        (this.checkElEmpty(this.$refs.footerEditor) ? '' : this.$refs.footerEditor.innerHTML) :
                        (this.footerHtml || '');
                    const settings = {
                        paperSize: this.paperSize,
                        paperLabel: this.paperLabel,
                        pageWidthCm: Number(this.pageWidthCm) || 21,
                        pageHeightCm: Number(this.pageHeightCm) || 29.7,
                        orientation: this.orientation,
                        marginTop: Number(this.marginTop ?? 2.54),
                        marginBottom: Number(this.marginBottom ?? 2.54),
                        marginLeft: Number(this.marginLeft ?? 2.54),
                        marginRight: Number(this.marginRight ?? 2.54),
                        lineSpacing: this.lineSpacing || '1.15',
                        showHeader: Boolean(this.showHeader),
                        showFooter: Boolean(this.showFooter),
                        pageNumberPos: this.pageNumberPos || 'none',
                    };
                    return { cleanedContent, headerHtml, footerHtml, settings };
                },

                duplicateTemplate() {
                    const { cleanedContent, headerHtml, footerHtml, settings } = this.collectPayload();
                    this._bypassBeforeUnload = true;
                    this.isDirty = false;
                    this.$wire.duplicate(cleanedContent, headerHtml, footerHtml, settings);
                },

                syncAndSave() {
                    const currentName = (this.$refs.nameInput ? this.$refs.nameInput.value : this.templateName || '')
                        .trim();
                    this.templateName = this.$refs.nameInput ? this.$refs.nameInput.value : this.templateName;
                    if (!currentName) {
                        this.nameError = 'Nama template offering letter wajib diisi sebelum menyimpan.';
                        this.$refs.nameInput?.focus();
                        return;
                    }
                    this.nameError = '';

                    const { cleanedContent, headerHtml, footerHtml, settings } = this.collectPayload();
                    this.$wire.save(cleanedContent, headerHtml, footerHtml, settings);
                }
            }
        }

document.addEventListener('alpine:init', () => {
    if (window.Alpine && typeof window.offeringTemplateEditor === 'function') {
        window.Alpine.data('offeringTemplateEditor', window.offeringTemplateEditor);
    }
});
