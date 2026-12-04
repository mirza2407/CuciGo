<?php

namespace App\Http\Requests\Admin;

use App\Models\Order;
use App\Services\PricingService;
use App\Support\IndonesianPhone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Order::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('new_customer_whatsapp'))) {
            $this->merge(['new_customer_whatsapp' => IndonesianPhone::normalize($this->input('new_customer_whatsapp'))]);
        }

        if (is_string($this->input('weight_kg'))) {
            $this->merge(['weight_kg' => str_replace(',', '.', $this->input('weight_kg'))]);
        }
    }

    public function rules(): array
    {
        return [
            'submission_uuid' => ['required', 'uuid'],
            'customer_mode' => ['required', Rule::in(['existing', 'new'])],
            'customer_id' => [
                'exclude_unless:customer_mode,existing',
                'required',
                'integer',
                Rule::exists('customers', 'id')->whereNull('anonymized_at'),
            ],
            'new_customer_name' => ['exclude_unless:customer_mode,new', 'required', 'string', 'max:120'],
            'new_customer_whatsapp' => ['exclude_unless:customer_mode,new', 'required', 'string', 'regex:'.IndonesianPhone::PATTERN],
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'weight_kg' => ['required', 'numeric', 'regex:'.PricingService::WEIGHT_PATTERN, 'min:0.01', 'max:'.PricingService::MAX_WEIGHT_KG],
            'estimate_date' => ['required', 'date_format:Y-m-d'],
            'estimate_time' => ['required', 'date_format:H:i'],
            'special_notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function attributes(): array
    {
        return [
            'customer_mode' => 'pilihan pelanggan', 'customer_id' => 'pelanggan',
            'new_customer_name' => 'nama pelanggan', 'new_customer_whatsapp' => 'nomor WhatsApp',
            'service_id' => 'layanan', 'weight_kg' => 'berat laundry',
            'estimate_date' => 'tanggal estimasi', 'estimate_time' => 'jam estimasi',
            'special_notes' => 'catatan khusus', 'submission_uuid' => 'formulir order',
        ];
    }
}
