@if($isAdmin)
    <!-- Reset Test Attempt Confirmation Modal -->
    <div x-show="showResetAttemptModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen p-4 text-center sm:block sm:p-0">
            <div x-show="showResetAttemptModal"
                x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                @click="showResetAttemptModal = false" class="fixed inset-0 transition-opacity bg-gray-900/60 dark:bg-black/70 backdrop-blur-sm"></div>

            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

            <div x-show="showResetAttemptModal"
                x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                @keydown.escape.window="showResetAttemptModal = false"
                class="inline-block align-bottom sm:align-middle bg-white dark:bg-slate-900 rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:max-w-lg w-full border border-gray-200 dark:border-slate-800">

                <form :action="'{{ url('/admin/test-evaluations') }}/' + resetAttemptData.id + '/reset'" method="POST" @submit="isSubmittingResetAttempt = true" class="p-6 space-y-4">
                    @csrf
                    @method('PUT')

                    <div class="flex items-center gap-3 pb-4 border-b border-gray-100 dark:border-slate-800">
                        <div class="w-10 h-10 rounded-xl bg-rose-100 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-base font-bold text-gray-900 dark:text-white">Reset Sesi Tes (Izinkan Ulang)</h3>
                            <p class="text-xs text-gray-500 dark:text-slate-400 truncate">
                                <span x-text="resetAttemptData.applicant_name"></span> &middot; <span x-text="resetAttemptData.job_title"></span>
                            </p>
                        </div>
                    </div>

                    <!-- Info Sesi yang Akan Di-reset -->
                    <div class="p-3.5 rounded-xl bg-gray-50 dark:bg-slate-800/60 border border-gray-200/70 dark:border-slate-700/60 text-xs space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-gray-500 dark:text-slate-400">Paket / Nama Ujian:</span>
                            <span class="font-bold text-gray-900 dark:text-white text-right">
                                <span x-text="resetAttemptData.test_title"></span>
                                <template x-if="resetAttemptData.package_label">
                                    <span class="ml-1 inline-flex items-center px-1.5 py-0.5 rounded bg-indigo-100 dark:bg-indigo-950/70 text-indigo-700 dark:text-indigo-300 text-[10px] font-bold" x-text="resetAttemptData.package_label"></span>
                                </template>
                            </span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-gray-500 dark:text-slate-400">Status Sesi / Skor Saat Ini:</span>
                            <span class="font-semibold text-gray-800 dark:text-slate-200">
                                <span class="uppercase text-[11px]" x-text="resetAttemptData.status === 'in_progress' ? 'Sedang Mengerjakan' : resetAttemptData.status"></span>
                                <template x-if="resetAttemptData.score !== null">
                                    <span class="text-gray-500 dark:text-slate-400"> (<span x-text="resetAttemptData.score"></span>)</span>
                                </template>
                            </span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-gray-500 dark:text-slate-400">Batas Waktu Tes Lamaran:</span>
                            <span class="font-semibold text-gray-800 dark:text-slate-200 text-right" x-text="resetAttemptData.current_deadline"></span>
                        </div>
                    </div>

                    <!-- Peringatan -->
                    <div x-show="resetAttemptData.is_completed" x-cloak class="p-3 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/70 text-[11px] text-rose-800 dark:text-rose-300 leading-relaxed">
                        <strong>Perhatian:</strong> Sesi tes ini sudah berstatus selesai. Mereset sesi akan mengarsipkan hasil sebelumnya, mereset approval tahap tes ke <em>Pending</em>, dan mengizinkan pelamar mengerjakan ulang dari awal.
                    </div>

                    <div x-show="resetAttemptData.has_other_completed_test" x-cloak class="p-3 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/70 text-[11px] text-amber-800 dark:text-amber-300 leading-relaxed">
                        <strong>Info Rangkaian Tes:</strong> Pelamar sudah memiliki tes lain yang selesai pada lowongan ini. Hanya sesi tes terpilih di atas yang akan di-reset.
                    </div>

                    <!-- Alasan Reset -->
                    <div class="space-y-2">
                        <label for="reset_attempt_reason" class="block text-xs font-semibold text-gray-700 dark:text-slate-300">
                            Alasan Reset Sesi Tes <span class="text-rose-500">*</span>
                        </label>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ([
                                'Pelamar salah memilih paket soal',
                                'Kendala teknis / jaringan saat memulai tes',
                                'Salah klik mulai ujian sebelum siap',
                            ] as $quickReason)
                                <button type="button" @click="resetAttemptData.reset_reason = '{{ $quickReason }}'"
                                    class="px-2 py-1 text-[10.5px] font-medium rounded-lg border border-gray-200 dark:border-slate-700 bg-gray-50 hover:bg-gray-100 dark:bg-slate-800 dark:hover:bg-slate-700 text-gray-600 dark:text-slate-300 transition cursor-pointer">
                                    {{ $quickReason }}
                                </button>
                            @endforeach
                        </div>
                        <textarea name="reset_reason" id="reset_attempt_reason" rows="2" required minlength="5" maxlength="500"
                            x-model="resetAttemptData.reset_reason"
                            placeholder="Tuliskan alasan reset (wajib, min. 5 karakter) agar tercatat di riwayat lamaran..."
                            class="w-full px-3 py-2 text-xs rounded-xl bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-rose-500 focus:outline-none"></textarea>
                    </div>

                    <!-- Opsi Perpanjang Tenggat Waktu -->
                    <div class="p-3 rounded-xl border border-gray-200 dark:border-slate-800 space-y-2.5">
                        <label class="flex items-start gap-2 text-xs text-gray-700 dark:text-slate-300 cursor-pointer select-none">
                            <input type="hidden" name="extend_deadline" value="0">
                            <input type="checkbox" name="extend_deadline" value="1" x-model="resetAttemptData.extend_deadline" class="mt-0.5 rounded border-gray-300 text-rose-600 focus:ring-rose-500">
                            <span>
                                <strong class="block">Sekaligus perpanjang batas waktu tes</strong>
                                <span class="text-[11px] text-gray-500 dark:text-slate-400" x-show="resetAttemptData.needs_deadline_attention">
                                    Disarankan karena tenggat tes sudah lewat / hampir habis / belum diatur.
                                </span>
                            </span>
                        </label>

                        <div x-show="resetAttemptData.extend_deadline" x-cloak class="grid grid-cols-3 gap-2 pt-1">
                            @foreach ([
                                '24h' => '+1 Hari Kerja',
                                '48h' => '+2 Hari Kerja',
                                '72h' => '+3 Hari Kerja',
                            ] as $modeVal => $modeLabel)
                                <label class="flex items-center justify-center gap-1.5 p-2 rounded-lg border cursor-pointer text-[11px] font-semibold transition"
                                    :class="resetAttemptData.extend_mode === '{{ $modeVal }}'
                                        ? 'border-rose-500 bg-rose-50/70 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300'
                                        : 'border-gray-200 dark:border-slate-700 text-gray-600 dark:text-slate-300'">
                                    <input type="radio" name="extend_mode" value="{{ $modeVal }}" x-model="resetAttemptData.extend_mode" class="sr-only">
                                    <span>{{ $modeLabel }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <!-- Opsi Kirim Email -->
                    <label class="flex items-center gap-2 text-xs text-gray-600 dark:text-slate-300 cursor-pointer select-none">
                        <input type="hidden" name="send_email" value="0">
                        <input type="checkbox" name="send_email" value="1" x-model="resetAttemptData.send_email" class="rounded border-gray-300 text-rose-600 focus:ring-rose-500">
                        <span>Kirim email pemberitahuan ke pelamar agar mengerjakan tes ulang</span>
                    </label>

                    <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-gray-100 dark:border-slate-800">
                        <button type="button" @click="showResetAttemptModal = false" class="px-4 py-2 text-xs font-semibold text-gray-600 dark:text-slate-400 hover:text-gray-900 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-slate-800 rounded-xl transition cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" :disabled="isSubmittingResetAttempt || (resetAttemptData.reset_reason || '').trim().length < 5"
                            class="px-4 py-2 text-xs font-bold text-white bg-rose-600 hover:bg-rose-500 active:scale-95 rounded-xl shadow-xs transition cursor-pointer flex items-center gap-1.5 disabled:opacity-50 disabled:cursor-not-allowed">
                            <span x-text="isSubmittingResetAttempt ? 'Mereset...' : 'Reset & Izinkan Ulang'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endif
