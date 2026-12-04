<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use App\Services\OrderQuery;
use App\Services\WorkflowService;
use App\Support\BusinessTime;
use Database\Seeders\DemoSeeder;
use Database\Seeders\ServiceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LaundryOperationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_registration_edits_search_and_unique_normalized_contact(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin)->post(route('admin.customers.store'), ['name' => 'Ayu Kurnia', 'whatsapp_number' => '0812-3456-7890'])
            ->assertRedirect();
        $customer = Customer::query()->sole();
        $this->assertSame('6281234567890', $customer->whatsapp_number);
        $this->postJson(route('admin.customers.store'), ['name' => 'Pelanggan duplikat', 'whatsapp_number' => '+6281234567890'])
            ->assertUnprocessable()->assertJsonValidationErrors('whatsapp_number');
        $this->assertDatabaseCount('customers', 1);

        $this->patch(route('admin.customers.update', $customer), ['name' => 'Ayu Pertiwi', 'whatsapp_number' => '082123456789'])
            ->assertRedirect(route('admin.customers.show', $customer));
        $this->getJson(route('admin.customers.search', ['q' => '0821']))->assertJsonCount(1)
            ->assertJsonPath('0.name', 'Ayu Pertiwi');
        $this->getJson(route('admin.customers.search', ['q' => 'Pelanggan Lain']))->assertExactJson([]);
        $this->actingAs(User::factory()->owner()->create())->getJson(route('admin.customers.search'))->assertForbidden();
    }

    public function test_initial_order_is_idempotent_and_snapshots_exact_price(): void
    {
        $this->seed(ServiceSeeder::class);
        $service = Service::query()->where('slug', 'cuci-saja')->sole();
        $service->update(['price_per_kg' => 8015]);
        $admin = User::factory()->create();
        $customer = Customer::factory()->create();
        $details = $this->orderInput($service, $customer, ['weight_kg' => '2,50', 'special_notes' => 'Pisahkan pakaian putih.']);

        $this->actingAs($admin)->post(route('admin.orders.store'), $details)->assertRedirect();
        $order = Order::query()->sole();
        $this->assertSame(20038, $order->total_price);
        $this->assertSame(8015, $order->price_per_kg);
        $this->assertSame('2.50', $order->weight_kg);
        $this->assertSame($customer->id, $order->customer_id);
        $this->assertSame(WorkflowService::RECEIVED, $order->current_status);
        $this->assertSame(WorkflowService::UNPAID, $order->payment_status);
        $this->assertMatchesRegularExpression('/\ACG-[0-9]{8}-[A-F0-9]{10}\z/', $order->order_code);
        $this->assertMatchesRegularExpression('/\A[a-f0-9]{64}\z/', $order->tracking_token);
        $this->assertTrue($order->estimated_completion_at->equalTo(BusinessTime::local($details['estimate_date'], '17:00')->utc()));
        $this->assertDatabaseHas('order_status_histories', ['order_id' => $order->id, 'new_status' => 'Diterima', 'updated_by' => $admin->id]);
        $this->assertDatabaseHas('order_estimate_histories', ['order_id' => $order->id, 'updated_by' => $admin->id]);
        $this->assertDatabaseHas('order_note_histories', ['order_id' => $order->id, 'new_notes' => 'Pisahkan pakaian putih.']);
        $this->assertDatabaseHas('whatsapp_notification_logs', ['order_id' => $order->id, 'notification_type' => 'nota_order']);

        $service->update(['price_per_kg' => 10000]);
        $this->post(route('admin.orders.store'), $details)->assertRedirect(route('admin.orders.show', $order));
        $this->assertDatabaseCount('orders', 1);
        $this->post(route('admin.orders.store'), array_replace($details, ['submission_uuid' => Str::uuid()->toString()]))->assertRedirect();
        $this->assertDatabaseCount('orders', 2);
        $this->assertDatabaseCount('whatsapp_notification_logs', 2);
        $this->assertSame(8015, $order->fresh()->price_per_kg);
        $this->assertSame(25000, Order::query()->latest('id')->firstOrFail()->total_price);
        $this->assertNotSame($order->tracking_token, Order::query()->latest('id')->firstOrFail()->tracking_token);
    }

    public function test_new_customer_and_order_are_atomic_and_reject_invalid_weight_estimate_and_notes(): void
    {
        $this->seed(ServiceSeeder::class);
        $service = Service::query()->where('slug', 'setrika-saja')->sole();
        $this->actingAs(User::factory()->create());
        $details = $this->orderInput($service, null, [
            'new_customer_name' => 'Ika',
            'new_customer_whatsapp' => '081234567899',
        ]);

        $this->postJson(route('admin.orders.store'), array_replace($details, ['weight_kg' => '1.001']))
            ->assertUnprocessable()->assertJsonValidationErrors('weight_kg');
        $this->postJson(route('admin.orders.store'), array_replace($details, ['estimate_date' => BusinessTime::now()->subDay()->toDateString()]))
            ->assertUnprocessable()->assertJsonValidationErrors('estimate_date');
        $this->postJson(route('admin.orders.store'), array_replace($details, ['estimate_date' => '2026-02-31', 'estimate_time' => '25:00']))
            ->assertUnprocessable()->assertJsonValidationErrors(['estimate_date', 'estimate_time']);
        $this->postJson(route('admin.orders.store'), array_replace($details, ['special_notes' => str_repeat('x', 501)]))
            ->assertUnprocessable()->assertJsonValidationErrors('special_notes');
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('customers', 0);

        $this->post(route('admin.orders.store'), $details)->assertRedirect();
        $this->assertDatabaseHas('customers', ['name' => 'Ika', 'whatsapp_number' => '6281234567899']);
        $this->postJson(route('admin.orders.store'), array_replace($details, ['submission_uuid' => Str::uuid()->toString()]))
            ->assertUnprocessable()->assertJsonValidationErrors('new_customer_whatsapp');
        $this->assertDatabaseCount('orders', 1);
    }

    #[DataProvider('serviceStages')]
    public function test_workflow_edits_payments_and_physical_pickup(string $slug, array $stages): void
    {
        $this->seed(ServiceSeeder::class);
        $service = Service::query()->where('slug', $slug)->sole();
        $customer = Customer::factory()->create();
        $admin = User::factory()->create();
        $this->actingAs($admin)->post(route('admin.orders.store'), $this->orderInput($service, $customer))->assertRedirect();
        $order = Order::query()->sole();

        $this->post(route('admin.orders.estimate', $order), [
            'estimate_date' => BusinessTime::now()->addDays(2)->toDateString(), 'estimate_time' => '15:00', 'reason' => 'Perawatan tambahan',
        ])->assertRedirect(route('admin.orders.show', $order));
        $this->post(route('admin.orders.notes', $order), ['special_notes' => 'Suhu rendah'])
            ->assertRedirect(route('admin.orders.show', $order));
        $this->assertDatabaseHas('order_estimate_histories', ['order_id' => $order->id, 'change_reason' => 'Perawatan tambahan', 'updated_by' => $admin->id]);
        $this->assertDatabaseHas('order_note_histories', ['order_id' => $order->id, 'new_notes' => 'Suhu rendah', 'updated_by' => $admin->id]);

        $this->postJson(route('admin.orders.advance', $order), ['target_status' => 'Siap Diambil'])
            ->assertUnprocessable()->assertJsonValidationErrors('target_status');
        foreach ($stages as $stage) {
            $this->post(route('admin.orders.advance', $order), ['target_status' => $stage])
                ->assertRedirect(route('admin.orders.show', $order));
            $this->assertSame($stage, $order->fresh()->current_status);
            $this->postJson(route('admin.orders.advance', $order), ['target_status' => $stage])
                ->assertUnprocessable()->assertJsonValidationErrors('target_status');
        }
        $this->assertNotNull($order->fresh()->ready_at);
        $this->assertEquals(1, OrderQuery::filtered([], false)->count());
        $this->assertEquals(0, OrderQuery::filtered([], true)->count());
        $this->assertDatabaseHas('whatsapp_notification_logs', ['order_id' => $order->id, 'notification_type' => 'siap_diambil']);

        $this->postJson(route('admin.orders.advance', $order), ['target_status' => 'Diterima'])
            ->assertUnprocessable()->assertJsonValidationErrors('target_status');
        $this->postJson(route('admin.orders.advance', $order), ['target_status' => 'Selesai'])
            ->assertUnprocessable()->assertJsonValidationErrors('target_status');
        $this->postJson(route('admin.orders.estimate', $order), [
            'estimate_date' => BusinessTime::now()->addDays(2)->toDateString(), 'estimate_time' => '17:00',
        ])->assertUnprocessable()->assertJsonValidationErrors('estimate_date');
        $this->postJson(route('admin.orders.notes', $order), ['special_notes' => 'Ganti'])
            ->assertUnprocessable()->assertJsonValidationErrors('special_notes');
        $this->postJson(route('admin.orders.complete', $order), ['confirmed' => true])
            ->assertUnprocessable()->assertJsonValidationErrors('confirmed');
        $this->postJson(route('admin.orders.payment', $order), ['amount' => $order->total_price - 1])
            ->assertUnprocessable()->assertJsonValidationErrors('amount');

        $this->post(route('admin.orders.payment', $order), ['amount' => $order->total_price])->assertRedirect();
        $this->assertSame('Siap Diambil', $order->fresh()->current_status);
        $this->assertSame('Lunas', $order->fresh()->payment_status);
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'amount' => $order->total_price, 'received_by' => $admin->id]);
        $this->postJson(route('admin.orders.payment', $order), ['amount' => $order->total_price])
            ->assertUnprocessable()->assertJsonValidationErrors('amount');
        $this->postJson(route('admin.orders.complete', $order))->assertUnprocessable()->assertJsonValidationErrors('confirmed');
        $this->post(route('admin.orders.complete', $order), ['confirmed' => 'on'])->assertRedirect();
        $order->refresh();
        $this->assertSame('Selesai', $order->current_status);
        $this->assertNotNull($order->picked_up_at);
        $this->assertNotNull($order->completed_at);
        $this->assertSame($admin->id, $order->completed_by);
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseCount('order_status_histories', count($stages) + 2);
        $this->assertEquals(0, OrderQuery::filtered([], false)->count());
        $this->assertEquals(1, OrderQuery::filtered([], true)->count());
    }

    public function test_completion_requires_a_matching_payment_record(): void
    {
        $admin = User::factory()->create();
        $order = Order::factory()->ready()->create(['payment_status' => 'Lunas']);
        $this->actingAs($admin)->postJson(route('admin.orders.complete', $order), ['confirmed' => true])
            ->assertUnprocessable()->assertJsonValidationErrors('confirmed');
        $this->assertSame('Siap Diambil', $order->fresh()->current_status);
    }

    public function test_confirmed_anonymization_preserves_transactions_and_clears_private_fields(): void
    {
        $admin = User::factory()->create();
        $order = Order::factory()->ready()->create(['special_notes' => 'Titip di alamat pelanggan']);
        $customer = $order->customer;
        $order->noteHistories()->create(['new_notes' => 'Titip di alamat pelanggan']);
        $order->estimateHistories()->create([
            'new_estimated_completion_at' => now()->addDay(),
            'change_reason' => 'Pelanggan berpindah alamat',
        ]);

        $this->actingAs($admin)->postJson(route('admin.customers.anonymize', $customer), ['confirmed' => true])
            ->assertUnprocessable()->assertJsonValidationErrors('confirmed');
        $this->post(route('admin.orders.payment', $order), ['amount' => $order->total_price])->assertRedirect();
        $this->post(route('admin.orders.complete', $order), ['confirmed' => true])->assertRedirect();
        $this->post(route('admin.customers.anonymize', $customer), ['confirmed' => 'on'])->assertRedirect();
        $this->assertNull($customer->fresh()->whatsapp_number);
        $this->assertNotNull($customer->fresh()->anonymized_at);
        $this->assertNull($order->fresh()->special_notes);
        $this->assertNull($order->noteHistories()->sole()->new_notes);
        $this->assertNull($order->estimateHistories()->sole()->change_reason);
        $this->assertSame($order->total_price, $order->payment()->sole()->amount);
    }

    public function test_dashboard_and_order_filters_render_with_distinct_business_date_boundaries(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create();
        $customer = Customer::factory()->create(['name' => 'Ayu Unik']);
        $created = BusinessTime::local('2026-03-31', '00:00')->utc();
        $completed = BusinessTime::local('2026-04-01', '00:00')->utc();
        $active = Order::factory()->for($customer)->create([
            'created_at' => $created, 'estimated_completion_at' => $created->addHour(),
        ]);
        $ready = Order::factory()->ready()->create(['created_at' => $created, 'estimated_completion_at' => $created->addHour()]);
        $history = Order::factory()->create([
            'created_at' => $created,
            'ready_at' => $created->addHours(6),
            'current_status' => 'Selesai',
            'payment_status' => 'Lunas',
            'completed_at' => $completed,
            'picked_up_at' => $completed,
        ]);
        $history->payment()->create(['amount' => $history->total_price, 'received_by' => $admin->id, 'paid_at' => $completed]);

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->get(route('admin.orders.index', ['q' => 'Ayu Unik', 'to' => '2026-03-31']))
            ->assertOk()->assertSee($active->order_code)->assertDontSee($ready->order_code)->assertDontSee($history->order_code);
        $this->get(route('admin.orders.index', ['overdue' => 1]))
            ->assertOk()->assertSee($active->order_code)->assertDontSee($ready->order_code);
        $this->get(route('admin.history', ['from' => '2026-04-01', 'to' => '2026-04-01']))
            ->assertOk()->assertSee($history->order_code)->assertDontSee($active->order_code);
        $this->get(route('admin.history', ['from' => '2026-03-31', 'to' => '2026-03-31']))
            ->assertOk()->assertDontSee($history->order_code);
    }

    public function test_explicit_demo_seeder_keeps_payments_synchronized_without_enqueuing_whatsapp(): void
    {
        User::factory()->create();
        $this->seed(DemoSeeder::class);
        $this->seed(DemoSeeder::class);

        $this->assertDatabaseCount('services', 3);
        $this->assertDatabaseCount('orders', 8);
        $this->assertDatabaseCount('whatsapp_notification_logs', 0);
        $this->assertDatabaseCount('jobs', 0);
        $this->assertSame(8, Customer::query()->where('is_demo', true)->count());
        $this->assertTrue(Order::query()->where('payment_status', 'Lunas')->get()
            ->every(fn (Order $order) => $order->payment?->amount === $order->total_price));
    }

    public static function serviceStages(): array
    {
        return [
            ['cuci-saja', ['Dicuci', 'Dikeringkan', 'Siap Diambil']],
            ['setrika-saja', ['Disetrika', 'Siap Diambil']],
            ['cuci-setrika', ['Dicuci', 'Dikeringkan', 'Disetrika', 'Siap Diambil']],
        ];
    }

    private function orderInput(Service $service, ?Customer $customer, array $extra = []): array
    {
        return array_replace([
            'submission_uuid' => Str::uuid()->toString(),
            'customer_mode' => $customer === null ? 'new' : 'existing',
            'customer_id' => $customer?->id,
            'service_id' => $service->id,
            'weight_kg' => '2.50',
            'estimate_date' => BusinessTime::now()->addDay()->toDateString(),
            'estimate_time' => '17:00',
        ], $extra);
    }
}
