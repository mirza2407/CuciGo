<?php

namespace App\Jobs;

final class SendReadyForPickupNotificationJob extends SendWhatsAppNotificationJob
{
    protected const TYPE = 'siap_diambil';
}
