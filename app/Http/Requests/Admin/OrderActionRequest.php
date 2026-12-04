<?php

namespace App\Http\Requests\Admin;

use App\Services\WorkflowService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OrderActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('order')) ?? false;
    }

    public function rules(): array
    {
        return match ($this->route()->getName()) {
            'admin.orders.advance' => ['target_status' => ['required', Rule::in(WorkflowService::ACTIVE_STAGES)]],
            'admin.orders.estimate' => [
                'estimate_date' => ['required', 'date_format:Y-m-d'],
                'estimate_time' => ['required', 'date_format:H:i'],
                'reason' => ['nullable', 'string', 'max:255'],
            ],
            'admin.orders.notes' => ['special_notes' => ['present', 'nullable', 'string', 'max:500']],
            'admin.orders.payment' => ['amount' => ['required', 'integer', 'min:0', 'max:1000000000000']],
            'admin.orders.complete' => ['confirmed' => ['required', 'accepted']],
        };
    }

    public function attributes(): array
    {
        return [
            'target_status' => 'tahap laundry', 'estimate_date' => 'tanggal estimasi',
            'estimate_time' => 'jam estimasi', 'reason' => 'alasan perubahan',
            'special_notes' => 'catatan khusus', 'amount' => 'jumlah pembayaran',
            'confirmed' => 'konfirmasi pengambilan',
        ];
    }
}
