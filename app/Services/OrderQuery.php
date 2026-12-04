<?php

namespace App\Services;

use App\Models\Order;
use App\Support\BusinessTime;
use App\Support\IndonesianPhone;
use Illuminate\Database\Eloquent\Builder;

class OrderQuery
{
    public static function filtered(array $filters, ?bool $history = null): Builder
    {
        $query = Order::query()->with(['customer', 'service']);
        $dateColumn = $history === true ? 'completed_at' : 'created_at';

        if ($history !== null) {
            $query->where('current_status', $history ? '=' : '<>', WorkflowService::COMPLETED);
        }

        if (! empty($filters['q'])) {
            $term = self::literalPattern($filters['q']);
            $phone = IndonesianPhone::searchPrefix($filters['q']);
            $query->where(function (Builder $search) use ($term, $phone) {
                $search->where('order_code', 'like', $term)
                    ->orWhereHas('customer', function (Builder $customer) use ($term, $phone) {
                        $customer->where('name', 'like', $term);
                        if ($phone !== null) {
                            $customer->orWhere('whatsapp_number', 'like', $phone.'%');
                        }
                    });
            });
        }

        foreach (['status' => 'current_status', 'payment' => 'payment_status', 'service' => 'service_id'] as $filter => $column) {
            if (! empty($filters[$filter])) {
                $query->where($column, $filters[$filter]);
            }
        }

        if (($filters['scope'] ?? null) === 'processing') {
            $query->whereIn('current_status', WorkflowService::PROCESSING_STAGES);
        }

        if (! empty($filters['overdue'])) {
            $query->whereIn('current_status', WorkflowService::PREPARATION_STAGES)
                ->where('estimated_completion_at', '<', now());
        }

        if (! empty($filters['from'])) {
            $query->where($dateColumn, '>=', BusinessTime::local($filters['from'])->utc());
        }

        if (! empty($filters['to'])) {
            $query->where($dateColumn, '<', BusinessTime::local($filters['to'])->addDay()->utc());
        }

        foreach (['today' => 'created_at', 'completed_today' => 'completed_at'] as $flag => $column) {
            if (! empty($filters[$flag])) {
                [$start, $end] = BusinessTime::todayBounds();
                $query->where($column, '>=', $start)->where($column, '<', $end);
            }
        }

        return $query->orderByDesc($dateColumn)->orderByDesc('id');
    }

    public static function literalPattern(string $term): string
    {
        return '%'.addcslashes($term, '\\%_').'%';
    }
}
