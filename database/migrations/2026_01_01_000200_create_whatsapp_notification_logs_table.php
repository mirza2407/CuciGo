<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_notification_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->string('notification_type', 32);
            $table->string('idempotency_key', 64)->unique();
            $table->string('status', 24)->default('pending');
            $table->string('recipient_number', 20)->nullable();
            $table->text('message')->nullable();
            $table->unsignedInteger('attempt_count')->default(0);
            $table->timestamp('queued_at')->nullable();
            $table->timestamp('last_attempt_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->string('provider_message_id', 48)->nullable();
            $table->string('error_message')->nullable();
            $table->timestamps();

            $table->unique(['order_id', 'notification_type'], 'notifications_order_type_unique');
            $table->index(['status', 'queued_at'], 'notifications_pending_idx');
            $table->index(['status', 'last_attempt_at'], 'notifications_processing_idx');
            $table->index(['notification_type', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_notification_logs');
    }
};
