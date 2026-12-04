<?php

namespace App\Http\Requests\Owner;

use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === User::ROLE_OWNER && $this->user()->is_active;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('period')) {
            $this->merge(['period' => $this->filled('from') || $this->filled('to') ? 'range' : 'month']);
        }
    }

    public function rules(): array
    {
        return [
            'period' => ['required', Rule::in(['today', 'week', 'month', 'range'])],
            'from' => ['exclude_unless:period,range', 'required', 'date_format:Y-m-d'],
            'to' => ['exclude_unless:period,range', 'required', 'date_format:Y-m-d', 'after_or_equal:from'],
            'service' => ['nullable', 'integer', Rule::exists(Service::class, 'id')],
        ];
    }

    public function attributes(): array
    {
        return ['period' => 'periode', 'from' => 'tanggal mulai', 'to' => 'tanggal akhir', 'service' => 'layanan'];
    }
}
