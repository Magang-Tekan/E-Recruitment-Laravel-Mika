<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MessageTemplate extends Model
{
    protected $fillable = [
        'status',
        'title',
        'body',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'is_active'  => 'boolean',
        'sort_order' => 'integer',
    ];

    public const STATUS_LABELS = [
        'Reviewed'    => 'Lolos Berkas',
        'Shortlisted' => 'Lolos Ujian',
        'Interview'   => 'Wawancara',
        'Accepted'    => 'Diterima',
        'Rejected'    => 'Ditolak',
    ];

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    /**
     * Group active message templates by application status for quick picker UI.
     *
     * @return array<string, array<int, array{id: int, title: string, body: string}>>
     */
    public static function groupedActiveTemplates(): array
    {
        $grouped = [];
        foreach (array_keys(self::STATUS_LABELS) as $statusKey) {
            $grouped[$statusKey] = [];
        }

        $rows = static::where('is_active', true)
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'asc')
            ->get(['id', 'status', 'title', 'body']);

        foreach ($rows as $row) {
            $grouped[$row->status][] = [
                'id'    => $row->id,
                'title' => $row->title,
                'body'  => $row->body,
            ];
        }

        return $grouped;
    }
}
