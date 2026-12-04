<?php

namespace App\Console\Commands;

use App\Services\WhatsAppService;
use Illuminate\Console\Command;

class DispatchWhatsAppNotifications extends Command
{
    protected $signature = 'whatsapp:dispatch';

    protected $description = 'Antrekan pengingat pengambilan dan pulihkan antrean notifikasi WhatsApp.';

    public function handle(WhatsAppService $service): int
    {
        $service->recoverQueue();
        $this->info('Pengingat baru: '.$service->queueDueReminders());

        return self::SUCCESS;
    }
}
