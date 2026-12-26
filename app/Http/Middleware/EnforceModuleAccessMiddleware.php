<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Filament\Facades\Filament;
use Filament\Pages\Dashboard;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnforceModuleAccessMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return $next($request);
        }

        if (! ($user->is_active ?? true)) {
            abort(403, 'Akun Anda sedang dinonaktifkan oleh Superadmin.');
        }

        if ($user->isSuperadmin()) {
            return $next($request);
        }

        $route = $request->route();
        $controller = $route?->getControllerClass();

        if ($controller === null || $controller === Dashboard::class || str_contains($controller, '\\Auth\\')) {
            return $next($request);
        }

        // Petakan controller halaman (misal ListMonitoredArticles) kembali ke Resource induknya (MonitoredArticleResource)
        $targetClass = method_exists($controller, 'getResource')
            ? $controller::getResource()
            : $controller;

        $panel = Filament::getDefaultPanel();
        $managedClasses = array_merge(
            $panel?->getResources() ?? [],
            $panel?->getPages() ?? []
        );

        if (in_array($targetClass, $managedClasses, true) && ! $user->canAccessModuleClass($targetClass)) {
            abort(403, 'Anda tidak memiliki hak akses ke modul atau menu ini.');
        }

        return $next($request);
    }
}
