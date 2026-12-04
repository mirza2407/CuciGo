<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\CustomerRequest;
use App\Models\Customer;
use App\Services\CustomerService;
use App\Services\OrderQuery;
use App\Support\IndonesianPhone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController
{
    public function index(Request $request): View
    {
        $term = $request->validate(['q' => ['nullable', 'string', 'max:120']])['q'] ?? '';
        $customers = $this->matching($term)->withCount('orders')->orderBy('name')->orderBy('id')->paginate(15)->withQueryString();

        return view('admin.customers.index', compact('customers'));
    }

    public function search(Request $request): JsonResponse
    {
        $term = $request->validate(['q' => ['nullable', 'string', 'max:120']])['q'] ?? '';
        $matches = $this->matching($term)->whereNull('anonymized_at')
            ->orderBy('name')->orderBy('id')->limit(12)->get(['id', 'name', 'whatsapp_number']);

        return response()->json($matches)->header('Cache-Control', 'private, no-store');
    }

    public function show(Customer $customer): View
    {
        $customer->loadCount('orders');
        $orders = $customer->orders()->with('service')->latest('created_at')->latest('id')->paginate(15);

        return view('admin.customers.show', compact('customer', 'orders'));
    }

    public function store(CustomerRequest $request, CustomerService $service): RedirectResponse
    {
        $customer = $service->create($request->validated());

        return redirect()->route('admin.customers.show', $customer)->with('success', 'Pelanggan berhasil ditambahkan.');
    }

    public function update(CustomerRequest $request, Customer $customer, CustomerService $service): RedirectResponse
    {
        $service->update($customer, $request->validated());

        return redirect()->route('admin.customers.show', $customer)->with('success', 'Data pelanggan diperbarui.');
    }

    public function anonymize(Request $request, Customer $customer, CustomerService $service): RedirectResponse
    {
        $request->validate(['confirmed' => ['required', 'accepted']], attributes: ['confirmed' => 'konfirmasi anonimisasi']);
        $service->anonymize($customer);

        return redirect()->route('admin.customers.show', $customer)->with('success', 'Data pribadi pelanggan sudah dianonimkan.');
    }

    private function matching(string $term): Builder
    {
        $customers = Customer::query();
        if ($term === '') {
            return $customers;
        }

        $phone = IndonesianPhone::searchPrefix($term);

        return $customers->where(function (Builder $query) use ($term, $phone) {
            $query->where('name', 'like', OrderQuery::literalPattern($term));
            if ($phone !== null) {
                $query->orWhere('whatsapp_number', 'like', $phone.'%');
            }
        });
    }
}
