<?php

namespace App\Livewire\Portal;

use App\Models\TaxCase;
use Livewire\Component;

class CaseShow extends Component
{
    public TaxCase $taxCase;
    public string $newMessageBody = '';

    public function mount(TaxCase $case): void
    {
        // Ensure client can only view their own case
        abort_unless($case->client_id === auth()->id(), 403);
        $this->taxCase = $case;
    }

    public function sendMessage(): void
    {
        if (empty(trim($this->newMessageBody))) return;

        // Fallback to the primary Admin if the case is currently unassigned (e.g. Intake phase)
        // This satisfies the SQLite NOT NULL constraint on communications.user_id.
        $recipientId = $this->taxCase->assigned_preparer_id 
            ?? \App\Models\User::role('admin')->value('id') 
            ?? 1;

        $this->taxCase->communications()->create([
            'user_id' => $recipientId,
            'sent_by' => auth()->id(),
            'channel' => 'portal',
            'direction' => 'inbound',
            'subject' => 'Message regarding ' . $this->taxCase->case_number,
            'body' => $this->newMessageBody,
            'status' => 'sent',
            'sent_at' => now(),
        ]);

        try {
            $recipientEmail = \App\Models\User::find($recipientId)?->email ?? 'admin@taxdeas.com';
            \Illuminate\Support\Facades\Mail::to($recipientEmail)
                ->queue(new \App\Mail\NewClientMessageMail($this->taxCase));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('NewClientMessageMail queue failed: ' . $e->getMessage());
        }

        $this->newMessageBody = '';
        $this->taxCase->load('communications.sender');
    }

    public function render()
    {
        $this->taxCase->load([
            'serviceType',
            'assignedPreparer',
            'assignedReviewer',
            'documents.category',
            'checklists.items',
            'statusHistory',
            'communications.sender',
        ]);

        return view('livewire.portal.case-show');
    }
}
