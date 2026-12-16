<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JobApplication extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'job_id', 
        'profile_id', 
        'status', 
        'applied_at', 
        'notes',
        'test_deadline_at',
        'test_deadline_extended_count',
        'test_expired_failed_at',
        'test_reopen_status',
        'test_reopen_reason',
        'test_reopen_requested_at',
        'test_reopen_reviewed_at',
        'test_reopen_reviewed_by',
        'test_reopen_admin_note',
        'recruiter_approval',
        'recruiter_notes',
        'recruiter_approved_at',
        'recruiter_id',
        'admin_approval',
        'admin_notes',
        'admin_approved_at',
        'admin_id',
        'test_recruiter_approval',
        'test_recruiter_notes',
        'test_recruiter_approved_at',
        'test_recruiter_id',
        'test_admin_approval',
        'test_admin_notes',
        'test_admin_approved_at',
        'test_admin_id',
        'interview_recruiter_approval',
        'interview_recruiter_notes',
        'interview_recruiter_approved_at',
        'interview_recruiter_id',
        'interview_admin_approval',
        'interview_admin_notes',
        'interview_admin_approved_at',
        'interview_admin_id',
    ];

    protected $casts = [
        'applied_at'                      => 'datetime',
        'test_deadline_at'                => 'datetime',
        'test_deadline_extended_count'    => 'integer',
        'test_expired_failed_at'          => 'datetime',
        'test_reopen_requested_at'        => 'datetime',
        'test_reopen_reviewed_at'         => 'datetime',
        'recruiter_approved_at'           => 'datetime',
        'admin_approved_at'               => 'datetime',
        'test_recruiter_approved_at'      => 'datetime',
        'test_admin_approved_at'          => 'datetime',
        'interview_recruiter_approved_at' => 'datetime',
        'interview_admin_approved_at'     => 'datetime',
    ];

    protected $appends = ['status_label'];

    public function getStatusLabelAttribute(): string
    {
        return match (strtolower(trim($this->status ?? ''))) {
            'submitted', 'applied', 'pending' => __('Diajukan'),
            'reviewed'                        => __('Lolos Berkas'),
            'shortlisted'                     => __('Lolos Ujian'),
            'interview'                       => __('Wawancara'),
            'accepted', 'hired'               => __('Diterima'),
            'rejected'                        => __('Ditolak'),
            'withdrawn', 'dibatalkan'         => __('Dibatalkan'),
            'partial approved'                => __('Partial Approved'),
            default                           => $this->status ? __($this->status) : __('Diajukan'),
        };
    }

    public function recruiter()
    {
        return $this->belongsTo(User::class, 'recruiter_id');
    }

    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function testRecruiter()
    {
        return $this->belongsTo(User::class, 'test_recruiter_id');
    }

    public function testAdmin()
    {
        return $this->belongsTo(User::class, 'test_admin_id');
    }

    public function interviewRecruiter()
    {
        return $this->belongsTo(User::class, 'interview_recruiter_id');
    }

    public function interviewAdmin()
    {
        return $this->belongsTo(User::class, 'interview_admin_id');
    }

    public function isDoubleApproved(): bool
    {
        return $this->recruiter_approval === 'approved' && $this->admin_approval === 'approved';
    }

    public function isPartialApproved(): bool
    {
        return ($this->recruiter_approval === 'approved' && $this->admin_approval === 'pending')
            || ($this->admin_approval === 'approved' && $this->recruiter_approval === 'pending');
    }

    public function isTestDoubleApproved(): bool
    {
        return $this->test_recruiter_approval === 'approved' && $this->test_admin_approval === 'approved';
    }

    public function isTestPartialApproved(): bool
    {
        return ($this->test_recruiter_approval === 'approved' && $this->test_admin_approval !== 'approved')
            || ($this->test_admin_approval === 'approved' && $this->test_recruiter_approval !== 'approved');
    }

    public function isInterviewDoubleApproved(): bool
    {
        return $this->interview_recruiter_approval === 'approved' && $this->interview_admin_approval === 'approved';
    }

    public function isInterviewPartialApproved(): bool
    {
        return ($this->interview_recruiter_approval === 'approved' && $this->interview_admin_approval !== 'approved')
            || ($this->interview_admin_approval === 'approved' && $this->interview_recruiter_approval !== 'approved');
    }

    public function job()
    {
        return $this->belongsTo(Job::class);
    }

    public function applicantProfile()
    {
        return $this->belongsTo(ApplicantProfile::class, 'profile_id');
    }

    public function statusHistories()
    {
        return $this->hasMany(ApplicationStatusHistory::class, 'job_applications_id');
    }

    public function interviewSchedules()
    {
        return $this->hasMany(InterviewSchedule::class, 'job_applications_id');
    }

    public function testAttempts()
    {
        return $this->hasMany(TestAttempt::class, 'job_application_id');
    }

    public function reopenReviewer()
    {
        return $this->belongsTo(User::class, 'test_reopen_reviewed_by');
    }

    /**
     * Ambil default batas waktu tes global (hari kerja) dari tabel settings.
     */
    public static function defaultTestDeadlineDays(): int
    {
        $days = (int) Setting::get('default_test_deadline_days', 1);

        return max(1, min(30, $days));
    }

    /**
     * Tentukan batas hari kerja yang berlaku untuk lamaran ini (per lowongan > global).
     */
    public function effectiveTestDeadlineDays(): int
    {
        return $this->job?->effectiveTestDeadlineDays() ?? static::defaultTestDeadlineDays();
    }

    /**
     * Susun teks catatan standar saat pelamar lolos seleksi berkas (Reviewed).
     */
    public static function reviewedNotesTemplate(?int $workingDays = null): string
    {
        $days = max(1, min(30, $workingDays ?? static::defaultTestDeadlineDays()));

        return "Selamat! Anda lolos seleksi berkas administrasi. Mohon segera kerjakan ujian online dalam waktu {$days} hari kerja ({$days} x 24 jam kerja, Senin–Jumat) melalui menu Riwayat Lamaran sebelum batas waktu yang tertera.";
    }

    /**
     * Hitung batas akhir pengerjaan tes online berdasarkan hari kerja (Senin–Jumat).
     * 1 hari kerja = +24 jam kerja dengan melewati Sabtu & Minggu.
     */
    public static function calculateTestDeadline(?\Carbon\CarbonInterface $from = null, ?int $workingDays = null): \Carbon\Carbon
    {
        $days = max(1, min(30, $workingDays ?? static::defaultTestDeadlineDays()));
        $base = ($from ? \Carbon\Carbon::instance($from) : now())
            ->copy()
            ->timezone('Asia/Jakarta');

        $deadline = $base->addWeekdays($days);

        return $deadline->timezone(config('app.timezone', 'UTC'));
    }

    /**
     * Hitung batas waktu tes baru berdasarkan mode perpanjangan (24h/48h/72h/custom).
     */
    public static function calculateExtendedTestDeadline(string $mode, ?\Carbon\CarbonInterface $baseTime = null, ?string $customDeadline = null): \Carbon\Carbon
    {
        $base = $baseTime ?: now();

        return match ($mode) {
            '24h'   => static::calculateTestDeadline($base, 1),
            '48h'   => static::calculateTestDeadline($base, 2),
            '72h'   => static::calculateTestDeadline($base, 3),
            default => \Carbon\Carbon::parse($customDeadline, 'Asia/Jakarta')->timezone(config('app.timezone', 'UTC')),
        };
    }

    /**
     * Cek apakah sesi tes pada lamaran ini masih boleh di-reset oleh Admin.
     */
    public function canResetTestAttempt(): bool
    {
        return ! in_array(strtolower(trim((string) ($this->status ?? ''))), [
            'interview',
            'accepted',
            'hired',
            'withdrawn',
            'dibatalkan',
        ], true);
    }

    public function isTestExpired(): bool
    {
        return $this->test_deadline_at !== null && now()->gt($this->test_deadline_at);
    }

    public function hasActiveInProgressAttempt(): bool
    {
        return $this->testAttempts->contains(function (TestAttempt $attempt) {
            if ($attempt->status !== 'in_progress' || ! $attempt->started_at) {
                return false;
            }

            $durationMinutes = (int) ($attempt->duration_minutes ?: ($attempt->test?->duration_minutes ?: 60));

            return \Carbon\Carbon::parse($attempt->started_at)->addMinutes($durationMinutes)->isFuture();
        });
    }

    public function isExpiredFailed(): bool
    {
        return $this->test_expired_failed_at !== null
            && strtolower(trim((string) $this->status)) === 'rejected';
    }

    /**
     * Cek apakah batas waktu tes online pada lamaran ini dapat diperpanjang Admin.
     */
    public function canExtendTestDeadline(): bool
    {
        if ($this->activeJobTests()->isEmpty()) {
            return false;
        }

        if ($this->hasCompletedAllTests()) {
            return false;
        }

        return $this->isExpiredFailed()
            || strtolower(trim((string) ($this->status ?? ''))) === 'reviewed';
    }

    /**
     * Payload ringkas untuk modal perpanjangan batas waktu tes online.
     */
    public function extendTestDeadlinePayload(): array
    {
        return [
            'id'                => $this->id,
            'applicant_name'    => $this->applicantProfile?->full_name ?? 'Pelamar',
            'job_title'         => $this->job?->title ?? 'Lowongan',
            'current_deadline'  => $this->test_deadline_at
                ? $this->test_deadline_at->copy()->timezone('Asia/Jakarta')->translatedFormat('l, d F Y • H:i') . ' WIB'
                : 'Belum diatur',
            'is_expired_failed' => $this->isExpiredFailed(),
        ];
    }

    public function canRequestTestReopen(int $maxRequestDays = 7): bool
    {
        if (! $this->isExpiredFailed()) {
            return false;
        }

        if (($this->test_reopen_status ?? 'none') !== 'none') {
            return false;
        }

        if ($this->hasCompletedAllTests()) {
            return false;
        }

        if ($this->job && strtolower(trim((string) $this->job->status)) === 'closed') {
            return false;
        }

        return now()->lte($this->test_expired_failed_at->copy()->addDays(max(1, $maxRequestDays)));
    }

    /**
     * Proses otomatis lamaran Reviewed yang sudah melewati tenggat tes online.
     *
     * @return \Illuminate\Support\Collection<int, self>
     */
    public static function syncExpiredTestFailures(?int $profileId = null, bool $dryRun = false, bool $sendEmail = true): \Illuminate\Support\Collection
    {
        $now = now();

        $query = static::with(['job.company', 'job.department', 'job.tests', 'testAttempts.test', 'applicantProfile.user'])
            ->whereRaw("LOWER(TRIM(COALESCE(status, ''))) = 'reviewed'")
            ->whereNotNull('test_deadline_at')
            ->where('test_deadline_at', '<', $now)
            ->whereHas('job.activeTests');

        if ($profileId !== null) {
            $query->where('profile_id', $profileId);
        }

        $toFail = $query->get()->filter(function (self $application) {
            return ! $application->hasCompletedAllTests() && ! $application->hasActiveInProgressAttempt();
        })->values();

        if ($dryRun || $toFail->isEmpty()) {
            return $toFail;
        }

        $fallbackAdminId = User::where('role_id', 1)->value('id');
        $processed = collect();

        foreach ($toFail as $app) {
            $updated = false;
            $deadlineWib = $app->test_deadline_at->copy()->timezone('Asia/Jakarta')->translatedFormat('l, d F Y • H:i') . ' WIB';
            $note = "Lamaran dinyatakan gugur otomatis karena melewati batas waktu pengerjaan tes online ({$deadlineWib}).";

            \Illuminate\Support\Facades\DB::transaction(function () use ($app, $now, $note, $fallbackAdminId, &$updated) {
                $locked = static::with('applicantProfile')
                    ->where('id', $app->id)
                    ->whereRaw("LOWER(TRIM(COALESCE(status, ''))) = 'reviewed'")
                    ->whereNotNull('test_deadline_at')
                    ->where('test_deadline_at', '<', $now)
                    ->lockForUpdate()
                    ->first();

                if (! $locked) {
                    return;
                }

                $preservedReopenStatus = in_array($locked->test_reopen_status, ['pending', 'approved', 'rejected'], true)
                    ? $locked->test_reopen_status
                    : 'none';

                $locked->update([
                    'status'                 => 'Rejected',
                    'test_expired_failed_at' => $now,
                    'test_reopen_status'     => $preservedReopenStatus,
                    'notes'                  => $note,
                ]);

                $actorId = $locked->admin_id ?: ($fallbackAdminId ?: $locked->applicantProfile?->user_id);
                if ($actorId) {
                    ApplicationStatusHistory::create([
                        'job_applications_id' => $locked->id,
                        'status'              => 'Rejected',
                        'notes'               => "[Auto-Fail Batas Tes] {$note}",
                        'changed_by'          => $actorId,
                        'changed_at'          => $now,
                    ]);
                }

                $updated = true;
            });

            if (! $updated) {
                continue;
            }

            $freshApp = $app->fresh(['job.company', 'job.department', 'applicantProfile.user']);
            $processed->push($freshApp);

            $applicantEmail = $freshApp?->applicantProfile?->user?->email;
            if ($sendEmail && $applicantEmail) {
                try {
                    \Illuminate\Support\Facades\Mail::to($applicantEmail)->send(
                        new \App\Mail\ApplicationStatusUpdatedMail($freshApp, 'Rejected', $note)
                    );
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::error('Gagal mengirim email pemberitahuan batas tes habis: ' . $e->getMessage(), [
                        'application_id' => $app->id,
                        'recipient'      => $applicantEmail,
                    ]);
                }
            }
        }

        return $processed;
    }

    public function activeJobTests(): \Illuminate\Support\Collection
    {
        if (! $this->job || ! $this->job->tests) {
            return collect();
        }

        return $this->job->tests
            ->filter(fn (Test $test) => $test->is_active !== false)
            ->values();
    }

    public function hasCompletedAllTests(): bool
    {
        $activeTests = $this->activeJobTests();
        if ($activeTests->isEmpty()) {
            return false;
        }

        $completedTestIds = $this->testAttempts
            ->whereIn('status', ['completed', 'passed', 'failed'])
            ->pluck('test_id')
            ->unique();

        return $activeTests->pluck('id')->diff($completedTestIds)->isEmpty();
    }

    /**
     * Evaluasi agregat hasil seluruh tes wajib pada lamaran ini (DISC, PAPI, TKK, FAT, esai).
     */
    public function evaluateOnlineTestOutcome(bool $fresh = true): array
    {
        $relations = [
            'job.tests:id,title,passing_score,is_active',
            'testAttempts' => fn ($q) => $q->where('attempt_type', 'applicant')
                ->whereIn('status', ['completed', 'passed', 'failed'])
                ->with([
                    'test:id,title,passing_score',
                    'answers' => fn ($aq) => $aq->whereNull('reviewed_by')
                        ->whereHas('question', fn ($qq) => $qq->where('question_type', 'essay')),
                ]),
        ];

        if ($fresh) {
            $this->load($relations);
        } else {
            $this->loadMissing($relations);
        }

        $requiredTests = $this->activeJobTests();
        $requiredTestIds = $requiredTests->pluck('id')->map(fn ($id) => (int) $id)->unique()->values();

        $completedAttempts = $this->testAttempts
            ->where('attempt_type', 'applicant')
            ->whereIn('status', ['completed', 'passed', 'failed'])
            ->sortByDesc('id')
            ->unique('test_id')
            ->keyBy(fn (TestAttempt $attempt) => (int) $attempt->test_id);

        if ($requiredTestIds->isNotEmpty()) {
            $missingTests = $requiredTests
                ->filter(fn (Test $test) => ! $completedAttempts->has((int) $test->id))
                ->values();

            $relevantAttempts = $requiredTestIds
                ->map(fn (int $id) => $completedAttempts->get($id))
                ->filter()
                ->values();

            $allTestsCompleted = $missingTests->isEmpty();
            $totalRequired = $requiredTestIds->count();
            $completedCount = $relevantAttempts->count();
            $missingTestTitles = $missingTests->pluck('title')->values()->all();
        } else {
            $relevantAttempts = $completedAttempts->values();
            $allTestsCompleted = $relevantAttempts->isNotEmpty();
            $totalRequired = $relevantAttempts->count();
            $completedCount = $relevantAttempts->count();
            $missingTestTitles = [];
        }

        $hasPendingEssay = false;
        $failedTests = [];
        $passedTests = [];

        foreach ($relevantAttempts as $attempt) {
            $unreviewedEssayCount = $attempt->relationLoaded('answers')
                ? $attempt->answers->count()
                : $attempt->answers()
                    ->whereNull('reviewed_by')
                    ->whereHas('question', fn ($qq) => $qq->where('question_type', 'essay'))
                    ->count();

            if ($unreviewedEssayCount > 0) {
                $hasPendingEssay = true;
            }

            $entry = [
                'id'            => (int) $attempt->test_id,
                'title'         => $attempt->test?->title ?? 'Tes Online',
                'score'         => round((float) ($attempt->total_score ?? 0), 2),
                'passing_score' => round((float) ($attempt->test?->passing_score ?? 0), 2),
            ];

            if ($attempt->status === 'failed') {
                $failedTests[] = $entry;
            } elseif ($attempt->status === 'passed') {
                $passedTests[] = $entry;
            }
        }

        $hasFailedTest = ! empty($failedTests);
        $hasPassedKkmTest = ! empty($passedTests);

        return [
            'all_tests_completed' => $allTestsCompleted,
            'total_required'      => $totalRequired,
            'completed_count'     => $completedCount,
            'missing_test_titles' => $missingTestTitles,
            'has_pending_essay'   => $hasPendingEssay,
            'has_failed_test'     => $hasFailedTest,
            'has_passed_kkm_test' => $hasPassedKkmTest,
            'all_kkm_passed'      => $allTestsCompleted && ! $hasPendingEssay && ! $hasFailedTest && $hasPassedKkmTest,
            'failed_tests'        => $failedTests,
            'passed_tests'        => $passedTests,
        ];
    }

    public function offeringLetter(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(OfferingLetter::class)->latestOfMany();
    }

    public function offeringLetters(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(OfferingLetter::class);
    }

    public function user(): \Illuminate\Database\Eloquent\Relations\HasOneThrough
    {
        return $this->hasOneThrough(
            User::class,
            ApplicantProfile::class,
            'id',       // Foreign key on applicant_profiles table
            'id',       // Foreign key on users table
            'profile_id', // Local key on job_applications table
            'user_id'   // Local key on applicant_profiles table
        );
    }
}
