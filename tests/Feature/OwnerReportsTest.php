<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use App\Services\ReportService;
use App\Services\WorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;

class OwnerReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_volume_and_revenue_use_separate_jakarta_periods(): void
    {
        $wash = $this->service();
        $iron = Service::create(['name' => 'Setrika Saja', 'slug' => 'setrika-saja', 'price_per_kg' => 4000]);
        $prior = $this->order($wash, '2026-11-30 16:59:59', 'CUCI-NOV');
        $this->pay($prior, '2026-12-01 17:00:00');
        $recent = $this->order($iron, '2026-11-30 17:00:00', 'CUCI-DES');
        $this->pay($recent, '2026-12-31 17:00:00');

        $reports = app(ReportService::class);
        $november = $reports->period(['period' => 'range', 'from' => '2026-11-01', 'to' => '2026-11-30']);
        $december = $reports->period(['period' => 'range', 'from' => '2026-12-01', 'to' => '2026-12-31']);

        $this->assertSame(1, $reports->summary($november)['orders']);
        $this->assertSame(0, $reports->summary($november)['revenue']);
        $summary = $reports->summary($december);
        $this->assertSame(1, $summary['orders']);
        $this->assertSame(10000, $summary['revenue']);
        $this->assertSame(1, $summary['paid']);
        $this->assertSame(10000, $summary['average']);
        $this->assertSame([10000, 0], array_column($summary['services'], 'revenue'));
        $this->assertSame([0, 1], array_column($summary['services'], 'volume'));
        $this->assertSame(['CUCI-DES'], $reports->orderRows($december)->pluck('order_code')->all());
        $this->assertSame(['CUCI-NOV'], $reports->paymentRows($december)->pluck('order_code')->all());
        $this->assertSame(['2026-12-01', '2026-12-02'], $reports->charts($december, $summary)['days']);
        $this->assertSame(10000, $reports->summary([...$december, 'service' => $wash->id])['revenue']);
        $this->assertSame(0, $reports->summary([...$december, 'service' => $iron->id])['revenue']);
    }

    public function test_owner_receives_valid_excel_and_pdf_with_cross_period_payment(): void
    {
        $service = $this->service();
        $prior = $this->order($service, '2026-11-30 05:00:00', 'CUCI-NOV');
        $this->pay($prior, '2026-12-02 04:00:00');
        $order = $this->order($service, '2026-12-02 05:00:00', '=1+1');
        $filters = ['period' => 'range', 'from' => '2026-12-01', 'to' => '2026-12-31'];
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner);
        $this->withoutVite()->get(route('owner.reports.index', $filters))->assertOk()
            ->assertSee('CUCI-NOV')->assertSee('=1+1')->assertSee('Rp 10.000');

        $excel = $this->get(route('owner.reports.excel', $filters))->assertOk()
            ->assertDownload('cucigo-laporan-2026-12-01-2026-12-31.xlsx');
        $path = $excel->baseResponse->getFile()->getPathname();
        $reader = new Reader;
        try {
            $reader->open($path);
            $sheets = [];
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $sheets[$sheet->getName()][] = $row->toArray();
                }
            }
            $this->assertSame(['Ringkasan', 'Data Order', 'Pembayaran'], array_keys($sheets));
            $this->assertSame($order->order_code, $sheets['Data Order'][1][0]);
            $this->assertSame('CUCI-NOV', $sheets['Pembayaran'][1][0]);
            $this->assertIsNumeric($sheets['Pembayaran'][1][4]);
            $this->assertEquals(10000, $sheets['Pembayaran'][1][4]);

            $zip = new \ZipArchive;
            $this->assertTrue($zip->open($path));
            $orderSheet = $zip->getFromName('xl/worksheets/sheet2.xml');
            $this->assertStringContainsString('=1+1', $orderSheet);
            $this->assertStringNotContainsString('<f>', $orderSheet);
            $zip->close();
        } finally {
            $reader->close();
            unlink($path);
        }

        $pdf = $this->get(route('owner.reports.pdf', $filters))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $bytes = $pdf->getContent();
        $this->assertStringStartsWith('%PDF-', $bytes);
        $this->assertStringContainsString('%%EOF', $bytes);
    }

    public function test_report_rows_paginate_and_workbook_continues_beyond_first_export_batch(): void
    {
        $service = $this->service();
        $customer = Customer::create(['name' => 'Pelanggan Uji Ekspor']);
        $orders = [];

        for ($index = 1; $index <= 503; $index++) {
            $orders[] = [
                'order_code' => sprintf('CUCI-BULK-%03d', $index),
                'tracking_token' => bin2hex(random_bytes(32)),
                'customer_id' => $customer->id,
                'service_id' => $service->id,
                'weight_kg' => '1.00',
                'price_per_kg' => 5000,
                'total_price' => 5000,
                'estimated_completion_at' => '2026-12-10 03:00:00',
                'created_at' => '2026-12-02 02:00:00',
            ];
        }

        DB::table('orders')->insert($orders);
        $filters = ['period' => 'range', 'from' => '2026-12-01', 'to' => '2026-12-31'];
        $this->actingAs(User::factory()->owner()->create());
        $this->withoutVite()->get(route('owner.reports.index', [...$filters, 'order_page' => 34]))
            ->assertOk()->assertSee('CUCI-BULK-001')->assertDontSee('CUCI-BULK-009');

        $export = $this->get(route('owner.reports.excel', $filters))->assertOk();
        $path = $export->baseResponse->getFile()->getPathname();
        $reader = new Reader;
        try {
            $reader->open($path);
            foreach ($reader->getSheetIterator() as $sheet) {
                if ($sheet->getName() === 'Data Order') {
                    $count = 0;
                    foreach ($sheet->getRowIterator() as $row) {
                        $count++;
                        $last = $row->toArray()[0];
                    }
                    $this->assertSame(504, $count);
                    $this->assertSame('CUCI-BULK-503', $last);

                    return;
                }
            }
            $this->fail('Lembar Data Order tidak ditemukan.');
        } finally {
            $reader->close();
            unlink($path);
        }
    }

    public function test_report_and_export_are_unavailable_to_administrators(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get(route('owner.reports.index'))->assertForbidden();
        $this->get(route('owner.reports.excel'))->assertForbidden();
        $this->get(route('owner.reports.pdf'))->assertForbidden();
    }

    private function service(): Service
    {
        return Service::create(['name' => 'Cuci Saja', 'slug' => 'cuci-saja', 'price_per_kg' => 5000]);
    }

    private function order(Service $service, string $created, string $code): Order
    {
        return Order::create([
            'order_code' => $code,
            'tracking_token' => bin2hex(random_bytes(32)),
            'customer_id' => Customer::create(['name' => 'Pelanggan '.Str::random(4)])->id,
            'service_id' => $service->id,
            'weight_kg' => '2.00',
            'price_per_kg' => 5000,
            'total_price' => 10000,
            'current_status' => WorkflowService::RECEIVED,
            'estimated_completion_at' => '2026-12-10 03:00:00',
            'created_at' => $created,
        ]);
    }

    private function pay(Order $order, string $paidAt): void
    {
        $order->update(['current_status' => WorkflowService::READY, 'payment_status' => WorkflowService::PAID]);
        $order->payment()->create(['amount' => $order->total_price, 'paid_at' => $paidAt]);
    }
}
