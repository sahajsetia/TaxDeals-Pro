<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\TaxCase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Livewire\WithFileUploads;

class DocumentController extends Controller
{
    public function upload(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'case_id' => 'required|exists:cases,id',
            'category_id' => 'nullable|exists:document_categories,id',
            'files' => 'required|array|min:1',
            'files.*' => 'file|max:20480|mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx,csv,txt',
            'notes' => 'nullable|string|max:1000',
        ]);

        $case = TaxCase::findOrFail($validated['case_id']);

        $documents = [];

        foreach ($request->file('files') as $file) {
            $path = $file->store('documents/' . $case->uuid, 'private');

            $doc = Document::create([
                'case_id' => $case->id,
                'uploaded_by' => auth()->id(),
                'category_id' => $validated['category_id'] ?? null,
                'original_filename' => $file->getClientOriginalName(),
                'stored_path' => $path,
                'mime_type' => $file->getMimeType(),
                'file_size' => $file->getSize(),
                'status' => 'uploaded',
                'notes' => $validated['notes'] ?? null,
            ]);

            $doc->markExtractionPending();
            dispatch(new \App\Jobs\ExtractDocumentTextJob($doc));
            app(\App\Services\Documents\ChecklistSuggestionOrchestrator::class)
                ->markStale($case->id, 'document_uploaded');

            $documents[] = $doc;
        }

        return response()->json([
            'success' => true,
            'documents' => $documents,
            'count' => count($documents),
        ], 201);
    }

    public function download(Document $document): mixed
    {
        if (!Storage::disk('private')->exists($document->stored_path)) {
            return response()->json(['error' => 'File not found.'], 404);
        }

        return Storage::disk('private')->download(
            $document->stored_path,
            $document->original_filename
        );
    }

    public function destroy(Document $document): JsonResponse
    {
        if (Storage::disk('private')->exists($document->stored_path)) {
            Storage::disk('private')->delete($document->stored_path);
        }

        $document->delete();

        return response()->json(['success' => true]);
    }
}
