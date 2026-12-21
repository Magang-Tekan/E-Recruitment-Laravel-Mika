<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OfferingLetter extends Model
{
    use HasFactory;

    protected $fillable = [
        'job_application_id',
        'created_by',
        'offering_letter_template_id',
        'letter_number',
        'position_title',
        'employee_type',
        'department',
        'salary_amount',
        'benefits',
        'join_date',
        'contract_end_date',
        'work_location',
        'expired_at',
        'notes',
        'rendered_content',
        'checklist_items',
        'status',
        'signature_path',
        'admin_signature_path',
        'signed_at',
        'signed_ip',
        'rejection_reason',
        'pdf_path',
    ];

    protected $casts = [
        'checklist_items' => 'array',
        'join_date' => 'date',
        'contract_end_date' => 'date',
        'expired_at' => 'datetime',
        'signed_at' => 'datetime',
    ];

    public function jobApplication(): BelongsTo
    {
        return $this->belongsTo(JobApplication::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(OfferingLetterTemplate::class, 'offering_letter_template_id');
    }

    public function isExpired(): bool
    {
        return $this->expired_at && $this->expired_at->isPast() && $this->status === 'sent';
    }

    public function isSigned(): bool
    {
        return $this->status === 'accepted' && !empty($this->signature_path);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'draft' => 'Draft',
            'sent' => $this->isExpired() ? 'Kedaluwarsa' : 'Menunggu Respon',
            'accepted' => 'Diterima',
            'rejected' => 'Ditolak',
            'expired' => 'Kedaluwarsa',
            default => ucfirst($this->status),
        };
    }

    public static function inferEmployeeTypeFromJob(?string $jobEmploymentType): string
    {
        $normalized = strtolower(trim((string) $jobEmploymentType));
        if ($normalized === '') {
            return 'permanent';
        }
        if (str_contains($normalized, 'magang') || str_contains($normalized, 'intern')) {
            return 'internship';
        }
        if (str_contains($normalized, 'kontrak') || str_contains($normalized, 'contract') || str_contains($normalized, 'pkwt')) {
            return 'contract';
        }
        if (str_contains($normalized, 'probation') || str_contains($normalized, 'percobaan')) {
            return 'probation';
        }

        return 'permanent';
    }

    public function getEffectiveEmployeeTypeAttribute(): string
    {
        if (! empty($this->employee_type)) {
            return $this->employee_type;
        }

        return static::inferEmployeeTypeFromJob($this->jobApplication?->job?->employment_type);
    }

    public function getEmployeeTypeLabelAttribute(): string
    {
        return match ($this->effective_employee_type) {
            'contract' => 'Karyawan Kontrak (PKWT)',
            'probation' => 'Masa Percobaan (Probation)',
            'internship' => 'Magang (Internship)',
            default => 'Karyawan Tetap (PKWTT)',
        };
    }

    public function getContractDurationLabelAttribute(): ?string
    {
        if ($this->effective_employee_type === 'permanent' || ! $this->join_date || ! $this->contract_end_date) {
            return null;
        }

        if ($this->contract_end_date->lte($this->join_date)) {
            return null;
        }

        $diff = $this->join_date->diff($this->contract_end_date);
        $totalMonths = ($diff->y * 12) + $diff->m;
        $parts = [];
        if ($totalMonths > 0) {
            $parts[] = $totalMonths . ' bulan';
        }
        if ($diff->d > 0 && $totalMonths < 24) {
            $parts[] = $diff->d . ' hari';
        }

        return ! empty($parts) ? implode(' ', $parts) : null;
    }

    /**
     * Resolve local filesystem path on public disk (supports both real storage and Storage::fake).
     */
    public static function resolvePublicStorageFilePath(?string $relativePath): ?string
    {
        if (empty($relativePath)) {
            return null;
        }

        $cleanPath = ltrim($relativePath, '/');
        $directPath = storage_path('app/public/' . $cleanPath);
        if (is_file($directPath)) {
            return $directPath;
        }

        if (\Illuminate\Support\Facades\Storage::disk('public')->exists($cleanPath)) {
            $diskPath = \Illuminate\Support\Facades\Storage::disk('public')->path($cleanPath);
            if (is_file($diskPath)) {
                return $diskPath;
            }
        }

        return null;
    }

    public static function generateLetterNumber(): string
    {
        $prefix = 'OL/' . now()->format('Y/m') . '/';
        $last = static::where('letter_number', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->first();

        $nextNumber = 1;
        if ($last) {
            $parts = explode('/', $last->letter_number);
            $nextNumber = ((int) end($parts)) + 1;
        }

        return $prefix . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }
}
