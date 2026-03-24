<?php

namespace App\Livewire\Staff;

use App\Models\ReviewPacket;
use App\Models\ReviewFlag;
use App\Models\Approval;
use Livewire\Component;

class ReviewShow extends Component
{
    public ReviewPacket $packet;
    public string $flagNotes = '';

    public function mount(ReviewPacket $reviewPacket): void
    {
        $this->packet = $reviewPacket;
    }

    public function resolveFlag(int $flagId): void
    {
        $flag = ReviewFlag::findOrFail($flagId);
        $flag->resolve(auth()->id(), $this->flagNotes);
        $this->flagNotes = '';
        $this->packet->refresh();
    }

    public function approve(): void
    {
        if ($this->packet->hasUnresolvedCritical()) {
            $this->addError('approval', 'Cannot approve — unresolved critical flags remain.');
            return;
        }

        Approval::create([
            'review_packet_id' => $this->packet->id,
            'approved_by' => auth()->id(),
            'decision' => 'approved',
            'notes' => 'Approved after review.',
        ]);

        $this->packet->update(['status' => 'approved']);
        $this->packet->taxCase->transitionStatus('approved', auth()->id(), 'Approved by reviewer');
    }

    public function requestRevisions(): void
    {
        $this->packet->update(['status' => 'revisions_requested']);
        $this->packet->taxCase->transitionStatus('revisions', auth()->id(), 'Revisions requested by reviewer');
    }

    public function render()
    {
        $this->packet->load([
            'taxCase.serviceType', 'taxCase.client', 'taxCase.assignedPreparer',
            'taxCase.documents', 'flags', 'approvals.approver', 'reviewer',
        ]);

        return view('livewire.staff.review-show');
    }
}
