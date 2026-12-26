<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class GeminiApiKey extends Model
{
    protected $fillable = [
        'name',
        'account_email',
        'api_key',
        'priority',
        'daily_quota_limit',
        'daily_used',
        'quota_date',
        'is_active',
        'usage_count',
        'last_used_at',
        'cooldown_until',
        'last_error',
    ];

    protected $casts = [
        'api_key' => 'encrypted',
        'priority' => 'integer',
        'daily_quota_limit' => 'integer',
        'daily_used' => 'integer',
        'quota_date' => 'date',
        'is_active' => 'boolean',
        'usage_count' => 'integer',
        'last_used_at' => 'datetime',
        'cooldown_until' => 'datetime',
    ];

    public function scopeAvailable(Builder $query): Builder
    {
        $today = now()->toDateString();

        return $query
            ->where('is_active', true)
            ->where(function (Builder $q): void {
                $q->whereNull('cooldown_until')
                    ->orWhere('cooldown_until', '<=', now());
            })
            ->where(function (Builder $q) use ($today): void {
                $q->whereNull('quota_date')
                    ->orWhere('quota_date', '!=', $today)
                    ->orWhereColumn('daily_used', '<', 'daily_quota_limit');
            })
            ->orderByRaw('CASE WHEN quota_date = ? THEN daily_used ELSE 0 END ASC', [$today])
            ->orderByRaw('last_used_at ASC NULLS FIRST')
            ->orderBy('priority', 'asc');
    }

    public function getEffectiveDailyUsedAttribute(): int
    {
        if (! $this->quota_date || $this->quota_date->toDateString() !== now()->toDateString()) {
            return 0;
        }

        return max(0, (int) $this->daily_used);
    }

    public function getRemainingQuotaAttribute(): int
    {
        $limit = max(1, (int) $this->daily_quota_limit);

        return max(0, $limit - $this->effective_daily_used);
    }

    public function getStatusLabelAttribute(): string
    {
        if (! $this->is_active) {
            return 'Nonaktif';
        }
        if ($this->remaining_quota <= 0) {
            return 'Kuota Habis (Auto-Pindah)';
        }
        if ($this->cooldown_until && $this->cooldown_until->isFuture()) {
            return 'Cooldown s/d ' . $this->cooldown_until->format('H:i:s');
        }

        return 'Siap Pakai';
    }

    public function getStatusColorAttribute(): string
    {
        if (! $this->is_active) {
            return 'gray';
        }
        if ($this->remaining_quota <= 0) {
            return 'danger';
        }
        if ($this->cooldown_until && $this->cooldown_until->isFuture()) {
            return 'warning';
        }

        return 'success';
    }

    public function getMaskedKeyAttribute(): string
    {
        $raw = (string) $this->api_key;
        if (strlen($raw) <= 10) {
            return '••••••••';
        }

        return substr($raw, 0, 6) . '••••••' . substr($raw, -4);
    }
}
