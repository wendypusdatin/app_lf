<?php

namespace App\Enums;

enum PolicyTier: string
{
    case GOLD = 'GOLD';
    case SILVER = 'SILVER';
    case BRONZE = 'BRONZE';
    case BLACKLIST = 'BLACKLIST';

    public function getLabel(): string
    {
        return match ($this) {
            self::GOLD => '🟢 Gold (Trusted)',
            self::SILVER => '🟡 Silver (Conditional)',
            self::BRONZE => '🟠 Bronze (Restricted)',
            self::BLACKLIST => '🔴 Blacklist (Forbidden)',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::GOLD => 'success',
            self::SILVER => 'warning',
            self::BRONZE => 'gray',
            self::BLACKLIST => 'danger',
        };
    }
}