<?php

namespace App\Livewire\Contacts;

use App\Models\Contact;
use Livewire\Component;
use Illuminate\Support\Facades\Auth;

class Show extends Component
{
    public $contact, $assigned_user, $assignedUserOptions = [];

    public function mount($id)
    {
        $this->contact = Contact::findOrFail($id);

        $this->assigned_user = $this->contact->assigned_user;

        // Check if user has permission to view this request
        $user = Auth::user();
        if ($user->hasRole('Editor') && !$user->hasRole('Admin')) {
            // Editor users can only view requests assigned to them
            if ($this->contact->assigned_user !== $user->id) {
                abort(403, 'You can only view requests assigned to you.');
            }
        } elseif ($user->hasRole('User') && !$user->hasRole('Admin') && !$user->hasRole('Editor')) {
            // User role users can only view requests they created
            if ($this->contact->user_id !== $user->id) {
                abort(403, 'You can only view your own requests.');
            }
        }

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
        $layout = 'components.layouts.admin';
        return view('livewire.contacts.show')->layout($layout);
    }
}
