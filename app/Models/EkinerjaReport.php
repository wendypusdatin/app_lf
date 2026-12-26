<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EkinerjaReport extends Model
{
    protected $fillable = [
        'user_id',
        'period_label',
        'start_date',
        'end_date',
        'working_days_count',
        'status',
        'duty_dates_raw',
        'rhk_list',
        'raw_notes',
        'generated_markdown',
        'draft_payload',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'working_days_count' => 'integer',
        'draft_payload' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
