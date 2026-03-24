<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Services\Staff\ClientFileHubService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClientFileHubController extends Controller
{
    public function index(Request $request, ClientFileHubService $fileHub)
    {
        return view('staff.files.index', $fileHub->pageData($request));
    }

    public function store(Request $request, ClientFileHubService $fileHub): RedirectResponse
    {
        $validated = $request->validate([
            'case_id' => ['required', 'exists:cases,id'],
            'category_id' => ['nullable', 'exists:document_categories,id'],
            'source_type' => ['required', Rule::in(array_keys($fileHub->sourceOptions()))],
            'source_detail' => ['nullable', 'string', 'max:160'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'replace_document_id' => ['nullable', 'exists:documents,id'],
            'files' => ['required', 'array', 'min:1'],
            'files.*' => ['file', 'max:20480', 'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx,csv,txt'],
        ]);

        $created = $fileHub->storeUploads($request->user(), $validated, $request->file('files', []));

        return redirect()
            ->route('staff.files.index', ['case_id' => $validated['case_id']])
            ->with('workspace_success', count($created) . ' file(s) added to the client archive.');
    }

    public function download(Document $document): StreamedResponse|RedirectResponse
    {
        if (! Storage::disk('private')->exists($document->stored_path)) {
            return back()->with('workspace_error', 'File could not be found in storage.');
        }

        return Storage::disk('private')->download($document->stored_path, $document->original_filename);
    }
}
