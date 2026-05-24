<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NarrationBlacklist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NarrationBlacklistController extends Controller
{
    /**
     * Display a listing of narration blacklist entries with optional filtering.
     */
    public function index(Request $request): View|JsonResponse
    {
        $query = NarrationBlacklist::query();

        if ($request->filled('category')) {
            $query->ofCategory($request->input('category'));
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        if ($request->filled('search')) {
            $query->where('word', 'like', '%' . $request->input('search') . '%');
        }

        $entries = $query->latest()->paginate(25);

        if ($request->expectsJson()) {
            return response()->json([
                'entries' => $entries,
            ]);
        }

        $categories = ['blacklist', 'bank', 'institution', 'government', 'fraud_pattern'];

        return view('admin.narration-blacklist.index', compact('entries', 'categories'));
    }

    /**
     * Search blacklist entries by word.
     */
    public function search(Request $request): JsonResponse
    {
        $request->validate([
            'q' => 'required|string|min:1|max:100',
        ]);

        $entries = NarrationBlacklist::where('word', 'like', '%' . $request->input('q') . '%')
            ->latest()
            ->limit(50)
            ->get();

        return response()->json([
            'entries' => $entries,
        ]);
    }

    /**
     * Store a newly created blacklist entry.
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'word' => 'required|string|max:100',
            'category' => 'required|in:blacklist,bank,institution,government,fraud_pattern',
            'is_active' => 'boolean',
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        $entry = NarrationBlacklist::create($validated);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Blacklist entry created successfully.',
                'entry' => $entry,
            ], 201);
        }

        return redirect()->route('admin.narration-blacklist.index')
            ->with('success', 'Blacklist entry created successfully.');
    }

    /**
     * Update the specified blacklist entry.
     */
    public function update(Request $request, NarrationBlacklist $narrationBlacklist): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'word' => 'required|string|max:100',
            'category' => 'required|in:blacklist,bank,institution,government,fraud_pattern',
            'is_active' => 'boolean',
        ]);

        $validated['is_active'] = $request->boolean('is_active', $narrationBlacklist->is_active);

        $narrationBlacklist->update($validated);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Blacklist entry updated successfully.',
                'entry' => $narrationBlacklist->fresh(),
            ]);
        }

        return redirect()->route('admin.narration-blacklist.index')
            ->with('success', 'Blacklist entry updated successfully.');
    }

    /**
     * Remove the specified blacklist entry.
     */
    public function destroy(Request $request, NarrationBlacklist $narrationBlacklist): JsonResponse|RedirectResponse
    {
        $narrationBlacklist->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Blacklist entry deleted successfully.',
            ]);
        }

        return redirect()->route('admin.narration-blacklist.index')
            ->with('success', 'Blacklist entry deleted successfully.');
    }
}
