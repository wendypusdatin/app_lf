<?php

namespace App\Services\System;

use Filament\Facades\Filament;
use Filament\Pages\Dashboard;

class ModuleAccessRegistry
{
    /**
     * Mengambil daftar seluruh Resource & Page aktif di panel Filament, dikelompokkan per Grup Navigasi.
     *
     * @return array<string, array<string, string>>
     */
    public static function getGroupedModules(): array
    {
        $panel = Filament::getDefaultPanel();
        if (! $panel) {
            return [];
        }

        $grouped = [];

        foreach ($panel->getResources() as $resourceClass) {
            if (str_ends_with($resourceClass, 'UserResource')) {
                continue; // Manajemen User eksklusif hanya untuk Superadmin
            }

            $group = $resourceClass::getNavigationGroup() ?? 'Menu Utama';
            $label = $resourceClass::getNavigationLabel();
            $grouped[(string) $group][$resourceClass] = "{$label} (Data Master / Tabel)";
        }

        foreach ($panel->getPages() as $pageClass) {
            if ($pageClass === Dashboard::class || str_contains($pageClass, '\\Auth\\')) {
                continue;
            }

            $group = $pageClass::getNavigationGroup() ?? 'Menu Utama';
            $label = $pageClass::getNavigationLabel();
            $grouped[(string) $group][$pageClass] = "{$label} (Halaman / Workspace)";
        }

        return $grouped;
    }

    /**
     * Mengembalikan daftar flat [class => "[Grup] Label Menu"] untuk CheckboxList Filament.
     *
     * @return array<string, string>
     */
    public static function getFlatOptions(): array
    {
        $flat = [];
        foreach (self::getGroupedModules() as $group => $items) {
            foreach ($items as $class => $label) {
                $flat[$class] = "[{$group}] {$label}";
            }
        }

        return $flat;
    }
}
