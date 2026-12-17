<?php

namespace App\Http\Controllers;

use App\Enums\CampaignStatus;
use App\Models\AuditLog;
use App\Models\Campaign;
use App\Services\Analytics\MetricAnalyticsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CampaignController extends Controller
{
    public function __construct(private readonly MetricAnalyticsService $analytics) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Campaign::class);

        $campaigns = Campaign::query()
            ->with('creator:id,name')
            ->when($request->filled('search'), function ($q) use ($request): void {
                $search = trim((string) $request->query('search'));
                $q->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->orderByDesc('created_at')
            ->paginate(12)
            ->withQueryString();

        $performanceByCampaign = $this->analytics->getCampaignPerformance()->keyBy(fn (array $row) => $row['campaign']->id);

        return view('campaigns.index', [
            'campaigns' => $campaigns,
            'performanceByCampaign' => $performanceByCampaign,
            'statuses' => CampaignStatus::cases(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Campaign::class);

        return view('campaigns.create', [
            'statuses' => CampaignStatus::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Campaign::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'status' => ['required', Rule::enum(CampaignStatus::class)],
        ]);

        $campaign = Campaign::create([
            ...$validated,
            'created_by' => $request->user()->id,
        ]);

        AuditLog::record('campaign.created', $campaign, ['name' => $campaign->name]);

        return redirect()->route('campaigns.show', $campaign)
            ->with('status', "Campaign \"{$campaign->name}\" berhasil dibuat.");
    }

    public function show(Campaign $campaign): View
    {
        $this->authorize('view', $campaign);

        $campaign->load(['creator:id,name']);

        $filters = ['campaign_id' => $campaign->id];
        $summary = $this->analytics->getSummaryMetrics($filters);
        $platformComparison = $this->analytics->getPlatformComparison($filters);
        $timeSeries = $this->analytics->getPerformanceTimeSeries('daily', $filters);

        $contents = $campaign->contents()
            ->with(['latestMetric', 'socialAccount:id,account_name,platform'])
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(15);

        return view('campaigns.show', [
            'campaign' => $campaign,
            'summary' => $summary,
            'platformComparison' => $platformComparison,
            'timeSeries' => $timeSeries,
            'contents' => $contents,
        ]);
    }

    public function edit(Campaign $campaign): View
    {
        $this->authorize('update', $campaign);

        return view('campaigns.edit', [
            'campaign' => $campaign,
            'statuses' => CampaignStatus::cases(),
        ]);
    }

    public function update(Request $request, Campaign $campaign): RedirectResponse
    {
        $this->authorize('update', $campaign);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'status' => ['required', Rule::enum(CampaignStatus::class)],
        ]);

        $campaign->update($validated);
        AuditLog::record('campaign.updated', $campaign, ['name' => $campaign->name]);

        return redirect()->route('campaigns.show', $campaign)
            ->with('status', "Campaign \"{$campaign->name}\" berhasil diperbarui.");
    }

    public function destroy(Campaign $campaign): RedirectResponse
    {
        $this->authorize('delete', $campaign);

        $name = $campaign->name;
        AuditLog::record('campaign.deleted', $campaign, ['name' => $name]);
        $campaign->delete();

        return redirect()->route('campaigns.index')
            ->with('status', "Campaign \"{$name}\" berhasil dihapus.");
    }
}
