<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Test extends Model
{
    protected $fillable = [
        'job_id',
        'test_type',
        'department_id',
        'target_employee_type',
        'category_id',
        'title',
        'duration_minutes',
        'passing_score',
        'total_questions',
        'is_random',
        'is_active',
        'require_session_token',
        'session_token',
        'session_token_ttl_minutes',
        'session_token_expires_at',
        'enabled_packages',
    ];

    protected $casts = [
        'is_random'                 => 'boolean',
        'is_active'                 => 'boolean',
        'require_session_token'     => 'boolean',
        'session_token_ttl_minutes' => 'integer',
        'session_token_expires_at'  => 'datetime',
        'enabled_packages'          => 'array',
    ];

    public function scopeActive($query)
    {
        return $query->where('tests.is_active', true);
    }

    public function isFatTest(): bool
    {
        $cat = strtolower($this->category?->name ?? '');
        $title = strtolower($this->title ?? '');

        return str_contains($cat, 'fat') || str_contains($title, 'fat');
    }

    /**
     * Definisi standar paket soal FAT (single source of truth untuk admin & peserta).
     */
    public static function fatPackageCatalog(): array
    {
        return [
            1 => ['id' => 1, 'name' => 'PAKET 1', 'questions' => 100, 'duration' => 240, 'pass_pct' => 61, 'min_correct' => 61],
            2 => ['id' => 2, 'name' => 'PAKET 2', 'questions' => 75,  'duration' => 180, 'pass_pct' => 61, 'min_correct' => 46],
            3 => ['id' => 3, 'name' => 'PAKET 3', 'questions' => 50,  'duration' => 120, 'pass_pct' => 61, 'min_correct' => 31],
            4 => ['id' => 4, 'name' => 'PAKET 4', 'questions' => 25,  'duration' => 60,  'pass_pct' => 61, 'min_correct' => 16],
        ];
    }

    public static function normalizeEnabledPackages(?array $packages): ?array
    {
        if (empty($packages)) {
            return null;
        }

        $validIds = array_keys(static::fatPackageCatalog());
        $normalized = array_values(array_unique(array_intersect(
            array_map('intval', $packages),
            $validIds
        )));
        sort($normalized);

        return empty($normalized) ? null : $normalized;
    }

    public function resolveEnabledPackages(): array
    {
        $catalog = static::fatPackageCatalog();
        $enabledIds = static::normalizeEnabledPackages($this->enabled_packages);

        if (empty($enabledIds)) {
            return $catalog;
        }

        return array_filter(
            $catalog,
            fn (array $pkg) => in_array($pkg['id'], $enabledIds, true)
        );
    }

    /**
     * Cek apakah kategori atau judul menunjukkan paket tes FAT.
     */
    public static function isFatSignature(?string $categoryName, ?string $title): bool
    {
        return str_contains(strtolower((string) $categoryName), 'fat')
            || str_contains(strtolower((string) $title), 'fat');
    }

    /**
     * Format daftar paket FAT agar sesuai dengan struktur Alpine pada CBT view.
     */
    public static function toAlpinePackages(array $packages): array
    {
        return array_values(array_map(fn (array $p) => [
            'id'         => (int) $p['id'],
            'name'       => $p['name'],
            'questions'  => (int) $p['questions'],
            'duration'   => (int) $p['duration'],
            'passPct'    => (int) $p['pass_pct'],
            'minCorrect' => (int) $p['min_correct'],
        ], $packages));
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class, 'job_id');
    }

    public function jobs(): BelongsToMany
    {
        return $this->belongsToMany(Job::class, 'job_test', 'test_id', 'job_id')
                    ->withTimestamps();
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function departments(): BelongsToMany
    {
        return $this->belongsToMany(Department::class, 'department_test', 'test_id', 'department_id')
                    ->withTimestamps();
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(TestCategory::class, 'category_id');
    }

    public function questions(): BelongsToMany
    {
        return $this->belongsToMany(QuestionBank::class, 'test_questions', 'test_id', 'question_id')
                    ->withPivot('order_number')
                    ->orderByPivot('order_number', 'asc');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(TestAttempt::class, 'test_id');
    }

    public function employeeAccesses(): HasMany
    {
        return $this->hasMany(EmployeeTestAccess::class, 'test_id');
    }

    public function hasValidSessionToken(): bool
    {
        return ! empty($this->session_token)
            && $this->session_token_expires_at !== null
            && $this->session_token_expires_at->isFuture();
    }

    public function verifySessionToken(?string $input): bool
    {
        if (! $this->hasValidSessionToken()) {
            return false;
        }

        $normalized = strtoupper(trim((string) $input));
        if ($normalized === '') {
            return false;
        }

        return hash_equals(strtoupper((string) $this->session_token), $normalized);
    }

    public function generateSessionToken(int $ttlMinutes = 15): string
    {
        $ttl = in_array($ttlMinutes, [10, 15], true) ? $ttlMinutes : 15;
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $token = '';
        for ($i = 0; $i < 6; $i++) {
            $token .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        $this->update([
            'session_token'             => $token,
            'session_token_ttl_minutes' => $ttl,
            'session_token_expires_at'  => now()->addMinutes($ttl),
        ]);

        return $token;
    }

    /**
     * Ambil daftar ID departemen sasaran dari relasi yang sudah dimuat atau query pivot.
     */
    public function eligibleDepartmentIds(): array
    {
        $deptIds = $this->relationLoaded('departments')
            ? $this->departments->pluck('id')->all()
            : $this->departments()->pluck('departments.id')->all();

        if (empty($deptIds) && $this->department_id) {
            $deptIds = [$this->department_id];
        }

        return $deptIds;
    }

    /**
     * Query karyawan aktif yang memenuhi target departemen & tipe pegawai untuk tes ini.
     */
    public function eligibleEmployeesQuery()
    {
        $deptIds = $this->eligibleDepartmentIds();
        $targetType = $this->target_employee_type ?: 'all';

        return User::query()
            ->join('employee_profiles', 'employee_profiles.user_id', '=', 'users.id')
            ->where('users.role_id', 4)
            ->where(function ($status) {
                $status->whereNull('employee_profiles.employment_status')
                    ->orWhere('employee_profiles.employment_status', '!=', EmployeeProfile::STATUS_INACTIVE);
            })
            ->when(! empty($deptIds), fn ($q) => $q->whereIn('employee_profiles.department_id', $deptIds))
            ->when($targetType !== 'all', fn ($q) => $q->where('employee_profiles.employee_type', $targetType));
    }
}
