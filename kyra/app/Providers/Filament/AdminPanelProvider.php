<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Models\Tenant;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets;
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
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->colors([
                'primary' => [
                    50 => '#edfcf2',
                    100 => '#d3f8e0',
                    200 => '#aaf0c6',
                    300 => '#73e2a5',
                    400 => '#3bcc81',
                    500 => '#25D366',
                    600 => '#0e9347',
                    700 => '#0d733b',
                    800 => '#0f5c31',
                    900 => '#0e4c2a',
                    950 => '#022b15',
                ],
                'danger' => Color::Red,
                'gray' => Color::Slate,
                'info' => Color::Blue,
                'success' => [
                    50 => '#edfcf2',
                    100 => '#d3f8e0',
                    200 => '#aaf0c6',
                    300 => '#73e2a5',
                    400 => '#3bcc81',
                    500 => '#25D366',
                    600 => '#0e9347',
                    700 => '#0d733b',
                    800 => '#0f5c31',
                    900 => '#0e4c2a',
                    950 => '#022b15',
                ],
                'warning' => Color::Amber,
            ])
            ->font('Inter')
            ->spa()
            ->sidebarCollapsibleOnDesktop()
            ->tenant(Tenant::class, slugAttribute: 'name')
            ->navigationGroups([
                NavigationGroup::make()
                    ->label('Inbox')
                    ->icon('heroicon-o-chat-bubble-left-right'),
                NavigationGroup::make()
                    ->label('Manajemen Armada')
                    ->icon('heroicon-o-truck'),
                NavigationGroup::make()
                    ->label('Booking')
                    ->icon('heroicon-o-calendar'),
                NavigationGroup::make()
                    ->label('Prospek')
                    ->icon('heroicon-o-user-plus'),
                NavigationGroup::make()
                    ->label('Pengaturan')
                    ->icon('heroicon-o-cog-6-tooth'),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Pages\Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
            ])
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
            ]);
    }
}
