<?php

namespace App\Livewire\Referrals;

use App\Models\Referral;
use Livewire\WithPagination;
use Livewire\Component;
use Livewire\Attributes\Layout;
use Illuminate\Support\Facades\Schema;

#[Layout('components.layouts.admin')]
class Index extends Component
{
    use WithPagination;
    
    public $page = 1;
    public string $search = '';
    public ?string $sortColumn = 'name';
    public string $sortDirection = 'asc';
    public array $selected = [];
    public bool $isAllSelectedOnPage = false;

    protected $queryString = ['search'];

    public function mount()
    {
        $this->selected = [];
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    protected function getCurrentPageIds(): array
    {
        $search = $this->search;
        return Referral::query()
            ->when($search, function($query) use ($search) {
                $query->where(function($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('ref_name', 'like', "%{$search}%")
                        ->orWhere('ref_email', 'like', "%{$search}%")
                        ->orWhere('ref_phone', 'like', "%{$search}%")
                        ->orWhere('comments', 'like', "%{$search}%");
                });
            })
            ->when($this->sortColumn && Schema::hasColumn((new Referral())->getTable(), $this->sortColumn), function($q) {
                $q->orderBy($this->sortColumn, $this->sortDirection);
            })
            ->forPage($this->page ?? 1, 10)
            ->pluck('id')
            ->map(fn($id) => (string) $id)
            ->toArray();
    }

    public function toggleSelectAll(): void
    {
        $currentPageIds = $this->getCurrentPageIds();
        
        if ($this->isAllSelectedOnPage) {
            $this->selected = array_values(array_diff($this->selected ?? [], $currentPageIds));
            $this->isAllSelectedOnPage = false;
        } else {
            $this->selected = array_values(array_unique(array_merge($this->selected ?? [], $currentPageIds)));
            $this->isAllSelectedOnPage = true;
        }
    }

    public function bulkDelete(): void
    {
        if (empty($this->selected)) {
            session()->flash('error', 'No referrals selected for deletion');
            return;
        }

        $count = Referral::whereIn('id', $this->selected)->count();
        Referral::whereIn('id', $this->selected)->delete();
        
        $this->selected = [];
        $this->isAllSelectedOnPage = false;
        session()->flash('success', $count . ' referrals have been deleted successfully.');
    }

    public function destroy($id): void
    {
        $referral = Referral::find($id);

        if (!$referral) {
            session()->flash('error', 'Referral not found');
            return;
        }

        $referral->delete();
        session()->flash('success', 'Referral deleted successfully');
    }

    public function exportSelected()
    {
        if (empty($this->selected)) {
            session()->flash('error', 'No referrals selected for export');
            return;
        }

        return response()->streamDownload(function() {
            $output = fopen('php://output', 'w');
            
            // Header
            fputcsv($output, [
                'ID', 
                'Referrer Name', 
                'Referrer Email', 
                'Referrer Phone',
                'Referred Name',
                'Referred Email',
                'Referred Phone',
                'Comments',
                'Created At'
            ]);
            
            // Data
            Referral::whereIn('id', $this->selected)->each(function($referral) use ($output) {
                fputcsv($output, [
                    $referral->id,
                    $referral->name,
                    $referral->email,
                    $referral->phone,
                    $referral->ref_name,
                    $referral->ref_email,
                    $referral->ref_phone,
                    $referral->comments,
                    $referral->created_at->format('Y-m-d H:i:s')
                ]);
            });
            
            fclose($output);
        }, 'referrals.csv', [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename=referrals.csv',
        ]);
    }

    public function render()
    {
        $search = $this->search;
        $referrals = Referral::query()
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('ref_name', 'like', "%{$search}%")
                        ->orWhere('ref_email', 'like', "%{$search}%")
                        ->orWhere('ref_phone', 'like', "%{$search}%")
                        ->orWhere('comments', 'like', "%{$search}%");
                });
            })
            ->when($this->sortColumn && Schema::hasColumn((new Referral())->getTable(), $this->sortColumn), function($q) {
                $q->orderBy($this->sortColumn, $this->sortDirection);
            })
            ->paginate(10);

        return view('livewire.referrals.index', [
            'referrals' => $referrals,
        ]);
    }

    public function sortBy(string $column): void
    {
        $allowed = ['name', 'email', 'phone', 'ref_name', 'ref_email', 'ref_phone'];
        if (! in_array($column, $allowed, true)) return;
        if (! Schema::hasColumn((new Referral())->getTable(), $column)) return;

        if ($this->sortColumn === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortColumn = $column;
            $this->sortDirection = 'asc';
        }

        $this->resetPage();
    }
}


