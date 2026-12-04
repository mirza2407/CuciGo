<?php

namespace App\Jobs;

use App\Models\WhatsAppNotificationLog;
use App\Services\WhatsAppService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

abstract class SendWhatsAppNotificationJob implements ShouldQueue
{
    use Queueable;

    protected const TYPE = '';

    public int $tries = 3;

    public int $timeout = 35;

    public array $backoff = [15, 60];

    public function __construct(public readonly int $notificationId) {}

    public function handle(WhatsAppService $service): void
    {
        $service->process($this->notificationId, static::TYPE);
    }

    public function failed(?Throwable $exception): void
    {
        WhatsAppNotificationLog::query()->whereKey($this->notificationId)
            ->where('status', 'pending')->update(['queued_at' => null]);
    }
}
