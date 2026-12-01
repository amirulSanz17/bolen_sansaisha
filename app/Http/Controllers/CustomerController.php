<?php

namespace App\Http\Controllers;

use App\Http\Requests\Customer\StoreCustomerRequest;
use App\Http\Requests\Customer\UpdateCustomerRequest;
use App\Models\Customer;
use App\Models\CustomerAddress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Customer::class);

        $query = Customer::query()
            ->with(['addresses'])
            ->withCount('orders');

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $customers = $query->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('Customers/Index', [
            'customers' => $customers,
            'filters' => $request->only(['search']),
        ]);
    }

    public function store(StoreCustomerRequest $request): RedirectResponse|JsonResponse
    {
        Gate::authorize('create', Customer::class);

        $validated = $request->validated();

        $customer = DB::transaction(function () use ($validated): Customer {
            $customer = Customer::create([
                'name' => $validated['name'],
                'phone' => $validated['phone'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            if (! empty($validated['address'])) {
                CustomerAddress::create([
                    'customer_id' => $customer->id,
                    'label' => $validated['address_label'] ?? 'Alamat Utama',
                    'address' => $validated['address'],
                    'is_default' => true,
                ]);
            }

            return $customer->load('addresses');
        });

        if ($request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'customer' => $customer,
            ], 201);
        }

        return back()->with('success', "Pelanggan {$customer->name} berhasil ditambahkan.");
    }

    public function update(UpdateCustomerRequest $request, Customer $customer): RedirectResponse
    {
        Gate::authorize('update', $customer);

        $validated = $request->validated();

        DB::transaction(function () use ($validated, $customer): void {
            $customer->update([
                'name' => $validated['name'],
                'phone' => $validated['phone'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            if (isset($validated['address']) && trim($validated['address']) !== '') {
                $defaultAddr = $customer->addresses()->where('is_default', true)->first();
                if ($defaultAddr) {
                    $defaultAddr->update([
                        'label' => $validated['address_label'] ?? $defaultAddr->label,
                        'address' => $validated['address'],
                    ]);
                } else {
                    CustomerAddress::create([
                        'customer_id' => $customer->id,
                        'label' => $validated['address_label'] ?? 'Alamat Utama',
                        'address' => $validated['address'],
                        'is_default' => true,
                    ]);
                }
            }
        });

        return back()->with('success', "Data pelanggan {$customer->name} berhasil diperbarui.");
    }
}
