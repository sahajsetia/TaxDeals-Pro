<?php

namespace App\Livewire\Staff;

use App\Models\Lead;
use App\Services\Leads\LeadOperationsAdvisor;
use App\Services\Staff\StaffQueueActionService;
use Carbon\Carbon;
use Livewire\Component;
use Livewire\WithPagination;

class LeadIndex extends Component
{
    use WithPagination;

    protected $queryString = [
        'filter' => ['except' => 'new'],
        'search' => ['except' => ''],
        'sortBy' => ['except' => 'created_at'],
        'sortDir' => ['except' => 'desc'],
        'prioritizeActionable' => ['except' => true],
        'mineOnly' => ['except' => false],
    ];

    public string $filter = 'new';
    public string $search = '';
    public string $sortBy = 'created_at';
    public string $sortDir = 'desc';
    public bool $prioritizeActionable = true;
    public bool $mineOnly = false;
    public array $selectedLeadIds = [];
    public ?int $bulkAssignToId = null;

    public function updatingSearch(): void
    {
        $this->clearSelection();
        $this->resetPage();
    }

    public function updatingFilter(): void
    {
        $this->clearSelection();
        $this->resetPage();
    }

    public function updatingPrioritizeActionable(): void
    {
        $this->clearSelection();
        $this->resetPage();
    }

    public function updatingMineOnly(): void
    {
        $this->clearSelection();
        $this->resetPage();
    }

    public function sort(string $column): void
    {
        if ($this->sortBy === $column) {
            $this->sortDir = $this->sortDir === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $column;
            $this->sortDir = 'desc';
        }
    }

    public function selectVisibleLeads(array $ids): void
    {
        $this->selectedLeadIds = array_values(array_unique(array_map('intval', $ids)));
    }

    public function clearSelection(): void
    {
        $this->selectedLeadIds = [];
    }

    public function bulkAssignSelectedLeads(): void
    {
        if (!$this->bulkAssignToId) {
            session()->flash('lead_queue_message', 'Choose an owner before applying bulk assignment.');
            return;
        }

        $selectedIds = $this->selectedLeadIds();
        if ($selectedIds === []) {
            session()->flash('lead_queue_message', 'Select at least one lead first.');
            return;
        }

        try {
            $service = app(StaffQueueActionService::class);
            $changed = 0;

            foreach (Lead::whereIn('id', $selectedIds)->get() as $lead) {
                if ($service->assignLead($lead, $this->bulkAssignToId, auth()->user(), 'Bulk assignment from lead pipeline.')) {
                    $changed++;
                }
            }
        } catch (\RuntimeException $exception) {
            session()->flash('lead_queue_message', $exception->getMessage());
            return;
        }

        $this->clearSelection();
        session()->flash('lead_queue_message', $changed > 0
            ? "Updated owner on {$changed} lead(s)."
            : 'Selected leads already had that owner.');
    }

    public function bulkSetSelectedLeadFollowUpTomorrow(): void
    {
        $selectedIds = $this->selectedLeadIds();
        if ($selectedIds === []) {
            session()->flash('lead_queue_message', 'Select at least one lead first.');
            return;
        }

        $service = app(StaffQueueActionService::class);
        $dueAt = now()->addDay()->setTime(9, 0);

        foreach (Lead::whereIn('id', $selectedIds)->get() as $lead) {
            $service->setLeadFollowUp($lead, auth()->user(), $dueAt, 'Bulk follow-up due set from lead pipeline.');
        }

        $this->clearSelection();
        session()->flash('lead_queue_message', 'Follow-up due set for selected leads.');
    }

    public function assignLeadOwner(int $leadId, int|string|null $userId = null): void
    {
        $lead = Lead::findOrFail($leadId);
        $userId = is_numeric($userId) ? (int) $userId : null;

        try {
            $changed = app(StaffQueueActionService::class)->assignLead(
                $lead,
                $userId,
                auth()->user(),
                'Inline assignment from lead pipeline.'
            );
        } catch (\RuntimeException $exception) {
            session()->flash('lead_queue_message', $exception->getMessage());
            return;
        }

        session()->flash('lead_queue_message', $changed
            ? 'Lead owner updated.'
            : 'Lead owner unchanged.');
    }

    public function assignLeadToMe(int $leadId): void
    {
        $this->assignLeadOwner($leadId, auth()->id());
    }

    public function quickLogFirstTouch(int $leadId): void
    {
        $lead = Lead::findOrFail($leadId);
        $execution = is_array($lead->metadata['conversion_execution'] ?? null)
            ? $lead->metadata['conversion_execution']
            : [];

        if (!empty($execution['first_touch']['logged_at'])) {
            session()->flash('lead_queue_message', 'First touch is already logged for that lead.');
            return;
        }

        app(StaffQueueActionService::class)->logLeadFirstTouch(
            $lead,
            auth()->user(),
            'phone',
            'Quick first-touch log from lead pipeline.'
        );

        session()->flash('lead_queue_message', 'First touch logged.');
    }

    public function quickSetLeadFollowUpTomorrow(int $leadId): void
    {
        $lead = Lead::findOrFail($leadId);
        app(StaffQueueActionService::class)->setLeadFollowUp(
            $lead,
            auth()->user(),
            Carbon::now()->addDay()->setTime(9, 0),
            'Quick follow-up due set from lead pipeline.'
        );

        session()->flash('lead_queue_message', 'Follow-up due set for tomorrow.');
    }

    public function render()
    {
        $advisor = app(LeadOperationsAdvisor::class);
        $queueActions = app(StaffQueueActionService::class);
        $userId = auth()->id();
        $query = Lead::with(['serviceType', 'leadSource', 'assignee', 'communications', 'aiRuns', 'cases']);

        if ($this->mineOnly && $userId) {
            $query->where('assigned_to', $userId);
        }

        if ($this->filter !== 'all') {
            $query->where('status', $this->filter);
        }

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('first_name', 'like', "%{$this->search}%")
                  ->orWhere('last_name', 'like', "%{$this->search}%")
                  ->orWhere('email', 'like', "%{$this->search}%");
            });
        }

        if ($this->prioritizeActionable) {
            $query
                ->orderByRaw("
                    CASE
                        WHEN status = 'qualified' THEN 0
                        WHEN status = 'contacted' THEN 1
                        WHEN status = 'new' THEN 2
                        ELSE 3
                    END
                ")
                ->orderByRaw("
                    CASE
                        WHEN assigned_to IS NULL AND status IN ('new', 'contacted', 'qualified') THEN 0
                        ELSE 1
                    END
                ")
                ->orderBy('created_at', 'asc');
        } else {
            $query->orderBy($this->sortBy, $this->sortDir);
        }

        $leads = $query->paginate(20);
        $leadAdvisories = [];

        $leads->getCollection()->transform(function (Lead $lead) use ($advisor, &$leadAdvisories) {
            $leadAdvisories[$lead->id] = $advisor->summarizeLead($lead);

            return $lead;
        });

        $summaryQuery = Lead::with(['serviceType', 'assignee', 'communications', 'aiRuns', 'cases'])
            ->whereIn('status', ['new', 'contacted', 'qualified']);

        if ($this->mineOnly && $userId) {
            $summaryQuery->where('assigned_to', $userId);
        }

        $countsQuery = Lead::query();
        if ($this->mineOnly && $userId) {
            $countsQuery->where('assigned_to', $userId);
        }

        $actionableSummary = $advisor->buildWorkbenchSummary($summaryQuery->get());

        return view('livewire.staff.lead-index', [
            'leads' => $leads,
            'counts' => [
                'new' => (clone $countsQuery)->where('status', 'new')->count(),
                'contacted' => (clone $countsQuery)->where('status', 'contacted')->count(),
                'qualified' => (clone $countsQuery)->where('status', 'qualified')->count(),
                'converted' => (clone $countsQuery)->where('status', 'converted')->count(),
                'lost' => (clone $countsQuery)->where('status', 'lost')->count(),
            ],
            'leadAdvisories' => $leadAdvisories,
            'commandCenterSummary' => $actionableSummary,
            'pendingInbox' => $actionableSummary['pending_inbox'] ?? [],
            'pendingInboxSummary' => $actionableSummary['pending_inbox_summary'] ?? [],
            'leadAssignableUsers' => $queueActions->leadAssignableUsers(),
            'canSelfAssignLeadOwner' => auth()->user()?->hasAnyRole(['Admin', 'Staff', 'Preparer']) ?? false,
        ]);
    }

    private function selectedLeadIds(): array
    {
        return array_values(array_unique(array_filter(array_map('intval', $this->selectedLeadIds))));
    }
}
