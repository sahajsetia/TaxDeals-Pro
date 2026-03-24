<?php

namespace App\Livewire\Settings;

use App\Models\Request;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;
use Illuminate\Support\Facades\Auth;

class UserRequests extends Component
{
    use WithPagination;

    public $page = 1;
    public $search = '';
    public $statusOptions = [];

    public function mount()
    {
        $this->statusOptions = collect(['pending', 'in_progress', 'on_hold', 'completed', 'cancelled'])
            ->map(function ($status) {
                return [
                    'label' => ucfirst(str_replace('_', ' ', $status)),
                    'value' => $status,
                ];
            })->toArray();
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function render()
    {
        $search = $this->search;
        $user = Auth::user();
        
        $requests = Request::query()
            ->where('user_id', $user->id) // Only show requests created by current user
            ->when($search, function($query) use ($search) {
                $query->where(function($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%")
                      ->orWhere('phone', 'like', "%{$search}%")
                      ->orWhere('status', 'like', "%{$search}%")
                      ->orWhere('comments', 'like', "%{$search}%");
                });
            })
            ->orderBy('created_at', 'desc')
            ->paginate(10);
            
        // Determine layout based on user role
        $layout = 'components.layouts.admin'; // default legacy fallback
        
        if ($user->hasAnyRole(['Admin', 'Staff', 'Preparer', 'Reviewer'])) {
            $layout = 'components.layouts.staff';
        } elseif ($user->hasRole('Client')) {
            $layout = 'components.layouts.portal';
        } elseif ($user->hasRole('User') && !$user->hasRole('Admin') && !$user->hasRole('Editor')) {
            $layout = 'components.layouts.app';
        }
        
        return view('livewire.settings.user-requests', [
            'requests' => $requests,
            'statusOptions' => $this->statusOptions,
        ])->layout($layout);
    }

    public function destroy($id)
    {
        $request = Request::find($id);
        
        if ($request && $request->user_id === Auth::id()) {
            $request->delete();
            session()->flash('success', 'Request deleted successfully');
        } else {
            session()->flash('error', 'You can only delete your own requests.');
        }
        
        return redirect()->route('settings.user-requests');
    }
}
