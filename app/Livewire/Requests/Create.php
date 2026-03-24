<?php

namespace App\Livewire\Requests;

use App\Models\Request;
use Livewire\Component;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Auth;

class Create extends Component
{
    use WithFileUploads;

    public $name, $email, $phone, $status, $comments, $files = [], $additional_files = [], $statusOptions = [], $user_id, $userOptions = [], $assigned_user, $assignedUserOptions = [];

    public function mount()
    {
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
        
        if (!$this->user_id && count($this->userOptions) > 0) {
            $this->user_id = $this->userOptions[0]['value'];
        }
    }

    public function render()    
    {   
        // Determine layout based on user role
        $layout = 'components.layouts.admin'; // default layout
        $user = Auth::user();
        
        if ($user->hasRole('User') && !$user->hasRole('Admin') && !$user->hasRole('Editor')) {
            $layout = 'components.layouts.app';
        }
        
        return view('livewire.requests.create', [
            'statusOptions' => $this->statusOptions,
        ])->layout($layout);
    }

    public function store()
    {
        if (empty($this->status)) {
            $this->status = 'pending';
        }
        
        $user = Auth::user();
        $validationRules = [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:255',
            'user_id' => 'required|exists:users,id',
            'assigned_user' => 'nullable|exists:users,id',
            'comments' => 'nullable|string',
            'files' => 'required|array|min:1',
            'files.*' => 'required|file|max:10240',
            'additional_files' => 'nullable|array',
            'additional_files.*' => 'nullable|file|max:10240',
        ];
        
        // Only validate status for admin and editor users
        if ($user->hasRole('Admin') || $user->hasRole('Editor')) {
            $validationRules['status'] = 'required|in:pending,in_progress,on_hold,completed,cancelled';
        }
        
        $this->validate($validationRules);
        
        // Set status to pending for user role users
        if ($user->hasRole('User') && !$user->hasRole('Admin') && !$user->hasRole('Editor')) {
            $this->status = 'pending';
        }
        
        $storedFiles = [];
        $storedAdditionalFiles = [];
        if (!empty($this->additional_files)) {
            foreach ($this->additional_files as $file) {
                $storedAdditionalFiles[] = [
                    'path' => $file->store('requests', 'public'),
                    'original_name' => $file->getClientOriginalName(),
                ];
            }
        }

        if (!empty($this->files)) {
            foreach ($this->files as $file) {
                $storedFiles[] = [
                    'path' => $file->store('requests', 'public'),
                    'original_name' => $file->getClientOriginalName(),
                ];
            }
        }
        Request::create([
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'status' => $this->status,
            'comments' => $this->comments,
            'files' => $storedFiles,
            'additional_files' => $storedAdditionalFiles,
            'user_id' => $this->user_id,
            'assigned_user' => $this->assigned_user,
        ]);
        session()->flash('success', 'Request created successfully');
        
        // Redirect based on user role
        if ($user->hasRole('User') && !$user->hasRole('Admin') && !$user->hasRole('Editor')) {
            return redirect()->route('settings.user-requests');
        } else {
            return redirect()->route('requests.index');
        }
    }
}
