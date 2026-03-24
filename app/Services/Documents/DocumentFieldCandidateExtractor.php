<?php

namespace App\Services\Documents;

use App\Models\Document;

class DocumentFieldCandidateExtractor
{
    public function extract(Document $document): array
    {
        $payload = $document->getExtractionPayload();
        $extraction = $payload['extraction'] ?? [];
        $rawText = is_string($payload['raw_text'] ?? null) ? trim((string) $payload['raw_text']) : '';

        if (
            ($extraction['status'] ?? null) !== 'completed'
            || (bool) ($extraction['raw_valid'] ?? false) !== true
            || $rawText === ''
        ) {
            return [
                'status' => 'skipped',
                'reason' => 'extraction_not_ready',
                'schema' => null,
                'confidence' => null,
                'fields' => [],
            ];
        }

        $classificationSlug = $this->resolveClassificationSlug($document);
        $schema = $this->resolveSchema($classificationSlug, $document->original_filename, $rawText);

        if ($schema === null) {
            return [
                'status' => 'skipped',
                'reason' => 'classification_not_supported',
                'schema' => null,
                'confidence' => null,
                'fields' => [],
            ];
        }

        if ($schema === 'w2') {
            return $this->extractW2Fields($rawText);
        }

        if ($schema === 'form_1099') {
            return $this->extract1099Fields($classificationSlug, $rawText);
        }

        return $this->extractPaystubFields($rawText);
    }

    private function resolveClassificationSlug(Document $document): ?string
    {
        $slug = $document->ai_classification ?: $document->category?->slug;
        if (!is_string($slug)) {
            return null;
        }

        $slug = strtolower(trim($slug));
        return $slug !== '' ? $slug : null;
    }

    private function resolveSchema(?string $classificationSlug, string $filename, string $rawText): ?string
    {
        if ($classificationSlug === 'w-2') {
            return 'w2';
        }

        if (is_string($classificationSlug) && (str_starts_with($classificationSlug, '1099-') || $classificationSlug === 'ssa-1099')) {
            return 'form_1099';
        }

        $signal = strtolower($filename . "\n" . $rawText);
        if (
            str_contains($signal, 'paystub')
            || str_contains($signal, 'pay stub')
            || str_contains($signal, 'earnings statement')
            || str_contains($signal, 'gross pay')
        ) {
            return 'paystub';
        }

        return null;
    }

    private function extractW2Fields(string $text): array
    {
        $fields = [
            'tax_year' => $this->extractYear($text),
            'employer_name' => $this->extractPattern($text, '/Employer(?:\s+name)?\s*[:\-]\s*([^\n]+)/i', 78),
            'employer_ein' => $this->extractPattern($text, '/\b(\d{2}\-\d{7})\b/', 90),
            'employee_name' => $this->extractPattern($text, '/Employee(?:\s+name)?\s*[:\-]\s*([^\n]+)/i', 75),
            'employee_ssn_last4' => $this->extractSsnLast4($text),
            'wages_tips_compensation' => $this->extractCurrency($text, '/Wages,\s*tips,\s*other compensation[^$\d]*([$]?\s?[\d,]+\.\d{2})/i', 90),
            'federal_income_tax_withheld' => $this->extractCurrency($text, '/Federal income tax withheld[^$\d]*([$]?\s?[\d,]+\.\d{2})/i', 90),
            'social_security_wages' => $this->extractCurrency($text, '/Social security wages[^$\d]*([$]?\s?[\d,]+\.\d{2})/i', 85),
            'medicare_wages_tips' => $this->extractCurrency($text, '/Medicare wages and tips[^$\d]*([$]?\s?[\d,]+\.\d{2})/i', 85),
            'state_wages_tips' => $this->extractCurrency($text, '/State wages,\s*tips,\s*etc\.[^$\d]*([$]?\s?[\d,]+\.\d{2})/i', 80),
        ];

        return $this->buildResult('w2', $fields, 3);
    }

    private function extract1099Fields(?string $classificationSlug, string $text): array
    {
        $fields = [
            'form_type' => $this->fieldValue($classificationSlug ? strtoupper($classificationSlug) : '1099', 95),
            'tax_year' => $this->extractYear($text),
            'payer_name' => $this->extractPattern($text, '/PAYER(?:\/RECIPIENT)?\s*[:\-]?\s*([^\n]+)/i', 76),
            'payer_tin_last4' => $this->extractTinLast4($text, '/PAYER\S*\s*TIN[^0-9]*(\d{2}\-\d{7}|\*+\d{4}|\d{9})/i'),
            'recipient_name' => $this->extractPattern($text, '/RECIPIENT\s*[:\-]?\s*([^\n]+)/i', 74),
            'recipient_tin_last4' => $this->extractTinLast4($text, '/RECIPIENT\S*\s*TIN[^0-9]*(\d{2}\-\d{7}|\*+\d{4}|\d{9})/i'),
            'nonemployee_compensation' => $this->extractCurrency($text, '/Nonemployee compensation[^$\d]*([$]?\s?[\d,]+\.\d{2})/i', 90),
            'interest_income' => $this->extractCurrency($text, '/Interest income[^$\d]*([$]?\s?[\d,]+\.\d{2})/i', 90),
            'dividends' => $this->extractCurrency($text, '/Total ordinary dividends[^$\d]*([$]?\s?[\d,]+\.\d{2})/i', 88),
            'gross_proceeds' => $this->extractCurrency($text, '/Gross proceeds[^$\d]*([$]?\s?[\d,]+\.\d{2})/i', 85),
            'federal_income_tax_withheld' => $this->extractCurrency($text, '/Federal income tax withheld[^$\d]*([$]?\s?[\d,]+\.\d{2})/i', 90),
        ];

        return $this->buildResult('form_1099', $fields, 3);
    }

    private function extractPaystubFields(string $text): array
    {
        $fields = [
            'pay_period_start' => $this->extractDate($text, '/Pay period(?:\s+start)?\s*[:\-]\s*([0-9\/\-]{6,10})/i'),
            'pay_period_end' => $this->extractDate($text, '/Pay period(?:\s+end)?\s*[:\-]\s*([0-9\/\-]{6,10})/i'),
            'pay_date' => $this->extractDate($text, '/Pay date\s*[:\-]\s*([0-9\/\-]{6,10})/i'),
            'employer_name' => $this->extractPattern($text, '/Employer(?:\s+name)?\s*[:\-]\s*([^\n]+)/i', 72),
            'employee_name' => $this->extractPattern($text, '/Employee(?:\s+name)?\s*[:\-]\s*([^\n]+)/i', 72),
            'gross_pay' => $this->extractCurrency($text, '/Gross pay[^$\d]*([$]?\s?[\d,]+\.\d{2})/i', 90),
            'net_pay' => $this->extractCurrency($text, '/Net pay[^$\d]*([$]?\s?[\d,]+\.\d{2})/i', 92),
            'federal_withholding' => $this->extractCurrency($text, '/Federal(?:\s+tax)?\s+withholding[^$\d]*([$]?\s?[\d,]+\.\d{2})/i', 85),
            'ytd_gross_pay' => $this->extractCurrency($text, '/YTD\s+gross(?:\s+pay)?[^$\d]*([$]?\s?[\d,]+\.\d{2})/i', 86),
            'ytd_net_pay' => $this->extractCurrency($text, '/YTD\s+net(?:\s+pay)?[^$\d]*([$]?\s?[\d,]+\.\d{2})/i', 86),
        ];

        return $this->buildResult('paystub', $fields, 3);
    }

    private function buildResult(string $schema, array $fields, int $minConfidentFields): array
    {
        $confidentCount = 0;
        $confidenceSum = 0;

        foreach ($fields as $entry) {
            if (($entry['value'] ?? null) !== null && is_numeric($entry['confidence'] ?? null)) {
                $confidentCount++;
                $confidenceSum += (int) $entry['confidence'];
            }
        }

        if ($confidentCount === 0) {
            return [
                'status' => 'needs_review',
                'reason' => 'no_fields_extracted',
                'schema' => $schema,
                'confidence' => null,
                'fields' => $fields,
            ];
        }

        $overallConfidence = (int) round($confidenceSum / max(1, $confidentCount));
        $status = $confidentCount >= $minConfidentFields ? 'completed' : 'needs_review';

        return [
            'status' => $status,
            'reason' => $status === 'completed' ? null : 'low_field_coverage',
            'schema' => $schema,
            'confidence' => $overallConfidence,
            'fields' => $fields,
        ];
    }

    private function extractPattern(string $text, string $pattern, int $confidence): array
    {
        if (preg_match($pattern, $text, $matches) === 1) {
            return $this->fieldValue(trim((string) $matches[1]), $confidence);
        }

        return $this->fieldValue(null, null);
    }

    private function extractYear(string $text): array
    {
        if (preg_match('/\b(20[0-4]\d)\b/', $text, $matches) === 1) {
            return $this->fieldValue((int) $matches[1], 80);
        }

        return $this->fieldValue(null, null);
    }

    private function extractDate(string $text, string $pattern): array
    {
        if (preg_match($pattern, $text, $matches) === 1) {
            return $this->fieldValue(trim((string) $matches[1]), 78);
        }

        return $this->fieldValue(null, null);
    }

    private function extractCurrency(string $text, string $pattern, int $confidence): array
    {
        if (preg_match($pattern, $text, $matches) === 1) {
            $raw = str_replace(['$', ',', ' '], '', (string) $matches[1]);
            if (is_numeric($raw)) {
                return $this->fieldValue((float) $raw, $confidence);
            }
        }

        return $this->fieldValue(null, null);
    }

    private function extractSsnLast4(string $text): array
    {
        if (preg_match('/\b(?:\*{3}|\d{3})[- ]?(?:\*{2}|\d{2})[- ]?(\d{4})\b/', $text, $matches) === 1) {
            return $this->fieldValue($matches[1], 78);
        }

        return $this->fieldValue(null, null);
    }

    private function extractTinLast4(string $text, string $pattern): array
    {
        if (preg_match($pattern, $text, $matches) === 1) {
            $digits = preg_replace('/\D+/', '', (string) $matches[1]) ?? '';
            if (strlen($digits) >= 4) {
                return $this->fieldValue(substr($digits, -4), 76);
            }
        }

        return $this->fieldValue(null, null);
    }

    private function fieldValue(mixed $value, ?int $confidence): array
    {
        return [
            'value' => $value,
            'confidence' => $confidence,
            'needs_review' => $value === null || ($confidence !== null && $confidence < 70),
        ];
    }
}

