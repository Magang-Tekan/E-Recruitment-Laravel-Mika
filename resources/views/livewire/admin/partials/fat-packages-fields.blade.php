<!-- Status Aktif & Konfigurasi Paket FAT -->
<div class="space-y-3 pt-3 border-t border-gray-100 dark:border-slate-800">
    <!-- Toggle Aktif / Nonaktif Paket -->
    <div class="flex items-center justify-between gap-3 p-3 rounded-xl bg-gray-50 dark:bg-slate-800/60 border border-gray-200 dark:border-slate-700/70">
        <div>
            <span class="block text-xs font-bold text-gray-800 dark:text-slate-200">Status Paket Ujian</span>
            <span class="text-[11px] text-gray-500 dark:text-slate-400">
                Jika dinonaktifkan, paket tidak akan muncul bagi peserta baru namun riwayat evaluasi lama tetap aman.
            </span>
        </div>
        <label class="inline-flex items-center gap-2 cursor-pointer shrink-0">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" x-model="{{ $activeModel }}" class="sr-only peer">
            <div class="w-10 h-5 bg-gray-300 dark:bg-slate-700 rounded-full peer peer-checked:bg-emerald-600 dark:peer-checked:bg-[#93F514] relative transition-colors after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:w-4 after:h-4 after:bg-white dark:after:bg-slate-900 after:rounded-full after:transition-transform peer-checked:after:translate-x-5"></div>
            <span class="text-xs font-bold" :class="{{ $activeModel }} ? 'text-emerald-700 dark:text-[#93F514]' : 'text-gray-500 dark:text-slate-400'" x-text="{{ $activeModel }} ? 'Aktif' : 'Nonaktif'"></span>
        </label>
    </div>

    <!-- Pilihan Paket FAT (1-4) yang Diaktifkan -->
    <div x-show="isFatConfig({{ $categoryModel }}, {{ $titleModel }})" x-cloak x-transition
        class="p-3.5 rounded-xl bg-amber-50/60 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/60 space-y-2.5">
        <input type="hidden" name="enabled_packages_submitted" :value="isFatConfig({{ $categoryModel }}, {{ $titleModel }}) ? '1' : '0'">

        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <span class="block text-xs font-bold text-amber-900 dark:text-amber-300">Pilihan Paket FAT yang Diaktifkan untuk Peserta</span>
                <span class="text-[11px] text-amber-800/80 dark:text-amber-200/80">
                    Pilih paket yang boleh dipilih peserta. Jika hanya 1 paket aktif, sistem otomatis memilih paket tersebut.
                </span>
            </div>
            <button type="button"
                @click="{{ $packagesModel }} = {{ $packagesModel }}.length === 4 ? [] : ['1', '2', '3', '4']"
                class="text-[11px] font-semibold text-amber-700 dark:text-amber-300 hover:underline cursor-pointer">
                <span x-text="{{ $packagesModel }}.length === 4 ? 'Kosongkan' : 'Aktifkan Semua'"></span>
            </button>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
            @foreach ($fatPackageCatalog as $pkg)
                <label class="flex items-start gap-2 p-2.5 rounded-xl border cursor-pointer transition text-xs"
                    :class="{{ $packagesModel }}.includes('{{ $pkg['id'] }}')
                        ? 'bg-white dark:bg-slate-900 border-amber-500 dark:border-[#93F514] shadow-2xs'
                        : 'bg-white/50 dark:bg-slate-900/40 border-gray-200 dark:border-slate-700 opacity-70'">
                    <input type="checkbox" name="enabled_packages[]" value="{{ $pkg['id'] }}" x-model="{{ $packagesModel }}"
                        class="mt-0.5 rounded text-amber-600 focus:ring-amber-500">
                    <div class="leading-tight">
                        <span class="block font-extrabold text-gray-900 dark:text-white">{{ $pkg['name'] }}</span>
                        <span class="block text-[10.5px] text-gray-500 dark:text-slate-400 mt-0.5">
                            {{ $pkg['questions'] }} soal &middot; {{ $pkg['duration'] }} mnt
                        </span>
                    </div>
                </label>
            @endforeach
        </div>

        <p x-show="isFatConfig({{ $categoryModel }}, {{ $titleModel }}) && {{ $packagesModel }}.length === 0" x-cloak
            class="text-[11px] font-semibold text-rose-600 dark:text-rose-400">
            Minimal 1 paket FAT harus dipilih sebelum menyimpan.
        </p>
    </div>
</div>
