<?php

namespace App\Providers\Filament;

use App\Filament\Pages\LiveDispatchRoom;
use App\Filament\Widgets\FleetStatusChart;
use App\Filament\Widgets\LatestOrdersWidget;
use App\Filament\Widgets\OrdersCashChart;
use App\Filament\Widgets\SareeStatsOverview;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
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
use Illuminate\Support\Facades\Blade;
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
            ->darkMode(false)
            ->brandName('سريع - سريع ما بضيع')
            ->brandLogo(fn () => view('filament.components.saree-brand-logo'))
            ->brandLogoHeight('2.75rem')
            ->font('Cairo')
            ->colors([
                'primary' => [
                    50 => '#FFF1F2',
                    100 => '#FFE4E6',
                    200 => '#FECDD3',
                    300 => '#FDA4AF',
                    400 => '#FB7185',
                    500 => '#F43F5E',
                    600 => '#E11D48', // الأحمر الرسمي لمنصة سريع
                    700 => '#BE123C',
                    800 => '#9F1239',
                    900 => '#881337',
                    950 => '#4C0519',
                ],
                'danger' => Color::Red,
                'success' => Color::Emerald,
                'warning' => Color::Amber,
                'info' => Color::Sky,
            ])
            ->sidebarCollapsibleOnDesktop()
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Dashboard::class,
                LiveDispatchRoom::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
                SareeStatsOverview::class,
                OrdersCashChart::class,
                FleetStatusChart::class,
                LatestOrdersWidget::class,
            ])
            ->plugins([
                FilamentShieldPlugin::make(),
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): string => Blade::render(<<<'HTML'
                    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
                    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
                    <style>
                        html, body {
                            direction: rtl;
                            font-family: 'Cairo', sans-serif !important;
                            background-color: #F8FAFC !important;
                        }

                        /* تنسيق الشعار الرسمي ومنع التداخل في صفحة الدخول والقائمة */
                        .saree-brand-container {
                            display: inline-flex;
                            align-items: center;
                            gap: 10px;
                            user-select: none;
                        }
                        .saree-brand-icon {
                            width: 40px;
                            height: 40px;
                            border-radius: 12px;
                            background: linear-gradient(135deg, #E11D48 0%, #BE123C 100%);
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            box-shadow: 0 4px 12px rgba(225, 29, 72, 0.28);
                            flex-shrink: 0;
                        }
                        .saree-brand-icon svg {
                            animation: sareeScooterMove 1.6s ease-in-out infinite;
                        }
                        @keyframes sareeScooterMove {
                            0%, 100% { transform: translateX(0px); }
                            50% { transform: translateX(-3px); }
                        }
                        .saree-brand-text {
                            display: flex;
                            flex-direction: column;
                            text-align: right;
                            line-height: 1.2;
                        }
                        .saree-brand-title-row {
                            display: flex;
                            align-items: center;
                            gap: 6px;
                        }
                        .saree-brand-name {
                            font-size: 1.25rem;
                            font-weight: 900;
                            color: #E11D48;
                        }
                        .saree-brand-badge {
                            background: #E11D48;
                            color: #FFFFFF;
                            font-size: 0.65rem;
                            font-weight: 800;
                            padding: 2px 6px;
                            border-radius: 6px;
                        }
                        .saree-brand-tagline {
                            font-size: 0.72rem;
                            font-weight: 600;
                            color: #64748B;
                        }

                        /* تجميل صفحة تسجيل الدخول */
                        .fi-simple-layout {
                            background: radial-gradient(circle at top right, #FFE4E6 0%, #FFF1F2 35%, #F8FAFC 100%) !important;
                        }
                        .fi-simple-main {
                            background: #FFFFFF !important;
                            border: 1px solid #FECDD3 !important;
                            border-radius: 20px !important;
                            box-shadow: 0 20px 40px -15px rgba(225, 29, 72, 0.12) !important;
                        }
                        .fi-simple-header {
                            margin-bottom: 1.25rem !important;
                        }

                        /* تجميل القائمة الجانبية والبطاقات */
                        .fi-sidebar {
                            background-color: #FFFFFF !important;
                            border-left: 1px solid #FFE4E6 !important;
                        }
                        .fi-topbar {
                            background-color: #FFFFFF !important;
                            border-bottom: 1px solid #F1F5F9 !important;
                        }

                        /* نظام التخطيط المخصص لغرفة العمليات الحية */
                        .saree-ops-wrapper {
                            display: flex;
                            flex-direction: column;
                            gap: 20px;
                        }
                        .saree-toolbar {
                            display: flex;
                            flex-wrap: wrap;
                            align-items: center;
                            justify-content: space-between;
                            gap: 16px;
                            background: #FFFFFF;
                            padding: 18px 22px;
                            border-radius: 16px;
                            border: 1px solid #FECDD3;
                            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
                        }
                        .saree-toolbar-info {
                            display: flex;
                            align-items: center;
                            gap: 14px;
                        }
                        .saree-toolbar-icon {
                            width: 44px;
                            height: 44px;
                            border-radius: 12px;
                            background: #FFF1F2;
                            color: #E11D48;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            font-size: 1.3rem;
                        }
                        .saree-toolbar-title {
                            font-size: 1rem;
                            font-weight: 800;
                            color: #0F172A;
                            margin: 0;
                        }
                        .saree-toolbar-sub {
                            font-size: 0.78rem;
                            color: #64748B;
                            margin: 2px 0 0 0;
                        }
                        .saree-mode-switcher {
                            display: inline-flex;
                            background: #F1F5F9;
                            padding: 5px;
                            border-radius: 12px;
                            gap: 4px;
                        }
                        .saree-mode-btn {
                            border: none;
                            padding: 9px 16px;
                            border-radius: 9px;
                            font-family: 'Cairo', sans-serif;
                            font-size: 0.82rem;
                            font-weight: 700;
                            cursor: pointer;
                            transition: all 0.2s ease;
                            background: transparent;
                            color: #475569;
                        }
                        .saree-mode-btn.active {
                            background: #E11D48;
                            color: #FFFFFF;
                            box-shadow: 0 4px 10px rgba(225, 29, 72, 0.25);
                        }
                        .saree-ops-grid {
                            display: grid;
                            grid-template-columns: 1.35fr 1fr;
                            gap: 20px;
                        }
                        @media (max-width: 1024px) {
                            .saree-ops-grid {
                                grid-template-columns: 1fr;
                            }
                        }
                        .saree-card {
                            background: #FFFFFF;
                            border-radius: 16px;
                            border: 1px solid #E2E8F0;
                            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
                            overflow: hidden;
                        }
                        .saree-card-header {
                            display: flex;
                            align-items: center;
                            justify-content: space-between;
                            padding: 14px 18px;
                            border-bottom: 1px solid #F1F5F9;
                            background: #FFFFFF;
                        }
                        .saree-card-title {
                            font-size: 0.92rem;
                            font-weight: 800;
                            color: #0F172A;
                            margin: 0;
                        }
                        .saree-legend {
                            display: flex;
                            align-items: center;
                            gap: 12px;
                            font-size: 0.75rem;
                            font-weight: 700;
                            color: #475569;
                        }
                        .saree-dot {
                            width: 9px;
                            height: 9px;
                            border-radius: 50%;
                            display: inline-block;
                            margin-left: 4px;
                        }
                        .saree-card-body {
                            padding: 16px 18px;
                        }
                        .saree-order-box {
                            background: #FFF1F2;
                            border: 1px solid #FECDD3;
                            border-radius: 12px;
                            padding: 14px;
                            margin-bottom: 12px;
                        }
                        .saree-order-top {
                            display: flex;
                            align-items: center;
                            justify-content: space-between;
                            margin-bottom: 8px;
                        }
                        .saree-cash-pill {
                            background: #E11D48;
                            color: #FFFFFF;
                            font-size: 0.75rem;
                            font-weight: 800;
                            padding: 3px 10px;
                            border-radius: 999px;
                        }
                        .saree-btn-primary {
                            background: #E11D48;
                            color: #FFFFFF;
                            border: none;
                            padding: 8px 14px;
                            border-radius: 9px;
                            font-family: 'Cairo', sans-serif;
                            font-size: 0.78rem;
                            font-weight: 700;
                            cursor: pointer;
                            flex: 1;
                        }
                        .saree-btn-primary:hover { background: #BE123C; }
                        .saree-btn-outline {
                            background: #FFFFFF;
                            color: #E11D48;
                            border: 1px solid #FDA4AF;
                            padding: 8px 12px;
                            border-radius: 9px;
                            font-family: 'Cairo', sans-serif;
                            font-size: 0.78rem;
                            font-weight: 700;
                            cursor: pointer;
                        }
                        .saree-fleet-table {
                            width: 100%;
                            border-collapse: collapse;
                            font-size: 0.82rem;
                        }
                        .saree-fleet-table th {
                            background: #F8FAFC;
                            color: #475569;
                            font-weight: 800;
                            text-align: right;
                            padding: 10px 14px;
                            border-bottom: 1px solid #E2E8F0;
                        }
                        .saree-fleet-table td {
                            padding: 10px 14px;
                            border-bottom: 1px solid #F1F5F9;
                            color: #1E293B;
                        }
                        .saree-progress-bg {
                            width: 100%;
                            height: 7px;
                            background: #E2E8F0;
                            border-radius: 999px;
                            overflow: hidden;
                            margin-top: 4px;
                        }
                        .saree-modal-backdrop {
                            position: fixed;
                            inset: 0;
                            background: rgba(15, 23, 42, 0.55);
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            z-index: 9999;
                            padding: 16px;
                        }
                        .saree-modal-box {
                            background: #FFFFFF;
                            border-radius: 18px;
                            max-width: 500px;
                            width: 100%;
                            padding: 20px;
                            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
                        }
                    </style>
                HTML)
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
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}