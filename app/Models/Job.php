<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Job extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'company_id', 'department_id', 'position_id', 'reviewer_id', 
        'title', 'title_en', 
        'description', 'description_en', 
        'employment_type', 'experience_level', 'location', 'salary_min', 'salary_max', 
        'quota', 'deadline', 'test_deadline_days', 'status'
    ];

    protected $casts = [
        'test_deadline_days' => 'integer',
    ];

    /**
     * Jumlah hari kerja batas tes yang berlaku (khusus lowongan atau default global).
     */
    public function effectiveTestDeadlineDays(): int
    {
        return $this->test_deadline_days !== null && $this->test_deadline_days > 0
            ? (int) $this->test_deadline_days
            : JobApplication::defaultTestDeadlineDays();
    }

    protected static function booted(): void
    {
        static::saving(function ($job) {
            $isTitleInvalid = !empty($job->title_en) && (str_contains($job->title_en, 'QUERY LENGTH LIMIT') || str_contains($job->title_en, 'MYMEMORY'));
            if ((empty($job->title_en) || $isTitleInvalid) && !empty($job->title)) {
                $transTitle = \App\Services\TranslationService::translate($job->title);
                if (!empty($transTitle) && !str_contains($transTitle, 'QUERY LENGTH LIMIT') && !str_contains($transTitle, 'MYMEMORY')) {
                    $job->title_en = $transTitle;
                } elseif ($isTitleInvalid) {
                    $job->title_en = null;
                }
            }

            $isDescInvalid = !empty($job->description_en) && (str_contains($job->description_en, 'QUERY LENGTH LIMIT') || str_contains($job->description_en, 'MYMEMORY'));
            if ((empty($job->description_en) || $isDescInvalid) && !empty($job->description)) {
                $transDesc = \App\Services\TranslationService::translate($job->description);
                if (!empty($transDesc) && !str_contains($transDesc, 'QUERY LENGTH LIMIT') && !str_contains($transDesc, 'MYMEMORY')) {
                    $job->description_en = $transDesc;
                } elseif ($isDescInvalid) {
                    $job->description_en = null;
                }
            }
        });
    }

    /**
     * Accessor: Judul lowongan terjemahan sesuai locale aktif (ID/EN).
     */
    public function getLocalizedTitleAttribute(): string
    {
        if (app()->getLocale() === 'en') {
            if (!empty($this->title_en) && !str_contains($this->title_en, 'QUERY LENGTH LIMIT') && !str_contains($this->title_en, 'MYMEMORY')) {
                return $this->title_en;
            }
            if (!empty($this->title)) {
                $translated = \App\Services\TranslationService::translate($this->title);
                if (!empty($translated) && !str_contains($translated, 'QUERY LENGTH LIMIT') && !str_contains($translated, 'MYMEMORY')) {
                    return $translated;
                }
            }
        }
        return $this->title ? __($this->title) : '';
    }

    /**
     * Accessor: Deskripsi lowongan terjemahan sesuai locale aktif (ID/EN).
     */
    public function getLocalizedDescriptionAttribute(): ?string
    {
        if (app()->getLocale() === 'en') {
            if (!empty($this->description_en) && !str_contains($this->description_en, 'QUERY LENGTH LIMIT') && !str_contains($this->description_en, 'MYMEMORY')) {
                return $this->description_en;
            }
            if (!empty($this->description)) {
                $translated = \App\Services\TranslationService::translate($this->description);
                if (!empty($translated) && !str_contains($translated, 'QUERY LENGTH LIMIT') && !str_contains($translated, 'MYMEMORY')) {
                    return $translated;
                }
            }
        }
        return $this->description;
    }

    /**
     * Scope lowongan yang benar-benar aktif (status Open dan belum lewat batas tanggal).
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'Open')
            ->where(function ($q) {
                $q->whereNull('deadline')
                  ->orWhere('deadline', '>=', now()->toDateString());
            });
    }

    /**
     * Scope lowongan yang sudah melewati batas tanggal pendaftaran.
     */
    public function scopeExpired($query)
    {
        return $query->whereNotNull('deadline')
            ->where('deadline', '<', now()->toDateString());
    }

    /**
     * Accessor: Cek apakah lowongan sudah kedaluwarsa berdasarkan tanggal deadline.
     */
    public function getIsExpiredAttribute(): bool
    {
        if (!$this->deadline) {
            return false;
        }

        return Carbon::parse($this->deadline)->startOfDay()->lt(now()->startOfDay());
    }

    /**
     * Accessor: Cek apakah lowongan aktif dan dapat dilamar.
     */
    public function getIsActiveAttribute(): bool
    {
        return $this->status === 'Open' && !$this->is_expired;
    }

    /**
     * Accessor: Hitung sisa hari sebelum batas lamaran.
     * Mengembalikan:
     * - int >= 0 jika masih dalam rentang deadline
     * - null jika tanpa deadline atau sudah lewat
     */
    public function getDaysRemainingAttribute(): ?int
    {
        if (!$this->deadline || $this->is_expired) {
            return null;
        }

        return (int) now()->startOfDay()->diffInDays(Carbon::parse($this->deadline)->startOfDay(), false);
    }

    /**
     * Accessor: Status deadline deskriptif untuk badge/UI.
     */
    public function getDeadlineBadgeAttribute(): array
    {
        if (!$this->deadline) {
            return [
                'status' => 'no_deadline',
                'label' => __('Hingga Terpenuhi'),
                'color' => 'gray',
            ];
        }

        if ($this->is_expired || $this->status === 'Closed') {
            return [
                'status' => 'closed',
                'label' => __('Ditutup'),
                'color' => 'red',
            ];
        }

        $days = $this->days_remaining;

        if ($days === 0) {
            return [
                'status' => 'today',
                'label' => __('Berakhir Hari Ini!'),
                'color' => 'rose',
            ];
        }

        if ($days !== null && $days <= 3) {
            return [
                'status' => 'urgent',
                'label' => __('Sisa :days Hari Lagi!', ['days' => $days]),
                'color' => 'amber',
            ];
        }

        return [
            'status' => 'open',
            'label' => __('Batas:') . ' ' . Carbon::parse($this->deadline)->translatedFormat('d M Y'),
            'color' => 'emerald',
        ];
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function position()
    {
        return $this->belongsTo(Position::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function jobApplications()
    {
        return $this->hasMany(JobApplication::class);
    }

    public function acceptedApplications()
    {
        return $this->hasMany(JobApplication::class)->whereIn('status', ['Accepted', 'accepted', 'hired']);
    }

    /**
     * Accessor: Jumlah pelamar yang sudah resmi diterima (Accepted/Hired).
     */
    public function getAcceptedCountAttribute(): int
    {
        if (isset($this->attributes['accepted_applications_count'])) {
            return (int) $this->attributes['accepted_applications_count'];
        }

        if ($this->relationLoaded('acceptedApplications')) {
            return $this->acceptedApplications->count();
        }

        return (int) $this->acceptedApplications()->count();
    }

    /**
     * Accessor: Sisa kuota penerimaan kandidat yang belum terpenuhi.
     */
    public function getRemainingQuotaAttribute(): int
    {
        $quota = (int) ($this->quota ?? 0);
        return max(0, $quota - $this->accepted_count);
    }

    /**
     * Accessor: Status apakah kuota penerimaan telah penuh.
     */
    public function getIsQuotaFullAttribute(): bool
    {
        $quota = (int) ($this->quota ?? 0);
        return $quota > 0 && $this->accepted_count >= $quota;
    }

    /**
     * Accessor: Persentase pemenuhan kuota (0 - 100%).
     */
    public function getQuotaProgressPercentageAttribute(): int
    {
        $quota = (int) ($this->quota ?? 0);
        if ($quota <= 0) {
            return 0;
        }

        return min(100, (int) round(($this->accepted_count / $quota) * 100));
    }

    public function degrees()
    {
        return $this->belongsToMany(Degree::class, 'job_degrees');
    }

    public function majors()
    {
        return $this->belongsToMany(Major::class, 'job_majors');
    }

    public function tests()
    {
        return $this->belongsToMany(Test::class, 'job_test', 'job_id', 'test_id')
                    ->withTimestamps();
    }

    public function activeTests()
    {
        return $this->tests()->where('tests.is_active', true);
    }
}
