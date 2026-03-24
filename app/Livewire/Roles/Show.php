<?php

namespace App\Livewire\Roles;

use Livewire\Component;
use App\Models\Role;
use Spatie\Permission\Models\Permission;

class Show extends Component
{
    public $role;   
    public $permissions = [];
    public $selectedPermissions = [];

    public function mount($id)
    {
        $this->role = Role::findOrFail($id);
        $this->permissions = Permission::all();
        $this->selectedPermissions = $this->role->permissions->pluck('id')->toArray();
    }

    public function render()        
    {
        $layout = 'components.layouts.admin';
        return view('livewire.roles.show')->layout($layout);
    }
} 