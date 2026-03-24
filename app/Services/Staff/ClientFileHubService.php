<?php

namespace App\Services\Staff;

use App\Jobs\ExtractDocumentTextJob;
use App\Models\AuditLog;
use App\Models\Document;
use App\Models\DocumentCategory;
use App\Models\ServiceType;
use App\Models\TaxCase;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;

class ClientFileHubService
{
    private const SOURCE_OPTIONS = [
        'staff_manual' => ['label' => 'Manual Staff Upload', 'tone' => 'neutral'],
        'portal_upload' => ['label' => 'Portal Upload', 'tone' => 'info'],
        'email_intake' => ['label' => 'Email Intake', 'tone' => 'warning'],
        'whatsapp_import' => ['label' => 'WhatsApp Import', 'tone' => 'warning'],
        'api_upload' => ['label' => 'API Upload', 'tone' => 'ai'],
        'system_generated' => ['label' => 'System Generated', 'tone' => 'ai'],
    ];

    public function sourceOptions(): array
    {
        return self::SOURCE_OPTIONS;
    }

    public function pageData(Request $request): array
    {
        $filters = $this->filtersFromRequest($request);
        $documentsQuery = $this->documentsQuery($filters);

        return [
            'filters' => $filters,
            'documents' => $documentsQuery->paginate(18)->withQueryString(),
            'stats' => $this->stats($filters),
            'sourceOptions' => self::SOURCE_OPTIONS,
            'statusOptions' => [
                'uploaded' => 'Uploaded',
                'pending' => 'Pending',
                'classified' => 'Classified',
                'verified' => 'Verified',
                'rejected' => 'Rejected',
            ],
            'clients' => User::role('Client')
                ->orderBy('name')
                ->get(['id', 'name', 'email']),
            'cases' => $cases = $this->caseOptions($filters['client_id']),
            'replaceOptions' => $this->replaceOptions($filters['case_id']),
            'replaceOptionsByCase' => $this->replaceOptionsByCase($cases),
            'serviceTypes' => ServiceType::active()->get(['id', 'name', 'slug']),
            'categories' => DocumentCategory::query()
                ->where('is_active', true)
                ->orderBy('group')
                ->orderBy('sort_order')
                ->get()
                ->groupBy('group'),
        ];
    }

    public function storeUploads(User $actor, array $validated, array $files): array
    {
        $case = TaxCase::query()
            ->with(['client', 'serviceType'])
            ->findOrFail($validated['case_id']);

        $replacement = null;
        if (! empty($validated['replace_document_id'])) {
            $replacement = Document::query()
                ->where('case_id', $case->id)
                ->findOrFail($validated['replace_document_id']);
        }

        $created = [];

        foreach ($files as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            $hash = $this->fileHash($file);
            $duplicate = $this->duplicateMatch(
                caseId: $case->id,
                fileHash: $hash,
                originalName: $file->getClientOriginalName(),
                size: (int) $file->getSize(),
                excludedDocumentId: $replacement?->id,
            );

            $path = $file->store('documents/' . $case->uuid, 'private');

            $document = Document::create([
                'case_id' => $case->id,
                'uploaded_by' => $actor->id,
                'category_id' => $validated['category_id'] ?? null,
                'source_type' => $validated['source_type'],
                'source_label' => self::SOURCE_OPTIONS[$validated['source_type']]['label'] ?? null,
                'original_filename' => $file->getClientOriginalName(),
                'stored_path' => $path,
                'file_hash' => $hash,
                'mime_type' => $file->getMimeType(),
                'file_size' => $file->getSize(),
                'status' => 'uploaded',
                'version' => $replacement ? ((int) $replacement->version + 1) : 1,
                'replaces_document_id' => $replacement?->id,
                'duplicate_of_document_id' => $replacement ? null : $duplicate?->id,
                'notes' => $validated['notes'] ?? null,
                'metadata' => [
                    'source_detail' => $this->nullableTrim($validated['source_detail'] ?? null),
                    'manual_imported' => $validated['source_type'] !== 'portal_upload',
                    'staff_file_hub' => [
                        'uploaded_at' => now()->toIso8601String(),
                        'uploaded_by_user_id' => $actor->id,
                        'uploaded_by_name' => $actor->name,
                    ],
                    'assistive' => [
                        'service_bucket' => $case->serviceType?->name,
                        'case_number' => $case->case_number,
                        'classification_status' => ! empty($validated['category_id']) ? 'staff_selected_category' : 'queued',
                        'routing_status' => 'linked_to_selected_case',
                        'filename_hint' => $this->filenameHint($file->getClientOriginalName()),
                    ],
                    'duplicate_detection' => $duplicate ? [
                        'matched_document_id' => $duplicate->id,
                        'matched_via' => $hash && $duplicate->file_hash === $hash ? 'file_hash' : 'filename_and_size',
                    ] : null,
                ],
            ]);

            $document->markExtractionPending();
            dispatch(new ExtractDocumentTextJob($document));
            app(\App\Services\Documents\ChecklistSuggestionOrchestrator::class)
                ->markStale($case->id, 'document_uploaded');

            AuditLog::record('document.manual_upload', $document, null, [
                'case_id' => $case->id,
                'client_id' => $case->client_id,
                'service_type_id' => $case->service_type_id,
                'source_type' => $document->resolved_source_type,
                'source_detail' => data_get($document->metadata, 'source_detail'),
                'duplicate_of_document_id' => $document->duplicate_of_document_id,
                'replaces_document_id' => $document->replaces_document_id,
            ]);

            $created[] = $document;
        }

        return $created;
    }

    public function filtersFromRequest(Request $request): array
    {
        return [
            'search' => trim((string) $request->string('search')->value()),
            'client_id' => $this->nullableInt($request->query('client_id')),
            'case_id' => $this->nullableInt($request->query('case_id')),
            'service_type_id' => $this->nullableInt($request->query('service_type_id')),
            'source_type' => $this->nullableString($request->query('source_type')),
            'status' => $this->nullableString($request->query('status')),
        ];
    }

    private function documentsQuery(array $filters): Builder
    {
        return Document::query()
            ->with([
                'taxCase.client',
                'taxCase.serviceType',
                'uploader',
                'category',
                'replacedDocument',
                'duplicateOfDocument',
                'replacementDocuments',
            ])
            ->when($filters['search'], function (Builder $query, string $search) {
                $query->where(function (Builder $inner) use ($search) {
                    $inner->where('original_filename', 'like', '%' . $search . '%')
                        ->orWhere('source_label', 'like', '%' . $search . '%')
                        ->orWhere('ai_classification', 'like', '%' . $search . '%')
                        ->orWhereHas('taxCase', fn (Builder $related) => $related
                            ->where('case_number', 'like', '%' . $search . '%')
                            ->orWhereHas('client', fn (Builder $client) => $client
                                ->where('name', 'like', '%' . $search . '%')
                                ->orWhere('email', 'like', '%' . $search . '%')))
                        ->orWhereHas('uploader', fn (Builder $related) => $related
                            ->where('name', 'like', '%' . $search . '%'));
                });
            })
            ->when($filters['client_id'], fn (Builder $query, int $clientId) => $query
                ->whereHas('taxCase', fn (Builder $related) => $related->where('client_id', $clientId)))
            ->when($filters['case_id'], fn (Builder $query, int $caseId) => $query
                ->where('case_id', $caseId))
            ->when($filters['service_type_id'], fn (Builder $query, int $serviceTypeId) => $query
                ->whereHas('taxCase', fn (Builder $related) => $related->where('service_type_id', $serviceTypeId)))
            ->when($filters['source_type'], function (Builder $query, string $sourceType) {
                $query->where(function (Builder $inner) use ($sourceType) {
                    $inner->where('source_type', $sourceType);

                    if ($sourceType === 'portal_upload') {
                        $inner->orWhere(function (Builder $fallback) {
                            $fallback->whereNull('source_type')
                                ->whereHas('taxCase', function (Builder $caseQuery) {
                                    $caseQuery->whereColumn('cases.client_id', 'documents.uploaded_by');
                                });
                        });
                    }

                    if ($sourceType === 'staff_manual') {
                        $inner->orWhere(function (Builder $fallback) {
                            $fallback->whereNull('source_type')
                                ->whereHas('taxCase', function (Builder $caseQuery) {
                                    $caseQuery->whereColumn('cases.client_id', '!=', 'documents.uploaded_by');
                                });
                        });
                    }
                });
            })
            ->when($filters['status'], fn (Builder $query, string $status) => $query
                ->where('status', $status))
            ->latest('created_at');
    }

    private function stats(array $filters): array
    {
        $query = $this->documentsQuery($filters);

        return [
            'total' => (clone $query)->count(),
            'awaiting_review' => (clone $query)->whereIn('status', ['uploaded', 'pending', 'classified'])->count(),
            'manual_imports' => (clone $query)->whereIn('source_type', ['staff_manual', 'email_intake', 'whatsapp_import'])->count(),
            'duplicates_flagged' => (clone $query)->whereNotNull('duplicate_of_document_id')->count(),
            'version_replacements' => (clone $query)->whereNotNull('replaces_document_id')->count(),
        ];
    }

    private function caseOptions(?int $clientId): Collection
    {
        return TaxCase::query()
            ->with(['client', 'serviceType'])
            ->when($clientId, fn (Builder $query, int $id) => $query->where('client_id', $id))
            ->orderByDesc('updated_at')
            ->limit(200)
            ->get();
    }

    private function replaceOptions(?int $caseId): Collection
    {
        if (! $caseId) {
            return collect();
        }

        return Document::query()
            ->where('case_id', $caseId)
            ->latest('created_at')
            ->limit(50)
            ->get(['id', 'original_filename', 'version', 'created_at']);
    }

    private function replaceOptionsByCase(Collection $cases): array
    {
        $caseIds = $cases->pluck('id')->filter()->all();

        if ($caseIds === []) {
            return [];
        }

        return Document::query()
            ->whereIn('case_id', $caseIds)
            ->latest('created_at')
            ->get(['id', 'case_id', 'original_filename', 'version', 'created_at'])
            ->groupBy('case_id')
            ->map(fn (Collection $documents) => $documents
                ->take(20)
                ->map(fn (Document $document) => [
                    'id' => $document->id,
                    'label' => $document->original_filename . ' · v' . $document->version,
                    'created_at' => optional($document->created_at)->format('M j, Y g:i A'),
                ])
                ->values()
                ->all())
            ->all();
    }

    private function duplicateMatch(
        int $caseId,
        ?string $fileHash,
        string $originalName,
        int $size,
        ?int $excludedDocumentId = null,
    ): ?Document {
        return Document::query()
            ->where('case_id', $caseId)
            ->when($excludedDocumentId, fn (Builder $query, int $documentId) => $query->whereKeyNot($documentId))
            ->where(function (Builder $query) use ($fileHash, $originalName, $size) {
                if ($fileHash) {
                    $query->where('file_hash', $fileHash);
                    $query->orWhere(function (Builder $fallback) use ($originalName, $size) {
                        $fallback->where('original_filename', $originalName)
                            ->where('file_size', $size);
                    });
                    return;
                }

                $query->where('original_filename', $originalName)
                    ->where('file_size', $size);
            })
            ->latest('created_at')
            ->first();
    }

    private function fileHash(UploadedFile $file): ?string
    {
        $realPath = $file->getRealPath();

        if (! is_string($realPath) || $realPath === '' || ! is_file($realPath)) {
            return null;
        }

        $hash = @hash_file('sha256', $realPath);

        return is_string($hash) && $hash !== '' ? $hash : null;
    }

    private function filenameHint(string $filename): ?string
    {
        $normalized = strtolower($filename);

        return match (true) {
            str_contains($normalized, 'w2') || str_contains($normalized, 'w-2') => 'Filename suggests a W-2 wage document.',
            str_contains($normalized, '1099') => 'Filename suggests a 1099 income document.',
            str_contains($normalized, 'bank') || str_contains($normalized, 'statement') => 'Filename suggests a financial statement or bank record.',
            str_contains($normalized, 'engagement') => 'Filename suggests a signed engagement or service letter.',
            str_contains($normalized, 'passport') || str_contains($normalized, 'license') || str_contains($normalized, 'id') => 'Filename suggests an identity document.',
            default => null,
        };
    }

    private function nullableInt(mixed $value): ?int
    {
        return is_numeric($value) ? (int) $value : null;
    }

    private function nullableString(mixed $value): ?string
    {
        $trimmed = trim((string) $value);

        return $trimmed !== '' ? $trimmed : null;
    }

    private function nullableTrim(?string $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed !== '' ? $trimmed : null;
    }
}
