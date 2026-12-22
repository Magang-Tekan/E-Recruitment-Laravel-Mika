import { Editor, Mark, Node } from '@tiptap/core';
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
    const w = window.open('', '_blank', 'width=900,height=1100');
    if (!w) return;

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

    w.document.write(`<!DOCTYPE html>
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
        .print-body table[data-sig-grid] { margin-top: 1.25rem; }
        .print-body table[data-sig-grid] td, .print-body table[data-sig-grid] th { border: none !important; padding: 4px 8px !important; background: transparent !important; width: 50%; text-align: center !important; }
        .print-body img { max-width: 100%; height: auto; }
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
        <tbody><tr><td class="print-body">${bodyHtml}</td></tr></tbody>
        <tfoot><tr><td><div class="hf-footer-space"></div></td></tr></tfoot>
    </table>
    <script>
        window.onload = () => {
            window.print();
            window.close();
        };
    <\/script>
</body>
</html>`);
    w.document.close();
};

window.initOfferingEditor = function ({ element, content, onUpdate, onHeadingsUpdate }) {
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
            TableRow,
            TableHeader,
            TableCell,
            Link.configure({
                openOnClick: false,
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
