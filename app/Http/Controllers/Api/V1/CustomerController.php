<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Services\VirtualAccountService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    use ApiResponse;

    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_name' => 'required|string|max:255',
            'customer_email' => 'required|email|max:255',
            'customer_phone' => 'required|string|max:20',
            'date_of_birth' => 'nullable|date|before:today',
            'address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'external_customer_id' => 'nullable|string|max:100',
            // Optional: auto-create virtual account
            'create_virtual_account' => 'nullable|boolean',
        ]);

        $merchant = $request->get('merchant') ?? $request->user();

        $customer = Customer::updateOrCreate(
            ['merchant_id' => $merchant->id, 'external_customer_id' => $validated['external_customer_id'] ?? null],
            [
                'customer_name' => $validated['customer_name'],
                'customer_email' => $validated['customer_email'],
                'customer_phone' => $validated['customer_phone'],
                'date_of_birth' => $validated['date_of_birth'] ?? null,
                'address' => $validated['address'] ?? null,
                'city' => $validated['city'] ?? null,
                'country' => $validated['country'] ?? 'Nigeria',
                'merchant_id' => $merchant->id,
            ]
        );

        $response = ['customer' => $customer];

        // Auto-create virtual account if requested
        if ($request->boolean('create_virtual_account')) {
            $vaService = app(VirtualAccountService::class);
            $vaResult = $vaService->createSimplified($merchant, [
                'customer_name' => $validated['customer_name'],
                'email' => $validated['customer_email'],
                'phone' => $validated['customer_phone'],
                'narration' => $validated['customer_name'],
                'customer_id' => $customer->id,
            ]);

            if ($vaResult['success']) {
                $response['virtual_account'] = [
                    'account_number' => $vaResult['data']->account_number,
                    'bank_name' => $vaResult['data']->bank_name,
                    'account_name' => $vaResult['data']->account_name,
                ];
            } else {
                $response['virtual_account_error'] = $vaResult['message'];
            }
        }

        return $this->success($response, 'Customer created', 201);
    }

    public function index(Request $request)
    {
        $merchant = $request->get('merchant') ?? $request->user();
        $customers = $merchant->customers()
            ->withCount('virtualAccounts')
            ->when($request->search, fn($q) => $q->where('customer_name', 'like', "%{$request->search}%"))
            ->latest()
            ->paginate(20);

        return $this->success($customers);
    }

    public function show(Request $request, $id)
    {
        $merchant = $request->get('merchant') ?? $request->user();
        $customer = $merchant->customers()->with('virtualAccounts')->findOrFail($id);
        return $this->success($customer);
    }
}
