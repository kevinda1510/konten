<?php

namespace App\Http\Controllers;

use App\Enums\SyncLogStatus;
use App\Models\SyncLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SyncLogController extends Controller
{
    public function index(Request $request): View
    {
        $query = SyncLog::query()
            ->with(['content:id,title,platform', 'socialAccount:id,account_name,platform'])
            ->orderByDesc('synced_at')
            ->orderByDesc('id');

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($trigger = $request->query('trigger_type')) {
            $query->where('trigger_type', $trigger);
        }

        $logs = $query->paginate(20)->withQueryString();

        return view('sync-logs.index', [
            'logs' => $logs,
            'statuses' => SyncLogStatus::cases(),
        ]);
    }
}
