<?php

namespace App\Livewire\Referrals;

use App\Models\Referral;
use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Auth;

class ReferralIndex extends Component
{
    use WithPagination;
    
    public $page = 1;
    public $search = '';
    public $selected = [];
    public $isAllSelectedOnPage = false;

    protected $queryString = ['search'];

    public function updatingSearch()
    {
        $this->resetPage();
    }

    protected function getCurrentPageIds()
    {
        return Referral::query()
            ->when($this->search, function($query) {
                $query->where(function($q) {
                    $q->where('name', 'like', "%{$this->search}%")
                      ->orWhere('email', 'like', "%{$this->search}%")
                      ->orWhere('ref_name', 'like', "%{$this->search}%")
                      ->orWhere('ref_email', 'like', "%{$this->search}%");
                });
            })
            ->forPage($this->page, 10)
            ->pluck('id')
            ->map(fn($id) => (string) $id)
            ->toArray();
    }

    public function toggleSelectAll()
    {
        $currentPageIds = $this->getCurrentPageIds();
        
        if ($this->isAllSelectedOnPage) {
            $this->selected = array_values(array_diff($this->selected, $currentPageIds));
            $this->isAllSelectedOnPage = false;
        } else {
            $this->selected = array_values(array_unique(array_merge($this->selected, $currentPageIds)));
            $this->isAllSelectedOnPage = true;
        }
    }

    public function bulkDelete()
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
        $referrals = Referral::query()
            ->when($this->search, function($query) {
                $query->where(function($q) {
                    $q->where('name', 'like', "%{$this->search}%")
                      ->orWhere('email', 'like', "%{$this->search}%")
                      ->orWhere('ref_name', 'like', "%{$this->search}%")
                      ->orWhere('ref_email', 'like', "%{$this->search}%");
                });
            })
            ->paginate(10);

        // Update isAllSelectedOnPage based on current page selection state
        $currentPageIds = $referrals->pluck('id')->map(fn($id) => (string) $id)->toArray();
        $this->isAllSelectedOnPage = !empty($currentPageIds) && empty(array_diff($currentPageIds, $this->selected));
        
        return view('livewire.referrals.index', [
            'referrals' => $referrals
        ]);
    }
}