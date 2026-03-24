<?php

namespace App\Livewire\Roles;

use Livewire\Component;
use App\Models\Role;
use Spatie\Permission\Models\Permission;

class Edit extends Component
{
    public $roleId;
    public $title = '';
    public $permissions = [];
    public $selectedPermissions = [];

    // protected $rules = [
    //     'title' => 'required|string|max:255|unique:roles,name,' . $role->roleId,
    // ];

    public function mount($id)
    {
        $role = Role::findOrFail($id);
        $this->roleId = $role->id;
        $this->title = $role->name;
        $this->permissions = Permission::all();
        $this->selectedPermissions = $role->permissions->pluck('id')->toArray();
    }

    public function update()
    {
        $this->validate([
            'title' => 'required|string|max:255|unique:roles,name,' . $this->roleId,
        ]);
        $role = Role::findOrFail($this->roleId);
        $role->update(['name' => $this->title]);
        $role->syncPermissions(array_map('intval', $this->selectedPermissions));
        session()->flash('success', 'Role updated successfully.');
        return redirect()->route('roles.index');
    }

    public function render()
    {
        $layout = 'components.layouts.admin';
        return view('livewire.roles.edit')->layout($layout);
    }
} 