<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\WithFileUploads;
use App\Models\Request;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class RefundEstimateForm extends Component
{
    use WithFileUploads;

    public $name;
    public $email;
    public $phone;
    public $primaryDocument;
    public $comments;
    public array $additionalDocuments = [];

    protected $rules = [
        'name' => 'required|string|max:255',
        'email' => 'required|email',
        'phone' => 'required|string|max:20',
        'primaryDocument' => 'nullable|mimes:jpg,jpeg,png,pdf,xls,xlsx,csv|max:10240',
        'comments' => 'nullable|string',
        'additionalDocuments' => 'nullable|array',
        'additionalDocuments.*' => 'file|mimes:jpg,jpeg,png,pdf,xls,xlsx,csv|max:10240',
    ];

    public function submit()
    {
        $this->validate();

        $email = strtolower(trim($this->email));
        $this->email = $email;

        // 1. Resolve a Safe Service Type
        $serviceType = \App\Models\ServiceType::firstOrCreate(
            ['slug' => 'refund-estimate'],
            ['name' => 'Refund Estimate / Intake', 'is_active' => true, 'description' => 'Public refund estimate inquiries']
        );

        // 2. Prepare Lead UUID to isolate file storage
        $leadUuid = (string) \Illuminate\Support\Str::uuid();
        $storedFilesMetadata = [];

        // 3. Process Primary Document
        if ($this->primaryDocument) {
            $storedFilesMetadata[] = [
                'original_name' => $this->primaryDocument->getClientOriginalName(),
                'stored_path' => $this->primaryDocument->store('leads/' . $leadUuid, 'private'),
                'mime_type' => $this->primaryDocument->getMimeType(),
                'size' => $this->primaryDocument->getSize(),
            ];
        }

        // 4. Process Additional Documents
        if (!empty($this->additionalDocuments)) {
            foreach ($this->additionalDocuments as $uploadedFile) {
                if ($uploadedFile) {
                    $storedFilesMetadata[] = [
                        'original_name' => $uploadedFile->getClientOriginalName(),
                        'stored_path' => $uploadedFile->store('leads/' . $leadUuid, 'private'),
                        'mime_type' => $uploadedFile->getMimeType(),
                        'size' => $uploadedFile->getSize(),
                    ];
                }
            }
        }

        // 5. Create or Collapse the Lead
        $isReturningClient = \App\Models\User::where('email', $email)->exists();
        $nameParts = explode(' ', trim($this->name), 2);

        $existingLead = \App\Models\Lead::where('email', $email)
            ->whereNotIn('status', ['converted', 'lost', 'unqualified'])
            ->latest('id')
            ->first();

        if ($existingLead) {
            $meta = $existingLead->metadata ?? [];
            if ($this->comments) {
                $meta['comments'] = ($meta['comments'] ?? '') . "\n\n[Additional Submission ".now()->format('Y-m-d H:i')."]\n" . $this->comments;
            }
            if (!empty($storedFilesMetadata)) {
                $meta['uploaded_documents'] = array_merge($meta['uploaded_documents'] ?? [], $storedFilesMetadata);
            }
            $meta['is_returning_client'] = $isReturningClient;
            
            $existingLead->update([
                'metadata' => $meta,
                'status' => 'new', // Flag back to new if they submit again
            ]);
            
            \App\Jobs\ProcessLeadScoring::dispatch($existingLead);
        } else {
            $newLead = \App\Models\Lead::create([
                'uuid' => $leadUuid,
                'first_name' => $nameParts[0],
                'last_name' => $nameParts[1] ?? 'Unknown',
                'email' => $email,
                'phone' => $this->phone,
                'service_type_id' => $serviceType->id,
                'status' => 'new',
                'urgency' => 'medium',
                'source_page' => url()->current(),
                'metadata' => [
                    'source' => 'Refund Estimate Form',
                    'comments' => $this->comments ?? 'None',
                    'uploaded_documents' => $storedFilesMetadata,
                    'is_returning_client' => $isReturningClient,
                ],
                // Lead tracking defaults
                'score' => 50,
            ]);

            \App\Jobs\ProcessLeadScoring::dispatch($newLead);
        }

        session()->flash('success', 'Your refund estimate request has been submitted!');

        $this->reset(['name', 'email', 'phone', 'primaryDocument', 'additionalDocuments', 'comments']);
    }

    public function render()
    {
        return view('livewire.refund-estimate-form');
    }
}

