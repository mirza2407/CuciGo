<?php

namespace App\Models;

use App\Services\WorkflowService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'weight_kg' => 'decimal:2',
            'price_per_kg' => 'integer',
            'total_price' => 'integer',
            'estimated_completion_at' => 'datetime',
            'ready_at' => 'datetime',
            'picked_up_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function completer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('created_at')->orderBy('id');
    }

    public function estimateHistories(): HasMany
    {
        return $this->hasMany(OrderEstimateHistory::class)->orderBy('created_at')->orderBy('id');
    }

    public function noteHistories(): HasMany
    {
        return $this->hasMany(OrderNoteHistory::class)->orderBy('created_at')->orderBy('id');
    }

    public function notificationLogs(): HasMany
    {
        return $this->hasMany(WhatsAppNotificationLog::class)->latest('created_at')->latest('id');
    }

    public function isOverdue(): bool
    {
        return WorkflowService::inPreparation($this->current_status) && $this->estimated_completion_at->isPast();
    }
}
