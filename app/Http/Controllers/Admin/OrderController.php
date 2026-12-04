<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\CreateOrderRequest;
use App\Http\Requests\Admin\OrderActionRequest;
use App\Http\Requests\Admin\OrderFiltersRequest;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Service;
use App\Services\OrderQuery;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\WorkflowService;
use App\Support\BusinessTime;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class OrderController
{
    public function index(OrderFiltersRequest $request): View
    {
        return $this->listing($request->validated(), false);
    }

    public function history(OrderFiltersRequest $request): View
    {
        return $this->listing($request->validated(), true);
    }

    public function create(): View
    {
        Gate::authorize('create', Order::class);
        $services = Service::query()->orderBy('id')->get();
        $submissionUuid = Str::uuid()->toString();
        $customerFields = ['id', 'name', 'whatsapp_number'];
        $available = Customer::query()->whereNull('anonymized_at');
        $customers = (clone $available)->latest('updated_at')->latest('id')->limit(12)->get($customerFields);
        $oldCustomer = old('customer_id');
        if ((is_string($oldCustomer) || is_int($oldCustomer)) && ctype_digit((string) $oldCustomer)
            && ! $customers->contains('id', $oldCustomer)
        ) {
            $selected = $available->find($oldCustomer, $customerFields);
            if ($selected) {
                $customers->prepend($selected);
            }
        }
        $defaultEstimate = BusinessTime::now()->addDay()->setTime(17, 0);

        return view('admin.orders.create', compact('services', 'submissionUuid', 'customers', 'defaultEstimate'));
    }

    public function store(CreateOrderRequest $request, OrderService $service): RedirectResponse
    {
        $order = $service->create($request->validated(), $request->user()->id);

        return $this->updated($order, 'Order diterima. Nota dan label siap dicetak.');
    }

    public function show(Order $order): View
    {
        Gate::authorize('view', $order);
        $order->load([
            'customer', 'service', 'creator', 'completer', 'payment.receivedBy', 'statusHistories.updatedBy',
            'estimateHistories.updatedBy', 'noteHistories.updatedBy', 'notificationLogs',
        ]);
        $workflow = WorkflowService::stages($order->service->slug);
        $nextStatus = WorkflowService::nextStage($order->service->slug, $order->current_status);
        $canEdit = WorkflowService::inPreparation($order->current_status);
        $isReady = $order->current_status === WorkflowService::READY;
        $canPay = $isReady && $order->payment_status === WorkflowService::UNPAID && $order->payment === null;
        $canComplete = $isReady && $order->payment_status === WorkflowService::PAID && $order->payment?->amount === $order->total_price;

        return view('admin.orders.show', compact('order', 'workflow', 'nextStatus', 'canEdit', 'canPay', 'canComplete'));
    }

    public function advance(OrderActionRequest $request, Order $order, OrderService $service): RedirectResponse
    {
        $service->advance($order, $request->validated('target_status'), $request->user()->id);

        return $this->updated($order, 'Status laundry diperbarui.');
    }

    public function estimate(OrderActionRequest $request, Order $order, OrderService $service): RedirectResponse
    {
        $estimate = BusinessTime::local($request->validated('estimate_date'), $request->validated('estimate_time'))->utc();
        $service->updateEstimate($order, $estimate, $request->validated('reason'), $request->user()->id);

        return $this->updated($order, 'Estimasi selesai diperbarui.');
    }

    public function notes(OrderActionRequest $request, Order $order, OrderService $service): RedirectResponse
    {
        $service->updateNotes($order, $request->validated('special_notes'), $request->user()->id);

        return $this->updated($order, 'Catatan khusus diperbarui.');
    }

    public function payment(OrderActionRequest $request, Order $order, PaymentService $service): RedirectResponse
    {
        $service->record($order, (int) $request->validated('amount'), $request->user()->id);

        return $this->updated($order, 'Pembayaran dicatat. Konfirmasi pengambilan untuk menyelesaikan order.');
    }

    public function complete(OrderActionRequest $request, Order $order, PaymentService $service): RedirectResponse
    {
        $service->complete($order, $request->boolean('confirmed'), $request->user()->id);

        return $this->updated($order, 'Order selesai.');
    }

    private function listing(array $filters, bool $history): View
    {
        Gate::authorize('viewAny', Order::class);
        $all = ! $history && ($filters['scope'] ?? null) === 'all';
        $orders = OrderQuery::filtered($filters, $all ? null : $history)->paginate(15)->withQueryString();
        $services = Service::query()->orderBy('id')->get();
        $statuses = $all
            ? [...WorkflowService::ACTIVE_STAGES, WorkflowService::COMPLETED]
            : ($history ? [WorkflowService::COMPLETED] : WorkflowService::ACTIVE_STAGES);

        return view('admin.orders.index', compact('orders', 'services', 'statuses', 'history', 'all'));
    }

    private function updated(Order $order, string $message): RedirectResponse
    {
        return redirect()->route('admin.orders.show', $order)->with('success', $message);
    }
}
