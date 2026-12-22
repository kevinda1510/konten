<?php

namespace App\Http\Controllers;

use App\Enums\Platform;
use App\Enums\SocialAccountStatus;
use App\Models\AuditLog;
use App\Models\SocialAccount;
use App\Services\SocialMedia\SocialMediaFactory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SocialAccountController extends Controller
{
    public function __construct(private readonly SocialMediaFactory $factory) {}

    public function index(): View
    {
        $accounts = SocialAccount::query()
            ->with(['socialConnection:id,social_account_id,expires_at,scopes,updated_at', 'user:id,name'])
            ->orderBy('platform')
            ->orderBy('account_name')
            ->get();

        $platformStatuses = collect(Platform::cases())->mapWithKeys(function (Platform $platform): array {
            $service = $this->factory->make($platform);

            return [
                $platform->value => [
                    'platform' => $platform,
                    'configured' => $service->isConfigured(),
                    'missing_keys' => $service->missingConfigKeys(),
                    'accounts' => collect(),
                ],
            ];
        })->all();

        foreach ($accounts as $account) {
            $platformStatuses[$account->platform->value]['accounts']->push($account);
        }

        return view('social-accounts.index', [
            'platformStatuses' => $platformStatuses,
            'accounts' => $accounts,
            'oauthPending' => (bool) request()->session()->get('social_oauth_state'),
        ]);
    }

    public function cancel(Request $request): RedirectResponse
    {
        $request->session()->forget([
            'social_oauth_state',
            'social_oauth_platform',
            'social_oauth_code_verifier',
        ]);

        return redirect()->route('social-accounts.index')
            ->with('status', 'Proses koneksi akun media sosial dibatalkan.');
    }

    public function redirect(Request $request, string $platform): RedirectResponse
    {
        $platformEnum = Platform::tryFrom($platform);
        if (! $platformEnum) {
            abort(404);
        }

        $service = $this->factory->make($platformEnum);

        if ($platformEnum === Platform::YouTube && ! $service->hasOAuthConfig()) {
            return redirect()->route('social-accounts.index')->withErrors([
                'oauth' => 'Konfigurasi Google OAuth (GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET, GOOGLE_REDIRECT_URI) belum lengkap pada file .env.',
            ]);
        }

        if (! $service->isConfigured()) {
            return redirect()->route('social-accounts.index')->withErrors([
                'oauth' => "Integrasi {$platformEnum->label()} berstatus Not Configured. Lengkapi konfigurasi: ".implode(', ', $service->missingConfigKeys()),
            ]);
        }

        $state = Str::random(40);
        $request->session()->put('social_oauth_state', $state);
        $request->session()->put('social_oauth_platform', $platformEnum->value);

        $codeChallenge = null;
        if ($platformEnum === Platform::TikTok) {
            $codeVerifier = Str::random(64);
            $request->session()->put('social_oauth_code_verifier', $codeVerifier);
            $codeChallenge = rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '=');
        }

        return redirect()->away($service->getAuthorizationUrl($state, $codeChallenge));
    }

    public function callback(Request $request, string $provider): RedirectResponse
    {
        $sessionState = (string) $request->session()->pull('social_oauth_state', '');
        $sessionPlatform = (string) $request->session()->pull('social_oauth_platform', '');
        $codeVerifier = (string) $request->session()->pull('social_oauth_code_verifier', '');
        $incomingState = (string) $request->query('state', '');

        if ($sessionState === '' || $incomingState === '' || ! hash_equals($sessionState, $incomingState)) {
            return redirect()->route('social-accounts.index')->withErrors([
                'oauth' => 'Validasi OAuth state gagal atau sesi telah kedaluwarsa. Silakan ulangi proses koneksi.',
            ]);
        }

        if ($request->filled('error')) {
            return redirect()->route('social-accounts.index')->withErrors([
                'oauth' => 'Otorisasi dibatalkan atau ditolak oleh platform: '.$request->query('error_description', $request->query('error')),
            ]);
        }

        $targetPlatformValue = $provider === 'meta' ? $sessionPlatform : $provider;
        $platformEnum = Platform::tryFrom($targetPlatformValue);
        if (! $platformEnum) {
            return redirect()->route('social-accounts.index')->withErrors([
                'oauth' => 'Platform OAuth tidak dikenali.',
            ]);
        }

        $code = (string) $request->query('code', '');
        if ($code === '') {
            return redirect()->route('social-accounts.index')->withErrors([
                'oauth' => 'Authorization code tidak ditemukan pada respons OAuth.',
            ]);
        }

        $service = $this->factory->make($platformEnum);
        $params = [];
        if ($platformEnum === Platform::TikTok) {
            if ($codeVerifier === '') {
                return redirect()->route('social-accounts.index')->withErrors([
                    'oauth' => 'Sesi PKCE TikTok hilang atau kedaluwarsa. Silakan ulangi proses koneksi.',
                ]);
            }

            $params['code_verifier'] = $codeVerifier;
        }

        $result = $service->authenticate($code, $params);

        if (! $result->success) {
            return redirect()->route('social-accounts.index')->withErrors([
                'oauth' => $result->errorMessage ?? 'Gagal menghubungkan akun media sosial.',
            ]);
        }

        $data = $result->data;

        $account = DB::transaction(function () use ($platformEnum, $data, $request): SocialAccount {
            $account = SocialAccount::updateOrCreate(
                [
                    'platform' => $platformEnum->value,
                    'external_account_id' => $data['external_account_id'],
                ],
                [
                    'user_id' => $request->user()->id,
                    'account_name' => $data['account_name'],
                    'username' => $data['username'] ?? null,
                    'avatar_url' => $data['avatar_url'] ?? null,
                    'status' => SocialAccountStatus::Connected,
                    'last_error' => null,
                ]
            );

            $account->socialConnection()->updateOrCreate(
                ['social_account_id' => $account->id],
                [
                    'access_token' => $data['access_token'],
                    'refresh_token' => $data['refresh_token'] ?? $account->socialConnection?->refresh_token,
                    'token_type' => $data['token_type'] ?? 'Bearer',
                    'expires_at' => $data['expires_at'] ?? null,
                    'scopes' => $data['scopes'] ?? [],
                    'metadata' => ['connected_via' => 'oauth'],
                ]
            );

            return $account;
        });

        AuditLog::record('social_account.connected', $account, [
            'platform' => $platformEnum->value,
            'account_name' => $account->account_name,
        ]);

        return redirect()->route('social-accounts.index')
            ->with('status', "Akun {$platformEnum->label()} ({$account->account_name}) berhasil dihubungkan.");
    }

    public function connectManual(Request $request, string $platform): RedirectResponse
    {
        $platformEnum = Platform::tryFrom($platform);
        if ($platformEnum !== Platform::TikTok) {
            abort(404);
        }

        $validated = $request->validate([
            'access_token' => ['required', 'string'],
            'refresh_token' => ['required', 'string'],
            'expires_in' => ['nullable', 'integer', 'min:60'],
        ]);

        try {
            $userResponse = Http::withToken($validated['access_token'])
                ->timeout(15)
                ->get('https://open.tiktokapis.com/v2/user/info/', [
                    'fields' => 'open_id,display_name,avatar_url,username',
                ]);
        } catch (\Illuminate\Http\Client\ConnectionException $exception) {
            return redirect()->route('social-accounts.index')->withErrors([
                'oauth' => 'Tidak dapat menghubungi TikTok API: '.$exception->getMessage(),
            ]);
        }

        if ($userResponse->failed()) {
            $body = $userResponse->json() ?? [];
            $message = data_get($body, 'error.message')
                ?? data_get($body, 'message')
                ?? 'Access token TikTok tidak valid.';

            return redirect()->route('social-accounts.index')->withErrors([
                'oauth' => 'Gagal memvalidasi token TikTok: '.$message,
            ]);
        }

        $user = data_get($userResponse->json(), 'data.user', []);
        $externalAccountId = $user['open_id'] ?? null;
        if (! is_string($externalAccountId) || $externalAccountId === '') {
            return redirect()->route('social-accounts.index')->withErrors([
                'oauth' => 'TikTok tidak mengembalikan open_id akun. Pastikan scope user.info.basic aktif.',
            ]);
        }

        $account = DB::transaction(function () use ($request, $platformEnum, $user, $externalAccountId, $validated): SocialAccount {
            $account = SocialAccount::updateOrCreate(
                [
                    'platform' => $platformEnum->value,
                    'external_account_id' => $externalAccountId,
                ],
                [
                    'user_id' => $request->user()->id,
                    'account_name' => $user['display_name'] ?? 'TikTok Manual',
                    'username' => ! empty($user['username']) ? '@'.$user['username'] : null,
                    'avatar_url' => $user['avatar_url'] ?? null,
                    'status' => SocialAccountStatus::Connected,
                    'last_error' => null,
                ]
            );

            $expiresIn = (int) ($validated['expires_in'] ?? 86400);
            $account->socialConnection()->updateOrCreate(
                ['social_account_id' => $account->id],
                [
                    'access_token' => $validated['access_token'],
                    'refresh_token' => $validated['refresh_token'],
                    'token_type' => 'Bearer',
                    'expires_at' => now()->addSeconds($expiresIn),
                    'scopes' => ['user.info.basic', 'video.list'],
                    'metadata' => ['connected_via' => 'manual'],
                ]
            );

            return $account;
        });

        AuditLog::record('social_account.connected', $account, [
            'platform' => $platformEnum->value,
            'account_name' => $account->account_name,
            'connected_via' => 'manual',
        ]);

        return redirect()->route('social-accounts.index')
            ->with('status', "Akun {$platformEnum->label()} ({$account->account_name}) berhasil dihubungkan secara manual.");
    }

    public function refresh(SocialAccount $socialAccount): RedirectResponse
    {
        $service = $this->factory->make($socialAccount->platform);
        $result = $service->refreshToken($socialAccount);

        if (! $result->success) {
            return redirect()->route('social-accounts.index')->withErrors([
                'oauth' => $result->errorMessage ?? 'Gagal memperbarui token akun.',
            ]);
        }

        AuditLog::record('social_account.token_refreshed', $socialAccount);

        return redirect()->route('social-accounts.index')
            ->with('status', "Token akun {$socialAccount->account_name} berhasil diperbarui.");
    }

    public function disconnect(SocialAccount $socialAccount): RedirectResponse
    {
        $service = $this->factory->make($socialAccount->platform);
        $service->disconnect($socialAccount);

        AuditLog::record('social_account.disconnected', $socialAccount, [
            'platform' => $socialAccount->platform->value,
        ]);

        return redirect()->route('social-accounts.index')
            ->with('status', "Koneksi akun {$socialAccount->account_name} berhasil diputuskan.");
    }
}
