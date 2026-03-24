<?php

namespace App\Livewire\Staff\Contacts;

use App\Models\Contact;
use Livewire\Component;

class Create extends Component
{
    public $name, $email, $phone, $message, $assigned_user, $assignedUserOptions = [];


    public function mount() {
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
        return view('livewire.staff.contacts.create')->layout($layout);
    }

    public function store()
    {
        $this->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email',
            'phone' => 'required|string|max:20',
            'assigned_user' => 'nullable|exists:users,id',
            'message' => 'required|string|max:1000',
        ]);

        Contact::create([
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'assigned_user' => empty($this->assigned_user) ? null : $this->assigned_user,
            'message' => $this->message,
        ]);

        session()->flash('success', 'Contact created successfully.');
        
        return redirect()->route('staff.contacts.index');
    }
}
