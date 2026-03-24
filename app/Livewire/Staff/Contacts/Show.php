<?php

namespace App\Livewire\Staff\Contacts;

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
        $layout = 'components.layouts.staff';
        return view('livewire.staff.contacts.show')->layout($layout);
    }
}
