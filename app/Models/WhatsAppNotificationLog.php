<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsAppNotificationLog extends Model
{
    public const TYPES = [
        'nota_order' => 'Nota order',
        'siap_diambil' => 'Siap diambil',
        'pengingat_pengambilan' => 'Pengingat pengambilan',
    ];

    public const STATUSES = [
        'pending' => 'Menunggu',
        'processing' => 'Diproses',
        'accepted' => 'Diterima gateway',
        'delivered' => 'Terkirim',
        'failed' => 'Gagal',
        'unknown' => 'Hasil belum diketahui',
        'not_configured' => 'Belum dikonfigurasi',
        'skipped' => 'Dilewati',
    ];

    protected $table = 'whatsapp_notification_logs';

    protected $guarded = [];

    protected $hidden = ['recipient_number', 'message', 'provider_message_id'];

    protected function casts(): array
    {
        return [
            'queued_at' => 'datetime',
            'last_attempt_at' => 'datetime',
            'sent_at' => 'datetime',
            'attempt_count' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
