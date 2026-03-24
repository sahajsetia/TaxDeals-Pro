<?php

namespace App\Services\AI;

use App\Models\AiRun;
use App\Models\Document;
use App\Models\DocumentCategory;

class DocumentIntakeAgent extends BaseAgent
{
    protected function getAgentType(): string
    {
        return 'document_intake';
    }

    protected function getSystemPrompt(): string
    {
        return <<<'PROMPT'
You are a document classification agent for US Tax Deals.

Given a document's filename, MIME type, and any OCR/extracted text, classify it into the correct tax document category.

Available categories:
- w-2: Wage and Tax Statement
- 1099-nec, 1099-misc, 1099-int, 1099-div, 1099-b, 1099-r, 1099-g, 1099-k: Various 1099 forms
- k-1: Schedule K-1
- ssa-1099: Social Security Benefits
- 1098: Mortgage Interest
- 1098-t: Tuition
- 1098-e: Student Loan Interest
- charitable-receipts: Donation receipts
- medical-expenses: Medical records
- property-tax: Property tax statements
- id-document: Government-issued ID
- ssn-card: Social Security Card
- passport: Passport
- visa: Visa documents
- prior-year-return: Previous tax return
- ein-letter: EIN assignment
- profit-loss: P&L statement
- balance-sheet: Balance sheet
- bank-statements: Bank statements
- credit-card-statements: Credit card statements
- foreign-bank-statements: Foreign bank statements
- engagement-letter: Signed engagement letter
- other: Cannot classify

Respond ONLY in valid JSON:
{
    "category_slug": "string",
    "confidence": 0.0 to 1.0,
    "suggested_rename": "string (clean filename like 2025_W2_employer_name.pdf)",
    "extracted_info": {
        "tax_year": number or null,
        "employer_name": "string or null",
        "amount": number or null
    },
    "notes": "string"
}
PROMPT;
    }

    public function classify(Document $document): AiRun
    {
        $payload = $document->getExtractionPayload();
        $extraction = $payload['extraction'] ?? [];
        $rawText = is_string($payload['raw_text'] ?? null) ? trim($payload['raw_text']) : '';
        $ready = ($extraction['status'] ?? null) === 'completed'
            && (bool) ($extraction['raw_valid'] ?? false) === true
            && $rawText !== '';

        if (!$ready) {
            return $this->recordSkippedClassification($document, $payload);
        }

        $inputData = [
            'original_name' => $document->original_filename,
            'mime_type' => $document->mime_type,
            'size_bytes' => $document->file_size,
            'case_id' => $document->case_id,
            'extracted_text' => $rawText,
        ];

        $aiRun = $this->run(
            inputData: $inputData,
            caseId: $document->case_id,
            triggeredBy: auth()->id(),
        );

        if ($aiRun->status === 'completed' && $aiRun->output_data) {
            $this->applyClassification($document, $aiRun->output_data);
        }

        return $aiRun;
    }

    protected function processResponse(array $response, AiRun $aiRun): array
    {
        $content = $response['content'];
        $decoded = json_decode($content, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            if (preg_match('/```(?:json)?\s*(\{.*?\})\s*```/s', $content, $matches)) {
                $decoded = json_decode($matches[1], true);
            }
        }

        return $decoded ?? ['content' => $content, 'parse_error' => true];
    }

    private function applyClassification(Document $document, array $results): void
    {
        if (isset($results['parse_error'])) {
            $fallback = DocumentCategory::where('slug', 'other')->first();
            $document->update([
                'category_id' => $fallback?->id,
                'ai_classification' => 'other',
                'ai_confidence' => null,
                'status' => 'pending',
            ]);
            return;
        }

        $confidence = $this->normalizeConfidence($results['confidence'] ?? null);
        $categorySlug = strtolower(trim((string) ($results['category_slug'] ?? 'other')));
        if ($categorySlug === '') {
            $categorySlug = 'other';
        }

        $category = DocumentCategory::where('slug', $categorySlug)->first();
        if (!$category) {
            $categorySlug = 'other';
            $category = DocumentCategory::where('slug', 'other')->first();
        }

        // Low-confidence classifications are kept as fallback bucket until reviewed.
        if ($confidence === null || $confidence < 0.65) {
            $categorySlug = 'other';
            $category = DocumentCategory::where('slug', 'other')->first();
        }

        $document->update([
            'category_id' => $category?->id,
            'ai_classification' => $categorySlug,
            'ai_confidence' => $confidence,
            'status' => ($confidence !== null && $confidence >= 0.65) ? 'classified' : 'pending',
        ]);
    }

    private function recordSkippedClassification(Document $document, array $payload): AiRun
    {
        $extraction = $payload['extraction'] ?? [];

        return AiRun::create([
            'agent_type' => $this->getAgentType(),
            'case_id' => $document->case_id,
            'triggered_by' => auth()->id(),
            'status' => 'completed',
            'input_data' => [
                'document_id' => $document->id,
                'extraction_status' => $extraction['status'] ?? null,
                'raw_valid' => $extraction['raw_valid'] ?? false,
            ],
            'output_data' => [
                'skipped' => true,
                'reason' => 'extraction_not_ready',
                'extraction_status' => $extraction['status'] ?? null,
                'raw_valid' => $extraction['raw_valid'] ?? false,
            ],
            'duration_ms' => 0,
        ]);
    }

    private function normalizeConfidence(mixed $value): ?float
    {
        if (!is_numeric($value)) {
            return null;
        }

        $confidence = (float) $value;
        if ($confidence < 0) {
            $confidence = 0.0;
        }
        if ($confidence > 1) {
            $confidence = 1.0;
        }

        return round($confidence, 4);
    }
}
