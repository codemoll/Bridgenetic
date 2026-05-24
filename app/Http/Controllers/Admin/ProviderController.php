<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Provider;
use App\Services\ProviderHealthService;
use App\Traits\Auditable;
use Illuminate\Http\Request;

class ProviderController extends Controller
{
    use Auditable;

    /**
     * Display a list of all configured payment providers.
     * Since we only support Flutterwave, this shows the single provider.
     */
    public function index()
    {
        $providers = Provider::withCount('transactions')->latest()->get();

        $stats = [
            'total' => Provider::count(),
            'active' => Provider::where('is_active', true)->count(),
            'operational' => Provider::where('status', 'operational')->count(),
            'degraded' => Provider::where('status', 'degraded')->orWhere('status', 'down')->count(),
        ];

        return view('admin.providers.index', compact('providers', 'stats'));
    }

    /**
     * Show the form for creating a new provider (Flutterwave only).
     */
    public function create()
    {
        return view('admin.providers.form');
    }

    /**
     * Validate and store a new provider configuration.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:providers,name',
            'code' => 'required|string|max:50|unique:providers,code',
            'base_url' => 'required|url|max:255',
            'api_key' => 'required|string',
            'secret_key' => 'required|string',
            'webhook_secret' => 'nullable|string',
            'encryption_key' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        $provider = Provider::create($validated);

        self::logAudit('created', $provider, null, [
            'name' => $validated['name'],
            'code' => $validated['code'],
            'base_url' => $validated['base_url'],
            'is_active' => $validated['is_active'],
        ]);

        return redirect()->route('admin.providers.index')
            ->with('success', 'Provider created successfully.');
    }

    /**
     * Show the form for editing an existing provider.
     */
    public function edit(Provider $provider)
    {
        return view('admin.providers.form', compact('provider'));
    }

    /**
     * Validate and update an existing provider configuration.
     * Credential fields left blank will retain their current values.
     */
    public function update(Request $request, Provider $provider)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:providers,name,' . $provider->id,
            'code' => 'required|string|max:50|unique:providers,code,' . $provider->id,
            'base_url' => 'required|url|max:255',
            'api_key' => 'nullable|string',
            'secret_key' => 'nullable|string',
            'webhook_secret' => 'nullable|string',
            'encryption_key' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        // Remove blank credential fields so current values are preserved
        $credentialFields = ['api_key', 'secret_key', 'webhook_secret', 'encryption_key'];
        foreach ($credentialFields as $field) {
            if (empty($validated[$field])) {
                unset($validated[$field]);
            }
        }

        $oldValues = $provider->only(['name', 'code', 'base_url', 'is_active']);
        $provider->update($validated);

        self::logAudit('updated', $provider, $oldValues, [
            'name' => $validated['name'],
            'code' => $validated['code'],
            'base_url' => $validated['base_url'],
            'is_active' => $validated['is_active'],
        ]);

        return redirect()->route('admin.providers.index')
            ->with('success', 'Provider updated successfully.');
    }

    /**
     * Delete a provider configuration.
     */
    public function destroy(Provider $provider)
    {
        $oldValues = $provider->toArray();

        self::logAudit('deleted', $provider, $oldValues, null);

        $provider->delete();

        return redirect()->route('admin.providers.index')
            ->with('success', 'Provider deleted successfully.');
    }

    /**
     * Return provider health metrics from ProviderHealthService.
     *
     * Returns availability %, average response time, error rate, status,
     * request count, and last health check timestamp for all active providers
     * or a specific provider if requested.
     */
    public function health(Request $request, ProviderHealthService $healthService)
    {
        $providerCode = $request->query('provider');

        if ($providerCode) {
            $provider = Provider::where('code', $providerCode)
                ->orWhere('name', $providerCode)
                ->first();

            if (!$provider) {
                return response()->json([
                    'success' => false,
                    'message' => 'Provider not found.',
                ], 404);
            }

            $metrics = $healthService->getMetrics($providerCode);

            return response()->json([
                'success' => true,
                'data' => [
                    'provider' => $provider->code ?? $provider->name,
                    'metrics' => $metrics,
                ],
            ]);
        }

        // Return health metrics for all active providers
        $providers = Provider::where('is_active', true)->get();
        $allMetrics = [];

        foreach ($providers as $provider) {
            $code = $provider->code ?? $provider->name;
            $allMetrics[] = [
                'provider' => $code,
                'name' => $provider->name,
                'metrics' => $healthService->getMetrics($code),
            ];
        }

        return response()->json([
            'success' => true,
            'data' => $allMetrics,
        ]);
    }
}
