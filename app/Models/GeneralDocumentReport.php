<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GeneralDocumentReport extends Model
{
    protected $fillable = [
        'user_id',
        'document_title',
        'domain_classification',
        'status',
        'draft_payload',
    ];

    protected $casts = [
        'draft_payload' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
