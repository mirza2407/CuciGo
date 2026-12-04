<?php

namespace Tests\Feature;

use App\Jobs\SendOrderReceiptJob;
use App\Jobs\SendPickupReminderJob;
use App\Jobs\SendReadyForPickupNotificationJob;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use App\Models\WhatsAppNotificationLog;
use App\Services\WhatsAppService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class WhatsAppNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'whatsapp.enabled' => true,
            'whatsapp.driver' => 'fonnte',
            'whatsapp.fonnte.token' => 'fake-token',
            'whatsapp.fonnte.url' => 'https://api.fonnte.com/send',
            'whatsapp.fonnte.attach_qr' => true,
            'whatsapp.pickup_reminder.enabled' => true,
            'whatsapp.pickup_reminder.after_hours' => 48,
        ]);

        Http::preventStrayRequests();
    }

    public function test_receipt_is_dispatched_only_after_commit_and_once(): void
    {
        Bus::fake();
        $order = $this->order();
        $service = app(WhatsAppService::class);

        DB::beginTransaction();
        $service->enqueue($order, 'nota_order');
        Bus::assertNothingDispatched();
        DB::commit();

        $service->enqueue($order, 'nota_order');
        Bus::assertDispatchedTimes(SendOrderReceiptJob::class, 1);
        $this->assertDatabaseCount('whatsapp_notification_logs', 1);
    }

    public function test_a_rolled_back_order_notification_is_not_dispatched(): void
    {
        Bus::fake();
        $order = $this->order();

        DB::beginTransaction();
        app(WhatsAppService::class)->enqueue($order, 'nota_order');
        DB::rollBack();

        Bus::assertNothingDispatched();
        $this->assertDatabaseCount('whatsapp_notification_logs', 0);
    }

    public function test_database_worker_processes_the_dispatched_receipt_job(): void
    {
        config(['queue.default' => 'database']);
        $order = $this->order();
        Http::fake(fn () => Http::response($this->accepted($order)));

        app(WhatsAppService::class)->enqueue($order, 'nota_order');
        $this->assertDatabaseCount('jobs', 1);

        $this->artisan('queue:work', ['connection' => 'database', '--once' => true])->assertSuccessful();

        $this->assertDatabaseCount('jobs', 0);
        $this->assertSame('accepted', $order->notificationLogs()->sole()->status);
        Http::assertSentCount(1);
    }

    public function test_receipt_sends_multipart_qr_and_stores_gateway_acceptance_once(): void
    {
        $order = $this->order();
        $service = app(WhatsAppService::class);
        Http::fake(fn () => Http::response($this->accepted($order)));

        $log = $this->queue($order, 'nota_order');
        $service->process($log->id, 'nota_order');
        $service->process($log->id, 'nota_order');

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization', 'fake-token')
            && $request->hasFile('file', null, 'cucigo-qr.png')
            && str_contains($request->body(), '/track/'.$order->tracking_token));

        $this->assertDatabaseHas('whatsapp_notification_logs', [
            'id' => $log->id, 'status' => 'accepted', 'attempt_count' => 1, 'provider_message_id' => '123',
        ]);
    }

    public function test_definitive_qr_rejection_falls_back_to_tracking_text(): void
    {
        $order = $this->order();
        Http::fakeSequence()
            ->push(['status' => false, 'reason' => 'file format not supported'])
            ->push($this->accepted($order));

        $log = $this->queue($order, 'nota_order');
        app(WhatsAppService::class)->process($log->id, 'nota_order');

        Http::assertSentCount(2);
        Http::assertSent(fn (Request $request) => ! $request->hasFile('file')
            && str_contains($request['message'], '/track/'.$order->tracking_token));
        $this->assertSame('accepted', $log->refresh()->status);
        $this->assertStringContainsString('Gambar QR', $log->error_message);
    }

    #[DataProvider('ambiguousResponses')]
    public function test_ambiguous_results_are_neither_accepted_nor_retried(mixed $payload, int $status): void
    {
        $order = $this->order();
        Http::fake(fn () => Http::response($payload, $status));

        $log = $this->queue($order, 'nota_order');
        $service = app(WhatsAppService::class);
        $service->process($log->id, 'nota_order');
        $service->process($log->id, 'nota_order');

        $this->assertSame('unknown', $log->refresh()->status);
        $this->assertFalse($service->retry($log));
        Http::assertSentCount(1);
    }

    public static function ambiguousResponses(): array
    {
        return [
            'not JSON' => ['<html>OK</html>', 200],
            'missing target' => [['status' => true, 'id' => ['123']], 200],
            'unexpected target' => [['status' => true, 'id' => ['123'], 'target' => ['628999999999']], 200],
            'gateway error' => [['status' => false, 'reason' => 'system error'], 502],
        ];
    }

    public function test_connection_timeout_does_not_send_a_fallback_or_allow_retry(): void
    {
        $requests = 0;
        Http::fake(function () use (&$requests) {
            $requests++;

            throw new ConnectionException('Simulated timeout');
        });

        $log = $this->queue($this->order(), 'nota_order');
        $service = app(WhatsAppService::class);
        $service->process($log->id, 'nota_order');

        $this->assertSame('unknown', $log->refresh()->status);
        $this->assertFalse($service->retry($log));
        $this->assertSame(1, $requests);
    }

    public function test_definitive_provider_rejection_can_be_retried_once_per_claim(): void
    {
        $order = $this->order(['current_status' => 'Siap Diambil', 'ready_at' => now()]);
        Http::fakeSequence()
            ->push(['Status' => false, 'reason' => 'token invalid'])
            ->push($this->accepted($order));

        $log = $this->queue($order, 'siap_diambil');
        $service = app(WhatsAppService::class);
        $service->process($log->id, 'siap_diambil');

        $this->assertSame('failed', $log->refresh()->status);
        $this->assertTrue($service->retry($log));
        $this->assertFalse($service->retry($log));
        Bus::assertDispatchedTimes(SendReadyForPickupNotificationJob::class, 2);
        $service->process($log->id, 'siap_diambil');

        $this->assertSame('accepted', $log->refresh()->status);
        $this->assertSame(2, $log->attempt_count);
    }

    public function test_scheduler_queues_one_due_reminder_and_never_uses_the_estimate(): void
    {
        Bus::fake();
        $due = $this->order([
            'current_status' => 'Siap Diambil',
            'ready_at' => now()->subHours(48),
            'estimated_completion_at' => now()->addDay(),
            'payment_status' => 'Lunas',
        ]);
        $this->order(['current_status' => 'Siap Diambil', 'ready_at' => now()->subHours(47), 'estimated_completion_at' => now()->subWeek()]);
        $this->order(['current_status' => 'Selesai', 'ready_at' => now()->subWeek(), 'picked_up_at' => now(), 'completed_at' => now()]);

        $this->artisan('whatsapp:dispatch')->expectsOutput('Pengingat baru: 1')->assertSuccessful();
        $this->artisan('whatsapp:dispatch')->expectsOutput('Pengingat baru: 0')->assertSuccessful();

        Bus::assertDispatchedTimes(SendPickupReminderJob::class, 1);
        $log = $due->notificationLogs()->sole();
        Http::fake(fn () => Http::response($this->accepted($due)));
        app(WhatsAppService::class)->process($log->id, 'pengingat_pengambilan');

        Http::assertSent(fn (Request $request) => str_contains($request['message'], 'Pembayaran sudah lunas.')
            && ! str_contains($request['message'], 'Total tagihan'));
    }

    public function test_worker_suppresses_ready_and_reminder_notifications_after_pickup(): void
    {
        Http::fake();
        $order = $this->order(['current_status' => 'Siap Diambil', 'ready_at' => now()->subWeek()]);
        $service = app(WhatsAppService::class);
        $ready = $this->queue($order, 'siap_diambil');
        $reminder = $this->queue($order, 'pengingat_pengambilan');
        $order->update(['current_status' => 'Selesai', 'picked_up_at' => now(), 'completed_at' => now()]);
        $service->skipObsolete($order);

        // Also check when a claim missed the completion-time pending cleanup.
        $reminder->update(['status' => 'pending']);
        $service->process($ready->id, 'siap_diambil');
        $service->process($reminder->id, 'pengingat_pengambilan');

        $this->assertSame('skipped', $ready->refresh()->status);
        $this->assertSame('skipped', $reminder->refresh()->status);
        Http::assertNothingSent();
    }

    public function test_demo_orders_and_disabled_gateway_cannot_send(): void
    {
        Http::fake();
        $service = app(WhatsAppService::class);
        $order = $this->order();
        $order->customer->update(['is_demo' => true]);
        $demoLog = $this->queue($order, 'nota_order');
        $service->process($demoLog->id, 'nota_order');
        $this->assertSame('skipped', $demoLog->refresh()->status);

        config(['whatsapp.enabled' => false]);
        $disabledLog = $this->queue($this->order(), 'nota_order');
        $service->process($disabledLog->id, 'nota_order');
        $this->assertSame('not_configured', $disabledLog->refresh()->status);

        Http::assertNothingSent();
    }

    public function test_scheduler_recovers_unscheduled_logs_and_quarantines_stale_claims(): void
    {
        $pending = $this->queue($this->order(), 'nota_order');
        $stale = $this->queue($this->order(), 'nota_order');
        WhatsAppNotificationLog::query()->whereKey($pending->id)
            ->update(['queued_at' => null, 'updated_at' => now()->subMinutes(2)]);
        $stale->update(['status' => 'processing', 'last_attempt_at' => now()->subMinutes(11)]);
        Bus::fake();

        $this->artisan('whatsapp:dispatch')->assertSuccessful();
        $this->assertNotNull($pending->refresh()->queued_at);
        $this->assertSame('unknown', $stale->refresh()->status);
        Bus::assertDispatchedTimes(SendOrderReceiptJob::class, 1);
    }

    public function test_only_active_administrators_can_view_or_retry_notifications(): void
    {
        Bus::fake();
        $this->withoutVite();
        $order = $this->order(['current_status' => 'Siap Diambil', 'ready_at' => now()]);
        $log = $this->queue($order, 'siap_diambil');
        $log->update(['status' => 'failed']);
        $index = route('admin.notifications.index');
        $retry = route('admin.notifications.retry', $log);

        $this->get($index)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['role' => 'owner', 'is_active' => true]));
        $this->get($index)->assertForbidden();
        $this->post($retry)->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'admin', 'is_active' => true]));
        $this->get($index.'?q='.$order->order_code.'&status=failed')
            ->assertOk()->assertSee($order->order_code)->assertSee('Kirim ulang');
        $this->from($index)->post($retry)->assertRedirect($index);

        $this->assertSame('pending', $log->refresh()->status);
    }

    private function order(array $attributes = []): Order
    {
        $customer = Customer::create([
            'name' => 'Pelanggan '.Str::random(8),
            'whatsapp_number' => '62800'.fake()->unique()->numerify('########'),
        ]);
        $service = Service::firstOrCreate(['slug' => 'cuci-saja'], [
            'name' => 'Cuci Saja',
            'price_per_kg' => 7000,
        ]);

        return Order::create(array_merge([
            'order_code' => 'CG-'.Str::random(16),
            'tracking_token' => bin2hex(random_bytes(32)),
            'customer_id' => $customer->id,
            'service_id' => $service->id,
            'weight_kg' => '2.50',
            'price_per_kg' => 7000,
            'total_price' => 17500,
            'current_status' => 'Diterima',
            'payment_status' => 'Belum Lunas',
            'estimated_completion_at' => now()->addDay(),
        ], $attributes));
    }

    private function accepted(Order $order): array
    {
        return ['status' => true, 'id' => ['123'], 'target' => [$order->customer->whatsapp_number], 'process' => 'pending'];
    }

    private function queue(Order $order, string $type): WhatsAppNotificationLog
    {
        Bus::fake();
        app(WhatsAppService::class)->enqueue($order, $type);

        return $order->notificationLogs()->where('notification_type', $type)->sole();
    }
}
