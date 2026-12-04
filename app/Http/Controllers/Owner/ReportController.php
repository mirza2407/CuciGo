<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\ReportRequest;
use App\Models\Service;
use App\Services\ReportExportService;
use App\Services\ReportService;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{
    public function dashboard(ReportRequest $request, ReportService $reports): View
    {
        return $this->page($request, $reports, false);
    }

    public function index(ReportRequest $request, ReportService $reports): View
    {
        return $this->page($request, $reports, true);
    }

    public function excel(ReportRequest $request, ReportService $reports, ReportExportService $exports): BinaryFileResponse
    {
        $period = $reports->period($request->validated());
        $path = $exports->excel($period);
        clearstatcache(true, $path);

        return response()->download($path, $this->filename($period, 'xlsx'), [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'private, no-store',
        ])->deleteFileAfterSend();
    }

    public function pdf(ReportRequest $request, ReportService $reports, ReportExportService $exports): Response
    {
        $period = $reports->period($request->validated());

        return response($exports->pdf($period), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$this->filename($period, 'pdf').'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function page(ReportRequest $request, ReportService $reports, bool $details): View
    {
        $period = $reports->period($request->validated());
        $summary = $reports->summary($period);
        $charts = $reports->charts($period, $summary);
        $services = Service::query()->orderBy('id')->get(['id', 'name']);
        $exportFilters = [
            'period' => 'range', 'from' => $period['from'], 'to' => $period['to'], 'service' => $period['service'],
        ];
        $orderRows = $reports->orderRows($period)->latest('orders.created_at')->orderByDesc('orders.id');
        $orders = $details ? $orderRows->paginate(15, pageName: 'order_page')->withQueryString() : $orderRows->limit(6)->get();
        $payments = $details ? $reports->paymentRows($period)
            ->latest('payments.paid_at')->orderByDesc('payments.id')
            ->paginate(15, pageName: 'payment_page')->withQueryString() : null;

        return view('owner.report', compact('period', 'summary', 'charts', 'services', 'orders', 'payments', 'details', 'exportFilters'));
    }

    private function filename(array $period, string $extension): string
    {
        return "cucigo-laporan-{$period['from']}-{$period['to']}.{$extension}";
    }
}
