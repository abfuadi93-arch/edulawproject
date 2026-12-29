<?php

namespace App\Providers\Filament;

use App\Filament\Auth\Pages\Register;
use App\Filament\Pages\EditMyProfile;
use App\Http\Middleware\UseIndonesianLocale;
use App\Support\EdulawSite;
use App\Support\InitialsAvatar;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Facades\Filament;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\MenuItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Platform;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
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
            ->passwordReset()
            ->profile()
            ->multiFactorAuthentication([AppAuthentication::make()->recoverable()->brandName('Edulaw Project')])
            ->registration(config('edulaw.admin_registration.enabled') ? Register::class : null)
            ->brandName('Edulaw Project')
            ->brandLogo(function (): HtmlString {
                $logoUrl = EdulawSite::assetUrl(
                    EdulawSite::value('site.footer_logo'),
                    'images/logo/edulaw-logo.png'
                );
                $whiteLogoUrl = asset('images/logo/edulaw-logo-white.png');

                return new HtmlString('
                    <span class="edulaw-admin-brand-logo-wrap">
                        <img
                            src="'.e($logoUrl).'"
                            alt="Edulaw Project"
                            class="edulaw-admin-brand-logo-image edulaw-admin-brand-logo-image-dark"
                        >
                        <img
                            src="'.e($whiteLogoUrl).'"
                            alt=""
                            aria-hidden="true"
                            class="edulaw-admin-brand-logo-image edulaw-admin-brand-logo-image-light"
                        >
                    </span>
                ');
            })
            ->brandLogoHeight('2.5rem')
            ->favicon(asset('images/logo/icon-logo.png'))
            ->font('Plus Jakarta Sans', provider: LocalFontProvider::class)
            ->colors([
                'primary' => Color::hex('#1f3c69'),
                'gray' => Color::Slate,
            ])
            ->defaultAvatarProvider(InitialsAvatar::class)
            ->globalSearch()
            ->databaseNotifications(fn (): bool => auth()->user()?->can('view_editorial_notifications') ?? false)
            ->databaseNotificationsPolling('60s')
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
            ->globalSearchFieldSuffix(fn (): string => Platform::detect() === Platform::Mac ? '⌘K' : 'Ctrl+K')
            ->sidebarCollapsibleOnDesktop()
            ->maxContentWidth(Width::Full)
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->navigationGroups([
                'Editorial',
                'Publikasi & Program',
                'Interaksi',
                'Referensi',
                'Akun',
                'Pengaturan Situs',
                'Akses Admin',
            ])
            ->userMenuItems([
                'profile' => MenuItem::make()
                    ->label('Keamanan Akun')
                    ->icon('heroicon-o-shield-check')
                    ->url(fn (): ?string => Filament::getProfileUrl())
                    ->sort(-1),
                MenuItem::make()
                    ->label('Profil Saya')
                    ->icon('heroicon-o-identification')
                    ->url(fn (): string => EditMyProfile::getUrl())
                    ->sort(-2),
                MenuItem::make()
                    ->label('Lihat Situs')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(url('/'), true)
                    ->sort(5),
            ])
            ->renderHook(
                PanelsRenderHook::TOPBAR_END,
                fn () => view('filament.topbar-website-link')
            )
            ->renderHook(
                PanelsRenderHook::USER_MENU_BEFORE,
                fn () => view('filament.topbar-user-context')
            )
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): HtmlString => new HtmlString(
                    '<meta name="robots" content="noindex,nofollow">'
                )
            )
            ->discoverResources(
                in: app_path('Filament/Resources'),
                for: 'App\\Filament\\Resources'
            )
            ->discoverPages(
                in: app_path('Filament/Pages'),
                for: 'App\\Filament\\Pages'
            )
            ->discoverWidgets(
                in: app_path('Filament/Widgets'),
                for: 'App\\Filament\\Widgets'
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
            ])
            ->middleware([UseIndonesianLocale::class], isPersistent: true)
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
