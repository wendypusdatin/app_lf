<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\CustomLogin;
use App\Http\Middleware\EnforceModuleAccessMiddleware;
use App\Models\User;
use App\Services\System\ThemeCssBuilderService;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationBuilder;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        FilamentView::registerRenderHook(
            PanelsRenderHook::HEAD_END,
            fn () => app(ThemeCssBuilderService::class)->buildHeadStyles()
        );

        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(CustomLogin::class)
            ->sidebarCollapsibleOnDesktop()
            ->colors(['primary' => Color::Indigo])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([Dashboard::class])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([AccountWidget::class])
            ->navigation(function (NavigationBuilder $builder): NavigationBuilder {
                $user = auth()->user();
                $currentPanel = Filament::getDefaultPanel();

                $builder->items(Dashboard::getNavigationItems());

                if (! $user instanceof User || ! $currentPanel) {
                    return $builder;
                }

                $groupedItems = [];

                foreach ($currentPanel->getResources() as $resourceClass) {
                    if ($user->canAccessModuleClass($resourceClass)) {
                        $group = (string) ($resourceClass::getNavigationGroup() ?? '');
                        foreach ($resourceClass::getNavigationItems() as $item) {
                            $groupedItems[$group][] = $item;
                        }
                    }
                }

                foreach ($currentPanel->getPages() as $pageClass) {
                    if ($pageClass === Dashboard::class || str_contains($pageClass, '\\Auth\\')) {
                        continue;
                    }
                    if ($user->canAccessModuleClass($pageClass)) {
                        $group = (string) ($pageClass::getNavigationGroup() ?? '');
                        foreach ($pageClass::getNavigationItems() as $item) {
                            $groupedItems[$group][] = $item;
                        }
                    }
                }

                if (! empty($groupedItems[''])) {
                    $builder->items($groupedItems['']);
                    unset($groupedItems['']);
                }

                $groups = [];
                foreach ($groupedItems as $groupLabel => $items) {
                    $groups[] = NavigationGroup::make($groupLabel)->items($items);
                }

                return $builder->groups($groups);
            })
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                EnforceModuleAccessMiddleware::class,
            ]);
    }
}
