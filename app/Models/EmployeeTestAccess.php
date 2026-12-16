<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeTestAccess extends Model
{
    public const ATTENDANCE_PENDING = 'pending';
    public const ATTENDANCE_PRESENT = 'present';
    public const ATTENDANCE_ABSENT = 'absent';

    protected $fillable = [
        'test_id',
        'user_id',
        'attendance_status',
        'is_blocked',
        'block_reason',
        'updated_by',
    ];

    protected $casts = [
        'is_blocked' => 'boolean',
    ];

    public function attendanceLabel(): string
    {
        return match ($this->attendance_status) {
            self::ATTENDANCE_PRESENT => 'Hadir',
            self::ATTENDANCE_ABSENT => 'Tidak Hadir',
            default => 'Belum Ditandai',
        };
    }

    public function test(): BelongsTo
    {
        return $this->belongsTo(Test::class, 'test_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function updatedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
