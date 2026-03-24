<?php

namespace App\Livewire\Staff;

use App\Models\ReviewPacket;
use App\Services\Staff\StaffQueueActionService;
use Livewire\Component;
use Livewire\WithPagination;

class ReviewIndex extends Component
{
    use WithPagination;

    protected $queryString = [
        'filter' => ['except' => 'pending'],
        'mineOnly' => ['except' => false],
    ];

    public string $filter = 'pending';
    public bool $mineOnly = false;
    public array $selectedPacketIds = [];
    public ?int $bulkReviewerId = null;

    public function updatingFilter(): void
    {
        $this->clearPacketSelection();
        $this->resetPage();
    }

    public function updatingMineOnly(): void
    {
        $this->clearPacketSelection();
        $this->resetPage();
    }

    public function selectVisiblePackets(array $ids): void
    {
        $this->selectedPacketIds = array_values(array_unique(array_map('intval', $ids)));
    }

    public function clearPacketSelection(): void
    {
        $this->selectedPacketIds = [];
    }

    public function bulkAssignReviewer(): void
    {
        $selectedIds = $this->selectedPacketIds();
        if ($selectedIds === []) {
            session()->flash('review_message', 'Select at least one review packet first.');
            return;
        }

        if (!$this->bulkReviewerId) {
            session()->flash('review_message', 'Choose a reviewer before applying a bulk assignment.');
            return;
        }

        try {
            $service = app(StaffQueueActionService::class);
            $changed = 0;

            foreach (ReviewPacket::with(['reviewer', 'taxCase.serviceType'])->whereIn('id', $selectedIds)->get() as $packet) {
                if ($service->assignReviewPacketReviewer($packet, $this->bulkReviewerId, auth()->user(), 'Bulk assignment from reviewer console.')) {
                    $changed++;
                }
            }
        } catch (\RuntimeException $exception) {
            session()->flash('review_message', $exception->getMessage());
            return;
        }

        $this->clearPacketSelection();
        session()->flash('review_message', $changed > 0
            ? "Assigned {$changed} review packet(s) to the selected reviewer."
            : 'Selected review packets already had that reviewer.');
    }

    public function assignReviewer(int $packetId, int|string|null $userId = null): void
    {
        $packet = ReviewPacket::with(['reviewer', 'taxCase.serviceType'])->findOrFail($packetId);
        $userId = is_numeric($userId) ? (int) $userId : null;

        try {
            $changed = app(StaffQueueActionService::class)->assignReviewPacketReviewer(
                $packet,
                $userId,
                auth()->user(),
                'Inline assignment from reviewer console.'
            );
        } catch (\RuntimeException $exception) {
            session()->flash('review_message', $exception->getMessage());
            return;
        }

        session()->flash('review_message', $changed
            ? 'Reviewer assignment updated.'
            : 'Reviewer assignment unchanged.');
    }

    public function assignReviewerToMe(int $packetId): void
    {
        $this->assignReviewer($packetId, auth()->id());
    }

    public function render()
    {
        $query = ReviewPacket::with(['taxCase.serviceType', 'taxCase.client', 'taxCase.assignedPreparer', 'reviewer', 'flags', 'criticalFlags']);

        if ($this->filter === 'pending') {
            $query->where('status', 'pending');
        } elseif ($this->filter === 'in_review') {
            $query->where('status', 'in_review');
        } elseif ($this->filter !== 'all') {
            $query->where('status', $this->filter);
        }

        if ($this->mineOnly && auth()->id()) {
            $query->where('assigned_reviewer', auth()->id());
        }

        $query->latest();

        return view('livewire.staff.review-index', [
            'packets' => $query->paginate(15),
            'reviewers' => app(StaffQueueActionService::class)->reviewAssignableUsers(),
            'canSelfAssignReviewer' => auth()->user()?->hasAnyRole(['Admin', 'Reviewer']) ?? false,
        ]);
    }

    private function selectedPacketIds(): array
    {
        return array_values(array_unique(array_filter(array_map('intval', $this->selectedPacketIds))));
    }
}
