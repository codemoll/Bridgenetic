<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dispute;
use App\Models\Transaction;
use App\Traits\Auditable;
use Illuminate\Http\Request;

class DisputeController extends Controller
{
    use Auditable;

    /**
     * Display a paginated, filterable list of disputes.
     */
    public function index(Request $request)
    {
        $query = Dispute::with(['transaction', 'merchant']);

        // Filter by type (dispute/chargeback)
        $query->when($request->type, fn($q, $type) => $q->where('type', $type));

        // Filter by status (open, under_review, resolved, closed)
        $query->when($request->status, fn($q, $status) => $q->where('status', $status));

        // Filter by date range
        $query->when($request->start_date, fn($q, $date) => $q->whereDate('created_at', '>=', $date));
        $query->when($request->end_date, fn($q, $date) => $q->whereDate('created_at', '<=', $date));

        $disputes = $query->latest()->paginate(15)->withQueryString();

        return view('admin.disputes.index', compact('disputes'));
    }

    /**
     * Show the form for creating a new dispute.
     */
    public function create()
    {
        return view('admin.disputes.create');
    }

    /**
     * Store a newly created dispute.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'transaction_id' => 'required|exists:transactions,id',
            'type' => 'required|in:dispute,chargeback',
            'reason' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0',
            'description' => 'nullable|string',
            'evidence_path' => 'nullable|string|max:255',
        ]);

        $transaction = Transaction::findOrFail($validated['transaction_id']);

        $dispute = Dispute::create([
            'transaction_id' => $transaction->id,
            'merchant_id' => $transaction->merchant_id,
            'type' => $validated['type'],
            'reason' => $validated['reason'],
            'amount' => $validated['amount'],
            'description' => $validated['description'] ?? null,
            'evidence_path' => $validated['evidence_path'] ?? null,
            'status' => 'open',
        ]);

        self::logAudit('dispute_created', $dispute, null, [
            'type' => $dispute->type,
            'amount' => $dispute->amount,
            'transaction_id' => $dispute->transaction_id,
        ]);

        // Notify admins of new dispute
        \App\Services\NotificationService::notifyNewDispute($dispute);

        return redirect()->route('admin.disputes.show', $dispute)
            ->with('success', 'Dispute created successfully.');
    }

    /**
     * Display the specified dispute with its relations.
     */
    public function show(Dispute $dispute)
    {
        $dispute->load(['transaction', 'merchant', 'resolver']);

        return view('admin.disputes.show', compact('dispute'));
    }

    /**
     * Update the dispute status and resolution.
     */
    public function update(Request $request, Dispute $dispute)
    {
        $validated = $request->validate([
            'status' => 'required|in:open,under_review,resolved,closed',
            'resolution' => 'nullable|string',
        ]);

        $oldValues = [
            'status' => $dispute->status,
            'resolution' => $dispute->resolution,
        ];

        $updateData = [
            'status' => $validated['status'],
            'resolution' => $validated['resolution'] ?? $dispute->resolution,
        ];

        // If resolving or closing, record who resolved it and when
        if (in_array($validated['status'], ['resolved', 'closed']) && $dispute->status !== $validated['status']) {
            $updateData['resolved_by'] = auth()->id();
            $updateData['resolved_at'] = now();
        }

        $dispute->update($updateData);

        self::logAudit('dispute_updated', $dispute, $oldValues, [
            'status' => $dispute->status,
            'resolution' => $dispute->resolution,
        ]);

        return redirect()->route('admin.disputes.show', $dispute)
            ->with('success', 'Dispute updated successfully.');
    }
}
