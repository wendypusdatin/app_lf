<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UiThemePreset extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'color_start',
        'color_end',
        'text_color',
        'is_default',
    ];

    protected $casts = [
        'is_default' => 'boolean',
    ];

    public function assignments(): HasMany
    {
        return $this->hasMany(UiThemeAssignment::class);
    }
}
