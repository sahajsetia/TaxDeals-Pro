<?php

namespace App\Livewire\Users;

use App\Models\User;
use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;

class UserIndex extends Component
{   
    use WithPagination;

    public $page = 1;
    public $search = '';
    public $selected = [];
    public $isAllSelectedOnPage = false;

    // Reset pagination when search changes
    public function updatingSearch()
    {
        $this->resetPage();
    }

    protected function getCurrentPageIds()
    {
        $search = $this->search;
        return User::query()
            ->when($search, function($query) use ($search) {
                $query->where(function($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->paginate(10)
            ->pluck('id')
            ->map(fn($id) => (string) $id)
            ->toArray();
    }

    public function toggleSelectAll()
    {
        $currentPageIds = $this->getCurrentPageIds();
        
        if ($this->isAllSelectedOnPage) {
            $this->selected = array_diff($this->selected, $currentPageIds);
            $this->isAllSelectedOnPage = false;
        } else {
            $this->selected = array_unique(array_merge($this->selected, $currentPageIds));
            $this->isAllSelectedOnPage = true;
        }
    }

    public function bulkDelete()
    {
        $currentUser = Auth::user();
        
        // Remove current user from selection if present
        $this->selected = array_diff($this->selected, [$currentUser->id]);
        
        User::whereIn('id', $this->selected)->delete();
        $this->selected = [];
        $this->isAllSelectedOnPage = false;
        session()->flash('success', 'Selected users have been deleted.');
    }

    public function exportSelected()
    {
        if (empty($this->selected)) {
            return;
        }

        return response()->streamDownload(function() {
            $output = fopen('php://output', 'w');
            
            // Header
            fputcsv($output, ['ID', 'Name', 'Email', 'Roles', 'Created At']);
            
            // Data
            User::whereIn('id', $this->selected)->each(function($user) use ($output) {
                fputcsv($output, [
                    $user->id,
                    $user->name,
                    $user->email,
                    $user->roles->pluck('name')->join(', '),
                    $user->created_at->format('Y-m-d H:i:s')
                ]);
            });
            
            fclose($output);
        }, 'users.csv');
    }

    public function render()
    {
        $search = $this->search;
        $users = User::query()
            ->when($search, function($query) use ($search) {
                $query->where(function($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->paginate(10);

        // Update isAllSelectedOnPage based on current page selection state
        $currentPageIds = $users->pluck('id')->map(fn($id) => (string) $id)->toArray();
        $this->isAllSelectedOnPage = !empty($currentPageIds) && empty(array_diff($currentPageIds, $this->selected ?? []));
        
        $user = Auth::user();
        $layout = 'components.layouts.admin'; // default layout
        
        return view('livewire.users.user-index', [
            'users' => $users,
        ])->layout($layout);
    }


    public function destroy($id)
    {
        $user = User::find($id);

        if ($user->id === Auth::user()->id) {
            return redirect()->route('users.index')->with('error', 'You cannot delete your own account');
        }

        if ($user) {
            $user->delete();
        }

        return redirect()->route('users.index')->with('success', 'User deleted successfully');
    }
}
