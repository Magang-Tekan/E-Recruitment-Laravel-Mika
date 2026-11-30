@if($isAdmin)
    <!-- Extend Online Test Deadline Modal -->
    <div x-show="showExtendTestModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen p-4 text-center sm:block sm:p-0">
            <div x-show="showExtendTestModal"
                x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                @click="showExtendTestModal = false" class="fixed inset-0 transition-opacity bg-gray-900/60 dark:bg-black/70 backdrop-blur-sm"></div>

            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

            <div x-show="showExtendTestModal"
                x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                @keydown.escape.window="showExtendTestModal = false"
                class="inline-block align-bottom sm:align-middle bg-white dark:bg-slate-900 rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:max-w-md w-full border border-gray-200 dark:border-slate-800">

                <form :action="'{{ url('/admin/applicants') }}/' + extendTestData.id + '/extend-test-deadline'" method="POST" @submit="isSubmittingExtendTest = true" class="p-6 space-y-4">
                    @csrf
                    @method('PUT')

                    <div class="flex items-center gap-3 pb-4 border-b border-gray-100 dark:border-slate-800">
                        <div class="w-10 h-10 rounded-xl bg-amber-100 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-gray-900 dark:text-white">Perpanjang Batas Tes Online</h3>
                            <p class="text-xs text-gray-500 dark:text-slate-400">
                                <span x-text="extendTestData.applicant_name"></span> &middot; <span x-text="extendTestData.job_title"></span>
                            </p>
                        </div>
                    </div>

                    <div x-show="extendTestData.is_expired_failed" x-cloak class="p-3 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/70 text-[11px] text-amber-800 dark:text-amber-300 leading-relaxed">
                        Pelamar ini sebelumnya otomatis gugur karena melewati batas waktu tes. Memperpanjang tenggat akan membuka kembali akses ujiannya (status kembali menjadi <strong>Reviewed</strong>).
                    </div>

                    <div class="p-3 rounded-xl bg-gray-50 dark:bg-slate-800/60 border border-gray-200/70 dark:border-slate-700/60 text-xs">
                        <span class="text-[10.5px] uppercase font-bold text-gray-400 block">Batas Waktu Saat Ini</span>
                        <span class="font-bold text-gray-800 dark:text-slate-200 mt-0.5 block" x-text="extendTestData.current_deadline"></span>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-2">Tambahan Waktu / Mode Perpanjangan <span class="text-rose-500">*</span></label>
                        <div class="grid grid-cols-2 gap-2">
                            @foreach ([
                                '24h'    => '+1 Hari Kerja (24 Jam)',
                                '48h'    => '+2 Hari Kerja (48 Jam)',
                                '72h'    => '+3 Hari Kerja (72 Jam)',
                                'custom' => 'Pilih Tanggal Manual',
                            ] as $modeVal => $modeLabel)
                                <label class="flex items-center gap-2 p-2.5 rounded-xl border cursor-pointer text-xs font-semibold transition"
                                    :class="extendTestData.extend_mode === '{{ $modeVal }}'
                                        ? 'border-amber-500 bg-amber-50/70 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300'
                                        : 'border-gray-200 dark:border-slate-700 text-gray-700 dark:text-slate-300'">
                                    <input type="radio" name="extend_mode" value="{{ $modeVal }}" x-model="extendTestData.extend_mode" class="text-amber-600 focus:ring-amber-500">
                                    <span>{{ $modeLabel }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div x-show="extendTestData.extend_mode === 'custom'" x-cloak>
                        <label for="extend_custom_deadline" class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1">
                            Batas Tanggal &amp; Jam Baru (WIB) <span class="text-rose-500">*</span>
                        </label>
                        <input type="datetime-local" name="custom_deadline" id="extend_custom_deadline" x-model="extendTestData.custom_deadline"
                            :required="extendTestData.extend_mode === 'custom'"
                            class="w-full px-3 py-2 text-xs rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-amber-500 focus:outline-none">
                    </div>

                    <div>
                        <label for="extend_reason" class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1">Alasan Perpanjangan (Opsional)</label>
                        <input type="text" name="extend_reason" id="extend_reason" x-model="extendTestData.extend_reason" maxlength="500"
                            placeholder="Misal: Pelamar terkendala jaringan / baru membuka email..."
                            class="w-full px-3 py-2 text-xs rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-amber-500 focus:outline-none">
                    </div>

                    <label class="flex items-center gap-2 text-xs text-gray-600 dark:text-slate-300 cursor-pointer select-none">
                        <input type="hidden" name="send_email" value="0">
                        <input type="checkbox" name="send_email" value="1" x-model="extendTestData.send_email" class="rounded border-gray-300 text-amber-600 focus:ring-amber-500">
                        <span>Kirim email pemberitahuan batas waktu baru ke pelamar</span>
                    </label>

                    <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-gray-100 dark:border-slate-800">
                        <button type="button" @click="showExtendTestModal = false" class="px-4 py-2 text-xs font-semibold text-gray-600 dark:text-slate-400 hover:text-gray-900 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-slate-800 rounded-xl transition cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" :disabled="isSubmittingExtendTest" class="px-4 py-2 text-xs font-bold text-white bg-amber-600 hover:bg-amber-500 active:scale-95 rounded-xl shadow-xs transition cursor-pointer flex items-center gap-1.5 disabled:opacity-60 disabled:cursor-not-allowed">
                            <span x-text="isSubmittingExtendTest ? 'Menyimpan...' : 'Simpan Perpanjangan'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endif
