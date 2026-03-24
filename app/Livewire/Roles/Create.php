<?php

namespace App\Livewire\Roles;

use Livewire\Component;
use App\Models\Role;
use Spatie\Permission\Models\Permission;

class Create extends Component
{
    public $title = '';
    public $permissions = [];
    public $selectedPermissions = [];

    protected $rules = [
        'title' => 'required|string|max:255|unique:roles,name',
    ];

    public function mount()
    {
        $this->permissions = Permission::all();
    }

    public function save()
    {
        $this->validate();
        $role = Role::create(['name' => $this->title, 'guard_name' => 'web']);
        $role->syncPermissions($this->selectedPermissions);
        session()->flash('success', 'Role created successfully.');
        return redirect()->route('roles.index');
    }

    public function render()
    {   
        $layout = 'components.layouts.admin';
        return view('livewire.roles.create')->layout($layout);
    }
} 