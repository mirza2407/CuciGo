<?php

namespace App\Jobs;

final class SendPickupReminderJob extends SendWhatsAppNotificationJob
{
    protected const TYPE = 'pengingat_pengambilan';
}
