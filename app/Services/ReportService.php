<?php

namespace App\Services;

use App\Models\Service;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class ReportService
{
    public function period(array $input): array
    {
        $timezone = config('app.business_timezone', 'Asia/Jakarta');
        $today = CarbonImmutable::today($timezone);
        $period = $input['period'];
        $start = match ($period) {
            'today' => $today,
            'week' => $today->startOfWeek(CarbonImmutable::MONDAY),
            'range' => CarbonImmutable::parse($input['from'], $timezone)->startOfDay(),
            default => $today->startOfMonth(),
        };
        $end = $period === 'range'
            ? CarbonImmutable::parse($input['to'], $timezone)->startOfDay()
            : $today;

        return [
            'period' => $period,
            'from' => $start->toDateString(),
            'to' => $end->toDateString(),
            'start' => $start->utc(),
            'end' => $end->addDay()->utc(),
            'service' => isset($input['service']) ? (int) $input['service'] : null,
        ];
    }

    public function orderRows(array $period): Builder
    {
        return $this->ordersInPeriod($period)
            ->join('services', 'services.id', '=', 'orders.service_id')
            ->select([
                'orders.id as row_id',
                'orders.order_code',
                'orders.created_at',
                'services.name as service_name',
                'orders.weight_kg',
                'orders.price_per_kg',
                'orders.total_price',
                'orders.current_status',
                'orders.payment_status',
            ]);
    }

    public function paymentRows(array $period): Builder
    {
        return $this->paymentsInPeriod($period)
            ->join('services', 'services.id', '=', 'orders.service_id')
            ->select([
                'payments.id as row_id',
                'orders.order_code',
                'orders.created_at',
                'services.name as service_name',
                'payments.amount',
                'payments.paid_at',
            ]);
    }

    public function summary(array $period): array
    {
        $orderStatistics = $this->ordersInPeriod($period)
            ->selectRaw('COUNT(*) AS total, COALESCE(SUM(current_status = ?), 0) AS completed, COALESCE(SUM(weight_kg), 0) AS weight', [WorkflowService::COMPLETED])
            ->first();

        $paymentStatistics = $this->paymentsInPeriod($period)
            ->selectRaw('COUNT(*) AS paid, COALESCE(SUM(payments.amount), 0) AS revenue')
            ->first();

        $serviceOrders = $this->ordersInPeriod($period)
            ->selectRaw('orders.service_id, COUNT(*) AS volume, SUM(weight_kg) AS weight')
            ->groupBy('orders.service_id')->get()->keyBy('service_id');

        $servicePayments = $this->paymentsInPeriod($period)
            ->selectRaw('orders.service_id, COUNT(*) AS paid, SUM(payments.amount) AS revenue')
            ->groupBy('orders.service_id')->get()->keyBy('service_id');

        $serviceSummaries = Service::query()
            ->when($period['service'], fn ($query, $service) => $query->whereKey($service))
            ->orderBy('id')->get(['id', 'name'])
            ->map(fn (Service $service) => [
                'name' => $service->name,
                'volume' => (int) ($serviceOrders[$service->id]->volume ?? 0),
                'weight' => $serviceOrders[$service->id]->weight ?? '0.00',
                'paid' => (int) ($servicePayments[$service->id]->paid ?? 0),
                'revenue' => (int) ($servicePayments[$service->id]->revenue ?? 0),
            ])->all();

        $revenue = (int) $paymentStatistics->revenue;
        $paid = (int) $paymentStatistics->paid;

        return [
            'orders' => (int) $orderStatistics->total,
            'completed' => (int) $orderStatistics->completed,
            'weight' => $orderStatistics->weight,
            'paid' => $paid,
            'revenue' => $revenue,
            'average' => $paid ? intdiv($revenue + intdiv($paid, 2), $paid) : 0,
            'services' => $serviceSummaries,
        ];
    }

    public function charts(array $period, array $summary): array
    {
        // Jakarta is UTC+07:00 and has no daylight saving adjustments.
        $orderDays = $this->ordersInPeriod($period)
            ->selectRaw('DATE(DATE_ADD(orders.created_at, INTERVAL 7 HOUR)) AS day, COUNT(*) AS volume')
            ->groupBy('day')->pluck('volume', 'day');

        $paymentDays = $this->paymentsInPeriod($period)
            ->selectRaw('DATE(DATE_ADD(payments.paid_at, INTERVAL 7 HOUR)) AS day, SUM(payments.amount) AS revenue')
            ->groupBy('day')->pluck('revenue', 'day');

        $days = $orderDays->keys()->merge($paymentDays->keys())->unique()->sort()->values();

        return [
            'days' => $days->all(),
            'volume' => $days->map(fn ($day) => (int) ($orderDays[$day] ?? 0))->all(),
            'revenue' => $days->map(fn ($day) => (int) ($paymentDays[$day] ?? 0))->all(),
            'services' => array_column($summary['services'], 'name'),
            'distribution' => array_column($summary['services'], 'volume'),
        ];
    }

    public static function date(mixed $value): string
    {
        return CarbonImmutable::parse($value, 'UTC')
            ->setTimezone(config('app.business_timezone', 'Asia/Jakarta'))->format('d/m/Y H:i');
    }

    public static function money(int|float|string $amount): string
    {
        return 'Rp '.number_format((int) $amount, 0, ',', '.');
    }

    private function ordersInPeriod(array $period): Builder
    {
        return DB::table('orders')
            ->where('orders.created_at', '>=', $period['start'])
            ->where('orders.created_at', '<', $period['end'])
            ->when($period['service'], fn (Builder $query, $service) => $query->where('orders.service_id', $service));
    }

    private function paymentsInPeriod(array $period): Builder
    {
        return DB::table('payments')
            ->join('orders', 'orders.id', '=', 'payments.order_id')
            ->where('payments.paid_at', '>=', $period['start'])
            ->where('payments.paid_at', '<', $period['end'])
            ->when($period['service'], fn (Builder $query, $service) => $query->where('orders.service_id', $service));
    }
}
