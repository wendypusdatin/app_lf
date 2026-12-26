<?php

namespace App\Filament\Concerns;

use App\Models\User;

trait HasModuleAccess
{
    public static function canAccess(array $parameters = []): bool
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            return false;
        }

        return $user->canAccessModuleClass(static::class);
    }
}
