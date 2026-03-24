<?php

namespace App\Livewire\Users;

use App\Models\User;
use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Schema;

class UserIndex extends Component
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

    // Reset pagination when search changes
    public function updatingSearch()
    {
        $this->resetPage();
    }

    protected function getCurrentPageIds()
    {
        $search = $this->search;
        $query = User::query()
            ->when($search, function($query) use ($search) {
                $query->where(function($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%");
                });
            })
        ;

        // Apply simple sorting only if the column exists on the users table
        if ($this->sortColumn && Schema::hasColumn((new User())->getTable(), $this->sortColumn)) {
            $query->orderBy($this->sortColumn, $this->sortDirection);
        }

        return $query->paginate(10)->pluck('id')->map(fn($id) => (string) $id)->toArray();
    }

    public function toggleSelectAll()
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

    public function bulkDelete()
    {
        if (empty($this->selected)) {
            session()->flash('error', 'No users selected for deletion');
            return;
        }

        $currentUser = Auth::user();
        
        // Remove current user from selection if present
        $this->selected = array_values(array_diff($this->selected ?? [], [(string)$currentUser->id]));
        
        if (empty($this->selected)) {
            session()->flash('error', 'Cannot delete your own account');
            return;
        }

        $count = User::whereIn('id', $this->selected)->count();
        User::whereIn('id', $this->selected)->delete();
        
        $this->selected = [];
        $this->isAllSelectedOnPage = false;
        session()->flash('success', $count . ' users have been deleted successfully.');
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
        $query = User::query()
            ->when($search, function($query) use ($search) {
                $query->where(function($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%");
                });
            });

        if ($this->sortColumn && Schema::hasColumn((new User())->getTable(), $this->sortColumn)) {
            $query->orderBy($this->sortColumn, $this->sortDirection);
        }

        $users = $query->paginate(10);

        // Update isAllSelectedOnPage based on current page selection state
        $currentPageIds = $users->pluck('id')->map(fn($id) => (string) $id)->toArray();
        $this->isAllSelectedOnPage = !empty($currentPageIds) && empty(array_diff($currentPageIds, $this->selected ?? []));
        
        $user = Auth::user();
        $layout = 'components.layouts.admin'; // default layout
        
        return view('livewire.users.user-index', [
            'users' => $users,
        ])->layout($layout);
    }

    public function sortBy(string $column)
    {
        $allowed = ['name', 'email', 'phone'];
        if (! in_array($column, $allowed, true)) return;

        // Only sort if the column actually exists on the users table
        if (! Schema::hasColumn((new User())->getTable(), $column)) return;

        if ($this->sortColumn === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortColumn = $column;
            $this->sortDirection = 'asc';
        }

        $this->resetPage();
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
