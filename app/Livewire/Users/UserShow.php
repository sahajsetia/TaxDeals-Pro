<?php

namespace App\Livewire\Users;

use Livewire\Component;
use App\Models\User;
use Spatie\Permission\Models\Role;

class UserShow extends Component
{
    public $user;
    public $roles = [];
    public $selectedRoles = [];

    public function mount($id)
    {
        $user = User::findOrFail($id);
        $this->user = $user;
        $this->roles = Role::all();
        $this->selectedRoles = $user && $user->roles ? $user->roles->pluck('name')->toArray() : [];
    }

    public function render()
    {
        $layout = 'components.layouts.admin'; 
        return view('livewire.users.user-show')->layout($layout);
    }
} 
