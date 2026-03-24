<?php

namespace App\Livewire\Requests;

use App\Models\Request;
use App\Models\User;
use Livewire\WithPagination;
use Livewire\Component;
use Livewire\Attributes\Layout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('components.layouts.admin')]
class Index extends Component
{
    use WithPagination;

    public $page = 1;
    public string $search = '';
    public ?string $sortColumn = 'name';
    public string $sortDirection = 'asc';
    public array $statusOptions = [];
    public array $selected = [];
    public bool $isAllSelectedOnPage = false;
    public $assignUser = null;
    public bool $showAssignModal = false;
    public array $availableUsers = [];

    protected $queryString = ['search'];
    protected $paginationTheme = 'tailwind';

    public function mount()
    {
        $this->search = request()->query('search', '');
        $this->availableUsers = User::role(['Admin', 'Editor'])->get()->toArray();
        $this->statusOptions = [
            ['value' => 'pending', 'label' => 'Pending'],
            ['value' => 'in_progress', 'label' => 'In Progress'],
            ['value' => 'on_hold', 'label' => 'On Hold'],
            ['value' => 'completed', 'label' => 'Completed'],
            ['value' => 'cancelled', 'label' => 'Cancelled']
        ];
    }

    public function showAssignment()
    {
        if (empty($this->selected)) {
            session()->flash('error', 'Please select requests to assign');
            return;
        }
        $this->showAssignModal = true;
    }

    public function updatedIsAllSelectedOnPage($value)
    {
        $this->toggleAllOnPage();
    }

    public function updatedPage()
    {
        $this->isAllSelectedOnPage = false;
    }

    protected function getCurrentPageIds(): array
    {
        $search = $this->search;
        $user = Auth::user();
        
        $query = Request::query()
            ->when($search, function($query) use ($search) {
                $query->where(function($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%")
                      ->orWhere('phone', 'like', "%{$search}%")
                      ->orWhere('status', 'like', "%{$search}%")
                      ->orWhere('comments', 'like', "%{$search}%");
                });
            })
            ->when($user->hasRole('Editor') && !$user->hasRole('Admin'), function($query) use ($user) {
                $query->where('assigned_user', $user->id);
            })
        ;

        if ($this->sortColumn && Schema::hasColumn((new Request())->getTable(), $this->sortColumn)) {
            $query->orderBy($this->sortColumn, $this->sortDirection);
        }

        return $query->forPage($this->page ?? 1, 10)->pluck('id')->toArray();
    }

    public function toggleAllOnPage(): void 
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

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function bulkDelete(): void
    {
        if (empty($this->selected)) {
            session()->flash('error', 'No requests selected for deletion');
            return;
        }

        // Only allow admin to bulk delete
        if (!Auth::user()->hasRole('Admin')) {
            session()->flash('error', 'You do not have permission to delete requests');
            return;
        }

        $count = Request::whereIn('id', $this->selected)->count();
        Request::whereIn('id', $this->selected)->delete();
        
        $this->selected = [];
        $this->isAllSelectedOnPage = false;
        session()->flash('success', $count . ' requests have been deleted successfully.');
    }

    public function bulkAssign(): void
    {
        if (empty($this->selected)) {
            session()->flash('error', 'No requests selected for assignment');
            return;
        }

        if (!$this->assignUser) {
            session()->flash('error', 'Please select a user to assign');
            return;
        }

        Request::whereIn('id', $this->selected)
            ->update(['assigned_user' => $this->assignUser]);

        $this->selected = [];
        $this->isAllSelectedOnPage = false;
        $this->showAssignModal = false;
        $this->assignUser = null;

        session()->flash('success', 'Requests have been assigned successfully.');
    }

    public function exportSelected()
    {
        if (empty($this->selected)) {
            session()->flash('error', 'No requests selected for export');
            return;
        }

        return response()->streamDownload(function() {
            $output = fopen('php://output', 'w');
            
            // Header
            fputcsv($output, [
                'ID',
                'Name',
                'Email',
                'Phone',
                'Status',
                'Comments',
                'Assigned To',
                'Created At'
            ]);
            
            // Data
            Request::whereIn('id', $this->selected)
                ->with(['assignedUser'])
                ->each(function($request) use ($output) {
                    fputcsv($output, [
                        $request->id,
                        $request->name,
                        $request->email,
                        $request->phone,
                        $request->status,
                        $request->comments,
                        optional($request->assignedUser)->name ?? 'Not Assigned',
                        $request->created_at->format('Y-m-d H:i:s')
                    ]);
                });
            
            fclose($output);
        }, 'requests.csv', [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename=requests.csv',
        ]);
    }

    public function render()
    {
        $search = $this->search;
        $user = Auth::user();
        
        $query = Request::query()
            ->when($search, function($query) use ($search) {
                $query->where(function($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%")
                      ->orWhere('phone', 'like', "%{$search}%")
                      ->orWhere('status', 'like', "%{$search}%")
                      ->orWhere('comments', 'like', "%{$search}%");
                });
            })
            ->when($user->hasRole('Editor') && !$user->hasRole('Admin'), function($query) use ($user) {
                $query->where('assigned_user', $user->id);
            });

        if ($this->sortColumn && Schema::hasColumn((new Request())->getTable(), $this->sortColumn)) {
            $query->orderBy($this->sortColumn, $this->sortDirection);
        }

        $requests = $query->paginate(10);
            
        return view('livewire.requests.index', [
            'requests' => $requests
        ]);
    }

    public function sortBy(string $column)
    {
        $allowed = ['name', 'email', 'phone', 'assigned_user', 'status'];
        if (! in_array($column, $allowed, true)) return;
        if (! Schema::hasColumn((new Request())->getTable(), $column)) return;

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
        $request = Request::find($id);
        
        if ($request) {
            // Check if user has permission to delete this request
            $user = Auth::user();
            if ($user->hasRole('Editor') && !$user->hasRole('Admin')) {
                // Editor users can only delete requests assigned to them
                if ($request->assigned_user !== $user->id) {
                    session()->flash('error', 'You can only delete requests assigned to you.');
                    return;
                }
            }
            
            $request->delete();
            session()->flash('success', 'Request deleted successfully');
        }
    }
}
