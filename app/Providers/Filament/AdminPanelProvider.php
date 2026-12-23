<?php

namespace App\Providers\Filament;

use App\Http\Controllers\Admin\NovaPoshtaPrintController;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    /**
     * Muted olive palette built around the storefront's #4F5B3A, placed at
     * shade 600 (the one Filament uses for buttons). Color::hex() keeps only
     * the hue and would produce a saturated lime green instead.
     *
     * @var array<int, string>
     */
    private const array OLIVE = [
        50 => 'oklch(0.975 0.010 124.72)',
        100 => 'oklch(0.950 0.018 124.72)',
        200 => 'oklch(0.900 0.030 124.72)',
        300 => 'oklch(0.830 0.045 124.72)',
        400 => 'oklch(0.720 0.058 124.72)',
        500 => 'oklch(0.590 0.060 124.72)',
        600 => 'oklch(0.452 0.053 124.72)', // #4F5B3A
        700 => 'oklch(0.400 0.047 124.72)',
        800 => 'oklch(0.345 0.040 124.72)',
        900 => 'oklch(0.295 0.033 124.72)',
        950 => 'oklch(0.215 0.024 124.72)',
    ];

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->profile()
            // Admins protect their account with an authenticator app. It is
            // enforced in production and optional while developing locally.
            ->multiFactorAuthentication(
                [AppAuthentication::make()->recoverable()],
                isRequired: fn (): bool => app()->isProduction(),
            )
            ->brandName('Vio')
            // "Import finished" / "export ready" messages of the catalog CSV tools.
            ->databaseNotifications()
            ->favicon(asset('favicon.svg'))
            ->font('Manrope')
            ->colors([
                'primary' => self::OLIVE,
                'gray' => Color::Stone, // warm greys, like the storefront
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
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
            ])
            // Nova Poshta PDFs (waybills, labels, registries) of the chosen orders.
            ->authenticatedRoutes(function (): void {
                Route::get('np/print/{form}', NovaPoshtaPrintController::class)->name('np.print');
            });
    }
}
