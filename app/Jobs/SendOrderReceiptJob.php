<?php

namespace App\Jobs;

final class SendOrderReceiptJob extends SendWhatsAppNotificationJob
{
    protected const TYPE = 'nota_order';
}
