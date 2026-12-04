<?php

namespace App\Http\Requests\Admin;

use App\Models\Customer;
use App\Support\IndonesianPhone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin' && $this->user()->is_active;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('whatsapp_number'))) {
            $this->merge(['whatsapp_number' => IndonesianPhone::normalize($this->input('whatsapp_number'))]);
        }
    }

    public function rules(): array
    {
        $unique = Rule::unique('customers', 'whatsapp_number');
        $current = $this->route('customer');
        if ($current instanceof Customer) {
            $unique->ignore($current);
        }

        return [
            'name' => ['required', 'string', 'max:120'],
            'whatsapp_number' => ['required', 'string', 'regex:'.IndonesianPhone::PATTERN, $unique],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nama pelanggan', 'whatsapp_number' => 'nomor WhatsApp'];
    }
}
