<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\TaxCase;
use App\Services\Analytics\PlatformEventRecorder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LeadController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Lead::with(['serviceType', 'leadSource', 'assignee']);

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        return response()->json($query->latest()->paginate($request->per_page ?? 20));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'email' => 'required|email|max:255',
            'phone' => 'nullable|string|max:20',
            'service_type_id' => 'required|exists:service_types,id',
            'urgency' => 'nullable|in:low,normal,high,critical',
            'intake_answers' => 'nullable|array',
        ]);

        $lead = Lead::create(array_merge($validated, [
            'status' => 'new',
            'source_page' => $request->header('referer'),
        ]));

        return response()->json($lead->load('serviceType'), 201);
    }

    public function show(Lead $lead): JsonResponse
    {
        return response()->json(
            $lead->load(['serviceType', 'leadSource', 'assignee', 'bookings', 'cases', 'communications'])
        );
    }

    public function update(Request $request, Lead $lead): JsonResponse
    {
        $validated = $request->validate([
            'status' => 'nullable|string',
            'urgency' => 'nullable|in:low,normal,high,critical',
            'score' => 'nullable|integer|min:0|max:100',
            'ai_notes' => 'nullable|string',
            'recommended_action' => 'nullable|string',
        ]);

        $lead->update($validated);

        return response()->json($lead->fresh());
    }

    public function assign(Request $request, Lead $lead): JsonResponse
    {
        $validated = $request->validate([
            'assigned_to' => 'required|exists:users,id',
        ]);

        $lead->update($validated);

        return response()->json(['success' => true, 'lead' => $lead->fresh('assignee')]);
    }

    public function convert(Lead $lead): JsonResponse
    {
        if ($lead->status === 'converted') {
            return response()->json(['error' => 'Lead already converted.'], 422);
        }

        $case = TaxCase::create([
            'lead_id' => $lead->id,
            'service_type_id' => $lead->service_type_id,
            'status' => 'intake',
            'tax_year' => now()->year - 1,
        ]);

        $lead->update(['status' => 'converted']);
        app(PlatformEventRecorder::class)->recordForModel('lead.converted', $lead, [
            'module' => 'lead_conversion',
            'metadata' => [
                'case_id' => $case->id,
                'case_number' => $case->case_number,
                'service_type_id' => $lead->service_type_id,
            ],
        ]);

        return response()->json([
            'success' => true,
            'case' => $case->load('serviceType'),
        ], 201);
    }
}
