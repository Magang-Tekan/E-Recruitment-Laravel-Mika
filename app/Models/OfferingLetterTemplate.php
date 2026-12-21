<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OfferingLetterTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'employee_type',
        'content',
        'header_html',
        'footer_html',
        'settings',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'settings' => 'array',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function offeringLetters(): HasMany
    {
        return $this->hasMany(OfferingLetter::class);
    }
}
