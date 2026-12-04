<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use App\Services\QrCodeService;
use App\Services\WorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class TrackingQrTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'https://cucigo.test']);
        $this->withoutVite();
    }

    public function test_public_tracking_masks_customer_and_sets_private_headers(): void
    {
        $customer = Customer::factory()->create([
            'name' => 'Ari Pratama',
            'whatsapp_number' => '6281234567890',
        ]);
        $order = Order::factory()->for($customer)->create(['special_notes' => 'Catatan rahasia internal']);
        $order->statusHistories()->create([
            'new_status' => WorkflowService::RECEIVED,
            'updated_by' => $order->created_by,
        ]);

        $response = $this->get('/track/'.$order->tracking_token);
        $response
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertSee('A•• P••••••')
            ->assertSee($order->order_code)
            ->assertSee('Diterima')
            ->assertDontSee('Catatan rahasia internal')
            ->assertDontSee('Ari Pratama')
            ->assertDontSee('6281234567890');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->get('/track/'.str_repeat('a', 64))->assertNotFound()->assertSee('Order tidak ditemukan');
        $this->get('/track/not-a-valid-token')->assertNotFound()->assertSee('Order tidak ditemukan');
    }

    public function test_same_tracking_url_redirects_active_roles_and_keeps_inactive_public(): void
    {
        $order = Order::factory()->create();
        $path = '/track/'.$order->tracking_token;

        $this->actingAs(User::factory()->create())->get($path)
            ->assertRedirect(route('admin.orders.show', $order));
        $this->actingAs(User::factory()->owner()->create())->get($path)
            ->assertRedirect(route('owner.orders.show', $order));
        $this->actingAs(User::factory()->inactive()->create())->get($path)
            ->assertOk()
            ->assertSee('Lacak Laundry')
            ->assertDontSee('Catat Pembayaran Penuh');
    }

    public function test_canonical_qr_is_png_and_reused_in_receipt_and_labels(): void
    {
        [$first, $second] = Order::factory()->count(2)->create();
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $first->tracking_token);
        $this->assertNotSame($first->tracking_token, $second->tracking_token);
        $path = '/track/'.$first->tracking_token;
        $qr = app(QrCodeService::class);
        $this->assertSame('https://cucigo.test'.$path, $qr->url($first->tracking_token));
        $response = $this->get($path.'/qr.png')->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertStringStartsWith("\x89PNG\r\n\x1a\n", $response->getContent());
        $this->assertGreaterThan(512, getimagesizefromstring($response->getContent())[0]);

        $this->actingAs(User::factory()->create());
        $this->get(route('admin.orders.receipt', $first))->assertOk()->assertSee($path.'/qr.png')->assertSee($qr->url($first->tracking_token));
        $this->get(route('admin.orders.label', $first))->assertOk()->assertSee($path.'/qr.png')->assertSee('60mm 40mm');
        $this->get(route('admin.orders.label', ['order' => $first, 'paper' => 'a4']))
            ->assertOk()
            ->assertSee($path.'/qr.png')
            ->assertSee('@page { size: A4;');
    }

    public function test_scanner_requires_matching_origin_and_never_mutates_order(): void
    {
        $order = Order::factory()->ready()->create();
        $orderBeforeScan = $order->fresh()->getRawOriginal();
        $path = '/track/'.$order->tracking_token;
        $endpoint = route('admin.scan.resolve');

        $this->postJson($endpoint, ['mode' => 'scan', 'payload' => 'https://cucigo.test'.$path])->assertUnauthorized();
        $this->actingAs(User::factory()->owner()->create())
            ->postJson($endpoint, ['mode' => 'scan', 'payload' => 'https://cucigo.test'.$path])->assertForbidden();

        $this->actingAs(User::factory()->create());
        foreach ([
            'http://cucigo.test'.$path,
            'https://cucigo.test:444'.$path,
            'https://example.test'.$path,
            'https://user@cucigo.test'.$path,
            'https://cucigo.test'.$path.'?next=anything',
            'https://cucigo.test'.$path.'#fragment',
            $order->tracking_token,
        ] as $payload) {
            $this->postJson($endpoint, ['mode' => 'scan', 'payload' => $payload])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('payload');
        }

        $detail = route('admin.orders.show', $order, absolute: false);
        $this->postJson($endpoint, ['mode' => 'scan', 'payload' => 'https://cucigo.test'.$path])
            ->assertOk()
            ->assertExactJson(['url' => $detail]);
        $this->post($endpoint, ['mode' => 'manual', 'payload' => strtolower($order->order_code)])
            ->assertRedirect($detail);

        $this->assertSame($orderBeforeScan, $order->fresh()->getRawOriginal());
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('order_status_histories', 0);
        $this->assertDatabaseCount('whatsapp_notification_logs', 0);
    }
}
