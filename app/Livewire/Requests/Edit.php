<?php

namespace App\Livewire\Requests;

use App\Models\Request;
use Livewire\Component;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Auth;

class Edit extends Component
{
    use WithFileUploads;

    public $request, $name, $email, $phone, $status, $comments, $files = [], $additional_files = [], $existingAdditionalFiles = [], $existingFiles = [], $statusOptions = ['pending', 'in_progress', 'on_hold', 'completed', 'cancelled'], $user_id, $userOptions = [], $assigned_user, $assignedUserOptions = [];

    public function mount($request)
    {
        $requestModel = Request::find($request);
        
        // Check if user has permission to edit this request
        $user = Auth::user();
        if ($user->hasRole('Editor') && !$user->hasRole('Admin')) {
            // Editor users can only edit requests assigned to them
            if ($requestModel->assigned_user !== $user->id) {
                abort(403, 'You can only edit requests assigned to you.');
            }
        } elseif ($user->hasRole('User') && !$user->hasRole('Admin') && !$user->hasRole('Editor')) {
            // User role users can only edit requests they created
            if ($requestModel->user_id !== $user->id) {
                abort(403, 'You can only edit your own requests.');
            }
        }
        
        $this->request = $requestModel;
        $this->name = $requestModel->name;
        $this->email = $requestModel->email;
        $this->phone = $requestModel->phone;
        $this->status = $requestModel->status;
        $this->comments = $requestModel->comments;
        $this->existingFiles = $requestModel->files ?? [];
        $this->existingAdditionalFiles = $requestModel->additional_files ?? [];
        $this->user_id = $requestModel->user_id;
        $this->assigned_user = $requestModel->assigned_user;
        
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

    public function update()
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
            'files.*' => 'nullable|file|max:10240',
            'additional_files.*' => 'nullable|file|max:10240',
        ];
        
        // Only validate status for admin and editor users
        if ($user->hasRole('Admin') || $user->hasRole('Editor')) {
            $validationRules['status'] = 'required|in:pending,in_progress,on_hold,completed,cancelled';
        }
        
        $this->validate($validationRules);
        
        $storedFiles = $this->existingFiles ?? [];
        $storedAdditionalFiles = $this->existingAdditionalFiles ?? [];
        if (!empty($this->files)) {
            foreach ($this->files as $file) {
                $storedFiles[] = [
                    'path' => $file->store('requests', 'public'),
                    'original_name' => $file->getClientOriginalName(),
                ];
            }
        }

        if (!empty($this->additional_files)) {
            foreach ($this->additional_files as $file) {
                $storedAdditionalFiles[] = [
                    'path' => $file->store('requests', 'public'),
                    'original_name' => $file->getClientOriginalName(),
                ];
            }
        }
        
        $updateData = [
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'comments' => $this->comments,
            'files' => $storedFiles,
            'additional_files' => $storedAdditionalFiles,
            'user_id' => $this->user_id,
            'assigned_user' => $this->assigned_user,
        ];
        
        // Only update status for admin and editor users
        if ($user->hasRole('Admin') || $user->hasRole('Editor')) {
            $updateData['status'] = $this->status;
        }
        
        $this->request->update($updateData);
        session()->flash('success', 'Request updated successfully');
        
        // Redirect based on user role
        if ($user->hasRole('User') && !$user->hasRole('Admin') && !$user->hasRole('Editor')) {
            return redirect()->route('settings.user-requests');
        } else {
            return redirect()->route('requests.index');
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
        
        return view('livewire.requests.edit', [
            'statusOptions' => $this->statusOptions,
        ])->layout($layout);
    }
}
