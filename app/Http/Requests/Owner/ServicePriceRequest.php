<?php

namespace App\Http\Requests\Owner;

use App\Models\User;
use App\Services\PricingService;
use Illuminate\Foundation\Http\FormRequest;

class ServicePriceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === User::ROLE_OWNER && $this->user()->is_active;
    }

    public function rules(): array
    {
        return ['price_per_kg' => ['required', 'integer', 'min:1', 'max:'.PricingService::MAX_PRICE_PER_KG]];
    }

    public function attributes(): array
    {
        return ['price_per_kg' => 'tarif per kilogram'];
    }
}
