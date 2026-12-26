<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser
{
    use HasFactory, Notifiable;

    public const ROLE_SUPERADMIN = 'superadmin';
    public const ROLE_ADMIN = 'admin';
    public const ROLE_USER = 'user';

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'allowed_modules',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'allowed_modules' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public static function availableRoles(): array
    {
        return [
            self::ROLE_SUPERADMIN => 'Superadmin (Akses Penuh Semua Modul & Manajemen User)',
            self::ROLE_ADMIN => 'Admin (Akses Modul / Menu Terpilih)',
            self::ROLE_USER => 'User Biasa (Default Kosong — Hanya Menu yang Dicentang)',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return (bool) ($this->is_active ?? true);
    }

    public function isSuperadmin(): bool
    {
        return $this->role === self::ROLE_SUPERADMIN;
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isRegularUser(): bool
    {
        return $this->role === self::ROLE_USER;
    }

    /**
     * Memeriksa apakah user berhak mengakses class Resource atau Page Filament tertentu.
     */
    public function canAccessModuleClass(string $componentClass): bool
    {
        if (! ($this->is_active ?? true)) {
            return false;
        }

        if ($this->isSuperadmin()) {
            return true;
        }

        $allowed = is_array($this->allowed_modules) ? $this->allowed_modules : [];

        return in_array($componentClass, $allowed, true);
    }

    /**
     * Menghitung jumlah superadmin aktif untuk pengaman minimal 1 superadmin.
     */
    public static function activeSuperadminCount(): int
    {
        return self::where('role', self::ROLE_SUPERADMIN)
            ->where('is_active', true)
            ->count();
    }
}
