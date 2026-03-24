<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\Lead;
use App\Models\TaxCase;
use App\Services\AI\LeadQualificationAgent;
use App\Services\AI\DocumentIntakeAgent;
use App\Services\AI\OrganizerAgent;
use App\Services\AI\ClientCommunicationAgent;
use App\Services\AI\ComplianceRiskAgent;
use App\Services\AI\ReviewerAgent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AiController extends Controller
{
    public function qualifyLead(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'lead_id' => 'required|exists:leads,id',
        ]);

        $lead = Lead::findOrFail($validated['lead_id']);
        $agent = new LeadQualificationAgent();
        $result = $agent->qualify($lead);

        return response()->json([
            'success' => true,
            'result' => $result,
            'lead' => $lead->fresh(),
        ]);
    }

    public function classifyDocument(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'document_id' => 'required|exists:documents,id',
        ]);

        $document = Document::findOrFail($validated['document_id']);
        /** @var DocumentIntakeAgent $agent */
        $agent = app(DocumentIntakeAgent::class);
        $result = $agent->classify($document);
        dispatch(new \App\Jobs\ExtractDocumentFieldCandidatesJob($document->fresh()));
        app(\App\Services\Documents\ChecklistSuggestionOrchestrator::class)
            ->markStale($document->case_id, 'classification_updated');

        return response()->json([
            'success' => true,
            'result' => $result,
            'document' => $document->fresh('category'),
        ]);
    }

    public function generateChecklist(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'case_id' => 'required|exists:cases,id',
        ]);

        $case = TaxCase::findOrFail($validated['case_id']);
        $agent = new OrganizerAgent();
        $result = $agent->organize($case);

        return response()->json([
            'success' => true,
            'result' => $result,
            'case' => $case->fresh('checklists.items'),
        ]);
    }

    public function draftCommunication(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'case_id' => 'required|exists:cases,id',
            'message_type' => 'required|string|in:welcome,missing_documents,status_update,review_complete,filing_confirmation',
            'context' => 'nullable|array',
        ]);

        $case = TaxCase::findOrFail($validated['case_id']);
        $agent = new ClientCommunicationAgent();
        $result = $agent->draft($case, $validated['message_type'], $validated['context'] ?? []);

        return response()->json([
            'success' => true,
            'result' => $result,
        ]);
    }

    public function complianceCheck(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'case_id' => 'required|exists:cases,id',
        ]);

        $case = TaxCase::findOrFail($validated['case_id']);
        $agent = new ComplianceRiskAgent();
        $result = $agent->assess($case);

        return response()->json([
            'success' => true,
            'result' => $result,
            'case' => $case->fresh(),
        ]);
    }

    public function generateReview(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'case_id' => 'required|exists:cases,id',
        ]);

        $case = TaxCase::findOrFail($validated['case_id']);
        $agent = new ReviewerAgent();
        $result = $agent->generatePacket($case, $case->assigned_preparer_id);

        return response()->json([
            'success' => true,
            'result' => $result,
            'case' => $case->fresh('reviewPackets.flags'),
        ]);
    }
}
