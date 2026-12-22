<?php

namespace App\Providers\Filament;

use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class PanitiaPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('panitia')
            ->path('panitia')
            ->login()
            // Acuan warna dan font: DESIGN.md. Tombol utama memakai tingkat 600.
            ->colors([
                'primary' => [
                    50 => '#eef3fc', 100 => '#e3ebfa', 200 => '#c2d3f4', 300 => '#93b0e9',
                    400 => '#5a84d8', 500 => '#2a5bc0', 600 => '#093697', 700 => '#072b78',
                    800 => '#06235f', 900 => '#051b4a', 950 => '#03102e',
                ],
                'warning' => [
                    50 => '#fefbe9', 100 => '#fdf3c7', 200 => '#f8e58c', 300 => '#f2d75b',
                    400 => '#ecca2e', 500 => '#d1ac14', 600 => '#a6830b', 700 => '#7a5a00',
                    800 => '#5f4500', 900 => '#4a3600', 950 => '#2b1f00',
                ],
            ])
            ->font('Poppins', url: '/fonts/poppins/index.css', provider: LocalFontProvider::class)
            ->darkMode(false)
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): HtmlString => new HtmlString(
                '<style>.fi-topbar{border-bottom:3px solid #ecca2e}.fi-simple-main{border-top:4px solid #ecca2e}</style>',
            ))
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
                FilamentInfoWidget::class,
            ])
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
