<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Service;
use App\Services\OrderQuery;
use App\Services\WorkflowService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Order::class);
        $statuses = [...WorkflowService::ACTIVE_STAGES, WorkflowService::COMPLETED];
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in($statuses)],
            'service' => ['nullable', 'integer', Rule::exists(Service::class, 'id')],
        ]);
        $orders = OrderQuery::filtered($filters)->paginate(15)->withQueryString();
        $services = Service::query()->orderBy('id')->get(['id', 'name']);

        return view('owner.orders', compact('filters', 'orders', 'services', 'statuses'));
    }

    public function show(Order $order): View
    {
        Gate::authorize('view', $order);
        $order->load(['customer', 'service', 'payment', 'statusHistories']);
        $workflow = WorkflowService::stages($order->service->slug);
        $history = $order->statusHistories->keyBy('new_status');

        return view('owner.order', compact('order', 'workflow', 'history'));
    }
}
