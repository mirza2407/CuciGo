<?php

namespace App\Http\Requests\Admin;

use App\Services\WorkflowService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OrderFiltersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin' && $this->user()->is_active;
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in([...WorkflowService::ACTIVE_STAGES, WorkflowService::COMPLETED])],
            'payment' => ['nullable', Rule::in([WorkflowService::UNPAID, WorkflowService::PAID])],
            'service' => ['nullable', 'integer', 'exists:services,id'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', Rule::when($this->filled('from'), ['after_or_equal:from'])],
            'overdue' => ['nullable', 'boolean'],
            'today' => ['nullable', 'boolean'],
            'completed_today' => ['nullable', 'boolean'],
            'scope' => ['nullable', Rule::in(['all', 'processing'])],
        ];
    }
}
