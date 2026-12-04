<?php

namespace App\Http\Controllers\Admin;

use App\Models\Order;
use App\Services\OrderQuery;
use App\Services\WorkflowService;
use App\Support\BusinessTime;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController
{
    public function __invoke(): View
    {
        Gate::authorize('viewAny', Order::class);
        [$start, $end] = BusinessTime::todayBounds();
        $stageCounts = Order::query()->whereIn('current_status', WorkflowService::ACTIVE_STAGES)
            ->selectRaw('current_status, count(*) as aggregate')
            ->groupBy('current_status')->pluck('aggregate', 'current_status');
        $stats = [
            'received' => Order::query()->where('created_at', '>=', $start)->where('created_at', '<', $end)->count(),
            'processing' => $stageCounts->only(WorkflowService::PROCESSING_STAGES)->sum(),
            'ready' => $stageCounts->get(WorkflowService::READY, 0),
            'completed' => Order::query()->where('current_status', WorkflowService::COMPLETED)
                ->where('completed_at', '>=', $start)->where('completed_at', '<', $end)->count(),
        ];
        $waiting = Order::query()->with(['customer', 'service'])->where('current_status', WorkflowService::READY)
            ->orderBy('ready_at')->orderBy('id')->limit(6)->get();
        $overdue = OrderQuery::filtered(['overdue' => true], false)->reorder('estimated_completion_at')->orderBy('id')->limit(6)->get();
        $recent = OrderQuery::filtered([])->limit(6)->get();
        $stageCounts = array_replace(array_fill_keys(WorkflowService::ACTIVE_STAGES, 0), $stageCounts->all());

        return view('admin.dashboard', compact('stats', 'stageCounts', 'waiting', 'overdue', 'recent'));
    }
}
