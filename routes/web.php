<?php

use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\CampaignController;
use App\Http\Controllers\ContentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SocialAccountController;
use App\Http\Controllers\SyncLogController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

// Authentication Routes
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.store');

    Route::get('/forgot-password', [PasswordResetController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLinkEmail'])
        ->middleware('throttle:6,1')
        ->name('password.email');

    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');
});

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Profile & Password
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // Content Management
    Route::post('/contents/detect-url', [ContentController::class, 'detectUrl'])->name('contents.detect-url');
    Route::post('/contents/{content}/sync', [ContentController::class, 'syncNow'])->name('contents.sync');
    Route::resource('contents', ContentController::class);

    // Campaign Management (RBAC enforced via CampaignPolicy in controller + Admin middleware on writes)
    Route::get('/campaigns', [CampaignController::class, 'index'])->name('campaigns.index');
    Route::middleware('role:admin')->group(function (): void {
        Route::get('/campaigns/create', [CampaignController::class, 'create'])->name('campaigns.create');
        Route::post('/campaigns', [CampaignController::class, 'store'])->name('campaigns.store');
        Route::get('/campaigns/{campaign}/edit', [CampaignController::class, 'edit'])->name('campaigns.edit');
        Route::put('/campaigns/{campaign}', [CampaignController::class, 'update'])->name('campaigns.update');
        Route::delete('/campaigns/{campaign}', [CampaignController::class, 'destroy'])->name('campaigns.destroy');
    });
    Route::get('/campaigns/{campaign}', [CampaignController::class, 'show'])->name('campaigns.show');

    // Analytics & Reports
    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export/excel', [ReportController::class, 'exportExcel'])->name('reports.excel');
    Route::get('/reports/export/pdf', [ReportController::class, 'exportPdf'])->name('reports.pdf');

    // Sync Monitoring
    Route::get('/sync-logs', [SyncLogController::class, 'index'])->name('sync-logs.index');

    // Admin-only Routes: Social Media Accounts & User Management
    Route::middleware('role:admin')->group(function (): void {
        Route::get('/social-accounts', [SocialAccountController::class, 'index'])->name('social-accounts.index');
        Route::get('/social-accounts/connect/{platform}', [SocialAccountController::class, 'redirect'])->name('social-accounts.redirect');
        Route::get('/social-accounts/callback/{provider}', [SocialAccountController::class, 'callback'])->name('social-accounts.callback');
        Route::post('/social-accounts/manual/{platform}', [SocialAccountController::class, 'connectManual'])->name('social-accounts.manual');
        Route::post('/social-accounts/cancel-oauth', [SocialAccountController::class, 'cancel'])->name('social-accounts.cancel-oauth');
        Route::post('/social-accounts/{socialAccount}/refresh', [SocialAccountController::class, 'refresh'])->name('social-accounts.refresh');
        Route::post('/social-accounts/{socialAccount}/disconnect', [SocialAccountController::class, 'disconnect'])->name('social-accounts.disconnect');

        Route::resource('users', UserManagementController::class)->except(['show']);
    });
});
