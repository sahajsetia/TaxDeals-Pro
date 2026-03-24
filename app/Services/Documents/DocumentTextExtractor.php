<?php

namespace App\Services\Documents;

use App\Models\Document;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

class DocumentTextExtractor
{
    private const MAX_TEXT_LENGTH = 40000;

    public function extract(Document $document): array
    {
        $disk = Storage::disk('private');

        if (!$disk->exists($document->stored_path)) {
            return $this->result(
                status: 'failed',
                text: null,
                confidence: null,
                error: 'Stored file not found on private disk.'
            );
        }

        $path = $disk->path($document->stored_path);
        $mime = strtolower((string) $document->mime_type);

        if ($this->isPlainTextMime($mime)) {
            $content = @file_get_contents($path);

            if (!is_string($content)) {
                return $this->result(
                    status: 'failed',
                    text: null,
                    confidence: null,
                    error: 'Unable to read text document contents.'
                );
            }

            $text = $this->sanitizeText($content);

            if ($text === '') {
                return $this->result(
                    status: 'needs_review',
                    text: null,
                    confidence: null,
                    error: 'Text document is empty after extraction.'
                );
            }

            return $this->result(
                status: 'completed',
                text: $text,
                confidence: 95,
                error: null
            );
        }

        if (str_contains($mime, 'pdf')) {
            return $this->extractPdfText($path);
        }

        if (str_starts_with($mime, 'image/')) {
            return $this->result(
                status: 'needs_review',
                text: null,
                confidence: null,
                error: 'Image OCR is not configured yet. Manual review required.'
            );
        }

        return $this->result(
            status: 'needs_review',
            text: null,
            confidence: null,
            error: 'Unsupported document type for extraction pipeline.'
        );
    }

    private function extractPdfText(string $path): array
    {
        if (!$this->hasPdfToTextBinary()) {
            return $this->result(
                status: 'needs_review',
                text: null,
                confidence: null,
                error: 'pdftotext binary is not available on this environment.'
            );
        }

        try {
            $process = new Process(['pdftotext', '-q', '-layout', $path, '-']);
            $process->setTimeout(30);
            $process->run();

            if (!$process->isSuccessful()) {
                return $this->result(
                    status: 'failed',
                    text: null,
                    confidence: null,
                    error: trim($process->getErrorOutput()) !== ''
                        ? trim($process->getErrorOutput())
                        : 'pdftotext exited unsuccessfully.'
                );
            }

            $text = $this->sanitizeText($process->getOutput());

            if ($text === '') {
                return $this->result(
                    status: 'needs_review',
                    text: null,
                    confidence: null,
                    error: 'No usable text extracted from PDF.'
                );
            }

            return $this->result(
                status: 'completed',
                text: $text,
                confidence: 80,
                error: null
            );
        } catch (\Throwable $e) {
            return $this->result(
                status: 'failed',
                text: null,
                confidence: null,
                error: $e->getMessage()
            );
        }
    }

    private function hasPdfToTextBinary(): bool
    {
        $process = new Process(['sh', '-lc', 'command -v pdftotext']);
        $process->run();
        return $process->isSuccessful();
    }

    private function isPlainTextMime(string $mime): bool
    {
        if (str_starts_with($mime, 'text/')) {
            return true;
        }

        return in_array($mime, [
            'application/json',
            'application/xml',
            'text/xml',
            'application/csv',
            'text/csv',
        ], true);
    }

    private function sanitizeText(string $text): string
    {
        $text = preg_replace('/[^\P{C}\n\t]+/u', '', $text) ?? '';
        $text = trim($text);

        if ($text === '') {
            return '';
        }

        return mb_substr($text, 0, self::MAX_TEXT_LENGTH);
    }

    private function result(string $status, ?string $text, ?int $confidence, ?string $error): array
    {
        return [
            'status' => $status,
            'text' => $text,
            'confidence' => $confidence,
            'error' => $error,
            'raw_valid' => is_string($text) && trim($text) !== '',
            'engine' => [
                'name' => 'local_text_extractor',
                'version' => 'v1',
            ],
        ];
    }
}

