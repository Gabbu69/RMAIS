<?php

use App\Http\Controllers\Admin\MarketSourceController;
use App\Http\Controllers\Admin\PriceRecordController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RiceVarietyController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FarmerDecisionController;
use App\Http\Controllers\FarmerSaleOutcomeController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MarketController;
use App\Http\Controllers\PlantingPlannerController;
use App\Http\Controllers\RoleDashboardController;
use App\Http\Controllers\SuperAdmin\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login')->name('login.store');
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:registration')->name('register.store');
    Route::get('/forgot-password', [ForgotPasswordController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'store'])->middleware('throttle:password-recovery')->name('password.email');
    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [ResetPasswordController::class, 'store'])->middleware('throttle:password-recovery')->name('password.update');
});

Route::post('/logout', LogoutController::class)->middleware('auth')->name('logout');
Route::post('/language', LocaleController::class)->name('language.update');

Route::view('/onboarding', 'pages.onboarding', [
    'title' => 'Welcome',
    'location' => "M'lang, North Cotabato",
])->name('onboarding');

Route::get('/', [MarketController::class, 'home'])->name('home');
Route::get('/prices', [MarketController::class, 'prices'])->name('prices');
Route::get('/advisor', [MarketController::class, 'advisor'])->name('advisor');
Route::get('/offline-market', [MarketController::class, 'offlineSnapshot'])->name('offline-market');
Route::get('/sell-calculator', FarmerDecisionController::class)->name('sell-calculator');
Route::get('/planting-planner', PlantingPlannerController::class)->name('planting-planner');

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/settings', [RoleDashboardController::class, 'settings'])->name('settings');

    Route::middleware('role:farmer')->group(function () {
        Route::get('/farmer/dashboard', [RoleDashboardController::class, 'farmer'])->name('farmer.dashboard');
        Route::post('/farmer/decisions', [FarmerDecisionController::class, 'store'])->name('farmer.decisions.store');
        Route::patch('/farmer/decisions/{farmerDecision}/research-consent', [FarmerDecisionController::class, 'withdrawResearchConsent'])
            ->name('farmer.decisions.research-consent.withdraw');
        Route::post('/planting-planner', [PlantingPlannerController::class, 'store'])->name('planting-planner.store');
        Route::get('/farmer/sale-outcomes', [FarmerSaleOutcomeController::class, 'index'])->name('farmer.outcomes.index');
        Route::post('/farmer/sale-outcomes', [FarmerSaleOutcomeController::class, 'store'])->name('farmer.outcomes.store');
        Route::patch('/farmer/sale-outcomes/{farmerSaleOutcome}/void', [FarmerSaleOutcomeController::class, 'voidOutcome'])
            ->name('farmer.outcomes.void');
    });

    Route::middleware('role:rice_trader')->group(function () {
        Route::get('/trader/dashboard', [RoleDashboardController::class, 'trader'])->name('trader.dashboard');
    });

    Route::middleware('role:consumer')->group(function () {
        Route::get('/consumer/dashboard', [RoleDashboardController::class, 'consumer'])->name('consumer.dashboard');
        Route::get('/consumer-comparison', [MarketController::class, 'comparison'])->name('consumer-comparison');
    });

    Route::middleware('role:admin')->group(function () {
        Route::get('/admin/dashboard', [RoleDashboardController::class, 'admin'])->name('admin.dashboard');
    });

    Route::middleware('role:super_admin')->group(function () {
        Route::get('/super-admin/dashboard', [RoleDashboardController::class, 'superAdmin'])->name('super-admin.dashboard');
        Route::get('/super-admin/users', [UserController::class, 'index'])->name('super-admin.users.index');
        Route::put('/super-admin/users/{user}', [UserController::class, 'update'])->name('super-admin.users.update');
        Route::post('/super-admin/users/{user}/password-reset', [UserController::class, 'sendPasswordReset'])
            ->middleware('throttle:password-recovery')
            ->name('super-admin.users.password-reset');
    });

    Route::middleware('role:admin,super_admin')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::resource('price-records', PriceRecordController::class)
                ->parameters(['price-records' => 'priceRecord']);
            Route::post('/price-records/{priceRecord}/verify', [PriceRecordController::class, 'verify'])
                ->name('price-records.verify');
            Route::post('/price-records/{priceRecord}/reject', [PriceRecordController::class, 'reject'])
                ->name('price-records.reject');
            Route::resource('sources', MarketSourceController::class)
                ->parameters(['sources' => 'marketSource'])
                ->except(['show', 'destroy']);
            Route::resource('varieties', RiceVarietyController::class)
                ->parameters(['varieties' => 'riceVariety'])
                ->except(['show', 'destroy']);
            Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
            Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');
        });
});
