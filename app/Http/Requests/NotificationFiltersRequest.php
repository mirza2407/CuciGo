<?php

namespace App\Http\Requests;

use App\Models\WhatsAppNotificationLog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class NotificationFiltersRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'type' => ['nullable', Rule::in(array_keys(WhatsAppNotificationLog::TYPES))],
            'status' => ['nullable', Rule::in(array_keys(WhatsAppNotificationLog::STATUSES))],
            'q' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', Rule::when($this->filled('from'), 'after_or_equal:from')],
        ];
    }

    public function attributes(): array
    {
        return ['type' => 'jenis', 'status' => 'status', 'q' => 'pencarian', 'from' => 'tanggal awal', 'to' => 'tanggal akhir'];
    }
}
