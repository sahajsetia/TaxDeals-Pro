<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\LeadSource;
use App\Models\ServiceType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class IntakeController extends Controller
{
    public function submit(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'email' => 'required|email|max:255',
            'phone' => 'nullable|string|max:20',
            'service_slug' => 'required|string|exists:service_types,slug',
            'answers' => 'nullable|array',
            'urgency' => 'nullable|in:low,normal,high,critical',
            'preferred_contact' => 'nullable|in:email,phone,either',
            'additional_notes' => 'nullable|string|max:2000',
            'source_page' => 'nullable|string|max:500',
        ]);

        $serviceType = ServiceType::where('slug', $validated['service_slug'])->first();

        $source = LeadSource::firstOrCreate(
            ['slug' => 'website-api'],
            ['name' => 'Website API', 'is_active' => true]
        );

        $lead = Lead::create([
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'service_type_id' => $serviceType->id,
            'lead_source_id' => $source->id,
            'source_page' => $validated['source_page'] ?? $request->header('referer'),
            'status' => 'new',
            'urgency' => $validated['urgency'] ?? 'normal',
            'intake_answers' => $validated['answers'] ?? [],
            'metadata' => [
                'preferred_contact' => $validated['preferred_contact'] ?? 'email',
                'additional_notes' => $validated['additional_notes'] ?? null,
                'submitted_at' => now()->toIso8601String(),
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ],
        ]);

        return response()->json([
            'success' => true,
            'uuid' => $lead->uuid,
            'message' => 'Your submission has been received. Our team will reach out shortly.',
        ], 201);
    }
}
