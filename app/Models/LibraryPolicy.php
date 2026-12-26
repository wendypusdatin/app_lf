<?php

namespace App\Models;

use App\Enums\PolicyTier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class LibraryPolicy extends Model
{
    protected $fillable = [
        'name',
        'language',
        'tier',
        'allowed_versions',
        'reason',
        'replacement_suggestion',
        'is_active',
    ];

    protected $casts = [
        'tier' => PolicyTier::class,
        'allowed_versions' => 'array',
        'is_active' => 'boolean',
    ];

    /**
     * Scope untuk hanya mengambil kebijakan yang aktif
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope untuk filter berdasarkan bahasa
     */
    public function scopeForLanguage(Builder $query, string $language): Builder
    {
        return $query->where('language', strtolower($language));
    }

    /**
     * Helper untuk mendapatkan library blacklisted
     */
    public function scopeBlacklisted(Builder $query): Builder
    {
        return $query->where('tier', PolicyTier::BLACKLIST);
    }
}