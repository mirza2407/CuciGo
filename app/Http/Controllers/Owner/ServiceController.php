<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\ServicePriceRequest;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function index(): View
    {
        $services = Service::query()->orderBy('id')->get();

        return view('owner.services', compact('services'));
    }

    public function update(ServicePriceRequest $request, Service $service): RedirectResponse
    {
        $service->price_per_kg = $request->validated('price_per_kg');
        $service->save();

        return to_route('owner.services.index')->with('success', 'Tarif layanan diperbarui.');
    }
}
