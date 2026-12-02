<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class TestAttempt extends Model
{
    use SoftDeletes;

    public $timestamps = false;

    protected $fillable = [
        'job_application_id',
        'user_id',
        'attempt_type',
        'participant_name',
        'participant_age',
        'participant_gender',
        'test_date',
        'test_id',
        'package_id',
        'duration_minutes',
        'question_ids',
        'started_at',
        'finished_at',
        'duration',
        'objective_score',
        'essay_score',
        'total_score',
        'status',
        'violations_count',
        'violation_logs',
        'reset_by',
        'reset_at',
        'reset_reason',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
        'test_date' => 'date',
        'question_ids' => 'array',
        'violation_logs' => 'array',
        'reset_at' => 'datetime',
    ];

    protected $appends = [
        'score',
        'is_psychometric',
    ];

    public function getScoreAttribute(): ?float
    {
        if ($this->total_score !== null) {
            return (float) $this->total_score;
        }

        if ($this->objective_score !== null) {
            return (float) $this->objective_score;
        }

        return null;
    }

    /**
     * Log pelanggaran selalu dikembalikan sebagai array, termasuk untuk data lama
     * yang terlanjur tersimpan sebagai string JSON ganda.
     */
    public static function decodeViolationLogs($value): array
    {
        if (is_array($value)) {
            return $value;
        }

        $decoded = json_decode((string) $value, true);

        // Nilai yang sempat di-encode dua kali masih berupa string JSON.
        if (is_string($decoded)) {
            $decoded = json_decode($decoded, true);
        }

        return is_array($decoded) ? $decoded : [];
    }

    public function getIsPsychometricAttribute(): bool
    {
        $title = strtolower($this->test?->title ?? '');
        $catName = strtolower($this->test?->category?->name ?? '');

        return str_contains($title, 'disc')
            || str_contains($title, 'papi')
            || str_contains($catName, 'disc')
            || str_contains($catName, 'papi')
            || (bool) $this->discTestResult
            || (bool) $this->papiTestResult;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function jobApplication(): BelongsTo
    {
        return $this->belongsTo(JobApplication::class, 'job_application_id');
    }

    public function test(): BelongsTo
    {
        return $this->belongsTo(Test::class, 'test_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(TestAnswer::class, 'attempt_id');
    }

    public function discTestResult(): HasOne
    {
        return $this->hasOne(DiscTestResult::class, 'test_attempt_id');
    }

    public function papiTestResult(): HasOne
    {
        return $this->hasOne(PapiTestResult::class, 'test_attempt_id');
    }

    public function resetByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reset_by');
    }

    /**
     * Payload ringkas untuk modal konfirmasi reset sesi tes oleh Admin.
     */
    public function resetModalPayload(?JobApplication $application = null): array
    {
        $app = $application ?? $this->jobApplication;
        $deadline = $app?->test_deadline_at;
        $needsDeadlineAttention = ! $deadline
            || $app->isTestExpired()
            || $app->isExpiredFailed()
            || $deadline->lt(now()->addHours(6));

        $hasOtherCompletedTest = false;
        if ($app && $app->relationLoaded('testAttempts')) {
            $hasOtherCompletedTest = $app->testAttempts->contains(function (self $other) {
                return $other->id !== $this->id
                    && (int) $other->test_id !== (int) $this->test_id
                    && in_array($other->status, ['completed', 'passed', 'failed'], true);
            });
        }

        return [
            'id'                       => $this->id,
            'applicant_name'           => $app?->applicantProfile?->full_name ?? 'Pelamar',
            'job_title'                => $app?->job?->title ?? '-',
            'test_title'               => $this->test?->title ?? 'Tes Online',
            'package_label'            => $this->package_id ? ('Paket ' . $this->package_id) : null,
            'status'                   => $this->status ?? 'in_progress',
            'score'                    => $this->total_score !== null ? round((float) $this->total_score, 1) : null,
            'is_completed'             => in_array($this->status, ['completed', 'passed', 'failed'], true),
            'has_other_completed_test' => $hasOtherCompletedTest,
            'needs_deadline_attention' => $needsDeadlineAttention,
            'current_deadline'         => $deadline
                ? $deadline->copy()->timezone('Asia/Jakarta')->translatedFormat('l, d F Y • H:i') . ' WIB'
                : 'Belum diatur',
        ];
    }
}
