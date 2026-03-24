<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TaxCase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CaseController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = TaxCase::with(['serviceType', 'client', 'assignedPreparer', 'assignedReviewer']);

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('preparer_id')) {
            $query->where('assigned_preparer_id', $request->preparer_id);
        }

        if ($request->has('client_id')) {
            $query->where('client_id', $request->client_id);
        }

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('case_number', 'like', "%{$search}%")
                  ->orWhereHas('client', fn ($u) => $u->where('name', 'like', "%{$search}%"));
            });
        }

        return response()->json($query->latest('updated_at')->paginate($request->per_page ?? 20));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'client_id' => 'nullable|exists:users,id',
            'lead_id' => 'nullable|exists:leads,id',
            'service_type_id' => 'required|exists:service_types,id',
            'tax_year' => 'nullable|integer|min:2000|max:2099',
            'assigned_preparer_id' => 'nullable|exists:users,id',
            'assigned_reviewer_id' => 'nullable|exists:users,id',
            'filing_deadline' => 'nullable|date',
            'engagement_fee' => 'nullable|numeric|min:0',
        ]);

        $case = TaxCase::create(array_merge($validated, [
            'status' => 'intake',
        ]));

        return response()->json($case->load(['serviceType', 'client']), 201);
    }

    public function show(TaxCase $case): JsonResponse
    {
        return response()->json(
            $case->load([
                'serviceType', 'client', 'assignedPreparer', 'assignedReviewer',
                'documents.category', 'checklists.items', 'statusHistory',
                'notes', 'tasks', 'lead',
            ])
        );
    }

    public function update(Request $request, TaxCase $case): JsonResponse
    {
        $validated = $request->validate([
            'client_id' => 'nullable|exists:users,id',
            'assigned_preparer_id' => 'nullable|exists:users,id',
            'assigned_reviewer_id' => 'nullable|exists:users,id',
            'tax_year' => 'nullable|integer',
            'filing_deadline' => 'nullable|date',
            'engagement_fee' => 'nullable|numeric|min:0',
            'engagement_signed' => 'nullable|boolean',
        ]);

        $case->update($validated);

        return response()->json($case->fresh());
    }

    public function transition(Request $request, TaxCase $case): JsonResponse
    {
        $validated = $request->validate([
            'status' => 'required|string',
            'notes' => 'nullable|string|max:1000',
        ]);

        $case->transitionStatus($validated['status'], auth()->id(), $validated['notes'] ?? null);

        return response()->json([
            'success' => true,
            'case' => $case->fresh(),
        ]);
    }
}
