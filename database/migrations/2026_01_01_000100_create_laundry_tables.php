<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->index();
            $table->string('whatsapp_number', 15)->nullable()->unique();
            $table->timestamp('anonymized_at')->nullable();
            $table->boolean('is_demo')->default(false);
            $table->timestamps();
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->string('slug', 60)->unique();
            $table->string('description', 190)->default('');
            $table->unsignedInteger('price_per_kg');
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_code', 32)->unique();
            $table->char('tracking_token', 64)->collation('utf8mb4_bin')->unique();
            $table->uuid('submission_uuid')->nullable();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('service_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('weight_kg', 7, 2)->unsigned();
            $table->unsignedInteger('price_per_kg');
            $table->unsignedBigInteger('total_price');
            $table->string('current_status', 24)->default('Diterima');
            $table->string('payment_status', 16)->default('Belum Lunas')->index();
            $table->dateTime('estimated_completion_at');
            $table->string('special_notes', 500)->nullable();
            $table->dateTime('ready_at')->nullable();
            $table->dateTime('picked_up_at')->nullable();
            $table->dateTime('completed_at')->nullable()->index();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index('created_at');
            $table->index(['current_status', 'estimated_completion_at']);
            $table->index(['current_status', 'ready_at']);
            $table->unique(['created_by', 'submission_uuid']);
        });

        Schema::create('order_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('previous_status', 24)->nullable();
            $table->string('new_status', 24);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['order_id', 'created_at']);
        });

        Schema::create('order_estimate_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->dateTime('previous_estimated_completion_at')->nullable();
            $table->dateTime('new_estimated_completion_at');
            $table->string('change_reason', 255)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['order_id', 'created_at']);
        });

        Schema::create('order_note_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('previous_notes', 500)->nullable();
            $table->string('new_notes', 500)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['order_id', 'created_at']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('amount');
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('paid_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['payments', 'order_note_histories', 'order_estimate_histories', 'order_status_histories', 'orders', 'services', 'customers'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
