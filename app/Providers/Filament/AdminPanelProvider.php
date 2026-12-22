<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use AdriaanZon\FilamentPasskeys\FilamentPasskeysPlugin;
use App\Http\Middleware\SetConsoleLocale;
use App\Support\IconPreset;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use DutchCodingCompany\FilamentDeveloperLogins\FilamentDeveloperLoginsPlugin;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Sunmingyang\FilamentKit\Filament\FilamentKitPlugin;
use Sunmingyang\FilamentKit\Filament\PanelDefaults;
use Sunmingyang\FilamentKit\Security\ConsoleHostPolicy;

class AdminPanelProvider extends PanelProvider
{
    public function register(): void
    {
        parent::register();

        IconPreset::register();
    }

    public function boot(): void
    {
        PanelDefaults::configure();
    }

    public function panel(Panel $panel): Panel
    {
        $plugins = [
            FilamentKitPlugin::make()
                ->defaults()
                ->mfa(
                    totp: true,
                    passkeys: 'adriaanzon',
                    required: static fn (): bool => app(ConsoleHostPolicy::class)->isMfaRequired(),
                )
                ->hostIsolation()
                ->navigationSearch()
                ->environmentIndicator()
                ->sidebarAccordion()
                ->observabilityNavigation(
                    canAccess: static fn (): bool => (bool) auth()->user()?->isSuperAdmin(),
                ),
            FilamentShieldPlugin::make(),
            FilamentPasskeysPlugin::make()->passwordlessLogin(),
        ];

        if (app()->isLocal() && class_exists(FilamentDeveloperLoginsPlugin::class)) {
            $plugins[] = FilamentDeveloperLoginsPlugin::make()->enabled();
        }

        return $panel
            ->default()
            ->id('admin')
            ->path(app(ConsoleHostPolicy::class)->resolveEntryPath())
            ->login()
            ->colors(['primary' => Color::Amber])
            ->icons(IconPreset::aliases())
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([Dashboard::class])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->plugins($plugins)
            ->renderHook(
                PanelsRenderHook::TOPBAR_END,
                static fn (): string => view('filament.locale-switcher')->render(),
            )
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
                SetConsoleLocale::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
