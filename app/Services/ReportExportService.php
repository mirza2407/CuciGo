<?php

namespace App\Services;

use App\Support\ReportPdf;
use Illuminate\Support\Facades\DB;
use OpenSpout\Common\Entity\Cell\NumericCell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use RuntimeException;
use Throwable;

class ReportExportService
{
    public function __construct(private readonly ReportService $reports) {}

    public function excel(array $period): string
    {
        $path = tempnam(sys_get_temp_dir(), 'cucigo-report-');
        if ($path === false) {
            throw new RuntimeException('Berkas laporan tidak dapat dibuat.');
        }

        $writer = new Writer;

        try {
            $writer->openToFile($path);
            try {
                DB::transaction(fn () => $this->writeWorkbook($writer, $period));
            } finally {
                $writer->close();
            }
        } catch (Throwable $error) {
            @unlink($path);
            throw $error;
        }

        return $path;
    }

    public function pdf(array $period): string
    {
        return DB::transaction(function () use ($period): string {
            $summary = $this->reports->summary($period);
            $pdf = new ReportPdf($period['from'].' sampai '.$period['to'], ReportService::date(now()));
            $pdf->table('Ringkasan', ['Total Order', 'Selesai', 'Pembayaran', 'Pendapatan', 'Rata-rata / bayar'],
                [80, 75, 85, 140, 135], [[
                    $summary['orders'], $summary['completed'], $summary['paid'],
                    ReportService::money($summary['revenue']), ReportService::money($summary['average']),
                ]]);

            $services = array_map(fn ($service) => [
                $service['name'], $service['volume'], $service['weight'].' kg', $service['paid'],
                ReportService::money($service['revenue']),
            ], $summary['services']);
            $pdf->table('Ringkasan per Layanan', ['Layanan', 'Order', 'Berat', 'Pembayaran', 'Pendapatan'],
                [130, 75, 80, 100, 130], $services);

            $orderRows = $this->reports->orderRows($period)->lazyById(500, 'orders.id', 'row_id')->map(fn ($order) => [
                $order->order_code, ReportService::date($order->created_at), $order->service_name,
                $order->weight_kg, ReportService::money($order->total_price), $order->current_status,
            ]);
            $pdf->table('Order menurut Tanggal Dibuat', ['Kode order', 'Dibuat (WIB)', 'Layanan', 'kg', 'Total', 'Status'],
                [114, 97, 83, 37, 93, 91], $orderRows);

            $paymentRows = $this->reports->paymentRows($period)->lazyById(500, 'payments.id', 'row_id')->map(fn ($payment) => [
                $payment->order_code, ReportService::date($payment->created_at), ReportService::date($payment->paid_at),
                $payment->service_name, ReportService::money($payment->amount),
            ]);
            $pdf->table('Pembayaran menurut Tanggal Dibayar', ['Kode order', 'Order dibuat (WIB)', 'Dibayar (WIB)', 'Layanan', 'Jumlah'],
                [114, 100, 100, 91, 110], $paymentRows);
            $pdf->total('Total pendapatan diterima', ReportService::money($summary['revenue']));

            return $pdf->output();
        });
    }

    private function writeWorkbook(Writer $writer, array $period): void
    {
        $summary = $this->reports->summary($period);
        $currency = (new Style)->setFormat('"Rp" #,##0');
        $sheet = $writer->getCurrentSheet();
        $sheet->setName('Ringkasan');
        $sheet->setColumnWidth(31, 1);
        $sheet->setColumnWidthForRange(20, 2, 5);
        $writer->addRow($this->row(['Laporan CuciGo']));
        $writer->addRow($this->row(['Periode (WIB)', $period['from'], $period['to']]));
        $writer->addRow($this->row(['Total Order', $summary['orders']]));
        $writer->addRow($this->row(['Order Selesai', $summary['completed']]));
        $writer->addRow($this->row(['Total Berat (kg)', (float) $summary['weight']]));
        $writer->addRow($this->row(['Pembayaran', $summary['paid']]));
        $writer->addRow($this->row(['Pendapatan Diterima', $summary['revenue']], $currency, [1]));
        $writer->addRow($this->row(['Rata-rata per Order Dibayar', $summary['average']], $currency, [1]));
        $writer->addRow($this->row(['Layanan', 'Order', 'Berat (kg)', 'Pembayaran', 'Pendapatan']));
        foreach ($summary['services'] as $service) {
            $writer->addRow($this->row([
                $service['name'], $service['volume'], (float) $service['weight'], $service['paid'], $service['revenue'],
            ], $currency, [4]));
        }

        $sheet = $writer->addNewSheetAndMakeItCurrent();
        $sheet->setName('Data Order');
        $sheet->setColumnWidthForRange(21, 1, 8);
        $writer->addRow($this->row(['Kode Order', 'Dibuat (WIB)', 'Layanan', 'Berat (kg)', 'Tarif per kg', 'Total', 'Status', 'Pembayaran']));
        foreach ($this->reports->orderRows($period)->lazyById(500, 'orders.id', 'row_id') as $order) {
            $writer->addRow($this->row([
                $order->order_code, ReportService::date($order->created_at), $order->service_name,
                (float) $order->weight_kg, (int) $order->price_per_kg, (int) $order->total_price,
                $order->current_status, $order->payment_status,
            ], $currency, [4, 5]));
        }

        $sheet = $writer->addNewSheetAndMakeItCurrent();
        $sheet->setName('Pembayaran');
        $sheet->setColumnWidthForRange(21, 1, 5);
        $writer->addRow($this->row(['Kode Order', 'Order Dibuat (WIB)', 'Dibayar (WIB)', 'Layanan', 'Jumlah']));
        foreach ($this->reports->paymentRows($period)->lazyById(500, 'payments.id', 'row_id') as $payment) {
            $writer->addRow($this->row([
                $payment->order_code, ReportService::date($payment->created_at), ReportService::date($payment->paid_at),
                $payment->service_name, (int) $payment->amount,
            ], $currency, [4]));
        }
    }

    private function row(array $values, ?Style $currency = null, array $currencyColumns = []): Row
    {
        $cells = [];
        foreach ($values as $index => $value) {
            $cells[] = is_string($value)
                ? new StringCell($value, null)
                : new NumericCell($value, in_array($index, $currencyColumns, true) ? $currency : null);
        }

        return new Row($cells);
    }
}
