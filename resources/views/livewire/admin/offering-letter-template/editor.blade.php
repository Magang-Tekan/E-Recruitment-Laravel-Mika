@php
    $routePrefix = request()->routeIs('admin.*') ? 'admin.' : 'recruiter.';
@endphp

<div class="min-h-screen bg-gray-100 flex flex-col" x-data="offeringTemplateEditor({
    initialName: @js($name),
    initialContent: @js($content),
    initialHeaderHtml: @js($header_html ?? ''),
    initialFooterHtml: @js($footer_html ?? ''),
    initialSettings: @js($settings),
    variables: @js($this->availableVariables)
})">

    {{-- Top Bar --}}
    <div class="bg-white border-b border-gray-200 px-4 py-3 sticky top-0 z-30">
        <div class="max-w-7xl mx-auto flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3 flex-1 min-w-[240px]">
                <a href="{{ route($routePrefix . 'offering_letter_template') }}"
                    class="p-2 rounded-lg hover:bg-gray-100 text-gray-600" title="Kembali">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                </a>
                <div class="w-9 h-9 rounded-lg bg-emerald-500 text-white flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <div class="flex-1">
                    <input type="text" x-ref="nameInput" wire:model="name"
                        @input="templateName = $event.target.value; if (templateName.trim()) nameError = ''"
                        placeholder="Masukkan nama template offering letter..."
                        :class="nameError ? 'border-red-500 focus:border-red-500 bg-red-50/40' :
                            'border-transparent focus:border-emerald-500 bg-transparent'"
                        class="w-full text-base font-semibold text-gray-900 border-0 border-b focus:ring-0 px-1 py-0.5 transition">
                    <span x-show="nameError" x-cloak x-text="nameError"
                        class="text-[11px] font-medium text-red-600 block px-1 mt-0.5"></span>
                    @error('name')
                        <span x-show="!nameError"
                            class="text-[11px] font-medium text-red-600 block px-1 mt-0.5">{{ $message }}</span>
                    @enderror
                </div>

                {{-- Layout Menu Dropdown --}}
                <div class="relative shrink-0" x-data="{ open: false }">
                    <button type="button" @click="open = !open"
                        class="px-3 py-1.5 rounded-lg text-xs font-medium text-gray-700 hover:bg-gray-100 flex items-center gap-1">
                        <span>Layout</span>
                        <svg class="w-3 h-3 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <div x-show="open" @click.away="open = false" x-cloak
                        class="absolute left-0 mt-1 w-64 bg-white rounded-xl shadow-lg border border-gray-200 py-1.5 z-50 text-xs">
                        <button type="button" @click="applyCompanyLayout(); open = false"
                            class="w-full text-left px-3.5 py-2 hover:bg-emerald-50 text-gray-800 flex items-center gap-2.5">
                            <span class="text-emerald-600">▣</span>
                            <span>Company Layout</span>
                        </button>
                        <button type="button" @click="applyBlankLayout(); open = false"
                            class="w-full text-left px-3.5 py-2 hover:bg-gray-50 text-gray-700 flex items-center gap-2.5">
                            <span class="text-gray-400">▢</span>
                            <span>Blank layout (no header or footer)</span>
                        </button>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <div class="relative shrink-0">
                    <select wire:model="employee_type" aria-label="Tipe Kontrak"
                        class="appearance-none bg-none bg-white hover:bg-gray-50 border border-gray-300 text-gray-700 text-sm font-medium rounded-lg pl-3.5 pr-9 py-2 min-w-[185px] shadow-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none transition cursor-pointer">
                        <option value="">Semua Tipe Kontrak</option>
                        <option value="Full-Time">Full-Time</option>
                        <option value="Contract">Contract</option>
                        <option value="Internship">Internship</option>
                        <option value="Part-Time">Part-Time</option>
                    </select>
                    <svg class="w-4 h-4 text-gray-500 pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2"
                        fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </div>

                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" wire:model="is_active" class="sr-only peer">
                    <div
                        class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all relative peer-checked:bg-emerald-500">
                    </div>
                    <span class="text-sm font-medium text-gray-700">Active</span>
                </label>

                <button type="button" @click="syncAndSave()" wire:loading.attr="disabled"
                    :class="!(templateName || '').trim() ? 'bg-emerald-500/50 hover:bg-emerald-500/60 cursor-not-allowed' :
                        'bg-emerald-500 hover:bg-emerald-600'"
                    :title="!(templateName || '').trim() ? 'Isi nama template terlebih dahulu untuk menyimpan' :
                        'Simpan Template'"
                    class="inline-flex items-center gap-2 px-4 py-2 text-white text-sm font-medium rounded-lg shadow-sm transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4" />
                    </svg>
                    <span wire:loading.remove wire:target="save">Save Template</span>
                    <span wire:loading wire:target="save">Menyimpan...</span>
                </button>
            </div>
        </div>

        @if (session('success'))
            <div wire:key="tpl-save-flash-{{ hrtime(true) }}" x-data="{ show: true }"
                x-init="setTimeout(() => show = false, 2000)" x-show="show" x-transition.opacity.duration.300ms
                class="max-w-7xl mx-auto mt-2 flex items-center justify-between gap-3 px-3.5 py-2.5 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    <span>{{ session('success') }}</span>
                </div>
                <button type="button" @click="show = false"
                    class="text-emerald-500 hover:text-emerald-700 leading-none cursor-pointer">&times;</button>
            </div>
        @endif

        {{-- Formatting Toolbar (Single-row scrollable pill like Google Docs / Word) --}}
        <div
            class="max-w-7xl mx-auto mt-3 bg-[#E9ECEF] border border-gray-200 rounded-full px-4 py-1.5 flex flex-nowrap items-center gap-1 text-gray-800 overflow-x-auto toolbar-scroll">
            <button type="button" @mousedown.prevent @click="runCmd(e => e.chain().focus().undo().run())"
                class="p-1.5 rounded hover:bg-gray-200/80 shrink-0" title="Undo">↶</button>
            <button type="button" @mousedown.prevent @click="runCmd(e => e.chain().focus().redo().run())"
                class="p-1.5 rounded hover:bg-gray-200/80 shrink-0" title="Redo">↷</button>
            <button type="button" @click="printDocument()" class="p-1.5 rounded hover:bg-gray-200/80 shrink-0"
                title="Print">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                </svg>
            </button>

            {{-- Zoom Dropdown --}}
            <div class="relative shrink-0" x-data="{ open: false, top: 0, left: 0 }">
                <button type="button" @mousedown.prevent
                    @click="const r = $el.getBoundingClientRect(); top = r.bottom + 6; left = r.left; open = !open"
                    class="px-2 py-1 rounded hover:bg-gray-200/80 text-xs font-medium flex items-center gap-1 whitespace-nowrap">
                    <span x-text="zoom + '%'"></span>
                    <svg class="w-3 h-3 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>
                <div x-show="open" @click.away="open = false" x-cloak
                    :style="'top: ' + top + 'px; left: ' + left + 'px;'"
                    class="fixed w-24 bg-white rounded-lg shadow-lg border border-gray-200 py-1 z-50">
                    <template x-for="z in [75, 90, 100, 125, 150]" :key="z">
                        <button type="button" @mousedown.prevent @click="zoom = z; open = false"
                            class="w-full text-left px-3 py-1.5 text-xs hover:bg-emerald-50 text-gray-700"
                            x-text="z + '%'"></button>
                    </template>
                </div>
            </div>

            <span class="h-5 w-px bg-gray-300 mx-1 shrink-0"></span>

            {{-- Heading Dropdown --}}
            <div class="relative shrink-0" x-data="{ open: false, top: 0, left: 0 }">
                <button type="button" @mousedown.prevent
                    @click="const r = $el.getBoundingClientRect(); top = r.bottom + 6; left = r.left; open = !open"
                    class="px-2.5 py-1 rounded hover:bg-gray-200/80 text-xs font-medium flex items-center gap-1.5 whitespace-nowrap">
                    <span x-text="headingLabel"></span>
                    <svg class="w-3 h-3 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>
                <div x-show="open" @click.away="open = false" x-cloak
                    :style="'top: ' + top + 'px; left: ' + left + 'px;'"
                    class="fixed w-44 bg-white rounded-lg shadow-lg border border-gray-200 py-1 z-50">
                    <button type="button" @mousedown.prevent
                        @click="setHeading('paragraph', 'Normal text'); open = false"
                        class="w-full text-left px-3 py-1.5 text-xs hover:bg-emerald-50 text-gray-700">Normal
                        text</button>
                    <button type="button" @mousedown.prevent @click="setHeading('1', 'Heading 1'); open = false"
                        class="w-full text-left px-3 py-1.5 text-sm font-bold hover:bg-emerald-50 text-gray-800">Heading
                        1</button>
                    <button type="button" @mousedown.prevent @click="setHeading('2', 'Heading 2'); open = false"
                        class="w-full text-left px-3 py-1.5 text-xs font-bold hover:bg-emerald-50 text-gray-800">Heading
                        2</button>
                    <button type="button" @mousedown.prevent @click="setHeading('3', 'Heading 3'); open = false"
                        class="w-full text-left px-3 py-1.5 text-xs font-semibold hover:bg-emerald-50 text-gray-700">Heading
                        3</button>
                </div>
            </div>

            {{-- Font Family Dropdown --}}
            <div class="relative shrink-0" x-data="{ open: false, top: 0, left: 0 }">
                <button type="button" @mousedown.prevent
                    @click="const r = $el.getBoundingClientRect(); top = r.bottom + 6; left = r.left; open = !open"
                    class="px-2.5 py-1 rounded hover:bg-gray-200/80 text-xs font-medium flex items-center gap-1.5 whitespace-nowrap">
                    <span x-text="fontLabel" class="max-w-[110px] truncate"></span>
                    <svg class="w-3 h-3 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>
                <div x-show="open" @click.away="open = false" x-cloak
                    :style="'top: ' + top + 'px; left: ' + left + 'px;'"
                    class="fixed w-48 bg-white rounded-lg shadow-lg border border-gray-200 py-1 z-50">
                    <button type="button" @mousedown.prevent
                        @click="setFont('Times New Roman, serif', 'Times New Roman'); open = false"
                        class="w-full text-left px-3 py-1.5 text-xs hover:bg-emerald-50 text-gray-700"
                        style="font-family: 'Times New Roman', serif;">Times New Roman</button>
                    <button type="button" @mousedown.prevent
                        @click="setFont('Arial, sans-serif', 'Arial'); open = false"
                        class="w-full text-left px-3 py-1.5 text-xs hover:bg-emerald-50 text-gray-700"
                        style="font-family: Arial, sans-serif;">Arial</button>
                    <button type="button" @mousedown.prevent
                        @click="setFont('Georgia, serif', 'Georgia'); open = false"
                        class="w-full text-left px-3 py-1.5 text-xs hover:bg-emerald-50 text-gray-700"
                        style="font-family: Georgia, serif;">Georgia</button>
                    <button type="button" @mousedown.prevent
                        @click="setFont('Inter, sans-serif', 'Inter'); open = false"
                        class="w-full text-left px-3 py-1.5 text-xs hover:bg-emerald-50 text-gray-700"
                        style="font-family: Inter, sans-serif;">Inter</button>
                </div>
            </div>

            <span class="h-5 w-px bg-gray-300 mx-1 shrink-0"></span>

            {{-- Font Size (- 12 +) --}}
            <div class="flex items-center gap-1 shrink-0">
                <button type="button" @mousedown.prevent @click="changeFontSize(-1)"
                    class="w-6 h-6 flex items-center justify-center rounded hover:bg-gray-200/80 text-sm font-medium"
                    title="Perkecil Font">−</button>
                <input type="number" x-model.number="fontSize" @change="applyFontSize()" min="8"
                    max="72"
                    class="w-10 text-center text-xs bg-white border border-gray-300 rounded py-0.5 px-1 focus:ring-1 focus:ring-emerald-500 focus:border-emerald-500">
                <button type="button" @mousedown.prevent @click="changeFontSize(1)"
                    class="w-6 h-6 flex items-center justify-center rounded hover:bg-gray-200/80 text-sm font-medium"
                    title="Perbesar Font">+</button>
            </div>

            <span class="h-5 w-px bg-gray-300 mx-1 shrink-0"></span>

            <button type="button" @click="runCmd(e => e.chain().focus().toggleBold().run())"
                :class="isActive('bold') ? 'bg-gray-200 text-emerald-700' : ''"
                class="px-2 py-1 rounded hover:bg-gray-200/80 font-bold text-xs shrink-0" title="Bold">B</button>
            <button type="button" @click="runCmd(e => e.chain().focus().toggleItalic().run())"
                :class="isActive('italic') ? 'bg-gray-200 text-emerald-700' : ''"
                class="px-2 py-1 rounded hover:bg-gray-200/80 italic text-xs shrink-0" title="Italic">I</button>
            <button type="button" @click="runCmd(e => e.chain().focus().toggleUnderline().run())"
                :class="isActive('underline') ? 'bg-gray-200 text-emerald-700' : ''"
                class="px-2 py-1 rounded hover:bg-gray-200/80 underline text-xs shrink-0" title="Underline">U</button>
            <button type="button" @click="runCmd(e => e.chain().focus().toggleStrike().run())"
                :class="isActive('strike') ? 'bg-gray-200 text-emerald-700' : ''"
                class="px-2 py-1 rounded hover:bg-gray-200/80 line-through text-xs shrink-0"
                title="Strikethrough">S</button>

            <label
                class="relative p-1.5 rounded hover:bg-gray-200/80 cursor-pointer shrink-0 flex flex-col items-center justify-center"
                title="Text Color">
                <span class="text-xs font-bold leading-none">A</span>
                <span class="w-3.5 h-1 rounded-sm mt-0.5" :style="'background:' + textColor"></span>
                <input type="color" x-model="textColor"
                    @input="runCmd(e => e.chain().focus().setColor($event.target.value).run())" class="sr-only">
            </label>
            <label
                class="relative p-1.5 rounded hover:bg-gray-200/80 cursor-pointer shrink-0 flex items-center justify-center"
                title="Highlight Color">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                </svg>
                <input type="color" value="#fef08a"
                    @input="runCmd(e => e.chain().focus().toggleHighlight({ color: $event.target.value }).run())"
                    class="sr-only">
            </label>

            <span class="h-5 w-px bg-gray-300 mx-1 shrink-0"></span>

            <button type="button" @mousedown.prevent @click="insertLink()"
                class="p-1.5 rounded hover:bg-gray-200/80 shrink-0" title="Insert Link">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" />
                </svg>
            </button>

            <button type="button" @mousedown.prevent @click="insertTable()"
                class="p-1.5 rounded hover:bg-gray-200/80 shrink-0" title="Insert Table">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="M3 5a2 2 0 012-2h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V5zm0 5h18M3 15h18M9 3v18M15 3v18" />
                </svg>
            </button>
            <button type="button" @mousedown.prevent @click="$refs.imageInput.click()"
                class="p-1.5 rounded hover:bg-gray-200/80 shrink-0" title="Insert Image">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
            </button>
            <input type="file" x-ref="imageInput" accept="image/*" class="hidden" @change="insertImage($event)">

            {{-- Variable Dropdown --}}
            <div class="relative shrink-0" x-data="{ open: false, top: 0, left: 0 }">
                <button type="button" @mousedown.prevent
                    @click="const r = $el.getBoundingClientRect(); top = r.bottom + 6; left = r.left; open = !open"
                    class="px-2.5 py-1 rounded-md bg-emerald-50 text-emerald-700 hover:bg-emerald-100 font-medium text-xs border border-emerald-200 whitespace-nowrap">
                    {} Variable
                </button>
                <div x-show="open" @click.away="open = false" x-cloak
                    :style="'top: ' + top + 'px; left: ' + left + 'px;'"
                    class="fixed w-56 bg-white rounded-lg shadow-lg border border-gray-200 py-1 z-50 max-h-64 overflow-y-auto">
                    <template x-for="v in variables" :key="v.key">
                        <button type="button" @mousedown.prevent @click="insertVariable(v.key); open = false"
                            class="w-full text-left px-3 py-1.5 text-xs hover:bg-emerald-50 flex items-center justify-between">
                            <span x-text="v.label" class="text-gray-700"></span>
                            <code x-text="'{{ ' + v.key + ' }}'" class="text-emerald-600 text-[11px]"></code>
                        </button>
                    </template>
                </div>
            </div>

            <span class="h-5 w-px bg-gray-300 mx-1 shrink-0"></span>

            {{-- Align Dropdown --}}
            <div class="relative shrink-0" x-data="{ open: false, top: 0, left: 0 }">
                <button type="button" @mousedown.prevent
                    @click="const r = $el.getBoundingClientRect(); top = r.bottom + 6; left = r.left; open = !open"
                    class="p-1.5 rounded hover:bg-gray-200/80 flex items-center gap-1 shrink-0" title="Alignment">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="M4 6h16M4 10h10M4 14h16M4 18h10" />
                    </svg>
                    <svg class="w-3 h-3 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>
                <div x-show="open" @click.away="open = false" x-cloak
                    :style="'top: ' + top + 'px; left: ' + left + 'px;'"
                    class="fixed w-32 bg-white rounded-lg shadow-lg border border-gray-200 py-1 z-50">
                    <button type="button" @mousedown.prevent
                        @click="runCmd(e => e.chain().focus().setTextAlign('left').run()); open = false"
                        class="w-full text-left px-3 py-1.5 text-xs hover:bg-emerald-50 text-gray-700">Align
                        Left</button>
                    <button type="button" @mousedown.prevent
                        @click="runCmd(e => e.chain().focus().setTextAlign('center').run()); open = false"
                        class="w-full text-left px-3 py-1.5 text-xs hover:bg-emerald-50 text-gray-700">Align
                        Center</button>
                    <button type="button" @mousedown.prevent
                        @click="runCmd(e => e.chain().focus().setTextAlign('right').run()); open = false"
                        class="w-full text-left px-3 py-1.5 text-xs hover:bg-emerald-50 text-gray-700">Align
                        Right</button>
                    <button type="button" @mousedown.prevent
                        @click="runCmd(e => e.chain().focus().setTextAlign('justify').run()); open = false"
                        class="w-full text-left px-3 py-1.5 text-xs hover:bg-emerald-50 text-gray-700">Justify</button>
                </div>
            </div>

            {{-- Line Spacing Dropdown --}}
            <div class="relative shrink-0" x-data="{ open: false, top: 0, left: 0 }">
                <button type="button" @mousedown.prevent
                    @click="const r = $el.getBoundingClientRect(); top = r.bottom + 6; left = r.left; open = !open"
                    class="px-1.5 py-1 rounded hover:bg-gray-200/80 text-xs flex items-center gap-1 whitespace-nowrap"
                    title="Line Spacing">
                    <span>↕</span>
                    <span x-text="lineSpacing"></span>
                </button>
                <div x-show="open" @click.away="open = false" x-cloak
                    :style="'top: ' + top + 'px; left: ' + left + 'px;'"
                    class="fixed w-24 bg-white rounded-lg shadow-lg border border-gray-200 py-1 z-50">
                    <template x-for="ls in ['1.0', '1.15', '1.5', '2.0']" :key="ls">
                        <button type="button" @mousedown.prevent @click="lineSpacing = ls; open = false"
                            class="w-full text-left px-3 py-1.5 text-xs hover:bg-emerald-50 text-gray-700"
                            x-text="ls"></button>
                    </template>
                </div>
            </div>

            <button type="button" @mousedown.prevent
                @click="runCmd(e => e.chain().focus().insertContent('☐ ').run())"
                class="p-1.5 rounded hover:bg-gray-200/80 shrink-0" title="Checklist">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                </svg>
            </button>
            <button type="button" @mousedown.prevent @click="runCmd(e => e.chain().focus().toggleBulletList().run())"
                :class="isActive('bulletList') ? 'bg-gray-200 text-emerald-700' : ''"
                class="p-1.5 rounded hover:bg-gray-200/80 shrink-0" title="Bullet List">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01" />
                </svg>
            </button>
            <button type="button" @mousedown.prevent
                @click="runCmd(e => e.chain().focus().toggleOrderedList().run())"
                :class="isActive('orderedList') ? 'bg-gray-200 text-emerald-700' : ''"
                class="p-1.5 rounded hover:bg-gray-200/80 shrink-0" title="Numbered List">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="M10 6h11M10 12h11M10 18h11M4 6h1v4M4 10h2M4 14h2l-2 4h2" />
                </svg>
            </button>

            <span class="h-5 w-px bg-gray-300 mx-1 shrink-0"></span>

            <button type="button" @mousedown.prevent
                @click="runCmd(e => e.chain().focus().unsetAllMarks().clearNodes().run())"
                class="p-1.5 rounded hover:bg-gray-200/80 shrink-0 text-xs font-serif font-bold"
                title="Clear Formatting">
                T<sub class="text-[9px]">x</sub>
            </button>

            <span class="h-5 w-px bg-gray-300 mx-1 shrink-0"></span>

            {{-- Paper Size Dropdown --}}
            <div class="relative shrink-0" x-data="{ open: false, top: 0, left: 0 }">
                <button type="button" @mousedown.prevent
                    @click="const r = $el.getBoundingClientRect(); top = r.bottom + 6; left = r.left; open = !open"
                    class="px-2.5 py-1 rounded hover:bg-gray-200/80 text-xs font-medium flex items-center gap-1.5 whitespace-nowrap">
                    <span x-text="paperLabel"></span>
                    <svg class="w-3 h-3 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>
                <div x-show="open" @click.away="open = false" x-cloak
                    :style="'top: ' + top + 'px; left: ' + left + 'px;'"
                    class="fixed w-44 bg-white rounded-lg shadow-lg border border-gray-200 py-1 z-50">
                    <button type="button" @mousedown.prevent
                        @click="setPaperFormat('a4', 'A4', 21, 29.7); open = false"
                        class="w-full text-left px-3 py-1.5 text-xs hover:bg-emerald-50 text-gray-700">A4 (210×297
                        mm)</button>
                    <button type="button" @mousedown.prevent
                        @click="setPaperFormat('letter', 'Letter', 21.6, 27.9); open = false"
                        class="w-full text-left px-3 py-1.5 text-xs hover:bg-emerald-50 text-gray-700">Letter (216×279
                        mm)</button>
                    <button type="button" @mousedown.prevent
                        @click="setPaperFormat('legal', 'Legal', 21.6, 35.6); open = false"
                        class="w-full text-left px-3 py-1.5 text-xs hover:bg-emerald-50 text-gray-700">Legal (216×356
                        mm)</button>
                    <button type="button" @mousedown.prevent
                        @click="setPaperFormat('f4', 'F4', 21.5, 33.0); open = false"
                        class="w-full text-left px-3 py-1.5 text-xs hover:bg-emerald-50 text-gray-700">F4 / Folio
                        (215×330 mm)</button>
                </div>
            </div>

            <button type="button" @mousedown.prevent @click="insertPageBreak()"
                class="px-2 py-1 rounded hover:bg-gray-200/80 text-xs font-medium flex items-center gap-1 shrink-0 whitespace-nowrap"
                title="Tambah Halaman Baru (Ctrl+Enter)">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span>+ Halaman</span>
            </button>

            <button type="button" @mousedown.prevent
                @click="const r = $el.getBoundingClientRect(); setupTop = r.bottom + 6; setupLeft = Math.max(16, r.right - 288); showPageSetup = !showPageSetup"
                :class="showPageSetup ? 'bg-gray-200 text-emerald-700' : 'hover:bg-gray-200/80'"
                class="p-1.5 rounded shrink-0" title="Page & Header/Footer Setup">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4" />
                </svg>
            </button>
        </div>
    </div>

    {{-- Main Workspace: Collapsible Outline Sidebar + Paper Canvas + Page Setup --}}
    <div class="flex-1 w-full mx-auto flex gap-4 p-4">
        {{-- Left Sidebar: Document Outline (DOCX / Google Docs style, no emojis) --}}
        <aside x-show="showOutline" x-cloak class="hidden lg:block w-60 shrink-0 print:hidden">
            <div class="bg-white rounded-2xl border border-gray-200/90 shadow-sm sticky top-36 overflow-hidden">
                <div class="flex items-center justify-between px-4 py-3 border-b border-gray-100">
                    <div class="flex items-center gap-2 min-w-0">
                        <span
                            class="w-6 h-6 rounded-lg bg-emerald-50 border border-emerald-200/70 text-emerald-600 flex items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M4 6h16M4 12h10M4 18h14" />
                            </svg>
                        </span>
                        <h3 class="text-xs font-bold text-gray-800 tracking-tight truncate">Outline</h3>
                        <span x-show="headings.length > 0"
                            class="px-1.5 py-0.5 rounded-full bg-gray-100 text-gray-500 text-[10px] font-semibold leading-none"
                            x-text="headings.length"></span>
                    </div>
                    <button type="button" @click="showOutline = false"
                        class="p-1 rounded-lg text-gray-400 hover:text-gray-700 hover:bg-gray-100 transition cursor-pointer"
                        title="Tutup Outline">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M15 19l-7-7 7-7" />
                        </svg>
                    </button>
                </div>

                <div class="p-2.5 max-h-[calc(100vh-14rem)] overflow-y-auto">
                    <template x-if="headings.length === 0">
                        <div class="px-2 py-5 text-center space-y-1.5">
                            <div
                                class="w-8 h-8 mx-auto rounded-lg bg-gray-50 border border-dashed border-gray-200 text-gray-300 flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                        d="M4 6h16M4 12h10M4 18h6" />
                                </svg>
                            </div>
                            <p class="text-[11px] font-medium text-gray-500">Belum ada heading</p>
                            <p class="text-[10.5px] text-gray-400 leading-relaxed">Heading yang Anda tambahkan di
                                dokumen akan muncul di sini.</p>
                        </div>
                    </template>

                    <ul x-show="headings.length > 0" class="space-y-0.5">
                        <template x-for="(h, idx) in headings" :key="idx">
                            <li>
                                <button type="button"
                                    @click="_tiptapEditor?.chain().focus().setTextSelection(h.pos).run()"
                                    :title="h.text"
                                    :class="{
                                        'pl-2.5 font-semibold text-gray-800': h.level === 1,
                                        'pl-5 font-medium text-gray-700': h.level === 2,
                                        'pl-8 font-normal text-gray-500': h.level === 3
                                    }"
                                    class="group relative w-full text-left pr-2.5 py-1.5 rounded-lg border-l-2 border-transparent hover:border-emerald-500 hover:bg-emerald-50/70 hover:text-emerald-700 text-xs transition flex items-center gap-1.5 cursor-pointer">
                                    <span x-text="h.text" class="truncate block flex-1"></span>
                                    <span
                                        class="text-[9px] font-mono text-gray-300 group-hover:text-emerald-500 shrink-0"
                                        x-text="'H' + h.level"></span>
                                </button>
                            </li>
                        </template>
                    </ul>
                </div>

                <div
                    class="px-4 py-2 bg-gray-50/70 border-t border-gray-100 flex items-center justify-between text-[10.5px] text-gray-500">
                    <span class="font-medium" x-text="paperLabel + ' • ' + orientation"></span>
                    <span class="font-semibold text-emerald-600" x-text="pageCount + ' hal'"></span>
                </div>
            </div>
        </aside>

        {{-- Button to reopen Outline when collapsed (clean SVG icon, no emoji) --}}
        <div x-show="!showOutline" x-cloak class="hidden lg:block shrink-0 print:hidden">
            <button type="button" @click="showOutline = true"
                class="sticky top-36 inline-flex items-center gap-1.5 bg-white border border-gray-200 rounded-xl px-3 py-2 text-xs font-semibold text-gray-600 hover:text-emerald-700 hover:border-emerald-300 hover:bg-emerald-50/60 shadow-sm transition cursor-pointer"
                title="Buka Outline">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M4 6h16M4 12h10M4 18h14" />
                </svg>
                <span>Outline</span>
                <svg class="w-3.5 h-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
            </button>
        </div>

        {{-- Document Canvas with Ruler (Centered + Zoomable, 1:1 with Print Preview) --}}
        <main class="flex-1 min-w-0 overflow-x-auto pb-16">
            <div class="paper-zoom-wrapper mx-auto w-fit"
                :style="'transform: scale(' + ((zoom || 100) / 100) + '); transform-origin: top left;'">
                {{-- Horizontal Ruler (Exact cm + margin shading) --}}
                <div :style="rulerStyle()"
                    class="relative h-6 bg-gray-100 border border-gray-300 border-b-0 rounded-t-sm select-none overflow-hidden">
                    <div :style="'width: ' + Math.max(0, Number(marginLeft ?? 2.54)) + 'cm;'"
                        class="absolute inset-y-0 left-0 bg-gray-300/60 border-r border-emerald-500/70"></div>
                    <div :style="'width: ' + Math.max(0, Number(marginRight ?? 2.54)) + 'cm;'"
                        class="absolute inset-y-0 right-0 bg-gray-300/60 border-l border-emerald-500/70"></div>
                    <template x-for="cm in rulerTicks()" :key="'cm-' + cm">
                        <div :style="'left: ' + cm + 'cm;'"
                            class="absolute bottom-0 flex flex-col items-center -translate-x-1/2 pointer-events-none">
                            <span x-show="cm > 0 && cm < pageWidthCm"
                                class="text-[9px] leading-none text-gray-600 mb-0.5 font-medium"
                                x-text="cm"></span>
                            <span class="w-px h-2 bg-gray-500"></span>
                        </div>
                    </template>
                    <template x-for="hcm in rulerHalfTicks()" :key="'hcm-' + hcm">
                        <div :style="'left: ' + hcm + 'cm;'"
                            class="absolute bottom-0 w-px h-1 bg-gray-400 pointer-events-none"></div>
                    </template>
                </div>

                <div id="printable-paper" x-ref="printablePaper" :style="paperStyle()" class="relative box-border">
                    {{-- Page 1 sheet (always mounted so wire:ignore editors never re-mount) --}}
                    <div class="page-sheet absolute left-0 right-0 top-0 bg-white shadow-md rounded-b-sm"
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
                        <div class="page-sheet page-sheet-extra absolute left-0 right-0 bg-white shadow-md rounded-sm pointer-events-none print:hidden"
                            :style="extraSheetStyle(pg)">
                            <div x-show="showHeader || pageNumberPos === 'top'"
                                class="hf-header-box pointer-events-none select-none"
                                style="position: absolute; top: 0; left: 0; right: 0; padding: 0;">
                                <div x-show="pageNumberPos === 'top'"
                                    :style="'padding: 0.15cm ' + (marginRight ?? 2.54) + 'cm 0.05cm ' + (marginLeft ?? 2.54) +
                                    'cm;'"
                                    class="hf-page-num" x-text="'Halaman ' + pg"></div>
                                <div x-show="showHeader && !headerIsEmpty" class="hf-content" x-html="headerHtml">
                                </div>
                            </div>
                            <div x-show="showFooter || pageNumberPos === 'bottom'"
                                class="hf-footer-box pointer-events-none select-none"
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
                        class="relative z-[5] box-border cursor-text" wire:ignore>
                        <div x-ref="editorElement"></div>
                    </div>
                </div>

                {{-- Paper size & page count indicator --}}
                <div class="mt-2 flex items-center justify-between text-[11px] text-gray-500 px-0.5 print:hidden"
                    :style="rulerStyle()">
                    <span
                        x-text="paperLabel + ' (' + pageWidthCm + ' × ' + pageHeightCm + ' cm) • ' + orientation"></span>
                    <span class="text-emerald-600 font-medium"
                        x-text="pageCount + ' halaman • header & footer otomatis di tiap halaman'"></span>
                </div>
            </div>
        </main>

        {{-- Floating Image Toolbar for Header/Footer --}}
        <div x-show="selectedHfImg !== null" x-cloak @click.away="selectedHfImg = null"
            :style="'top: ' + hfBarTop + 'px; left: ' + hfBarLeft + 'px;'"
            class="fixed z-50 bg-white rounded-lg shadow-lg border border-gray-200 px-2.5 py-1.5 flex items-center gap-1.5 text-xs print:hidden">
            <span class="text-gray-500">Size:</span>
            <button type="button" @click="setHfImgSize('25%')"
                class="px-1.5 py-0.5 rounded hover:bg-emerald-50 border border-gray-200">25%</button>
            <button type="button" @click="setHfImgSize('50%')"
                class="px-1.5 py-0.5 rounded hover:bg-emerald-50 border border-gray-200">50%</button>
            <button type="button" @click="setHfImgSize('75%')"
                class="px-1.5 py-0.5 rounded hover:bg-emerald-50 border border-gray-200">75%</button>
            <button type="button" @click="setHfImgSize('100%')"
                class="px-1.5 py-0.5 rounded hover:bg-emerald-50 border border-gray-200">100%</button>
            <span class="h-4 w-px bg-gray-300 mx-0.5"></span>
            <button type="button" @click="setHfImgAlign('left')" class="px-1.5 py-0.5 rounded hover:bg-gray-100"
                title="Align Left">Left</button>
            <button type="button" @click="setHfImgAlign('center')" class="px-1.5 py-0.5 rounded hover:bg-gray-100"
                title="Align Center">Center</button>
            <button type="button" @click="setHfImgAlign('right')" class="px-1.5 py-0.5 rounded hover:bg-gray-100"
                title="Align Right">Right</button>
            <span class="h-4 w-px bg-gray-300 mx-0.5"></span>
            <button type="button" @click="removeHfImg()" class="px-1.5 py-0.5 rounded hover:bg-red-50 text-red-600"
                title="Hapus Gambar">🗑️</button>
        </div>

        {{-- Popover Dropdown: Page Setup & Headers/Footers (like Variable dropdown) --}}
        <div x-show="showPageSetup" x-cloak @click.away="showPageSetup = false"
            :style="'top: ' + setupTop + 'px; left: ' + setupLeft + 'px;'"
            class="fixed z-50 w-72 bg-white rounded-xl border border-gray-200 shadow-xl p-4 space-y-4">
            <div class="flex items-center justify-between border-b border-gray-200 pb-2">
                <div class="flex bg-gray-100 rounded-lg p-0.5 text-xs font-medium">
                    <button type="button" @click="setupTab = 'document'"
                        :class="setupTab === 'document' ? 'bg-white shadow-sm text-gray-900' : 'text-gray-500'"
                        class="px-2.5 py-1 rounded-md">Document</button>
                    <button type="button" @click="setupTab = 'header_footer'"
                        :class="setupTab === 'header_footer' ? 'bg-white shadow-sm text-gray-900' : 'text-gray-500'"
                        class="px-2.5 py-1 rounded-md">Headers &amp; footers</button>
                </div>
                <button type="button" @click="showPageSetup = false"
                    class="text-gray-400 hover:text-gray-600 text-sm">✕</button>
            </div>

            {{-- Tab 1: Document (Page format & margins) --}}
            <div x-show="setupTab === 'document'" class="space-y-4 text-xs">
                <div>
                    <h4 class="font-semibold text-gray-800 mb-2">Page format</h4>
                    <div class="grid grid-cols-2 gap-2 mb-2">
                        <div>
                            <label class="text-[11px] text-gray-500 block mb-1">Width (cm)</label>
                            <input type="number" step="0.1" x-model.number="pageWidthCm"
                                class="w-full rounded-lg border-gray-300 text-xs py-1.5">
                        </div>
                        <div>
                            <label class="text-[11px] text-gray-500 block mb-1">Height (cm)</label>
                            <input type="number" step="0.1" x-model.number="pageHeightCm"
                                class="w-full rounded-lg border-gray-300 text-xs py-1.5">
                        </div>
                    </div>
                    <label class="text-[11px] text-gray-500 block mb-1">Orientation</label>
                    <div class="flex gap-2">
                        <button type="button" @click="setOrientation('portrait')"
                            :class="orientation === 'portrait' ? 'border-emerald-500 bg-emerald-50 text-emerald-700' :
                                'border-gray-300 text-gray-600'"
                            class="flex-1 py-1.5 border rounded-lg font-medium">Portrait</button>
                        <button type="button" @click="setOrientation('landscape')"
                            :class="orientation === 'landscape' ? 'border-emerald-500 bg-emerald-50 text-emerald-700' :
                                'border-gray-300 text-gray-600'"
                            class="flex-1 py-1.5 border rounded-lg font-medium">Landscape</button>
                    </div>
                </div>

                <div class="border-t border-gray-200 pt-3">
                    <h4 class="font-semibold text-gray-800 mb-2">Page margins (cm)</h4>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="text-[11px] text-gray-500 block mb-1">Top</label>
                            <input type="number" step="0.1" x-model.number="marginTop"
                                class="w-full rounded-lg border-gray-300 text-xs py-1.5">
                        </div>
                        <div>
                            <label class="text-[11px] text-gray-500 block mb-1">Bottom</label>
                            <input type="number" step="0.1" x-model.number="marginBottom"
                                class="w-full rounded-lg border-gray-300 text-xs py-1.5">
                        </div>
                        <div>
                            <label class="text-[11px] text-gray-500 block mb-1">Left</label>
                            <input type="number" step="0.1" x-model.number="marginLeft"
                                class="w-full rounded-lg border-gray-300 text-xs py-1.5">
                        </div>
                        <div>
                            <label class="text-[11px] text-gray-500 block mb-1">Right</label>
                            <input type="number" step="0.1" x-model.number="marginRight"
                                class="w-full rounded-lg border-gray-300 text-xs py-1.5">
                        </div>
                    </div>
                </div>
            </div>

            {{-- Tab 2: Headers & footers --}}
            <div x-show="setupTab === 'header_footer'" class="space-y-4 text-xs">
                <div class="flex items-center justify-between">
                    <span class="font-medium text-gray-700">Show header</span>
                    <input type="checkbox" x-model="showHeader"
                        class="rounded text-emerald-600 focus:ring-emerald-500">
                </div>
                <div class="flex items-center justify-between">
                    <span class="font-medium text-gray-700">Show footer</span>
                    <input type="checkbox" x-model="showFooter"
                        class="rounded text-emerald-600 focus:ring-emerald-500">
                </div>
                <div class="border-t border-gray-200 pt-3">
                    <label class="font-semibold text-gray-800 block mb-1.5">Page numbers</label>
                    <select x-model="pageNumberPos" class="w-full rounded-lg border-gray-300 text-xs py-1.5">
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
            margin-top: 1.25rem;
        }

        #printable-paper .ProseMirror table[data-sig-grid] td,
        #printable-paper .ProseMirror table[data-sig-grid] th {
            border: none !important;
            padding: 4px 8px !important;
            background: transparent !important;
            width: 50%;
            text-align: center !important;
        }

        #printable-paper .ProseMirror img {
            max-width: 100%;
            height: auto;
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

    <script>
        let _tiptapEditor = null;

        function offeringTemplateEditor({
            initialName = '',
            initialContent,
            initialHeaderHtml = '',
            initialFooterHtml = '',
            initialSettings = {},
            variables
        }) {
            const s = initialSettings || {};
            return {
                templateName: initialName || '',
                nameError: '',
                headings: [],
                variables: variables,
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
                    this.$nextTick(() => this.updateHfHeights());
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

                schedulePaginate() {
                    if (this._paginateRaf) cancelAnimationFrame(this._paginateRaf);
                    this._paginateRaf = requestAnimationFrame(() => this.paginateEditor());
                },

                updatePageCount() {
                    this.schedulePaginate();
                },

                paginateEditor() {
                    if (this._isPaginating) return;
                    const stage = this.$refs.printablePaper;
                    const pm = this.$refs.editorElement?.querySelector('.ProseMirror');
                    if (!stage || !pm) return;

                    this._isPaginating = true;
                    try {
                        const pxPerCm = this.cmToPx();
                        const scale = (Number(this.zoom) || 100) / 100;
                        const hCm = Number(this.pageHeightCm) || 29.7;
                        const gCm = Number(this.pageGapCm) || 0.6;
                        const pageHPx = hCm * pxPerCm;
                        const gapPx = gCm * pxPerCm;
                        const stridePx = pageHPx + gapPx;
                        const topPx = this.effectiveMarginTopCm() * pxPerCm;
                        const bottomPx = this.effectiveMarginBottomCm() * pxPerCm;
                        const usablePx = Math.max(40, pageHPx - topPx - bottomPx);

                        const children = Array.from(pm.children);
                        // Clear previous pagination offsets before measuring
                        for (const el of children) {
                            if (el.dataset.pgPushed) {
                                el.style.removeProperty('margin-top');
                                delete el.dataset.pgPushed;
                            }
                        }

                        const stageRect = stage.getBoundingClientRect();
                        let cumPush = 0;
                        let pendingBreakPage = null;
                        let maxPage = 1;
                        let prevBottom = null;

                        for (const el of children) {
                            const rect = el.getBoundingClientRect();
                            let top = (rect.top - stageRect.top) / scale + cumPush;
                            const elH = rect.height / scale;

                            if (el.hasAttribute('data-page-break')) {
                                const pg = Math.max(1, Math.floor(top / stridePx) + 1);
                                const pageStart = (pg - 1) * stridePx + topPx;
                                const pageBottom = (pg - 1) * stridePx + pageHPx - bottomPx;

                                // Keep the "Halaman baru" divider clear of Page pg's footer by tucking it into the gap
                                if (top + elH > pageBottom) {
                                    const gapMid = (pg - 1) * stridePx + pageHPx + (gapPx - elH) / 2;
                                    const push = Math.max(0, gapMid - top);
                                    if (push > 0.5) {
                                        const exactMt = prevBottom !== null ? (gapMid - prevBottom) : push;
                                        el.style.setProperty('margin-top', Math.max(0, exactMt).toFixed(1) + 'px',
                                            'important');
                                        el.dataset.pgPushed = '1';
                                        cumPush += push;
                                        top += push;
                                    }
                                }

                                if (top > pageStart + 4) {
                                    pendingBreakPage = pg + 1;
                                    maxPage = Math.max(maxPage, pg + 1);
                                }
                                prevBottom = top + elH;
                                continue;
                            }

                            let targetTop = null;
                            if (pendingBreakPage !== null) {
                                const breakTarget = (pendingBreakPage - 1) * stridePx + topPx;
                                if (breakTarget > top) {
                                    targetTop = breakTarget;
                                }
                                pendingBreakPage = null;
                            }

                            const effectiveTop = targetTop !== null ? targetTop : top;
                            const pg = Math.max(1, Math.floor(effectiveTop / stridePx) + 1);
                            const pageStart = (pg - 1) * stridePx + topPx;
                            const pageBottom = (pg - 1) * stridePx + pageHPx - bottomPx;

                            if (effectiveTop + elH > pageBottom + 1 && elH <= usablePx && effectiveTop > pageStart + 2) {
                                targetTop = pg * stridePx + topPx;
                            }

                            if (targetTop !== null && targetTop > top + 0.5) {
                                const push = targetTop - top;
                                // Measure directly from previous block's bottom to avoid CSS margin-collapse drift
                                const exactMt = prevBottom !== null ? (targetTop - prevBottom) : push;
                                el.style.setProperty('margin-top', Math.max(0, exactMt).toFixed(1) + 'px', 'important');
                                el.dataset.pgPushed = '1';
                                cumPush += push;
                                top = targetTop;
                            }

                            prevBottom = top + elH;
                            const endPg = Math.max(1, Math.floor(Math.max(0, prevBottom - 2) / stridePx) + 1);
                            maxPage = Math.max(maxPage, endPg);
                        }

                        if (pendingBreakPage !== null) {
                            maxPage = Math.max(maxPage, pendingBreakPage);
                        }

                        this.pageCount = Math.max(1, maxPage);
                    } finally {
                        requestAnimationFrame(() => {
                            this._isPaginating = false;
                        });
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
                        return Math.max(base, +(this.headerHeightPx / this.cmToPx() + 0.1).toFixed(2));
                    }
                    return Math.max(base, this.showHeader ? 3.7 : 1.0);
                },

                effectiveMarginBottomCm() {
                    const base = Number(this.marginBottom ?? 2.54);
                    if (!this.showFooter && this.pageNumberPos !== 'bottom') return base;
                    if (this.footerHeightPx > 0) {
                        return Math.max(base, +(this.footerHeightPx / this.cmToPx() + 0.15).toFixed(2));
                    }
                    return Math.max(base, this.showFooter ? 2.6 : 1.0);
                },

                editorPaddingStyle() {
                    const pt = this.effectiveMarginTopCm();
                    const pb = this.effectiveMarginBottomCm();
                    const pl = Number(this.marginLeft ?? 2.54);
                    const pr = Number(this.marginRight ?? 2.54);
                    return `padding: ${pt}cm ${pr}cm ${pb}cm ${pl}cm; font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; font-size: 11pt; color: #111827; line-height: ${this.lineSpacing || '1.15'};`;
                },

                insertLink() {
                    const url = prompt('Masukkan URL link (contoh: https://example.com):');
                    if (url && _tiptapEditor) {
                        _tiptapEditor.chain().focus().setLink({
                            href: url
                        }).run();
                        this.tick++;
                    }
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
                        this.syncPrintPageStyle();
                        this.$nextTick(() => this.updateHfHeights());
                    });
                    this.$watch('pageHeightCm', () => this.syncPrintPageStyle());
                    this.$watch('marginLeft', () => this.$nextTick(() => this.updateHfHeights()));
                    this.$watch('marginRight', () => this.$nextTick(() => this.updateHfHeights()));
                    this.$watch('showHeader', () => this.$nextTick(() => this.updateHfHeights()));
                    this.$watch('showFooter', () => this.$nextTick(() => this.updateHfHeights()));
                    this.$watch('pageNumberPos', () => this.$nextTick(() => this.updateHfHeights()));
                    this.$watch('marginTop', () => this.$nextTick(() => this.schedulePaginate()));
                    this.$watch('marginBottom', () => this.$nextTick(() => this.schedulePaginate()));
                    this.$watch('lineSpacing', () => this.$nextTick(() => this.schedulePaginate()));
                    this.$watch('zoom', () => this.$nextTick(() => this.schedulePaginate()));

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
                                if (!this._isPaginating) this.schedulePaginate();
                            });
                            if (this.$refs.printableBody) this._paperObserver.observe(this.$refs.printableBody);
                        }
                        this.updateHfHeights();
                        this.schedulePaginate();
                    });

                    const mountEditor = () => {
                        if (typeof window.initOfferingEditor === 'function') {
                            _tiptapEditor = window.initOfferingEditor({
                                element: this.$refs.editorElement,
                                content: this.content,
                                onUpdate: (html) => {
                                    this.content = html;
                                    this.tick++;
                                    this.$nextTick(() => this.schedulePaginate());
                                },
                                onHeadingsUpdate: (headings) => {
                                    this.headings = headings;
                                }
                            });
                            this.$nextTick(() => this.schedulePaginate());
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

                insertTable() {
                    _tiptapEditor?.chain().focus().insertTable({
                        rows: 3,
                        cols: 3,
                        withHeaderRow: true
                    }).run();
                    this.tick++;
                },

                insertVariable(key) {
                    _tiptapEditor?.chain().focus().insertContent(
                        '<span style="color: #dc2626;">@{{ ' + key + ' }}</span> ').run();
                    this.tick++;
                },

                printDocument() {
                    this.selectedHfImg = null;
                    this.syncPrintPageStyle();
                    this.updateHfHeights();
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

                    this.$wire.save(cleanedContent, headerHtml, footerHtml, settings);
                }
            }
        }
    </script>
</div>
