<?php

namespace App\Http\Controllers;

use App\Enums\Platform;
use App\Enums\SocialAccountStatus;
use App\Enums\SyncLogStatus;
use App\Enums\SyncStatus;
use App\Jobs\SyncContentMetricsJob;
use App\Models\AuditLog;
use App\Models\Campaign;
use App\Models\Content;
use App\Models\SocialAccount;
use App\Models\SyncLog;
use App\Services\Analytics\MetricAnalyticsService;
use App\Services\SocialMedia\ContentSyncService;
use App\Services\SocialMedia\SocialMediaFactory;
use App\Services\SocialMedia\UrlPlatformDetector;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class ContentController extends Controller
{
    public function __construct(
        private readonly UrlPlatformDetector $detector,
        private readonly SocialMediaFactory $socialFactory,
        private readonly ContentSyncService $syncService,
        private readonly MetricAnalyticsService $analytics,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Content::class);

        $query = Content::query()
            ->with(['campaign:id,name', 'socialAccount:id,account_name,platform', 'latestMetric', 'user:id,name']);

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('post_url', 'like', "%{$search}%")
                    ->orWhere('external_id', 'like', "%{$search}%");
            });
        }

        if ($platform = $request->query('platform')) {
            $query->where('platform', $platform);
        }

        if ($campaignId = $request->query('campaign_id')) {
            $query->where('campaign_id', $campaignId);
        }

        if ($status = $request->query('sync_status')) {
            $query->where('sync_status', $status);
        }

        if ($startDate = $request->query('start_date')) {
            $query->whereDate('published_at', '>=', $startDate);
        }

        if ($endDate = $request->query('end_date')) {
            $query->whereDate('published_at', '<=', $endDate);
        }

        $contents = $query->orderByDesc('created_at')->paginate(15)->withQueryString();

        return view('contents.index', [
            'contents' => $contents,
            'platforms' => Platform::cases(),
            'campaigns' => Campaign::query()->orderBy('name')->get(['id', 'name']),
            'syncStatuses' => SyncStatus::cases(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Content::class);

        return view('contents.create', [
            'platforms' => Platform::cases(),
            'campaigns' => Campaign::query()->orderBy('name')->get(['id', 'name']),
            'connectedAccounts' => SocialAccount::query()
                ->where('status', SocialAccountStatus::Connected->value)
                ->orderBy('platform')
                ->get(['id', 'platform', 'account_name', 'username']),
        ]);
    }

    public function detectUrl(Request $request): JsonResponse
    {
        $url = (string) $request->input('post_url', '');

        try {
            $detected = $this->detector->detect($url);
            $platform = $detected['platform'];
            $externalId = $detected['external_id'];

            $account = SocialAccount::query()
                ->where('platform', $platform->value)
                ->where('status', SocialAccountStatus::Connected->value)
                ->first(['id', 'account_name', 'username']);

            $service = $this->socialFactory->make($platform);

            $duplicate = $externalId
                ? Content::query()
                    ->where('platform', $platform->value)
                    ->where('external_id', $externalId)
                    ->exists()
                : false;

            return response()->json([
                'valid' => true,
                'platform' => $platform->value,
                'platform_label' => $platform->label(),
                'external_id' => $externalId,
                'warning' => $detected['warning'],
                'configured' => $service->isConfigured(),
                'connected_account' => $account?->account_name,
                'duplicate' => $duplicate,
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'valid' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Content::class);

        $validated = $request->validate([
            'post_url' => ['required', 'url', 'max:1000'],
            'title' => ['required', 'string', 'max:255'],
            'platform' => ['nullable', Rule::enum(Platform::class)],
            'campaign_id' => ['nullable', 'exists:campaigns,id'],
            'social_account_id' => ['nullable', 'exists:social_accounts,id'],
            'description' => ['nullable', 'string', 'max:5000'],
            'published_at' => ['nullable', 'date'],
        ]);

        try {
            $detected = $this->detector->detect($validated['post_url']);
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['post_url' => $e->getMessage()]);
        }

        /** @var Platform $platform */
        $platform = $detected['platform'];
        $externalId = $detected['external_id'];

        if (! empty($validated['platform']) && $validated['platform'] !== $platform->value) {
            return back()->withInput()->withErrors([
                'platform' => "URL terdeteksi sebagai {$platform->label()}, tidak cocok dengan pilihan platform.",
            ]);
        }

        // Duplicate prevention by (platform, external_id) or identical post_url
        if ($externalId !== null) {
            $existing = Content::query()
                ->where('platform', $platform->value)
                ->where('external_id', $externalId)
                ->first();

            if ($existing) {
                return back()->withInput()->withErrors([
                    'post_url' => "Konten {$platform->label()} dengan ID {$externalId} sudah terdaftar (\"{$existing->title}\").",
                ]);
            }
        } elseif (Content::query()->where('post_url', $detected['normalized_url'])->exists()) {
            return back()->withInput()->withErrors([
                'post_url' => 'URL konten ini sudah terdaftar sebelumnya.',
            ]);
        }

        // Locate matching connected social account for this platform
        $socialAccount = null;
        if (! empty($validated['social_account_id'])) {
            $socialAccount = SocialAccount::query()
                ->where('id', $validated['social_account_id'])
                ->where('platform', $platform->value)
                ->where('status', SocialAccountStatus::Connected->value)
                ->whereHas('socialConnection')
                ->first();
        } else {
            $socialAccount = SocialAccount::query()
                ->where('platform', $platform->value)
                ->where('status', SocialAccountStatus::Connected->value)
                ->whereHas('socialConnection')
                ->first();
        }

        $service = $this->socialFactory->make($platform);
        $canSync = $service->isConfigured()
            && $externalId !== null
            && (! $service->requiresConnectedAccount() || $socialAccount !== null);

        $content = DB::transaction(function () use ($validated, $request, $platform, $externalId, $detected, $socialAccount, $canSync, $service): Content {
            $initialStatus = SyncStatus::Pending;
            $initialError = $detected['warning'];

            if (! $service->isConfigured()) {
                $initialStatus = SyncStatus::NotConfigured;
                $initialError = "Integrasi {$platform->label()} belum dikonfigurasi pada environment.";
            } elseif ($externalId === null) {
                $initialStatus = SyncStatus::Unsupported;
                $initialError ??= 'ID konten tidak dapat diekstrak dari URL ini.';
            } elseif ($service->requiresConnectedAccount() && $socialAccount === null) {
                $initialStatus = SyncStatus::NotConfigured;
                $initialError = "Hubungkan akun {$platform->label()} di menu Akun Media Sosial agar statistik dapat diambil.";
            }

            $content = Content::create([
                'user_id' => $request->user()->id,
                'campaign_id' => $validated['campaign_id'] ?? null,
                'social_account_id' => $socialAccount?->id,
                'platform' => $platform,
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'post_url' => $detected['normalized_url'],
                'external_id' => $externalId,
                'published_at' => $validated['published_at'] ?? null,
                'sync_status' => $initialStatus,
                'sync_error' => $initialError,
            ]);

            if (! $canSync) {
                SyncLog::create([
                    'content_id' => $content->id,
                    'social_account_id' => $socialAccount?->id,
                    'trigger_type' => 'initial',
                    'status' => $initialStatus === SyncStatus::NotConfigured
                        ? SyncLogStatus::NotConfigured
                        : SyncLogStatus::Failed,
                    'error_message' => $initialError,
                    'synced_at' => now(),
                ]);
            }

            return $content;
        });

        AuditLog::record('content.created', $content, [
            'platform' => $platform->value,
            'external_id' => $externalId,
        ]);

        if ($canSync) {
            SyncContentMetricsJob::dispatch($content->id, 'initial');

            return redirect()->route('contents.show', $content)
                ->with('status', 'Konten berhasil ditambahkan dan dijadwalkan untuk sinkronisasi metrik.');
        }

        return redirect()->route('contents.show', $content)
            ->with('warning', $content->sync_error ?: 'Konten ditambahkan, namun sinkronisasi API belum dapat dijalankan.');
    }

    public function show(Content $content): View
    {
        $this->authorize('view', $content);

        $content->load([
            'user:id,name',
            'campaign:id,name,status',
            'socialAccount:id,account_name,username,platform,status',
            'latestMetric',
        ]);

        $snapshots = $content->metrics()->limit(30)->get();
        $growth = $this->analytics->getContentGrowth($content);
        $syncLogs = $content->syncLogs()->limit(15)->get();

        $chartData = [
            'labels' => $snapshots->reverse()->map(fn ($m) => $m->recorded_at->format('d M H:i'))->values()->all(),
            'views' => $snapshots->reverse()->map(fn ($m) => $m->views ?? 0)->values()->all(),
            'likes' => $snapshots->reverse()->map(fn ($m) => $m->likes ?? 0)->values()->all(),
            'comments' => $snapshots->reverse()->map(fn ($m) => $m->comments ?? 0)->values()->all(),
            'shares' => $snapshots->reverse()->map(fn ($m) => $m->shares ?? 0)->values()->all(),
        ];

        return view('contents.show', [
            'content' => $content,
            'snapshots' => $snapshots,
            'growth' => $growth,
            'syncLogs' => $syncLogs,
            'chartData' => $chartData,
        ]);
    }

    public function edit(Content $content): View
    {
        $this->authorize('update', $content);

        return view('contents.edit', [
            'content' => $content,
            'campaigns' => Campaign::query()->orderBy('name')->get(['id', 'name']),
            'accounts' => SocialAccount::query()
                ->where('platform', $content->platform->value)
                ->orderBy('account_name')
                ->get(['id', 'account_name', 'username', 'status']),
        ]);
    }

    public function update(Request $request, Content $content): RedirectResponse
    {
        $this->authorize('update', $content);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'campaign_id' => ['nullable', 'exists:campaigns,id'],
            'social_account_id' => [
                'nullable',
                Rule::exists('social_accounts', 'id')->where('platform', $content->platform->value),
            ],
            'description' => ['nullable', 'string', 'max:5000'],
            'published_at' => ['nullable', 'date'],
        ]);

        $content->update($validated);
        AuditLog::record('content.updated', $content);

        return redirect()->route('contents.show', $content)
            ->with('status', 'Detail konten berhasil diperbarui.');
    }

    public function destroy(Content $content): RedirectResponse
    {
        $this->authorize('delete', $content);

        $title = $content->title;
        AuditLog::record('content.deleted', $content, ['title' => $title]);
        $content->delete();

        return redirect()->route('contents.index')
            ->with('status', "Konten \"{$title}\" berhasil dihapus.");
    }

    public function syncNow(Content $content): RedirectResponse
    {
        $this->authorize('sync', $content);

        $result = $this->syncService->sync($content, 'manual');

        if ($result->success) {
            return redirect()->route('contents.show', $content)
                ->with('status', 'Sinkronisasi metrik berhasil dan snapshot terbaru telah disimpan.');
        }

        return redirect()->route('contents.show', $content)
            ->with('warning', $result->errorMessage ?? 'Sinkronisasi metrik gagal.');
    }
}
