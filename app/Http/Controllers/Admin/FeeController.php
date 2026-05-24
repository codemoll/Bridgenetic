<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Fee;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FeeController extends Controller
{
    /**
     * Display a listing of all fee configurations.
     */
    public function index(Request $request): View|JsonResponse
    {
        $fees = Fee::latest()->get();

        if ($request->expectsJson()) {
            return response()->json(['fees' => $fees]);
        }

        return view('admin.fees.index', compact('fees'));
    }

    /**
     * Store a newly created fee configuration.
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:flat,percentage',
            'value' => 'required|numeric|min:0',
            'min_amount' => 'nullable|numeric|min:0',
            'max_amount' => 'nullable|numeric|min:0',
            'is_active' => 'boolean',
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        $fee = Fee::create($validated);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Fee created successfully.', 'fee' => $fee], 201);
        }

        return redirect()->back()->with('success', 'Fee created successfully.');
    }

    /**
     * Update the specified fee configuration.
     */
    public function update(Request $request, Fee $fee): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:flat,percentage',
            'value' => 'required|numeric|min:0',
            'min_amount' => 'nullable|numeric|min:0',
            'max_amount' => 'nullable|numeric|min:0',
            'is_active' => 'boolean',
        ]);

        $validated['is_active'] = $request->boolean('is_active', $fee->is_active);

        $fee->update($validated);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Fee updated successfully.', 'fee' => $fee->fresh()]);
        }

        return redirect()->back()->with('success', 'Fee updated successfully.');
    }

    /**
     * Remove the specified fee configuration.
     */
    public function destroy(Request $request, Fee $fee): JsonResponse|RedirectResponse
    {
        $fee->delete();

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Fee deleted successfully.']);
        }

        return redirect()->back()->with('success', 'Fee deleted successfully.');
    }
}
