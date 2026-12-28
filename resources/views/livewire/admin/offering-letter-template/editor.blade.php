@php
    $routePrefix = request()->routeIs('admin.*') ? 'admin.' : 'recruiter.';
@endphp

<div class="min-h-screen bg-gray-100 dark:bg-slate-950 flex flex-col" x-data="offeringTemplateEditor({
    initialName: @js($name),
    initialEmployeeType: @js($employee_type),
    initialIsActive: @js((bool) $is_active),
    initialContent: @js($content),
    initialHeaderHtml: @js($header_html ?? ''),
    initialFooterHtml: @js($footer_html ?? ''),
    initialSettings: @js($settings),
    variables: @js($this->availableVariables),
    createUrl: @js(route($routePrefix . 'offering_letter_template.create')),
    isNewTemplate: @js(!$templateId)
})">

    {{-- Top Bar (Google Docs 2-row header + Formatting Capsule) --}}
    <div class="bg-white dark:bg-slate-900 border-b border-gray-200 dark:border-slate-800 dark:text-slate-200 px-4 pt-2.5 pb-2.5 sticky top-0 z-30 print:hidden transition-colors">
        <div class="max-w-7xl mx-auto flex flex-wrap items-center justify-between gap-3">
            {{-- Left: Back + Doc Icon + 2-Row Title/Status & Menu Bar --}}
            <div class="flex items-start gap-2.5 flex-1 min-w-[280px]">
                <a href="{{ route($routePrefix . 'offering_letter_template') }}"
                    @click="confirmLeaveIfDirty($event)"
                    class="p-2 mt-0.5 rounded-lg hover:bg-gray-100 dark:hover:bg-slate-800 text-gray-600 dark:text-slate-300 transition shrink-0" title="Kembali">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                </a>
                <div class="w-9 h-9 mt-0.5 rounded-lg bg-emerald-500 text-white flex items-center justify-center shrink-0 shadow-xs">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>

                <div class="flex-1 min-w-0">
                    {{-- Row 1: Inline Document Title + Real-Time Save Status --}}
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-0.5">
                        <div class="flex-1 min-w-[180px] max-w-md">
                            <input type="text" x-ref="nameInput" wire:model="name"
                                @input="templateName = $event.target.value; markDirty(); if (templateName.trim()) nameError = ''"
                                placeholder="Templat dokumen tanpa judul"
                                :class="nameError ? 'border-red-500 focus:border-red-500 bg-red-50/40 dark:bg-red-950/30' :
                                    'border-transparent hover:border-gray-300 dark:hover:border-slate-700 focus:border-emerald-500 bg-transparent'"
                                class="w-full text-[15px] font-semibold text-gray-900 dark:text-slate-100 placeholder-gray-400 dark:placeholder-slate-500 border-0 border-b focus:ring-0 px-1 py-0 leading-snug transition">
                            <span x-show="nameError" x-cloak x-text="nameError"
                                class="text-[11px] font-medium text-red-600 block px-1 mt-0.5"></span>
                            @error('name')
                                <span x-show="!nameError"
                                    class="text-[11px] font-medium text-red-600 block px-1 mt-0.5">{{ $message }}</span>
                            @enderror
                        </div>

                        {{-- Real-Time Save Status Indicator --}}
                        <div class="inline-flex items-center gap-1.5 text-[11.5px] select-none shrink-0">
                            <span wire:loading.flex wire:target="save,duplicate"
                                class="items-center gap-1.5 text-amber-600 font-medium leading-none">
                                <svg class="w-4 h-4 shrink-0 animate-spin" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
                                </svg>
                                <span>Menyimpan...</span>
                            </span>
                            <span wire:loading.remove wire:target="save,duplicate" x-show="isDirty" x-cloak
                                class="inline-flex items-center gap-1.5 text-gray-500 dark:text-slate-400 font-medium leading-none">
                                <svg class="w-4 h-4 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="m2 2 20 20" />
                                    <path d="M5.782 5.782A7 7 0 0 0 9 19h8.5a4.5 4.5 0 0 0 1.307-.193" />
                                    <path d="M21.532 16.5A4.5 4.5 0 0 0 17.5 10h-1.79A7.008 7.008 0 0 0 10 5.07" />
                                </svg>
                                <span>Perubahan belum disimpan</span>
                            </span>
                            <span wire:loading.remove wire:target="save,duplicate" x-show="!isDirty" x-cloak
                                class="inline-flex items-center gap-1.5 text-emerald-600 dark:text-emerald-400 font-medium leading-none">
                                <svg class="w-4 h-4 shrink-0 text-emerald-600 dark:text-emerald-400" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M17.5 19H9a7 7 0 1 1 6.71-9h1.79a4.5 4.5 0 1 1 0 9Z" />
                                    <path d="m9 14 2 2 4-4" />
                                </svg>
                                <span>Tersimpan</span>
                            </span>
                        </div>
                    </div>

                    {{-- Row 2: Google Docs-style Interactive Menu Bar --}}
                    <nav aria-label="Menu Editor" @click.away="activeMenu = null"
                        @keydown.escape.window="if (activeMenu) activeMenu = null"
                        class="flex items-center flex-wrap gap-0.5 mt-1 -ml-1.5 text-[12.5px] text-gray-700 dark:text-slate-200 select-none">

                        {{-- 1. FILE --}}
                        <div class="relative">
                            <button type="button" @mousedown.prevent
                                @click="toggleMenu('file')" @mouseenter="hoverMenu('file')"
                                :class="activeMenu === 'file' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-300' : 'hover:bg-gray-100 dark:hover:bg-slate-800'"
                                class="px-2 py-0.5 rounded-md font-medium transition cursor-pointer">File</button>
                            <div x-show="activeMenu === 'file'" x-cloak
                                class="absolute left-0 mt-1 w-60 bg-white dark:bg-slate-900 rounded-xl shadow-xl border border-gray-200 dark:border-slate-700 py-1.5 z-50 text-xs">
                                <button type="button" @click="activeMenu = null; confirmNewTemplate()"
                                    class="w-full text-left px-3.5 py-2 hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-800 dark:text-slate-200 flex items-center justify-between gap-2">
                                    <span>Templat Baru</span>
                                </button>
                                <button type="button" @click="activeMenu = null; syncAndSave()"
                                    class="w-full text-left px-3.5 py-2 hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-800 dark:text-slate-200 flex items-center justify-between gap-2">
                                    <span>Simpan</span>
                                    <span class="text-[10.5px] text-gray-400 dark:text-slate-500 font-mono">Ctrl+S</span>
                                </button>
                                <button type="button" @click="activeMenu = null; duplicateTemplate()"
                                    class="w-full text-left px-3.5 py-2 hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-800 dark:text-slate-200 flex items-center justify-between gap-2">
                                    <span>Duplikat Templat</span>
                                </button>
                                <div class="my-1 border-t border-gray-100 dark:border-slate-800"></div>
                                <button type="button" @click="activeMenu = null; printDocument()"
                                    class="w-full text-left px-3.5 py-2 hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-800 dark:text-slate-200 flex items-center justify-between gap-2">
                                    <span>Pratinjau Cetak / Cetak</span>
                                    <span class="text-[10.5px] text-gray-400 dark:text-slate-500 font-mono">Ctrl+P</span>
                                </button>
                                <button type="button" @click="activeMenu = null; exportHtml()"
                                    class="w-full text-left px-3.5 py-2 hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-800 dark:text-slate-200 flex items-center justify-between gap-2">
                                    <span>Ekspor HTML (.html)</span>
                                </button>
                            </div>
                        </div>

                        {{-- 2. EDIT --}}
                        <div class="relative">
                            <button type="button" @mousedown.prevent
                                @click="toggleMenu('edit')" @mouseenter="hoverMenu('edit')"
                                :class="activeMenu === 'edit' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-300' : 'hover:bg-gray-100 dark:hover:bg-slate-800'"
                                class="px-2 py-0.5 rounded-md font-medium transition cursor-pointer">Edit</button>
                            <div x-show="activeMenu === 'edit'" x-cloak
                                class="absolute left-0 mt-1 w-56 bg-white dark:bg-slate-900 rounded-xl shadow-xl border border-gray-200 dark:border-slate-700 py-1.5 z-50 text-xs">
                                <button type="button" @mousedown.prevent @click="activeMenu = null; runCmd(e => e.chain().focus().undo().run())"
                                    class="w-full text-left px-3.5 py-2 hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-800 dark:text-slate-200 flex items-center justify-between gap-2">
                                    <span>Urungkan (Undo)</span>
                                    <span class="text-[10.5px] text-gray-400 dark:text-slate-500 font-mono">Ctrl+Z</span>
                                </button>
                                <button type="button" @mousedown.prevent @click="activeMenu = null; runCmd(e => e.chain().focus().redo().run())"
                                    class="w-full text-left px-3.5 py-2 hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-800 dark:text-slate-200 flex items-center justify-between gap-2">
                                    <span>Ulangi (Redo)</span>
                                    <span class="text-[10.5px] text-gray-400 dark:text-slate-500 font-mono">Ctrl+Y</span>
                                </button>
                                <div class="my-1 border-t border-gray-100 dark:border-slate-800"></div>
                                <button type="button" @mousedown.prevent @click="activeMenu = null; selectAllContent()"
                                    class="w-full text-left px-3.5 py-2 hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-800 dark:text-slate-200 flex items-center justify-between gap-2">
                                    <span>Pilih Semua</span>
                                    <span class="text-[10.5px] text-gray-400 dark:text-slate-500 font-mono">Ctrl+A</span>
                                </button>
                                <button type="button" @click="activeMenu = null; openFindReplace()"
                                    class="w-full text-left px-3.5 py-2 hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-800 dark:text-slate-200 flex items-center justify-between gap-2">
                                    <span>Cari &amp; Ganti</span>
                                    <span class="text-[10.5px] text-gray-400 dark:text-slate-500 font-mono">Ctrl+H</span>
                                </button>
                            </div>
                        </div>

                        {{-- 3. VIEW --}}
                        <div class="relative">
                            <button type="button" @mousedown.prevent
                                @click="toggleMenu('view')" @mouseenter="hoverMenu('view')"
                                :class="activeMenu === 'view' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-300' : 'hover:bg-gray-100 dark:hover:bg-slate-800'"
                                class="px-2 py-0.5 rounded-md font-medium transition cursor-pointer">View</button>
                            <div x-show="activeMenu === 'view'" x-cloak
                                class="absolute left-0 mt-1 w-60 bg-white dark:bg-slate-900 rounded-xl shadow-xl border border-gray-200 dark:border-slate-700 py-1.5 z-50 text-xs">
                                <button type="button" @click="showOutline = !showOutline; activeMenu = null"
                                    class="w-full text-left px-3.5 py-2 hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-800 dark:text-slate-200 flex items-center justify-between gap-2">
                                    <span>Tampilkan Panel Outline</span>
                                    <span x-show="showOutline" class="text-emerald-600 dark:text-emerald-400 font-bold">✓</span>
                                </button>
                                <button type="button" @click="showRuler = !showRuler; activeMenu = null"
                                    class="w-full text-left px-3.5 py-2 hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-800 dark:text-slate-200 flex items-center justify-between gap-2">
                                    <span>Tampilkan Penggaris (Ruler)</span>
                                    <span x-show="showRuler" class="text-emerald-600 dark:text-emerald-400 font-bold">✓</span>
                                </button>
                                <div class="my-1 border-t border-gray-100 dark:border-slate-800"></div>
                                <div class="px-3.5 py-1 text-[10.5px] font-semibold uppercase tracking-wider text-gray-400 dark:text-slate-500">Zoom</div>
                                <template x-for="z in [75, 100, 125, 150]" :key="'mv-z-' + z">
                                    <button type="button" @click="zoom = z; activeMenu = null"
                                        class="w-full text-left px-3.5 py-1.5 hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-800 dark:text-slate-200 flex items-center justify-between gap-2">
                                        <span x-text="z + '%'"></span>
                                        <span x-show="Number(zoom) === z" class="text-emerald-600 dark:text-emerald-400 font-bold">✓</span>
                                    </button>
                                </template>
                            </div>
                        </div>

                        {{-- 4. INSERT --}}
                        <div class="relative">
                            <button type="button" @mousedown.prevent
                                @click="toggleMenu('insert')" @mouseenter="hoverMenu('insert')"
                                :class="activeMenu === 'insert' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-300' : 'hover:bg-gray-100 dark:hover:bg-slate-800'"
                                class="px-2 py-0.5 rounded-md font-medium transition cursor-pointer">Insert</button>
                            <div x-show="activeMenu === 'insert'" x-cloak
                                class="absolute left-0 mt-1 w-64 bg-white dark:bg-slate-900 rounded-xl shadow-xl border border-gray-200 dark:border-slate-700 py-1.5 z-50 text-xs">
                                <button type="button" @click="showInsertVarList = !showInsertVarList"
                                    class="w-full text-left px-3.5 py-2 hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-800 dark:text-slate-200 flex items-center justify-between gap-2 font-medium">
                                    <span>Sisipkan Variabel <code class="text-[11px] text-emerald-600 dark:text-emerald-400">@{{...}}</code></span>
                                    <svg class="w-3.5 h-3.5 text-gray-400 transition-transform"
                                        :class="showInsertVarList ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </button>
                                <div x-show="showInsertVarList" class="max-h-44 overflow-y-auto bg-gray-50/80 dark:bg-slate-800/70 border-y border-gray-100 dark:border-slate-700 py-1">
                                    <template x-for="v in variables" :key="'mi-v-' + v.key">
                                        <button type="button" @mousedown.prevent @click="insertVariable(v.key); activeMenu = null; showInsertVarList = false"
                                            class="w-full text-left px-4 py-1.5 hover:bg-emerald-50 dark:hover:bg-slate-700/70 flex items-center justify-between gap-2">
                                            <span class="text-gray-700 dark:text-slate-200 truncate" x-text="v.label"></span>
                                            <code class="text-[10px] text-emerald-600 dark:text-emerald-400 shrink-0" x-text="formatVar(v.key)"></code>
                                        </button>
                                    </template>
                                </div>
                                <button type="button" @mousedown.prevent @click="activeMenu = null; insertTable(3, 3)"
                                    class="w-full text-left px-3.5 py-2 hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-800 dark:text-slate-200 flex items-center justify-between gap-2">
                                    <span>Tabel (3 × 3)</span>
                                </button>
                                <button type="button" @click="activeMenu = null; $refs.imageInput?.click()"
                                    class="w-full text-left px-3.5 py-2 hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-800 dark:text-slate-200 flex items-center justify-between gap-2">
                                    <span>Gambar</span>
                                </button>
                                <button type="button" @mousedown.prevent @click="activeMenu = null; openLinkPopover($el)"
                                    class="w-full text-left px-3.5 py-2 hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-800 dark:text-slate-200 flex items-center justify-between gap-2">
                                    <span>Tautan (Link)</span>
                                </button>
                                <div class="my-1 border-t border-gray-100 dark:border-slate-800"></div>
                                <button type="button" @mousedown.prevent @click="activeMenu = null; runCmd(e => e.chain().focus().setHorizontalRule().run())"
                                    class="w-full text-left px-3.5 py-2 hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-800 dark:text-slate-200 flex items-center justify-between gap-2">
                                    <span>Garis Pemisah (Horizontal Rule)</span>
                                </button>
                                <button type="button" @mousedown.prevent @click="activeMenu = null; insertPageBreak()"
                                    class="w-full text-left px-3.5 py-2 hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-800 dark:text-slate-200 flex items-center justify-between gap-2">
                                    <span>Page Break</span>
                                    <span class="text-[10.5px] text-gray-400 dark:text-slate-500 font-mono">Ctrl+Enter</span>
                                </button>
                                <button type="button" @mousedown.prevent @click="activeMenu = null; insertSignatureBlock()"
                                    class="w-full text-left px-3.5 py-2 hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-800 dark:text-slate-200 flex items-center justify-between gap-2">
                                    <span>Blok Tanda Tangan (2 Pihak)</span>
                                </button>
                            </div>
                        </div>

                        {{-- 5. FORMAT --}}
                        <div class="relative">
                            <button type="button" @mousedown.prevent
                                @click="toggleMenu('format')" @mouseenter="hoverMenu('format')"
                                :class="activeMenu === 'format' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-300' : 'hover:bg-gray-100 dark:hover:bg-slate-800'"
                                class="px-2 py-0.5 rounded-md font-medium transition cursor-pointer">Format</button>
                            <div x-show="activeMenu === 'format'" x-cloak
                                class="absolute left-0 mt-1 w-60 bg-white dark:bg-slate-900 rounded-xl shadow-xl border border-gray-200 dark:border-slate-700 py-1.5 z-50 text-xs max-h-[75vh] overflow-y-auto">
                                <div class="px-3.5 py-1 text-[10.5px] font-semibold uppercase tracking-wider text-gray-400 dark:text-slate-500">Teks</div>
                                <button type="button" @mousedown.prevent @click="activeMenu = null; runCmd(e => e.chain().focus().toggleBold().run())"
                                    class="w-full text-left px-3.5 py-1.5 hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-800 dark:text-slate-200 flex items-center justify-between">
                                    <span class="font-bold">Tebal (Bold)</span>
                                    <span class="text-[10.5px] text-gray-400 dark:text-slate-500 font-mono">Ctrl+B</span>
                                </button>
                                <button type="button" @mousedown.prevent @click="activeMenu = null; runCmd(e => e.chain().focus().toggleItalic().run())"
                                    class="w-full text-left px-3.5 py-1.5 hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-800 dark:text-slate-200 flex items-center justify-between">
                                    <span class="italic">Miring (Italic)</span>
                                    <span class="text-[10.5px] text-gray-400 dark:text-slate-500 font-mono">Ctrl+I</span>
                                </button>
                                <button type="button" @mousedown.prevent @click="activeMenu = null; runCmd(e => e.chain().focus().toggleUnderline().run())"
                                    class="w-full text-left px-3.5 py-1.5 hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-800 dark:text-slate-200 flex items-center justify-between">
                                    <span class="underline">Garis Bawah</span>
                                    <span class="text-[10.5px] text-gray-400 dark:text-slate-500 font-mono">Ctrl+U</span>
                                </button>
                                <button type="button" @mousedown.prevent @click="activeMenu = null; runCmd(e => e.chain().focus().toggleStrike().run())"
                                    class="w-full text-left px-3.5 py-1.5 hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-800 dark:text-slate-200 flex items-center justify-between">
                                    <span class="line-through">Coret (Strikethrough)</span>
                                </button>
                                <div class="my-1 border-t border-gray-100 dark:border-slate-800"></div>
                                <div class="px-3.5 py-1 text-[10.5px] font-semibold uppercase tracking-wider text-gray-400 dark:text-slate-500">Perataan Teks</div>
                                <div class="grid grid-cols-4 gap-1 px-3 py-1">
                                    <button type="button" @mousedown.prevent @click="activeMenu = null; runCmd(e => e.chain().focus().setTextAlign('left').run())"
                                        :class="isActive({ textAlign: 'left' }) ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/60 dark:text-emerald-300' : 'hover:bg-gray-100 dark:hover:bg-slate-800 text-gray-700 dark:text-slate-300'"
                                        class="py-1 rounded text-center text-[11px] font-medium">Kiri</button>
                                    <button type="button" @mousedown.prevent @click="activeMenu = null; runCmd(e => e.chain().focus().setTextAlign('center').run())"
                                        :class="isActive({ textAlign: 'center' }) ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/60 dark:text-emerald-300' : 'hover:bg-gray-100 dark:hover:bg-slate-800 text-gray-700 dark:text-slate-300'"
                                        class="py-1 rounded text-center text-[11px] font-medium">Tengah</button>
                                    <button type="button" @mousedown.prevent @click="activeMenu = null; runCmd(e => e.chain().focus().setTextAlign('right').run())"
                                        :class="isActive({ textAlign: 'right' }) ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/60 dark:text-emerald-300' : 'hover:bg-gray-100 dark:hover:bg-slate-800 text-gray-700 dark:text-slate-300'"
                                        class="py-1 rounded text-center text-[11px] font-medium">Kanan</button>
                                    <button type="button" @mousedown.prevent @click="activeMenu = null; runCmd(e => e.chain().focus().setTextAlign('justify').run())"
                                        :class="isActive({ textAlign: 'justify' }) ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/60 dark:text-emerald-300' : 'hover:bg-gray-100 dark:hover:bg-slate-800 text-gray-700 dark:text-slate-300'"
                                        class="py-1 rounded text-center text-[11px] font-medium">Justify</button>
                                </div>
                                <div class="my-1 border-t border-gray-100 dark:border-slate-800"></div>
                                <div class="px-3.5 py-1 text-[10.5px] font-semibold uppercase tracking-wider text-gray-400 dark:text-slate-500">Spasi Baris</div>
                                <div class="grid grid-cols-4 gap-1 px-3 py-1">
                                    <template x-for="ls in ['1.0', '1.15', '1.5', '2.0']" :key="'mf-ls-' + ls">
                                        <button type="button" @click="lineSpacing = ls; activeMenu = null"
                                            :class="String(lineSpacing) === ls ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/60 dark:text-emerald-300 font-semibold' : 'hover:bg-gray-100 dark:hover:bg-slate-800 text-gray-700 dark:text-slate-300'"
                                            class="py-1 rounded text-center text-[11px]" x-text="ls"></button>
                                    </template>
                                </div>
                                <div class="my-1 border-t border-gray-100 dark:border-slate-800"></div>
                                <button type="button" @mousedown.prevent @click="activeMenu = null; runCmd(e => e.chain().focus().unsetAllMarks().clearNodes().run())"
                                    class="w-full text-left px-3.5 py-2 hover:bg-red-50 dark:hover:bg-red-950/40 text-red-600 dark:text-red-400 font-medium">
                                    Hapus Pemformatan
                                </button>
                            </div>
                        </div>

                        {{-- 6. LAYOUT --}}
                        <div class="relative">
                            <button type="button" @mousedown.prevent
                                @click="toggleMenu('layout')" @mouseenter="hoverMenu('layout')"
                                :class="activeMenu === 'layout' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-300' : 'hover:bg-gray-100 dark:hover:bg-slate-800'"
                                class="px-2 py-0.5 rounded-md font-medium transition cursor-pointer">Layout</button>
                            <div x-show="activeMenu === 'layout'" x-cloak
                                class="absolute left-0 mt-1 w-64 bg-white dark:bg-slate-900 rounded-xl shadow-xl border border-gray-200 dark:border-slate-700 py-1.5 z-50 text-xs max-h-[75vh] overflow-y-auto">
                                <div class="px-3.5 py-1 text-[10.5px] font-semibold uppercase tracking-wider text-gray-400 dark:text-slate-500">Kop Surat</div>
                                <button type="button" @click="applyCompanyLayout(); activeMenu = null"
                                    class="w-full text-left px-3.5 py-1.5 hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-800 dark:text-slate-200 flex items-center justify-between">
                                    <span>Company Layout (Kop Surat)</span>
                                    <span x-show="showHeader && showFooter" class="text-emerald-600 dark:text-emerald-400 font-bold">✓</span>
                                </button>
                                <button type="button" @click="applyBlankLayout(); activeMenu = null"
                                    class="w-full text-left px-3.5 py-1.5 hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-700 dark:text-slate-300 flex items-center justify-between">
                                    <span>Blank Layout (Tanpa Kop)</span>
                                    <span x-show="!showHeader && !showFooter" class="text-emerald-600 dark:text-emerald-400 font-bold">✓</span>
                                </button>
                                <div class="my-1 border-t border-gray-100 dark:border-slate-800"></div>
                                <div class="px-3.5 py-1 text-[10.5px] font-semibold uppercase tracking-wider text-gray-400 dark:text-slate-500">Ukuran Kertas</div>
                                <button type="button" @click="setPaperFormat('a4', 'A4', 21, 29.7); activeMenu = null"
                                    class="w-full text-left px-3.5 py-1.5 hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-800 dark:text-slate-200 flex items-center justify-between">
                                    <span>A4 (21 × 29.7 cm)</span>
                                    <span x-show="paperSize === 'a4'" class="text-emerald-600 dark:text-emerald-400 font-bold">✓</span>
                                </button>
                                <button type="button" @click="setPaperFormat('letter', 'Letter', 21.59, 27.94); activeMenu = null"
                                    class="w-full text-left px-3.5 py-1.5 hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-800 dark:text-slate-200 flex items-center justify-between">
                                    <span>Letter (21.6 × 27.9 cm)</span>
                                    <span x-show="paperSize === 'letter'" class="text-emerald-600 dark:text-emerald-400 font-bold">✓</span>
                                </button>
                                <button type="button" @click="setPaperFormat('f4', 'F4 / Folio', 21.5, 33); activeMenu = null"
                                    class="w-full text-left px-3.5 py-1.5 hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-800 dark:text-slate-200 flex items-center justify-between">
                                    <span>F4 / Folio (21.5 × 33 cm)</span>
                                    <span x-show="paperSize === 'f4'" class="text-emerald-600 dark:text-emerald-400 font-bold">✓</span>
                                </button>
                                <div class="my-1 border-t border-gray-100 dark:border-slate-800"></div>
                                <div class="px-3.5 py-1 text-[10.5px] font-semibold uppercase tracking-wider text-gray-400 dark:text-slate-500">Orientasi</div>
                                <div class="grid grid-cols-2 gap-1 px-3 py-1">
                                    <button type="button" @click="setOrientation('portrait'); activeMenu = null"
                                        :class="orientation === 'portrait' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/60 dark:text-emerald-300 font-semibold' : 'hover:bg-gray-100 dark:hover:bg-slate-800 text-gray-700 dark:text-slate-300'"
                                        class="py-1 rounded text-center text-[11px]">Potret</button>
                                    <button type="button" @click="setOrientation('landscape'); activeMenu = null"
                                        :class="orientation === 'landscape' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/60 dark:text-emerald-300 font-semibold' : 'hover:bg-gray-100 dark:hover:bg-slate-800 text-gray-700 dark:text-slate-300'"
                                        class="py-1 rounded text-center text-[11px]">Lanskap</button>
                                </div>
                                <div class="my-1 border-t border-gray-100 dark:border-slate-800"></div>
                                <div class="px-3.5 py-1 text-[10.5px] font-semibold uppercase tracking-wider text-gray-400 dark:text-slate-500">Margin</div>
                                <button type="button" @click="applyMarginPreset(2.54); activeMenu = null"
                                    class="w-full text-left px-3.5 py-1.5 hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-800 dark:text-slate-200 flex items-center justify-between">
                                    <span>Normal (2.54 cm)</span>
                                    <span x-show="Math.abs(Number(marginLeft) - 2.54) < 0.05" class="text-emerald-600 dark:text-emerald-400 font-bold">✓</span>
                                </button>
                                <button type="button" @click="applyMarginPreset(1.27); activeMenu = null"
                                    class="w-full text-left px-3.5 py-1.5 hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-800 dark:text-slate-200 flex items-center justify-between">
                                    <span>Sempit (1.27 cm)</span>
                                    <span x-show="Math.abs(Number(marginLeft) - 1.27) < 0.05" class="text-emerald-600 dark:text-emerald-400 font-bold">✓</span>
                                </button>
                                <button type="button" @click="applyMarginPreset(3.0); activeMenu = null"
                                    class="w-full text-left px-3.5 py-1.5 hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-800 dark:text-slate-200 flex items-center justify-between">
                                    <span>Resmi (3.0 cm)</span>
                                    <span x-show="Math.abs(Number(marginLeft) - 3.0) < 0.05" class="text-emerald-600 dark:text-emerald-400 font-bold">✓</span>
                                </button>
                                <div class="my-1 border-t border-gray-100 dark:border-slate-800"></div>
                                <button type="button" @click="activeMenu = null; setupTop = 120; setupLeft = Math.max(16, window.innerWidth - 320); showPageSetup = true"
                                    class="w-full text-left px-3.5 py-1.5 hover:bg-emerald-50 dark:hover:bg-slate-800 text-emerald-700 dark:text-emerald-400 font-medium">
                                    Pengaturan Halaman Lengkap...
                                </button>
                            </div>
                        </div>

                        {{-- 7. TOOLS --}}
                        <div class="relative">
                            <button type="button" @mousedown.prevent
                                @click="toggleMenu('tools')" @mouseenter="hoverMenu('tools')"
                                :class="activeMenu === 'tools' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-300' : 'hover:bg-gray-100 dark:hover:bg-slate-800'"
                                class="px-2 py-0.5 rounded-md font-medium transition cursor-pointer">Tools</button>
                            <div x-show="activeMenu === 'tools'" x-cloak
                                class="absolute left-0 mt-1 w-60 bg-white dark:bg-slate-900 rounded-xl shadow-xl border border-gray-200 dark:border-slate-700 py-1.5 z-50 text-xs">
                                <button type="button" @click="activeMenu = null; openWordCountModal()"
                                    class="w-full text-left px-3.5 py-2 hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-800 dark:text-slate-200 flex items-center justify-between">
                                    <span>Hitung Kata &amp; Karakter</span>
                                </button>
                                <button type="button" @click="activeMenu = null; openDetectedVarsModal()"
                                    class="w-full text-left px-3.5 py-2 hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-800 dark:text-slate-200 flex items-center justify-between">
                                    <span>Daftar Variabel Terdeteksi</span>
                                </button>
                            </div>
                        </div>

                        {{-- 8. HELP --}}
                        <div class="relative">
                            <button type="button" @mousedown.prevent
                                @click="toggleMenu('help')" @mouseenter="hoverMenu('help')"
                                :class="activeMenu === 'help' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-300' : 'hover:bg-gray-100 dark:hover:bg-slate-800'"
                                class="px-2 py-0.5 rounded-md font-medium transition cursor-pointer">Help</button>
                            <div x-show="activeMenu === 'help'" x-cloak
                                class="absolute left-0 mt-1 w-56 bg-white dark:bg-slate-900 rounded-xl shadow-xl border border-gray-200 dark:border-slate-700 py-1.5 z-50 text-xs">
                                <button type="button" @click="activeMenu = null; showShortcutsModal = true"
                                    class="w-full text-left px-3.5 py-2 hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-800 dark:text-slate-200 flex items-center justify-between">
                                    <span>Pintasan Keyboard</span>
                                </button>
                                <button type="button" @click="activeMenu = null; showVarGuideModal = true"
                                    class="w-full text-left px-3.5 py-2 hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-800 dark:text-slate-200 flex items-center justify-between">
                                    <span>Panduan Sintaks Variabel</span>
                                </button>
                            </div>
                        </div>
                    </nav>
                </div>
            </div>

            {{-- Right: Contract Type Select + Active Toggle Pill + Primary Save Button --}}
            <div class="flex items-center gap-2 shrink-0">
                <div class="relative shrink-0">
                    <select wire:model="employee_type" aria-label="Tipe Kontrak"
                        @change="employeeType = $event.target.value; markDirty()"
                        :class="!employeeType
                            ? 'border-amber-500 ring-2 ring-amber-500/20 focus:border-amber-500 focus:ring-amber-500/30'
                            : 'border-gray-300 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20'"
                        title="Pilih tipe kontrak (atau biarkan Semua Tipe Kontrak untuk templat umum)"
                        class="appearance-none bg-none bg-white dark:bg-slate-800 hover:bg-gray-50 dark:hover:bg-slate-700 border border-gray-300 dark:border-slate-700 text-gray-700 dark:text-slate-200 text-xs font-medium rounded-lg pl-3 pr-8 py-2 min-w-[158px] shadow-xs focus:outline-none transition cursor-pointer">
                        <option value="">Semua Tipe Kontrak</option>
                        <option value="Full-Time">Full-Time</option>
                        <option value="Contract">Contract</option>
                        <option value="Internship">Internship</option>
                        <option value="Part-Time">Part-Time</option>
                    </select>
                    <svg class="w-3.5 h-3.5 text-gray-500 dark:text-slate-400 pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2"
                        fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </div>

                <label
                    :title="isActiveFlag
                        ? 'Templat aktif dan dapat dipilih saat membuat Offering Letter baru. Klik untuk menonaktifkan.'
                        : 'Templat nonaktif dan tidak muncul di pilihan pembuatan Offering Letter. Klik untuk mengaktifkan.'"
                    class="inline-flex items-center gap-2 px-2.5 py-1.5 rounded-lg border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-800 shadow-xs cursor-pointer hover:bg-gray-50 dark:hover:bg-slate-700 transition shrink-0">
                    <input type="checkbox" wire:model="is_active"
                        @change="isActiveFlag = $event.target.checked; markDirty()"
                        class="sr-only peer">
                    <div
                        class="w-9 h-5 bg-gray-200 dark:bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all relative peer-checked:bg-emerald-600">
                    </div>
                    <span class="text-xs font-medium text-gray-700 dark:text-slate-200 select-none"
                        x-text="isActiveFlag ? 'Active' : 'Nonaktif'">Active</span>
                </label>

                <button type="button" @click="syncAndSave()" wire:loading.attr="disabled"
                    :class="!(templateName || '').trim() ? 'bg-emerald-500/60 hover:bg-emerald-500/70 dark:bg-emerald-800/70 cursor-not-allowed' :
                        'bg-emerald-500 hover:bg-emerald-600 dark:bg-emerald-700 dark:hover:bg-emerald-800'"
                    :title="!(templateName || '').trim() ? 'Isi nama template terlebih dahulu untuk menyimpan' :
                        'Simpan Template (Ctrl+S)'"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-emerald-500 hover:bg-emerald-600 dark:bg-emerald-700 dark:hover:bg-emerald-800 text-white text-xs font-semibold rounded-lg shadow-sm transition cursor-pointer whitespace-nowrap shrink-0">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4" />
                    </svg>
                    <span wire:loading.remove wire:target="save">{{ $templateId ? 'Save Template' : 'Create Template' }}</span>
                    <span wire:loading wire:target="save">Menyimpan...</span>
                </button>
            </div>
        </div>

        {{-- Formatting Toolbar (Single-row scrollable pill like Google Docs / Word) --}}
        <div
            class="max-w-7xl mx-auto mt-3 bg-[#E9ECEF] dark:bg-slate-800/90 border border-gray-200 dark:border-slate-700 rounded-full px-4 py-1.5 flex flex-nowrap items-center gap-1 text-gray-800 dark:text-slate-200 overflow-x-auto toolbar-scroll">
            <button type="button" @mousedown.prevent
                @click="if (canUndo) runCmd(e => e.chain().focus().undo().run())"
                :disabled="!canUndo"
                :class="canUndo ? 'text-slate-700 dark:text-slate-200 hover:bg-slate-200/70 dark:hover:bg-slate-700 cursor-pointer' : 'text-slate-300 dark:text-slate-600 opacity-50 cursor-not-allowed pointer-events-none'"
                class="p-1.5 rounded transition shrink-0" title="Urungkan (Ctrl+Z)">↶</button>
            <button type="button" @mousedown.prevent
                @click="if (canRedo) runCmd(e => e.chain().focus().redo().run())"
                :disabled="!canRedo"
                :class="canRedo ? 'text-slate-700 dark:text-slate-200 hover:bg-slate-200/70 dark:hover:bg-slate-700 cursor-pointer' : 'text-slate-300 dark:text-slate-600 opacity-50 cursor-not-allowed pointer-events-none'"
                class="p-1.5 rounded transition shrink-0" title="Ulangi (Ctrl+Y)">↷</button>
            <button type="button" @click="printDocument()" class="p-1.5 rounded text-slate-700 dark:text-slate-200 hover:bg-gray-200/80 dark:hover:bg-slate-700 transition shrink-0 cursor-pointer"
                title="Cetak (Ctrl+P)">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                </svg>
            </button>
            <button type="button" @mousedown.prevent @click="togglePaintFormat()"
                :class="paintFormatActive ? 'bg-emerald-100 text-emerald-700 ring-1 ring-emerald-300 dark:bg-emerald-900/60 dark:text-emerald-300 dark:ring-emerald-700' : 'text-slate-700 dark:text-slate-200 hover:bg-gray-200/80 dark:hover:bg-slate-700'"
                class="p-1.5 rounded transition shrink-0 cursor-pointer"
                title="Salin Format (Paint Format)">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                    stroke-linecap="round" stroke-linejoin="round">
                    <rect width="16" height="6" x="2" y="2" rx="2" />
                    <path d="M10 16v-2a2 2 0 0 1 2-2h8a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2" />
                    <rect width="4" height="6" x="8" y="16" rx="1" />
                </svg>
            </button>

            {{-- Zoom Dropdown --}}
            <div class="relative shrink-0" x-data="{ open: false, top: 0, left: 0 }">
                <button type="button" @mousedown.prevent
                    @click="const r = $el.getBoundingClientRect(); top = r.bottom + 6; left = r.left; open = !open"
                    class="px-2 py-1 rounded hover:bg-gray-200/80 dark:hover:bg-slate-700 text-xs font-medium flex items-center gap-1 whitespace-nowrap">
                    <span x-text="zoom + '%'"></span>
                    <svg class="w-3 h-3 text-gray-500 dark:text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>
                <div x-show="open" @click.away="open = false" x-cloak
                    :style="'top: ' + top + 'px; left: ' + left + 'px;'"
                    class="fixed w-24 bg-white dark:bg-slate-900 rounded-lg shadow-lg border border-gray-200 dark:border-slate-700 py-1 z-50">
                    <template x-for="z in [75, 90, 100, 125, 150]" :key="z">
                        <button type="button" @mousedown.prevent @click="zoom = z; open = false"
                            class="w-full text-left px-3 py-1.5 text-xs hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-700 dark:text-slate-200"
                            x-text="z + '%'"></button>
                    </template>
                </div>
            </div>

            <span class="h-5 w-px bg-gray-300 dark:bg-slate-700 mx-1 shrink-0"></span>

            {{-- Heading Dropdown --}}
            <div class="relative shrink-0" x-data="{ open: false, top: 0, left: 0 }">
                <button type="button" @mousedown.prevent
                    @click="const r = $el.getBoundingClientRect(); top = r.bottom + 6; left = r.left; open = !open"
                    class="px-2.5 py-1 rounded hover:bg-gray-200/80 dark:hover:bg-slate-700 text-xs font-medium flex items-center gap-1.5 whitespace-nowrap">
                    <span x-text="headingLabel"></span>
                    <svg class="w-3 h-3 text-gray-500 dark:text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>
                <div x-show="open" @click.away="open = false" x-cloak
                    :style="'top: ' + top + 'px; left: ' + left + 'px;'"
                    class="fixed w-44 bg-white dark:bg-slate-900 rounded-lg shadow-lg border border-gray-200 dark:border-slate-700 py-1 z-50">
                    <button type="button" @mousedown.prevent
                        @click="setHeading('paragraph', 'Normal text'); open = false"
                        class="w-full text-left px-3 py-1.5 text-xs hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-700 dark:text-slate-200">Normal
                        text</button>
                    <button type="button" @mousedown.prevent @click="setHeading('1', 'Heading 1'); open = false"
                        class="w-full text-left px-3 py-1.5 text-sm font-bold hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-800 dark:text-slate-100">Heading
                        1</button>
                    <button type="button" @mousedown.prevent @click="setHeading('2', 'Heading 2'); open = false"
                        class="w-full text-left px-3 py-1.5 text-xs font-bold hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-800 dark:text-slate-100">Heading
                        2</button>
                    <button type="button" @mousedown.prevent @click="setHeading('3', 'Heading 3'); open = false"
                        class="w-full text-left px-3 py-1.5 text-xs font-semibold hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-700 dark:text-slate-200">Heading
                        3</button>
                </div>
            </div>

            {{-- Font Family Dropdown --}}
            <div class="relative shrink-0" x-data="{ open: false, top: 0, left: 0 }">
                <button type="button" @mousedown.prevent
                    @click="const r = $el.getBoundingClientRect(); top = r.bottom + 6; left = r.left; open = !open"
                    class="px-2.5 py-1 rounded hover:bg-gray-200/80 dark:hover:bg-slate-700 text-xs font-medium flex items-center gap-1.5 whitespace-nowrap">
                    <span x-text="fontLabel" class="max-w-[110px] truncate"></span>
                    <svg class="w-3 h-3 text-gray-500 dark:text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>
                <div x-show="open" @click.away="open = false" x-cloak
                    :style="'top: ' + top + 'px; left: ' + left + 'px;'"
                    class="fixed w-48 bg-white dark:bg-slate-900 rounded-lg shadow-lg border border-gray-200 dark:border-slate-700 py-1 z-50">
                    <button type="button" @mousedown.prevent
                        @click="setFont('Times New Roman, serif', 'Times New Roman'); open = false"
                        class="w-full text-left px-3 py-1.5 text-xs hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-700 dark:text-slate-200"
                        style="font-family: 'Times New Roman', serif;">Times New Roman</button>
                    <button type="button" @mousedown.prevent
                        @click="setFont('Arial, sans-serif', 'Arial'); open = false"
                        class="w-full text-left px-3 py-1.5 text-xs hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-700 dark:text-slate-200"
                        style="font-family: Arial, sans-serif;">Arial</button>
                    <button type="button" @mousedown.prevent
                        @click="setFont('Georgia, serif', 'Georgia'); open = false"
                        class="w-full text-left px-3 py-1.5 text-xs hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-700 dark:text-slate-200"
                        style="font-family: Georgia, serif;">Georgia</button>
                    <button type="button" @mousedown.prevent
                        @click="setFont('Inter, sans-serif', 'Inter'); open = false"
                        class="w-full text-left px-3 py-1.5 text-xs hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-700 dark:text-slate-200"
                        style="font-family: Inter, sans-serif;">Inter</button>
                </div>
            </div>

            <span class="h-5 w-px bg-gray-300 dark:bg-slate-700 mx-1 shrink-0"></span>

            {{-- Font Size (- 12 +) --}}
            <div class="flex items-center gap-1 shrink-0">
                <button type="button" @mousedown.prevent @click="changeFontSize(-1)"
                    class="w-6 h-6 flex items-center justify-center rounded hover:bg-gray-200/80 dark:hover:bg-slate-700 text-sm font-medium"
                    title="Perkecil Font">−</button>
                <input type="number" x-model.number="fontSize" @change="applyFontSize()" min="8"
                    max="72"
                    class="w-10 text-center text-xs bg-white dark:bg-slate-900 border border-gray-300 dark:border-slate-700 text-gray-800 dark:text-slate-100 rounded py-0.5 px-1 focus:ring-1 focus:ring-emerald-500 focus:border-emerald-500">
                <button type="button" @mousedown.prevent @click="changeFontSize(1)"
                    class="w-6 h-6 flex items-center justify-center rounded hover:bg-gray-200/80 dark:hover:bg-slate-700 text-sm font-medium"
                    title="Perbesar Font">+</button>
            </div>

            <span class="h-5 w-px bg-gray-300 dark:bg-slate-700 mx-1 shrink-0"></span>

            <button type="button" @click="runCmd(e => e.chain().focus().toggleBold().run())"
                :class="isActive('bold') ? 'bg-gray-200 text-emerald-700 dark:bg-emerald-900/60 dark:text-emerald-300' : 'hover:bg-gray-200/80 dark:hover:bg-slate-700'"
                class="px-2 py-1 rounded font-bold text-xs shrink-0" title="Bold">B</button>
            <button type="button" @click="runCmd(e => e.chain().focus().toggleItalic().run())"
                :class="isActive('italic') ? 'bg-gray-200 text-emerald-700 dark:bg-emerald-900/60 dark:text-emerald-300' : 'hover:bg-gray-200/80 dark:hover:bg-slate-700'"
                class="px-2 py-1 rounded italic text-xs shrink-0" title="Italic">I</button>
            <button type="button" @click="runCmd(e => e.chain().focus().toggleUnderline().run())"
                :class="isActive('underline') ? 'bg-gray-200 text-emerald-700 dark:bg-emerald-900/60 dark:text-emerald-300' : 'hover:bg-gray-200/80 dark:hover:bg-slate-700'"
                class="px-2 py-1 rounded underline text-xs shrink-0" title="Underline">U</button>
            <button type="button" @click="runCmd(e => e.chain().focus().toggleStrike().run())"
                :class="isActive('strike') ? 'bg-gray-200 text-emerald-700 dark:bg-emerald-900/60 dark:text-emerald-300' : 'hover:bg-gray-200/80 dark:hover:bg-slate-700'"
                class="px-2 py-1 rounded line-through text-xs shrink-0"
                title="Strikethrough">S</button>

            <label
                class="relative p-1.5 rounded hover:bg-gray-200/80 dark:hover:bg-slate-700 cursor-pointer shrink-0 flex flex-col items-center justify-center"
                title="Text Color">
                <span class="text-xs font-bold leading-none">A</span>
                <span class="w-3.5 h-1 rounded-sm mt-0.5" :style="'background:' + textColor"></span>
                <input type="color" x-model="textColor"
                    @input="runCmd(e => e.chain().focus().setColor($event.target.value).run())" class="sr-only">
            </label>
            <label
                class="relative p-1.5 rounded hover:bg-gray-200/80 dark:hover:bg-slate-700 cursor-pointer shrink-0 flex items-center justify-center"
                title="Highlight Color">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                </svg>
                <input type="color" value="#fef08a"
                    @input="runCmd(e => e.chain().focus().toggleHighlight({ color: $event.target.value }).run())"
                    class="sr-only">
            </label>

            <span class="h-5 w-px bg-gray-300 dark:bg-slate-700 mx-1 shrink-0"></span>

            <button type="button" @mousedown.prevent @click="openLinkPopover($el)"
                :class="(showLinkModal || isActive('link')) ? 'bg-gray-200 text-emerald-700 dark:bg-emerald-900/60 dark:text-emerald-300' : 'hover:bg-gray-200/80 dark:hover:bg-slate-700'"
                class="p-1.5 rounded shrink-0" title="Insert Link">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" />
                </svg>
            </button>

            <button type="button" @mousedown.prevent @click="openTablePopover($el)"
                :class="(showTablePicker || isActive('table')) ? 'bg-gray-200 text-emerald-700 dark:bg-emerald-900/60 dark:text-emerald-300' : 'hover:bg-gray-200/80 dark:hover:bg-slate-700'"
                class="p-1.5 rounded shrink-0" title="Insert Table">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="M3 5a2 2 0 012-2h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V5zm0 5h18M3 15h18M9 3v18M15 3v18" />
                </svg>
            </button>
            <button type="button" @mousedown.prevent @click="$refs.imageInput.click()"
                class="p-1.5 rounded hover:bg-gray-200/80 dark:hover:bg-slate-700 shrink-0" title="Insert Image">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
            </button>
            <input type="file" x-ref="imageInput" accept="image/*" class="hidden" @change="insertImage($event)">

            {{-- Variable Dropdown --}}
            <div class="relative shrink-0"
                x-data="{
                    open: false,
                    top: 0,
                    left: 0,
                    search: '',
                    toggle(btn) {
                        if (this.open) {
                            this.close();
                            return;
                        }
                        const r = btn.getBoundingClientRect();
                        const panelW = 384;
                        this.top = r.bottom + 6;
                        this.left = Math.max(12, Math.min(r.left, window.innerWidth - panelW - 12));
                        this.open = true;
                        this.$nextTick(() => this.$refs.varSearchInput?.focus());
                    },
                    close() {
                        this.open = false;
                        this.search = '';
                    }
                }"
                @keydown.escape.window="if (open) close()">
                <button type="button" @mousedown.prevent @click="toggle($el)"
                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-emerald-50 dark:bg-emerald-900/40 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-100 dark:hover:bg-emerald-900/70 font-medium text-xs border border-emerald-200 dark:border-emerald-700/60 whitespace-nowrap transition cursor-pointer">
                    <span class="font-mono font-semibold">{ }</span>
                    <span>Variable</span>
                    <svg class="w-3 h-3 text-emerald-600 dark:text-emerald-400 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>
                <div x-show="open" @click.away="close()" x-cloak
                    :style="'top: ' + top + 'px; left: ' + left + 'px;'"
                    class="fixed w-96 max-w-[calc(100vw-24px)] bg-white dark:bg-slate-900 rounded-xl shadow-lg border border-gray-200 dark:border-slate-700 z-50 overflow-hidden">
                    {{-- Sticky Search Input --}}
                    <div class="p-2.5 border-b border-gray-100 dark:border-slate-800 bg-white dark:bg-slate-900 sticky top-0 z-10">
                        <div class="relative flex items-center">
                            <svg class="w-4 h-4 text-slate-400 absolute left-3 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 105.65 5.65a7.5 7.5 0 0010.6 10.6z" />
                            </svg>
                            <input type="text" x-ref="varSearchInput" x-model="search"
                                placeholder="Cari variabel..."
                                class="w-full pl-9 pr-8 py-1.5 text-xs text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-400 focus:bg-white dark:focus:bg-slate-800 transition">
                            <button type="button" x-show="search.length > 0" @click="search = ''; $refs.varSearchInput?.focus()"
                                class="absolute right-2.5 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 text-xs cursor-pointer" title="Hapus pencarian">✕</button>
                        </div>
                    </div>

                    {{-- Grouped Variable List --}}
                    <div class="max-h-80 overflow-y-auto p-1.5 custom-scrollbar">
                        <template x-for="group in filteredVariableGroups(search)" :key="group.category">
                            <div class="mb-1.5 last:mb-0">
                                <div class="px-3 pt-2 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400"
                                    x-text="group.category"></div>
                                <div class="space-y-0.5">
                                    <template x-for="v in group.items" :key="v.key">
                                        <button type="button" @mousedown.prevent @click="insertVariable(v.key); close()"
                                            class="w-full text-left px-3 py-2 rounded-lg hover:bg-emerald-50 dark:hover:bg-slate-800 transition flex items-start gap-2.5 group cursor-pointer">
                                            <span class="text-emerald-600 dark:text-emerald-400 font-mono text-sm font-semibold shrink-0 mt-0.5 leading-none">{ }</span>
                                            <div class="min-w-0 flex-1">
                                                <div class="text-xs font-semibold text-slate-800 dark:text-slate-100 group-hover:text-emerald-800 dark:group-hover:text-emerald-300 truncate" x-text="v.label"></div>
                                                <div class="text-xs text-slate-500 dark:text-slate-400 truncate mt-0.5"
                                                    x-text="formatVar(v.key) + (v.example ? ' · cth. ' + v.example : '')"></div>
                                            </div>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </template>

                        {{-- Empty State --}}
                        <div x-show="filteredVariableGroups(search).length === 0"
                            class="px-4 py-8 text-center">
                            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Variabel tidak ditemukan</p>
                            <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-0.5">Coba kata kunci lain seperti nama, gaji, atau surat.</p>
                        </div>
                    </div>
                </div>
            </div>

            <span class="h-5 w-px bg-gray-300 dark:bg-slate-700 mx-1 shrink-0"></span>

            {{-- Align Dropdown --}}
            <div class="relative shrink-0" x-data="{ open: false, top: 0, left: 0 }">
                <button type="button" @mousedown.prevent
                    @click="const r = $el.getBoundingClientRect(); top = r.bottom + 6; left = r.left; open = !open"
                    class="p-1.5 rounded hover:bg-gray-200/80 dark:hover:bg-slate-700 flex items-center gap-1 shrink-0" title="Alignment">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="M4 6h16M4 10h10M4 14h16M4 18h10" />
                    </svg>
                    <svg class="w-3 h-3 text-gray-500 dark:text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>
                <div x-show="open" @click.away="open = false" x-cloak
                    :style="'top: ' + top + 'px; left: ' + left + 'px;'"
                    class="fixed w-32 bg-white dark:bg-slate-900 rounded-lg shadow-lg border border-gray-200 dark:border-slate-700 py-1 z-50">
                    <button type="button" @mousedown.prevent
                        @click="runCmd(e => e.chain().focus().setTextAlign('left').run()); open = false"
                        class="w-full text-left px-3 py-1.5 text-xs hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-700 dark:text-slate-200">Align
                        Left</button>
                    <button type="button" @mousedown.prevent
                        @click="runCmd(e => e.chain().focus().setTextAlign('center').run()); open = false"
                        class="w-full text-left px-3 py-1.5 text-xs hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-700 dark:text-slate-200">Align
                        Center</button>
                    <button type="button" @mousedown.prevent
                        @click="runCmd(e => e.chain().focus().setTextAlign('right').run()); open = false"
                        class="w-full text-left px-3 py-1.5 text-xs hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-700 dark:text-slate-200">Align
                        Right</button>
                    <button type="button" @mousedown.prevent
                        @click="runCmd(e => e.chain().focus().setTextAlign('justify').run()); open = false"
                        class="w-full text-left px-3 py-1.5 text-xs hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-700 dark:text-slate-200">Justify</button>
                </div>
            </div>

            {{-- Line Spacing Dropdown --}}
            <div class="relative shrink-0" x-data="{ open: false, top: 0, left: 0 }">
                <button type="button" @mousedown.prevent
                    @click="const r = $el.getBoundingClientRect(); top = r.bottom + 6; left = r.left; open = !open"
                    class="px-1.5 py-1 rounded hover:bg-gray-200/80 dark:hover:bg-slate-700 text-xs flex items-center gap-1 whitespace-nowrap"
                    title="Line Spacing">
                    <span>↕</span>
                    <span x-text="lineSpacing"></span>
                </button>
                <div x-show="open" @click.away="open = false" x-cloak
                    :style="'top: ' + top + 'px; left: ' + left + 'px;'"
                    class="fixed w-24 bg-white dark:bg-slate-900 rounded-lg shadow-lg border border-gray-200 dark:border-slate-700 py-1 z-50">
                    <template x-for="ls in ['1.0', '1.15', '1.5', '2.0']" :key="ls">
                        <button type="button" @mousedown.prevent @click="lineSpacing = ls; open = false"
                            class="w-full text-left px-3 py-1.5 text-xs hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-700 dark:text-slate-200"
                            x-text="ls"></button>
                    </template>
                </div>
            </div>

            <button type="button" @mousedown.prevent
                @click="runCmd(e => e.chain().focus().insertContent('☐ ').run())"
                class="p-1.5 rounded hover:bg-gray-200/80 dark:hover:bg-slate-700 shrink-0" title="Checklist">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                </svg>
            </button>
            <button type="button" @mousedown.prevent @click="runCmd(e => e.chain().focus().toggleBulletList().run())"
                :class="isActive('bulletList') ? 'bg-gray-200 text-emerald-700 dark:bg-emerald-900/60 dark:text-emerald-300' : 'hover:bg-gray-200/80 dark:hover:bg-slate-700'"
                class="p-1.5 rounded shrink-0" title="Bullet List">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01" />
                </svg>
            </button>
            <button type="button" @mousedown.prevent
                @click="runCmd(e => e.chain().focus().toggleOrderedList().run())"
                :class="isActive('orderedList') ? 'bg-gray-200 text-emerald-700 dark:bg-emerald-900/60 dark:text-emerald-300' : 'hover:bg-gray-200/80 dark:hover:bg-slate-700'"
                class="p-1.5 rounded shrink-0" title="Numbered List">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="M10 6h11M10 12h11M10 18h11M4 6h1v4M4 10h2M4 14h2l-2 4h2" />
                </svg>
            </button>

            <span class="h-5 w-px bg-gray-300 dark:bg-slate-700 mx-1 shrink-0"></span>

            <button type="button" @mousedown.prevent
                @click="runCmd(e => e.chain().focus().unsetAllMarks().clearNodes().run())"
                class="p-1.5 rounded hover:bg-gray-200/80 dark:hover:bg-slate-700 shrink-0 text-xs font-serif font-bold"
                title="Clear Formatting">
                T<sub class="text-[9px]">x</sub>
            </button>

            <span class="h-5 w-px bg-gray-300 dark:bg-slate-700 mx-1 shrink-0"></span>

            {{-- Paper Size Dropdown --}}
            <div class="relative shrink-0" x-data="{ open: false, top: 0, left: 0 }">
                <button type="button" @mousedown.prevent
                    @click="const r = $el.getBoundingClientRect(); top = r.bottom + 6; left = r.left; open = !open"
                    class="px-2.5 py-1 rounded hover:bg-gray-200/80 dark:hover:bg-slate-700 text-xs font-medium flex items-center gap-1.5 whitespace-nowrap">
                    <span x-text="paperLabel"></span>
                    <svg class="w-3 h-3 text-gray-500 dark:text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>
                <div x-show="open" @click.away="open = false" x-cloak
                    :style="'top: ' + top + 'px; left: ' + left + 'px;'"
                    class="fixed w-44 bg-white dark:bg-slate-900 rounded-lg shadow-lg border border-gray-200 dark:border-slate-700 py-1 z-50">
                    <button type="button" @mousedown.prevent
                        @click="setPaperFormat('a4', 'A4', 21, 29.7); open = false"
                        class="w-full text-left px-3 py-1.5 text-xs hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-700 dark:text-slate-200">A4 (210×297
                        mm)</button>
                    <button type="button" @mousedown.prevent
                        @click="setPaperFormat('letter', 'Letter', 21.6, 27.9); open = false"
                        class="w-full text-left px-3 py-1.5 text-xs hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-700 dark:text-slate-200">Letter (216×279
                        mm)</button>
                    <button type="button" @mousedown.prevent
                        @click="setPaperFormat('legal', 'Legal', 21.6, 35.6); open = false"
                        class="w-full text-left px-3 py-1.5 text-xs hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-700 dark:text-slate-200">Legal (216×356
                        mm)</button>
                    <button type="button" @mousedown.prevent
                        @click="setPaperFormat('f4', 'F4', 21.5, 33.0); open = false"
                        class="w-full text-left px-3 py-1.5 text-xs hover:bg-emerald-50 dark:hover:bg-slate-800 text-gray-700 dark:text-slate-200">F4 / Folio
                        (215×330 mm)</button>
                </div>
            </div>

            <button type="button" @mousedown.prevent @click="insertPageBreak()"
                class="px-2 py-1 rounded hover:bg-gray-200/80 dark:hover:bg-slate-700 text-xs font-medium flex items-center gap-1 shrink-0 whitespace-nowrap"
                title="Tambah Halaman Baru (Ctrl+Enter)">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span>+ Halaman</span>
            </button>

            <button type="button" @mousedown.prevent
                @click="const r = $el.getBoundingClientRect(); setupTop = r.bottom + 6; setupLeft = Math.max(16, r.right - 288); showPageSetup = !showPageSetup"
                :class="showPageSetup ? 'bg-gray-200 text-emerald-700 dark:bg-emerald-900/60 dark:text-emerald-300' : 'hover:bg-gray-200/80 dark:hover:bg-slate-700'"
                class="p-1.5 rounded shrink-0" title="Page & Header/Footer Setup">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4" />
                </svg>
            </button>
        </div>
    </div>

    {{-- Main Workspace: Collapsible Outline Sidebar + Paper Canvas + Page Setup --}}
    <div class="flex-1 w-full mx-auto flex gap-4 p-4 bg-gray-100 dark:bg-slate-950 transition-colors">
        {{-- Left Sidebar: Document Outline (DOCX / Google Docs style, no emojis) --}}
        <aside x-show="showOutline" x-cloak class="offering-outline-aside hidden lg:block w-60 shrink-0 print:hidden bg-transparent">
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200/90 dark:border-slate-800 dark:text-slate-200 shadow-sm sticky top-36 overflow-hidden">
                <div class="flex items-center justify-between px-4 py-3 border-b border-gray-100 dark:border-slate-800">
                    <div class="flex items-center gap-2 min-w-0">
                        <span
                            class="w-6 h-6 rounded-lg bg-emerald-50 dark:bg-emerald-900/40 border border-emerald-200/70 dark:border-emerald-700/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M4 6h16M4 12h10M4 18h14" />
                            </svg>
                        </span>
                        <h3 class="text-xs font-bold text-gray-800 dark:text-slate-100 tracking-tight truncate">Outline</h3>
                        <span x-show="headings.length > 0"
                            class="px-1.5 py-0.5 rounded-full bg-gray-100 dark:bg-slate-800 text-gray-500 dark:text-slate-300 text-[10px] font-semibold leading-none"
                            x-text="headings.length"></span>
                    </div>
                    <button type="button" @click="showOutline = false"
                        class="p-1 rounded-lg text-gray-400 hover:text-gray-700 dark:hover:text-slate-200 hover:bg-gray-100 dark:hover:bg-slate-800 transition cursor-pointer"
                        title="Tutup Outline">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M15 19l-7-7 7-7" />
                        </svg>
                    </button>
                </div>

                <div class="p-2.5 max-h-[calc(100vh-14rem)] overflow-y-auto custom-scrollbar">
                    <template x-if="headings.length === 0">
                        <div class="px-2 py-5 text-center space-y-1.5">
                            <div
                                class="w-8 h-8 mx-auto rounded-lg bg-gray-50 dark:bg-slate-800/80 border border-dashed border-gray-200 dark:border-slate-700 text-gray-300 dark:text-slate-500 flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                        d="M4 6h16M4 12h10M4 18h6" />
                                </svg>
                            </div>
                            <p class="text-[11px] font-medium text-gray-500 dark:text-slate-300">Belum ada heading</p>
                            <p class="text-[10.5px] text-gray-400 dark:text-slate-400 leading-relaxed">Heading yang Anda tambahkan di
                                dokumen akan muncul di sini.</p>
                        </div>
                    </template>

                    <ul x-show="headings.length > 0" class="space-y-1">
                        <template x-for="(h, idx) in headings" :key="idx">
                            <li>
                                <button type="button"
                                    @click="_tiptapEditor?.chain().focus().setTextSelection(h.pos).run()"
                                    :title="h.text"
                                    :class="{
                                        'pl-2.5 font-semibold text-gray-800 dark:text-slate-100': h.level === 1,
                                        'pl-5 font-medium text-gray-700 dark:text-slate-200': h.level === 2,
                                        'pl-8 font-normal text-gray-500 dark:text-slate-300': h.level === 3
                                    }"
                                    class="group relative w-full text-left pr-2.5 py-1.5 rounded-lg border border-transparent dark:bg-slate-800/80 dark:border-slate-700/70 hover:border-emerald-500 dark:hover:border-emerald-500 hover:bg-emerald-50/70 dark:hover:bg-slate-800 hover:text-emerald-700 dark:hover:text-emerald-300 text-xs transition flex items-center gap-1.5 cursor-pointer">
                                    <span x-text="h.text" class="truncate block flex-1"></span>
                                    <span
                                        class="text-[9px] font-mono text-gray-300 dark:text-slate-400 group-hover:text-emerald-500 dark:group-hover:text-emerald-400 shrink-0"
                                        x-text="'H' + h.level"></span>
                                </button>
                            </li>
                        </template>
                    </ul>
                </div>

                <div
                    class="px-4 py-2 bg-gray-50/70 dark:bg-slate-900 border-t border-gray-100 dark:border-slate-800 flex items-center justify-between text-[10.5px] text-gray-500 dark:text-slate-400">
                    <span class="font-medium" x-text="paperLabel + ' • ' + orientation"></span>
                    <span class="font-semibold text-emerald-600 dark:text-emerald-400" x-text="pageCount + ' hal'"></span>
                </div>
            </div>
        </aside>

        {{-- Button to reopen Outline when collapsed (clean SVG icon, no emoji) --}}
        <div x-show="!showOutline" x-cloak class="hidden lg:block shrink-0 print:hidden">
            <button type="button" @click="showOutline = true"
                class="sticky top-36 inline-flex items-center gap-1.5 bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-800 rounded-xl px-3 py-2 text-xs font-semibold text-gray-600 dark:text-slate-200 hover:text-emerald-700 dark:hover:text-emerald-300 hover:border-emerald-300 dark:hover:border-emerald-600 hover:bg-emerald-50/60 dark:hover:bg-slate-800 shadow-sm transition cursor-pointer"
                title="Buka Outline">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M4 6h16M4 12h10M4 18h14" />
                </svg>
                <span>Outline</span>
                <svg class="w-3.5 h-3.5 text-gray-400 dark:text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
            </button>
        </div>

        {{-- Document Canvas with Ruler (Centered + Zoomable, 1:1 with Print Preview) --}}
        <main class="flex-1 min-w-0 overflow-x-auto pb-16 relative bg-transparent">
            @if (session('success'))
                <div wire:key="tpl-save-flash-{{ hrtime(true) }}" x-data="{ show: true }"
                    x-init="setTimeout(() => show = false, 2000)" x-show="show" x-transition.opacity.duration.300ms
                    class="fixed top-[126px] left-1/2 -translate-x-1/2 z-40 flex items-center gap-2.5 px-4 py-2 rounded-xl bg-emerald-50/95 dark:bg-emerald-950/95 backdrop-blur-xs border border-emerald-300 dark:border-emerald-700 text-emerald-800 dark:text-emerald-200 text-xs font-semibold shadow-lg print:hidden">
                    <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    <span>{{ session('success') }}</span>
                    <button type="button" @click="show = false"
                        class="text-emerald-500 hover:text-emerald-700 dark:hover:text-emerald-200 leading-none ml-1 cursor-pointer">&times;</button>
                </div>
            @endif
            <div class="paper-zoom-wrapper mx-auto w-fit"
                :style="'transform: scale(' + ((zoom || 100) / 100) + '); transform-origin: top left;'">
                {{-- Horizontal Ruler (Exact cm + margin shading) --}}
                <div x-show="showRuler" :style="rulerStyle()"
                    class="relative h-6 bg-gray-100 dark:bg-slate-900 border border-gray-300 dark:border-slate-700 border-b-0 rounded-t-sm select-none overflow-hidden">
                    <div :style="'width: ' + Math.max(0, Number(marginLeft ?? 2.54)) + 'cm;'"
                        class="absolute inset-y-0 left-0 bg-gray-300/60 dark:bg-slate-800/80 border-r border-emerald-500/70"></div>
                    <div :style="'width: ' + Math.max(0, Number(marginRight ?? 2.54)) + 'cm;'"
                        class="absolute inset-y-0 right-0 bg-gray-300/60 dark:bg-slate-800/80 border-l border-emerald-500/70"></div>
                    <template x-for="cm in rulerTicks()" :key="'cm-' + cm">
                        <div :style="'left: ' + cm + 'cm;'"
                            class="absolute bottom-0 flex flex-col items-center -translate-x-1/2 pointer-events-none">
                            <span x-show="cm > 0 && cm < pageWidthCm"
                                class="text-[9px] leading-none text-gray-600 dark:text-slate-400 mb-0.5 font-medium"
                                x-text="cm"></span>
                            <span class="w-px h-2 bg-gray-500 dark:bg-slate-500"></span>
                        </div>
                    </template>
                    <template x-for="hcm in rulerHalfTicks()" :key="'hcm-' + hcm">
                        <div :style="'left: ' + hcm + 'cm;'"
                            class="absolute bottom-0 w-px h-1 bg-gray-400 dark:bg-slate-600 pointer-events-none"></div>
                    </template>
                </div>

                <div id="printable-paper" x-ref="printablePaper" :style="paperStyle()" class="offering-paper relative box-border">
                    {{-- Page 1 sheet (always mounted so wire:ignore editors never re-mount) --}}
                    <div x-ref="page1Sheet" class="offering-page page-sheet absolute left-0 right-0 top-0 bg-white shadow-md rounded-b-sm"
                        :style="'height: ' + (Number(pageHeightCm) || 29.7) + 'cm;'">
                        {{-- Editable Header (top of Page 1) --}}
                        <div x-show="showHeader || pageNumberPos === 'top'" x-cloak x-ref="headerBox"
                            :style="headerBoxStyle()" class="hf-header-box group z-20">
                            <div x-show="pageNumberPos === 'top'"
                                :style="'padding: 0.15cm ' + (marginRight ?? 2.54) + 'cm 0.05cm ' + (marginLeft ?? 2.54) + 'cm;'"
                                class="hf-page-num pointer-events-none select-none">
                                Halaman 1
                            </div>
                            <div x-show="showHeader" wire:ignore
                                class="hf-editable hf-content min-h-[28px] text-xs text-gray-800 print:min-h-0"
                                contenteditable="true"
                                data-placeholder="Ketik atau paste (Ctrl+V) gambar kop surat header di sini..."
                                x-ref="headerEditor" @click="selectHfImage($event)"
                                @paste="pasteImageInto($event, $refs.headerEditor)" @input="onHfInput('header')">
                            </div>
                            <div :class="headerIsEmpty ? 'opacity-100' :
                                'opacity-0 group-hover:opacity-100 group-focus-within:opacity-100'"
                                class="hf-controls absolute left-0 right-0 top-full flex items-center justify-between px-2 py-0.5 bg-emerald-50/95 border border-emerald-200 rounded-b text-[11px] transition-opacity shadow-sm print:hidden">
                                <div class="flex items-center gap-2">
                                    <span
                                        class="px-1.5 py-0.5 rounded bg-emerald-500 text-white font-medium text-[10px]">Header</span>
                                    <span x-show="pageNumberPos === 'top'" class="text-[10px] text-gray-500">Nomor
                                        halaman aktif</span>
                                </div>
                                <div class="flex items-center gap-1.5" x-show="showHeader">
                                    <button type="button" @click="$refs.headerImgInput.click()"
                                        class="px-1.5 py-0.5 rounded bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 text-[10px]">🖼️
                                        Sisipkan Gambar</button>
                                    <input type="file" x-ref="headerImgInput" accept="image/*" class="hidden"
                                        @change="insertImageInto($event, $refs.headerEditor)">
                                    <button type="button"
                                        @click="showHeader = false; selectedHfImg = null; $nextTick(() => updateHfHeights())"
                                        class="px-1.5 py-0.5 rounded bg-white border border-gray-300 hover:bg-red-50 text-red-600 text-[10px]">Remove
                                        header</button>
                                </div>
                            </div>
                        </div>

                        {{-- Editable Footer (exact bottom of Page 1) --}}
                        <div x-show="showFooter || pageNumberPos === 'bottom'" x-cloak x-ref="footerBox"
                            style="position: absolute; bottom: 0; left: 0; right: 0; padding: 0;"
                            class="hf-footer-box group z-20">
                            <div :class="footerIsEmpty ? 'opacity-100' :
                                'opacity-0 group-hover:opacity-100 group-focus-within:opacity-100'"
                                class="hf-controls absolute left-0 right-0 bottom-full flex items-center justify-between px-2 py-0.5 bg-emerald-50/95 border border-emerald-200 rounded-t text-[11px] transition-opacity shadow-sm print:hidden">
                                <div class="flex items-center gap-2">
                                    <span
                                        class="px-1.5 py-0.5 rounded bg-emerald-500 text-white font-medium text-[10px]">Footer</span>
                                    <span x-show="pageNumberPos === 'bottom'" class="text-[10px] text-gray-500">Nomor
                                        halaman aktif</span>
                                </div>
                                <div class="flex items-center gap-1.5" x-show="showFooter">
                                    <button type="button" @click="$refs.footerImgInput.click()"
                                        class="px-1.5 py-0.5 rounded bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 text-[10px]">🖼️
                                        Sisipkan Gambar</button>
                                    <input type="file" x-ref="footerImgInput" accept="image/*" class="hidden"
                                        @change="insertImageInto($event, $refs.footerEditor)">
                                    <button type="button"
                                        @click="showFooter = false; selectedHfImg = null; $nextTick(() => updateHfHeights())"
                                        class="px-1.5 py-0.5 rounded bg-white border border-gray-300 hover:bg-red-50 text-red-600 text-[10px]">Remove
                                        footer</button>
                                </div>
                            </div>
                            <div x-show="pageNumberPos === 'bottom'"
                                :style="'padding: 0 ' + (marginRight ?? 2.54) + 'cm 0.12cm ' + (marginLeft ?? 2.54) + 'cm;'"
                                class="hf-page-num pointer-events-none select-none">
                                Halaman 1
                            </div>
                            <div x-show="showFooter" wire:ignore
                                class="hf-editable hf-content min-h-[24px] text-xs text-gray-800 print:min-h-0"
                                contenteditable="true"
                                data-placeholder="Ketik atau paste (Ctrl+V) gambar footer di sini..."
                                x-ref="footerEditor" @click="selectHfImage($event)"
                                @paste="pasteImageInto($event, $refs.footerEditor)" @input="onHfInput('footer')">
                            </div>
                        </div>
                    </div>

                    {{-- Additional pages (2..N) auto-created with mirrored Header & Footer --}}
                    <template x-for="pg in extraPages()" :key="'sheet-' + pg">
                        <div class="offering-page page-sheet page-sheet-extra absolute left-0 right-0 bg-white shadow-md rounded-sm pointer-events-none print:hidden"
                            :style="extraSheetStyle(pg)">
                            <div x-show="showHeader || pageNumberPos === 'top'"
                                class="hf-header-box pointer-events-none select-none z-10"
                                style="position: absolute; top: 0; left: 0; right: 0; padding: 0;">
                                <div x-show="pageNumberPos === 'top'"
                                    :style="'padding: 0.15cm ' + (marginRight ?? 2.54) + 'cm 0.05cm ' + (marginLeft ?? 2.54) +
                                    'cm;'"
                                    class="hf-page-num" x-text="'Halaman ' + pg"></div>
                                <div x-show="showHeader && !headerIsEmpty" class="hf-content" x-html="headerHtml">
                                </div>
                            </div>
                            <div x-show="showFooter || pageNumberPos === 'bottom'"
                                class="hf-footer-box pointer-events-none select-none z-10"
                                style="position: absolute; bottom: 0; left: 0; right: 0; padding: 0;">
                                <div x-show="pageNumberPos === 'bottom'"
                                    :style="'padding: 0 ' + (marginRight ?? 2.54) + 'cm 0.12cm ' + (marginLeft ?? 2.54) + 'cm;'"
                                    class="hf-page-num" x-text="'Halaman ' + pg"></div>
                                <div x-show="showFooter && !footerIsEmpty" class="hf-content" x-html="footerHtml">
                                </div>
                            </div>
                        </div>
                    </template>

                    {{-- Main Editor Body (single seamless TipTap instance across all pages) --}}
                    <div id="printable-body" x-ref="printableBody" :style="editorPaddingStyle()"
                        @click="if ($event.target === $el) _tiptapEditor?.commands.focus('end')"
                        @mouseup="applyPaintFormatOnMouseUp()"
                        :class="paintFormatActive ? 'paint-format-cursor' : 'cursor-text'"
                        class="relative z-[5] box-border" wire:ignore>
                        <div x-ref="editorElement"></div>
                    </div>
                </div>

                {{-- Paper size & page count indicator --}}
                <div class="mt-2 flex items-center justify-between text-[11px] text-gray-500 dark:text-slate-400 px-0.5 print:hidden"
                    :style="rulerStyle()">
                    <span
                        x-text="paperLabel + ' (' + pageWidthCm + ' × ' + pageHeightCm + ' cm) • ' + orientation"></span>
                    <span class="text-emerald-600 dark:text-emerald-400 font-medium"
                        x-text="pageCount + ' halaman • header & footer otomatis di tiap halaman'"></span>
                </div>
            </div>
        </main>

        {{-- Floating Image Toolbar for Header/Footer --}}
        <div x-show="selectedHfImg !== null" x-cloak @click.away="selectedHfImg = null"
            :style="'top: ' + hfBarTop + 'px; left: ' + hfBarLeft + 'px;'"
            class="fixed z-50 bg-white dark:bg-slate-900 rounded-lg shadow-lg border border-gray-200 dark:border-slate-700 px-2.5 py-1.5 flex items-center gap-1.5 text-xs text-gray-700 dark:text-slate-200 print:hidden">
            <span class="text-gray-500 dark:text-slate-400">Size:</span>
            <button type="button" @click="setHfImgSize('25%')"
                class="px-1.5 py-0.5 rounded hover:bg-emerald-50 dark:hover:bg-slate-800 border border-gray-200 dark:border-slate-700">25%</button>
            <button type="button" @click="setHfImgSize('50%')"
                class="px-1.5 py-0.5 rounded hover:bg-emerald-50 dark:hover:bg-slate-800 border border-gray-200 dark:border-slate-700">50%</button>
            <button type="button" @click="setHfImgSize('75%')"
                class="px-1.5 py-0.5 rounded hover:bg-emerald-50 dark:hover:bg-slate-800 border border-gray-200 dark:border-slate-700">75%</button>
            <button type="button" @click="setHfImgSize('100%')"
                class="px-1.5 py-0.5 rounded hover:bg-emerald-50 dark:hover:bg-slate-800 border border-gray-200 dark:border-slate-700">100%</button>
            <span class="h-4 w-px bg-gray-300 dark:bg-slate-700 mx-0.5"></span>
            <button type="button" @click="setHfImgAlign('left')" class="px-1.5 py-0.5 rounded hover:bg-gray-100 dark:hover:bg-slate-800"
                title="Align Left">Left</button>
            <button type="button" @click="setHfImgAlign('center')" class="px-1.5 py-0.5 rounded hover:bg-gray-100 dark:hover:bg-slate-800"
                title="Align Center">Center</button>
            <button type="button" @click="setHfImgAlign('right')" class="px-1.5 py-0.5 rounded hover:bg-gray-100 dark:hover:bg-slate-800"
                title="Align Right">Right</button>
            <span class="h-4 w-px bg-gray-300 dark:bg-slate-700 mx-0.5"></span>
            <button type="button" @click="removeHfImg()" class="px-1.5 py-0.5 rounded hover:bg-red-50 dark:hover:bg-red-950/40 text-red-600 dark:text-red-400"
                title="Hapus Gambar">🗑️</button>
        </div>

        {{-- Floating Panel: Find & Replace (Ctrl+H) --}}
        <div x-show="showFindReplace" x-cloak
            @keydown.escape.window="if (showFindReplace) showFindReplace = false"
            class="fixed top-32 right-6 z-50 w-80 bg-white dark:bg-slate-900 rounded-xl border border-gray-200 dark:border-slate-700 shadow-xl p-4 space-y-3 print:hidden">
            <div class="flex items-center justify-between">
                <h4 class="text-sm font-semibold text-gray-900 dark:text-slate-100">Cari &amp; Ganti</h4>
                <button type="button" @click="showFindReplace = false"
                    class="text-gray-400 hover:text-gray-600 dark:hover:text-slate-200 text-sm leading-none p-1">✕</button>
            </div>
            <div class="space-y-2 text-xs">
                <div>
                    <label class="block font-medium text-gray-700 dark:text-slate-300 mb-1">Cari</label>
                    <input type="text" x-ref="findInput" x-model="findQuery" @input="updateFindCount()"
                        placeholder="Kata atau frasa..."
                        class="w-full rounded-lg border border-gray-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 text-xs px-3 py-1.5 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none">
                </div>
                <div>
                    <label class="block font-medium text-gray-700 dark:text-slate-300 mb-1">Ganti dengan</label>
                    <input type="text" x-model="replaceText" @keydown.enter.prevent="replaceNext()"
                        placeholder="Teks pengganti..."
                        class="w-full rounded-lg border border-gray-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 text-xs px-3 py-1.5 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none">
                </div>
                <p class="text-[11px] text-gray-500 dark:text-slate-400" x-show="findQuery.trim()"
                    x-text="findMatchCount + ' kecocokan ditemukan'"></p>
            </div>
            <div class="flex items-center justify-end gap-2 pt-1">
                <button type="button" @click="replaceNext()" :disabled="!findQuery.trim() || findMatchCount === 0"
                    class="px-3 py-1.5 rounded-lg border border-gray-300 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-gray-50 dark:hover:bg-slate-700 disabled:opacity-40 text-xs font-medium text-gray-700 dark:text-slate-200">
                    Ganti
                </button>
                <button type="button" @click="replaceAll()" :disabled="!findQuery.trim() || findMatchCount === 0"
                    class="px-3.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 dark:bg-emerald-700 dark:hover:bg-emerald-800 disabled:opacity-40 text-xs font-semibold text-white">
                    Ganti Semua
                </button>
            </div>
        </div>

        {{-- Modal: Word & Character Count --}}
        <div x-show="showWordCountModal" x-cloak @click.self="showWordCountModal = false"
            @keydown.escape.window="if (showWordCountModal) showWordCountModal = false"
            class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/40 dark:bg-black/60 backdrop-blur-[1px] p-4 print:hidden">
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700 shadow-2xl w-full max-w-sm p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <h4 class="text-sm font-bold text-gray-900 dark:text-slate-100">Statistik Dokumen</h4>
                    <button type="button" @click="showWordCountModal = false"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-slate-200 text-sm">✕</button>
                </div>
                <div class="divide-y divide-gray-100 dark:divide-slate-800 text-xs">
                    <div class="py-2 flex items-center justify-between">
                        <span class="text-gray-600 dark:text-slate-300">Jumlah Kata</span>
                        <span class="font-bold text-gray-900 dark:text-slate-100" x-text="docStats.words"></span>
                    </div>
                    <div class="py-2 flex items-center justify-between">
                        <span class="text-gray-600 dark:text-slate-300">Karakter (dengan spasi)</span>
                        <span class="font-bold text-gray-900 dark:text-slate-100" x-text="docStats.charsWithSpaces"></span>
                    </div>
                    <div class="py-2 flex items-center justify-between">
                        <span class="text-gray-600 dark:text-slate-300">Karakter (tanpa spasi)</span>
                        <span class="font-bold text-gray-900 dark:text-slate-100" x-text="docStats.charsNoSpaces"></span>
                    </div>
                    <div class="py-2 flex items-center justify-between">
                        <span class="text-gray-600 dark:text-slate-300">Jumlah Paragraf</span>
                        <span class="font-bold text-gray-900 dark:text-slate-100" x-text="docStats.paragraphs"></span>
                    </div>
                    <div class="py-2 flex items-center justify-between">
                        <span class="text-gray-600 dark:text-slate-300">Estimasi Halaman</span>
                        <span class="font-bold text-emerald-600 dark:text-emerald-400" x-text="pageCount + ' halaman'"></span>
                    </div>
                </div>
                <div class="flex justify-end">
                    <button type="button" @click="showWordCountModal = false"
                        class="px-4 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 dark:bg-emerald-700 dark:hover:bg-emerald-800 text-white text-xs font-semibold">Tutup</button>
                </div>
            </div>
        </div>

        {{-- Modal: Detected Variables --}}
        <div x-show="showDetectedVarsModal" x-cloak @click.self="showDetectedVarsModal = false"
            @keydown.escape.window="if (showDetectedVarsModal) showDetectedVarsModal = false"
            class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/40 dark:bg-black/60 backdrop-blur-[1px] p-4 print:hidden">
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700 shadow-2xl w-full max-w-md p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-slate-100">Daftar Variabel Terdeteksi</h4>
                        <p class="text-[11px] text-gray-500 dark:text-slate-400 mt-0.5">Token <code class="text-emerald-600 dark:text-emerald-400">@{{...}}</code> yang saat ini dipakai di dokumen.</p>
                    </div>
                    <button type="button" @click="showDetectedVarsModal = false"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-slate-200 text-sm">✕</button>
                </div>
                <div class="max-h-60 overflow-y-auto space-y-1.5 text-xs">
                    <template x-if="detectedVars.length === 0">
                        <p class="text-center text-gray-400 dark:text-slate-500 py-6">Belum ada variabel <code class="text-gray-500 dark:text-slate-400">@{{...}}</code> di dalam dokumen.</p>
                    </template>
                    <template x-for="item in detectedVars" :key="'dv-' + item.key">
                        <div class="flex items-center justify-between px-3 py-2 rounded-lg border"
                            :class="item.known ? 'bg-emerald-50/50 dark:bg-emerald-950/40 border-emerald-200/70 dark:border-emerald-800/60' : 'bg-amber-50/60 dark:bg-amber-950/30 border-amber-200 dark:border-amber-800/60'">
                            <div class="min-w-0">
                                <code class="font-semibold text-[11px]" :class="item.known ? 'text-emerald-700 dark:text-emerald-300' : 'text-amber-700 dark:text-amber-300'"
                                    x-text="'@{{' + item.key + '}}'"></code>
                                <span class="block text-[11px] text-gray-600 dark:text-slate-300 truncate" x-text="item.label"></span>
                            </div>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold shrink-0"
                                :class="item.known ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/60 dark:text-emerald-300' : 'bg-amber-100 text-amber-700 dark:bg-amber-900/50 dark:text-amber-300'"
                                x-text="item.count + '×'"></span>
                        </div>
                    </template>
                </div>
                <div class="flex justify-end">
                    <button type="button" @click="showDetectedVarsModal = false"
                        class="px-4 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 dark:bg-emerald-700 dark:hover:bg-emerald-800 text-white text-xs font-semibold">Tutup</button>
                </div>
            </div>
        </div>

        {{-- Modal: Keyboard Shortcuts --}}
        <div x-show="showShortcutsModal" x-cloak @click.self="showShortcutsModal = false"
            @keydown.escape.window="if (showShortcutsModal) showShortcutsModal = false"
            class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/40 dark:bg-black/60 backdrop-blur-[1px] p-4 print:hidden">
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700 shadow-2xl w-full max-w-sm p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <h4 class="text-sm font-bold text-gray-900 dark:text-slate-100">Pintasan Keyboard</h4>
                    <button type="button" @click="showShortcutsModal = false"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-slate-200 text-sm">✕</button>
                </div>
                <div class="divide-y divide-gray-100 dark:divide-slate-800 text-xs">
                    <div class="py-1.5 flex justify-between"><span class="text-gray-600 dark:text-slate-300">Simpan Templat</span><kbd class="px-1.5 py-0.5 bg-gray-100 dark:bg-slate-800 dark:text-slate-200 rounded text-[11px] font-mono">Ctrl + S</kbd></div>
                    <div class="py-1.5 flex justify-between"><span class="text-gray-600 dark:text-slate-300">Urungkan (Undo)</span><kbd class="px-1.5 py-0.5 bg-gray-100 dark:bg-slate-800 dark:text-slate-200 rounded text-[11px] font-mono">Ctrl + Z</kbd></div>
                    <div class="py-1.5 flex justify-between"><span class="text-gray-600 dark:text-slate-300">Ulangi (Redo)</span><kbd class="px-1.5 py-0.5 bg-gray-100 dark:bg-slate-800 dark:text-slate-200 rounded text-[11px] font-mono">Ctrl + Y</kbd></div>
                    <div class="py-1.5 flex justify-between"><span class="text-gray-600 dark:text-slate-300">Tebal / Miring / Garis Bawah</span><kbd class="px-1.5 py-0.5 bg-gray-100 dark:bg-slate-800 dark:text-slate-200 rounded text-[11px] font-mono">Ctrl + B / I / U</kbd></div>
                    <div class="py-1.5 flex justify-between"><span class="text-gray-600 dark:text-slate-300">Cari &amp; Ganti</span><kbd class="px-1.5 py-0.5 bg-gray-100 dark:bg-slate-800 dark:text-slate-200 rounded text-[11px] font-mono">Ctrl + H</kbd></div>
                    <div class="py-1.5 flex justify-between"><span class="text-gray-600 dark:text-slate-300">Pratinjau Cetak</span><kbd class="px-1.5 py-0.5 bg-gray-100 dark:bg-slate-800 dark:text-slate-200 rounded text-[11px] font-mono">Ctrl + P</kbd></div>
                    <div class="py-1.5 flex justify-between"><span class="text-gray-600 dark:text-slate-300">Sisipkan Page Break</span><kbd class="px-1.5 py-0.5 bg-gray-100 dark:bg-slate-800 dark:text-slate-200 rounded text-[11px] font-mono">Ctrl + Enter</kbd></div>
                </div>
                <div class="flex justify-end">
                    <button type="button" @click="showShortcutsModal = false"
                        class="px-4 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 dark:bg-emerald-700 dark:hover:bg-emerald-800 text-white text-xs font-semibold">Tutup</button>
                </div>
            </div>
        </div>

        {{-- Modal: Unsaved Changes Confirmation --}}
        <div x-show="showLeaveModal" x-cloak
            @click.self="closeLeaveModal()"
            class="fixed inset-0 z-[100] flex items-center justify-center bg-gray-900/60 dark:bg-black/70 backdrop-blur-xs p-4 print:hidden"
            role="dialog" aria-modal="true" aria-labelledby="modal-title-unsaved-template">
            <div class="relative bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-800 shadow-2xl w-full max-w-sm overflow-hidden">
                {{-- Close (×) Button --}}
                <button type="button" @click="closeLeaveModal()" :disabled="isSavingAndLeaving"
                    title="Tetap di halaman"
                    aria-label="Tutup modal"
                    class="absolute top-3.5 right-3.5 p-1.5 rounded-lg text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer disabled:opacity-50">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>

                <div class="p-6 text-center">
                    <div class="w-12 h-12 rounded-full bg-amber-50 dark:bg-amber-950/60 border border-amber-200/80 dark:border-amber-800/60 text-amber-600 dark:text-amber-400 mx-auto flex items-center justify-center mb-4">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                        </svg>
                    </div>

                    <h3 id="modal-title-unsaved-template" class="text-base font-bold text-gray-900 dark:text-white">
                        Perubahan Belum Disimpan
                    </h3>
                    <p class="text-xs text-gray-500 dark:text-slate-400 mt-2 leading-relaxed">
                        Anda memiliki perubahan yang belum disimpan pada templat ini. Jika meninggalkan halaman sekarang, perubahan tersebut akan hilang.
                    </p>

                    <div class="mt-6 grid grid-cols-2 gap-2.5">
                        <button type="button" @click="confirmLeaveWithoutSaving()" :disabled="isSavingAndLeaving"
                            class="px-3.5 py-2.5 text-xs font-semibold rounded-xl border border-gray-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-gray-700 dark:text-slate-200 hover:bg-gray-50 dark:hover:bg-slate-700 transition cursor-pointer disabled:opacity-60">
                            Keluar Tanpa Simpan
                        </button>
                        <button type="button" @click="confirmSaveAndLeave()" :disabled="isSavingAndLeaving"
                            class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 text-xs font-bold rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white dark:bg-emerald-700 dark:hover:bg-emerald-800 dark:text-white shadow-sm shadow-emerald-500/20 transition cursor-pointer disabled:opacity-60">
                            <svg x-show="isSavingAndLeaving" class="animate-spin w-3.5 h-3.5" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span x-text="isSavingAndLeaving ? 'Menyimpan...' : 'Simpan & Keluar'">Simpan &amp; Keluar</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Modal: Variable Syntax Guide --}}
        <div x-show="showVarGuideModal" x-cloak @click.self="showVarGuideModal = false"
            @keydown.escape.window="if (showVarGuideModal) showVarGuideModal = false"
            class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/40 dark:bg-black/60 backdrop-blur-[1px] p-4 print:hidden">
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700 shadow-2xl w-full max-w-md p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <h4 class="text-sm font-bold text-gray-900 dark:text-slate-100">Panduan Sintaks Variabel</h4>
                    <button type="button" @click="showVarGuideModal = false"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-slate-200 text-sm">✕</button>
                </div>
                <p class="text-xs text-gray-600 dark:text-slate-300 leading-relaxed">
                    Gunakan format <code class="px-1 py-0.5 rounded bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 font-semibold">@{{nama_variabel}}</code> agar sistem otomatis menggantinya dengan data kandidat saat Offering Letter dibuat. Klik salah satu variabel di bawah untuk langsung menyisipkannya ke kursor:
                </p>
                <div class="max-h-56 overflow-y-auto grid grid-cols-1 gap-1 text-xs">
                    <template x-for="v in variables" :key="'vg-' + v.key">
                        <button type="button" @click="insertVariable(v.key); showVarGuideModal = false"
                            class="flex items-center justify-between px-3 py-1.5 rounded-lg border border-gray-100 dark:border-slate-800 hover:bg-emerald-50 dark:hover:bg-slate-800 hover:border-emerald-200 dark:hover:border-slate-700 text-left transition">
                            <span class="text-gray-700 dark:text-slate-200 font-medium" x-text="v.label"></span>
                            <code class="text-[11px] text-emerald-600 dark:text-emerald-400" x-text="formatVar(v.key)"></code>
                        </button>
                    </template>
                </div>
                <div class="flex justify-end">
                    <button type="button" @click="showVarGuideModal = false"
                        class="px-4 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 dark:bg-emerald-700 dark:hover:bg-emerald-800 text-white text-xs font-semibold">Tutup</button>
                </div>
            </div>
        </div>

        {{-- Popover: Insert Table Grid Picker (10 x 8) --}}
        <div x-show="showTablePicker" x-cloak @click.away="showTablePicker = false"
            @keydown.escape.window="if (showTablePicker) showTablePicker = false"
            :style="'top: ' + tablePickerTop + 'px; left: ' + tablePickerLeft + 'px;'"
            class="fixed z-50 bg-white dark:bg-slate-900 rounded-xl border border-gray-200 dark:border-slate-700 shadow-xl p-3 print:hidden">
            <div class="grid grid-cols-10 gap-1" @mouseleave="tableHoverCol = 1; tableHoverRow = 1">
                <template x-for="idx in 80" :key="'tc-' + idx">
                    <button type="button" @mousedown.prevent
                        @mouseenter="tableHoverCol = ((idx - 1) % 10) + 1; tableHoverRow = Math.floor((idx - 1) / 10) + 1"
                        @click="insertTable(Math.floor((idx - 1) / 10) + 1, ((idx - 1) % 10) + 1)"
                        :class="((((idx - 1) % 10) + 1) <= tableHoverCol && (Math.floor((idx - 1) / 10) + 1) <= tableHoverRow)
                            ? 'bg-emerald-200/80 border-emerald-500 dark:bg-emerald-700/60 dark:border-emerald-400'
                            : 'bg-white border-gray-300 dark:bg-slate-800 dark:border-slate-600 hover:border-emerald-400'"
                        class="w-[18px] h-[18px] rounded-[3px] border transition-colors cursor-pointer"
                        :title="(((idx - 1) % 10) + 1) + ' × ' + (Math.floor((idx - 1) / 10) + 1)"></button>
                </template>
            </div>
            <div class="mt-2.5 text-center text-xs font-medium text-gray-600 dark:text-slate-300 select-none"
                x-text="tableHoverCol + ' × ' + tableHoverRow"></div>

            <div x-show="isActive('table')" class="mt-2.5 pt-2 border-t border-gray-200 dark:border-slate-700 flex items-center justify-between gap-1 text-[11px]">
                <button type="button" @mousedown.prevent @click="runCmd(e => e.chain().focus().addRowAfter().run()); showTablePicker = false"
                    class="px-2 py-1 rounded hover:bg-gray-100 dark:hover:bg-slate-800 text-gray-700 dark:text-slate-200 font-medium">+ Baris</button>
                <button type="button" @mousedown.prevent @click="runCmd(e => e.chain().focus().addColumnAfter().run()); showTablePicker = false"
                    class="px-2 py-1 rounded hover:bg-gray-100 dark:hover:bg-slate-800 text-gray-700 dark:text-slate-200 font-medium">+ Kolom</button>
                <button type="button" @mousedown.prevent @click="runCmd(e => e.chain().focus().deleteTable().run()); showTablePicker = false"
                    class="px-2 py-1 rounded hover:bg-red-50 dark:hover:bg-red-950/40 text-red-600 dark:text-red-400 font-medium">Hapus</button>
            </div>
        </div>

        {{-- Popover: Insert Link --}}
        <div x-show="showLinkModal" x-cloak @click.away="showLinkModal = false"
            @keydown.escape.window="if (showLinkModal) showLinkModal = false"
            :style="'top: ' + linkTop + 'px; left: ' + linkLeft + 'px;'"
            class="fixed z-50 w-80 bg-white dark:bg-slate-900 rounded-xl border border-gray-200 dark:border-slate-700 shadow-xl p-4 space-y-3 print:hidden">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <h4 class="text-sm font-semibold text-gray-900 dark:text-slate-100">Insert link</h4>
                    <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">Link text to a web page or email.</p>
                </div>
                <button type="button" @click="showLinkModal = false"
                    class="text-gray-400 hover:text-gray-600 dark:hover:text-slate-200 text-sm leading-none p-1">✕</button>
            </div>

            <div class="space-y-2.5 text-xs">
                <div>
                    <label class="block font-medium text-gray-700 dark:text-slate-300 mb-1">Text</label>
                    <input type="text" x-ref="linkTextInput" x-model="linkText"
                        @keydown.enter.prevent="$refs.linkUrlInput?.focus()"
                        placeholder="Text to display"
                        class="w-full rounded-lg border border-gray-300 dark:border-slate-700 dark:bg-slate-800 text-xs px-3 py-2 text-gray-800 dark:text-slate-100 placeholder-gray-400 dark:placeholder-slate-500 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none">
                </div>
                <div>
                    <label class="block font-medium text-gray-700 dark:text-slate-300 mb-1">Link</label>
                    <input type="text" x-ref="linkUrlInput" x-model="linkUrl"
                        @keydown.enter.prevent="applyLink()"
                        placeholder="https://example.com"
                        class="w-full rounded-lg border border-gray-300 dark:border-slate-700 dark:bg-slate-800 text-xs px-3 py-2 text-gray-800 dark:text-slate-100 placeholder-gray-400 dark:placeholder-slate-500 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none">
                    <p x-show="linkError" x-text="linkError" class="text-[11px] text-red-600 dark:text-red-400 mt-1"></p>
                </div>
            </div>

            <div class="flex items-center justify-between gap-2 pt-1">
                <div>
                    <button type="button" x-show="hasExistingLink" @click="removeLink()"
                        class="px-2.5 py-1.5 rounded-lg text-xs font-medium text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/40 transition">
                        Remove link
                    </button>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" @click="showLinkModal = false"
                        class="px-3.5 py-1.5 rounded-lg border border-gray-300 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-gray-50 dark:hover:bg-slate-700 text-xs font-medium text-gray-700 dark:text-slate-200 transition">
                        Cancel
                    </button>
                    <button type="button" @click="applyLink()" :disabled="!linkUrl.trim()"
                        class="px-4 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 dark:bg-emerald-700 dark:hover:bg-emerald-800 disabled:opacity-50 disabled:cursor-not-allowed text-xs font-semibold text-white shadow-sm transition">
                        Apply
                    </button>
                </div>
            </div>
        </div>

        {{-- Popover Dropdown: Page Setup & Headers/Footers (like Variable dropdown) --}}
        <div x-show="showPageSetup" x-cloak @click.away="showPageSetup = false"
            :style="'top: ' + setupTop + 'px; left: ' + setupLeft + 'px;'"
            class="fixed z-50 w-72 bg-white dark:bg-slate-900 rounded-xl border border-gray-200 dark:border-slate-700 shadow-xl p-4 space-y-4">
            <div class="flex items-center justify-between border-b border-gray-200 dark:border-slate-800 pb-2">
                <div class="flex bg-gray-100 dark:bg-slate-800 rounded-lg p-0.5 text-xs font-medium">
                    <button type="button" @click="setupTab = 'document'"
                        :class="setupTab === 'document' ? 'bg-white dark:bg-slate-900 shadow-sm text-gray-900 dark:text-slate-100' : 'text-gray-500 dark:text-slate-400'"
                        class="px-2.5 py-1 rounded-md">Document</button>
                    <button type="button" @click="setupTab = 'header_footer'"
                        :class="setupTab === 'header_footer' ? 'bg-white dark:bg-slate-900 shadow-sm text-gray-900 dark:text-slate-100' : 'text-gray-500 dark:text-slate-400'"
                        class="px-2.5 py-1 rounded-md">Headers &amp; footers</button>
                </div>
                <button type="button" @click="showPageSetup = false"
                    class="text-gray-400 hover:text-gray-600 dark:hover:text-slate-200 text-sm">✕</button>
            </div>

            {{-- Tab 1: Document (Page format & margins) --}}
            <div x-show="setupTab === 'document'" class="space-y-4 text-xs">
                <div>
                    <h4 class="font-semibold text-gray-800 dark:text-slate-100 mb-2">Page format</h4>
                    <div class="grid grid-cols-2 gap-2 mb-2">
                        <div>
                            <label class="text-[11px] text-gray-500 dark:text-slate-400 block mb-1">Width (cm)</label>
                            <input type="number" step="0.1" x-model.number="pageWidthCm"
                                class="w-full rounded-lg border-gray-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 text-xs py-1.5">
                        </div>
                        <div>
                            <label class="text-[11px] text-gray-500 dark:text-slate-400 block mb-1">Height (cm)</label>
                            <input type="number" step="0.1" x-model.number="pageHeightCm"
                                class="w-full rounded-lg border-gray-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 text-xs py-1.5">
                        </div>
                    </div>
                    <label class="text-[11px] text-gray-500 dark:text-slate-400 block mb-1">Orientation</label>
                    <div class="flex gap-2">
                        <button type="button" @click="setOrientation('portrait')"
                            :class="orientation === 'portrait' ? 'border-emerald-500 bg-emerald-50 dark:bg-emerald-900/50 text-emerald-700 dark:text-emerald-300' :
                                'border-gray-300 dark:border-slate-700 text-gray-600 dark:text-slate-300'"
                            class="flex-1 py-1.5 border rounded-lg font-medium">Portrait</button>
                        <button type="button" @click="setOrientation('landscape')"
                            :class="orientation === 'landscape' ? 'border-emerald-500 bg-emerald-50 dark:bg-emerald-900/50 text-emerald-700 dark:text-emerald-300' :
                                'border-gray-300 dark:border-slate-700 text-gray-600 dark:text-slate-300'"
                            class="flex-1 py-1.5 border rounded-lg font-medium">Landscape</button>
                    </div>
                </div>

                <div class="border-t border-gray-200 dark:border-slate-800 pt-3">
                    <h4 class="font-semibold text-gray-800 dark:text-slate-100 mb-2">Page margins (cm)</h4>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="text-[11px] text-gray-500 dark:text-slate-400 block mb-1">Top</label>
                            <input type="number" step="0.1" x-model.number="marginTop"
                                class="w-full rounded-lg border-gray-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 text-xs py-1.5">
                        </div>
                        <div>
                            <label class="text-[11px] text-gray-500 dark:text-slate-400 block mb-1">Bottom</label>
                            <input type="number" step="0.1" x-model.number="marginBottom"
                                class="w-full rounded-lg border-gray-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 text-xs py-1.5">
                        </div>
                        <div>
                            <label class="text-[11px] text-gray-500 dark:text-slate-400 block mb-1">Left</label>
                            <input type="number" step="0.1" x-model.number="marginLeft"
                                class="w-full rounded-lg border-gray-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 text-xs py-1.5">
                        </div>
                        <div>
                            <label class="text-[11px] text-gray-500 dark:text-slate-400 block mb-1">Right</label>
                            <input type="number" step="0.1" x-model.number="marginRight"
                                class="w-full rounded-lg border-gray-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 text-xs py-1.5">
                        </div>
                    </div>
                </div>
            </div>

            {{-- Tab 2: Headers & footers --}}
            <div x-show="setupTab === 'header_footer'" class="space-y-4 text-xs">
                <div class="flex items-center justify-between">
                    <span class="font-medium text-gray-700 dark:text-slate-200">Show header</span>
                    <input type="checkbox" x-model="showHeader"
                        class="rounded text-emerald-600 focus:ring-emerald-500">
                </div>
                <div class="flex items-center justify-between">
                    <span class="font-medium text-gray-700 dark:text-slate-200">Show footer</span>
                    <input type="checkbox" x-model="showFooter"
                        class="rounded text-emerald-600 focus:ring-emerald-500">
                </div>
                <div class="border-t border-gray-200 dark:border-slate-800 pt-3">
                    <label class="font-semibold text-gray-800 dark:text-slate-100 block mb-1.5">Page numbers</label>
                    <select x-model="pageNumberPos" class="w-full rounded-lg border-gray-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 text-xs py-1.5">
                        <option value="none">None</option>
                        <option value="top">Top (Header)</option>
                        <option value="bottom">Bottom (Footer)</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <style>
        .toolbar-scroll::-webkit-scrollbar {
            height: 5px;
        }

        .toolbar-scroll::-webkit-scrollbar-track {
            background: transparent;
        }

        .toolbar-scroll::-webkit-scrollbar-thumb {
            background: #4ade80;
            border-radius: 9999px;
        }

        #printable-paper .hf-editable {
            outline: 1px dashed rgba(52, 211, 153, 0.75);
            outline-offset: -1px;
        }

        #printable-paper .hf-editable:hover,
        #printable-paper .hf-editable:focus {
            outline: 1px dashed #10b981;
        }

        #printable-paper .hf-editable:empty::before {
            content: attr(data-placeholder);
            color: #9ca3af;
            display: block;
            padding: 6px 10px;
            pointer-events: none;
        }

        #printable-paper .hf-content p {
            margin: 0;
        }

        #printable-paper .hf-content img {
            width: 100%;
            max-width: 100%;
            height: auto;
            display: block;
        }

        #printable-paper .hf-page-num {
            font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            font-size: 8.5pt;
            color: #6b7280;
            text-align: right;
            line-height: 1.2;
        }

        #printable-paper .hf-header-box .hf-page-num {
            padding-bottom: 0.05cm;
        }

        #printable-paper .ProseMirror {
            outline: none;
            min-height: 120px;
            background-color: #ffffff !important;
            color: #0f172a !important;
        }

        #printable-paper .ProseMirror h1 {
            font-size: 1.75rem !important;
            font-weight: 700 !important;
            line-height: 1.25 !important;
            margin: 0.75rem 0 !important;
        }

        #printable-paper .ProseMirror h2 {
            font-size: 1.375rem !important;
            font-weight: 700 !important;
            line-height: 1.25 !important;
            margin: 0.65rem 0 !important;
        }

        #printable-paper .ProseMirror h3 {
            font-size: 1.125rem !important;
            font-weight: 600 !important;
            line-height: 1.25 !important;
            margin: 0.5rem 0 !important;
        }

        #printable-paper .ProseMirror p {
            margin: 0.4rem 0 !important;
        }

        #printable-paper .ProseMirror ul {
            list-style-type: disc !important;
            padding-left: 1.5rem !important;
            margin: 0.5rem 0 !important;
        }

        #printable-paper .ProseMirror ul li {
            display: list-item !important;
            list-style-type: disc !important;
        }

        #printable-paper .ProseMirror ol {
            list-style-type: decimal !important;
            padding-left: 1.5rem !important;
            margin: 0.5rem 0 !important;
        }

        #printable-paper .ProseMirror ol li {
            display: list-item !important;
            list-style-type: decimal !important;
        }

        #printable-paper .ProseMirror li p {
            margin: 0.1rem 0 !important;
        }

        #printable-paper .ProseMirror table {
            border-collapse: collapse;
            width: 100%;
            margin: 0.65rem 0;
        }

        #printable-paper .ProseMirror td,
        #printable-paper .ProseMirror th {
            border: 1px solid #cbd5e1;
            padding: 5px 10px;
            vertical-align: top;
            min-width: 60px;
        }

        #printable-paper .ProseMirror td p,
        #printable-paper .ProseMirror th p {
            margin: 0 !important;
        }

        #printable-paper .ProseMirror th {
            background-color: #f8fafc;
            font-weight: 600;
        }

        #printable-paper .ProseMirror table[data-sig-grid] {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            margin-top: 1.25rem;
        }

        #printable-paper .ProseMirror table[data-sig-grid] td,
        #printable-paper .ProseMirror table[data-sig-grid] th {
            border: none !important;
            padding: 4px 12px !important;
            background: transparent !important;
            width: 50%;
            text-align: center !important;
            vertical-align: top;
        }

        #printable-paper .ProseMirror table[data-sig-grid] tr[data-sig-row="header"] td {
            vertical-align: top;
            padding-bottom: 4px !important;
        }

        #printable-paper .ProseMirror table[data-sig-grid] tr[data-sig-row="space"] td {
            height: 90px;
            vertical-align: middle !important;
            text-align: center !important;
            padding: 4px 12px !important;
            overflow: visible;
        }

        #printable-paper .ProseMirror table[data-sig-grid] tr[data-sig-row="space"] td img {
            height: 105px;
            max-height: 115px;
            max-width: 280px;
            width: auto;
            object-fit: contain;
            display: block;
            margin: -8px auto;
            transform: scale(1.3);
            transform-origin: center;
            mix-blend-mode: multiply;
        }

        #printable-paper .ProseMirror table[data-sig-grid] tr[data-sig-row="name"] td {
            vertical-align: top;
            padding-top: 4px !important;
        }

        #printable-paper .ProseMirror table[data-sig-grid] tr[data-sig-row="name"] td p {
            width: 78%;
            margin: 0 auto !important;
            border-top: 1px solid #111827;
            padding-top: 6px;
            text-align: center;
        }

        #printable-paper .ProseMirror img {
            max-width: 100%;
            height: auto;
        }

        #printable-paper .ProseMirror a {
            color: #2563eb !important;
            text-decoration: underline !important;
            cursor: pointer;
        }

        #printable-paper .ProseMirror a:hover {
            color: #1d4ed8 !important;
        }

        #printable-paper .ProseMirror hr {
            border: 0;
            border-top: 1px solid #cbd5e1;
            margin: 0.75rem 0;
        }

        @media print {

            html,
            body {
                height: auto !important;
                min-height: 0 !important;
                margin: 0 !important;
                padding: 0 !important;
                overflow: visible !important;
                background: #ffffff !important;
            }

            .ol-page-spacer {
                display: none !important;
            }

            /* Remove everything outside #printable-paper from layout so no blank extra page is created */
            body *:not(:has(#printable-paper)):not(#printable-paper):not(#printable-paper *) {
                display: none !important;
            }

            body div:has(#printable-paper),
            body main:has(#printable-paper),
            .paper-zoom-wrapper {
                display: block !important;
                position: static !important;
                margin: 0 !important;
                padding: 0 !important;
                border: 0 !important;
                min-height: 0 !important;
                height: auto !important;
                width: auto !important;
                max-width: none !important;
                overflow: visible !important;
                transform: none !important;
                background: #ffffff !important;
            }

            #printable-paper,
            #printable-paper * {
                visibility: visible !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            /* Use normal flow (NOT position: fixed) so the letter is never duplicated on every page */
            #printable-paper {
                position: relative !important;
                left: 0 !important;
                top: 0 !important;
                width: 100% !important;
                min-width: 0 !important;
                min-height: 0 !important;
                height: auto !important;
                margin: 0 !important;
                padding: 0 !important;
                box-shadow: none !important;
                border: none !important;
                background: transparent !important;
                background-image: none !important;
                transform: none !important;
            }

            #printable-paper .hf-header-box,
            #printable-paper .hf-footer-box {
                position: fixed !important;
                left: 0 !important;
                right: 0 !important;
                width: 100% !important;
                z-index: 9999 !important;
                margin: 0 !important;
                padding: 0 !important;
                break-inside: avoid !important;
                page-break-inside: avoid !important;
            }

            #printable-paper .hf-header-box {
                top: 0 !important;
            }

            #printable-paper .hf-footer-box {
                bottom: 0 !important;
            }

            #printable-paper .hf-content img {
                opacity: 1 !important;
                transform: none !important;
                max-width: 100% !important;
                height: auto !important;
                display: block !important;
                visibility: visible !important;
            }

            #printable-paper .hf-editable {
                outline: none !important;
                min-height: 0 !important;
            }

            #printable-paper .hf-editable:empty::before {
                content: none !important;
            }

            #printable-paper .hf-controls,
            #printable-paper .page-sheet-extra,
            #printable-paper [data-page-break]::before,
            #printable-paper [data-page-break]::after {
                display: none !important;
                visibility: hidden !important;
            }

            #printable-paper .page-break,
            #printable-paper [data-page-break] {
                display: block !important;
                visibility: hidden !important;
                break-before: page !important;
                page-break-before: always !important;
                height: 0 !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            #printable-paper .page-sheet {
                box-shadow: none !important;
                border: none !important;
                background: transparent !important;
                height: auto !important;
                position: static !important;
            }
        }
    </style>

</div>
