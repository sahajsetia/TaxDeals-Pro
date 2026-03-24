<?php

namespace App\Livewire\Requests;

use Livewire\Component;
use App\Models\Request;
use Livewire\Attributes\Layout;
use Illuminate\Support\Facades\Auth;

class Show extends Component
{
    public $request, $name, $email, $phone, $status, $comments, $user_id, $userOptions = [], $statusOptions = [], $files = [], $existingFiles = [], $additionalExistingFiles = [], $assigned_user, $assignedUserOptions = [];

    public function mount($id)
    {
        $requestModel = \App\Models\Request::findOrFail($id);
        
        // Check if user has permission to view this request
        $user = Auth::user();
        if ($user->hasRole('Editor') && !$user->hasRole('Admin')) {
            // Editor users can only view requests assigned to them
            if ($requestModel->assigned_user !== $user->id) {
                abort(403, 'You can only view requests assigned to you.');
            }
        } elseif ($user->hasRole('User') && !$user->hasRole('Admin') && !$user->hasRole('Editor')) {
            // User role users can only view requests they created
            if ($requestModel->user_id !== $user->id) {
                abort(403, 'You can only view your own requests.');
            }
        }
        
        $this->request = $requestModel;
        $this->name = $requestModel->name;
        $this->email = $requestModel->email;
        $this->phone = $requestModel->phone;
        $this->status = $requestModel->status;
        $this->comments = $requestModel->comments;
        $this->user_id = $requestModel->user_id;
        $this->assigned_user = $requestModel->assigned_user;
        $this->files = $requestModel->files ?? [];
        $this->existingFiles = $requestModel->files ?? [];
        $this->additionalExistingFiles = $requestModel->additional_files ?? [];
        $this->statusOptions = collect(['pending', 'in_progress', 'on_hold', 'completed', 'cancelled'])
            ->map(function ($status) {
                return [
                    'label' => ucfirst(str_replace('_', ' ', $status)),
                    'value' => $status,
                ];
            })->toArray();
        
        // Get all users for user_id (non-editable, just for display)
        $this->userOptions = \App\Models\User::all()->map(function ($user) {
            return [
                'label' => $user->name,
                'value' => $user->id,
            ];
        })->toArray();
        
        // Get only editor users for assigned_user dropdown
        $this->assignedUserOptions = \App\Models\User::role('Editor')->get()->map(function ($user) {
            return [
                'label' => $user->name,
                'value' => $user->id,
            ];
        })->toArray();
    }

    public function render()
    {
        // Determine layout based on user role
        $layout = 'components.layouts.admin'; // default layout
        $user = Auth::user();
        
        if ($user->hasRole('User') && !$user->hasRole('Admin') && !$user->hasRole('Editor')) {
            $layout = 'components.layouts.app';
        }
        
        return view('livewire.requests.show')->layout($layout);
    }
} 