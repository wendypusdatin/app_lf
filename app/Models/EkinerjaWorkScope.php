<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EkinerjaWorkScope extends Model
{
    protected $fillable = [
        'user_id',
        'supervisor_rhk',
        'role_focus',
        'keywords',
        'scope_description',
        'is_selected',
        'sort_order',
    ];

    protected $casts = [
        'is_selected' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
