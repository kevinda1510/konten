<?php

namespace App\Providers;

use App\Enums\SocialAccountStatus;
use App\Enums\SyncLogStatus;
use App\Models\Campaign;
use App\Models\Content;
use App\Models\SocialAccount;
use App\Models\SyncLog;
use App\Models\User;
use App\Policies\CampaignPolicy;
use App\Policies\ContentPolicy;
use App\Policies\UserPolicy;
use Carbon\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Carbon::setLocale(config('app.locale', 'id'));

        Gate::policy(Content::class, ContentPolicy::class);
        Gate::policy(Campaign::class, CampaignPolicy::class);
        Gate::policy(User::class, UserPolicy::class);

        View::composer('layouts.app', function ($view): void {
            if (! auth()->check() || ! Schema::hasTable('sync_logs') || ! Schema::hasTable('social_accounts')) {
                $view->with('navNotifications', collect());
                $view->with('navNotificationCount', 0);

                return;
            }

            $recentFailures = SyncLog::query()
                ->with('content:id,title,platform')
                ->where('status', '!=', SyncLogStatus::Success->value)
                ->where('synced_at', '>=', now()->subDays(3))
                ->orderByDesc('synced_at')
                ->limit(5)
                ->get()
                ->map(fn (SyncLog $log): array => [
                    'type' => 'sync_error',
                    'title' => $log->content?->title ?? 'Sinkronisasi Sistem',
                    'message' => $log->error_message ?: $log->status->label(),
                    'time' => $log->synced_at?->diffForHumans(),
                    'url' => $log->content_id ? route('contents.show', $log->content_id) : route('sync-logs.index'),
                ]);

            $tokenAlerts = SocialAccount::query()
                ->with('socialConnection:id,social_account_id,expires_at')
                ->whereIn('status', [SocialAccountStatus::Expired->value, SocialAccountStatus::Error->value])
                ->orWhereHas('socialConnection', function ($q): void {
                    $q->whereNotNull('expires_at')
                        ->where('expires_at', '<=', now()->addDays(7));
                })
                ->limit(5)
                ->get()
                ->map(fn (SocialAccount $acc): array => [
                    'type' => 'token_alert',
                    'title' => $acc->account_name.' ('.$acc->platform->label().')',
                    'message' => $acc->isTokenExpired()
                        ? 'Token akses telah kedaluwarsa. Perlu hubungkan ulang.'
                        : ($acc->last_error ?: 'Token akan segera kedaluwarsa.'),
                    'time' => $acc->socialConnection?->expires_at?->diffForHumans() ?? 'Perlu perhatian',
                    'url' => auth()->user()?->isAdmin() ? route('social-accounts.index') : route('dashboard'),
                ]);

            $notifications = $tokenAlerts->concat($recentFailures)->take(8)->values();

            $view->with('navNotifications', $notifications);
            $view->with('navNotificationCount', $notifications->count());
        });
    }
}
