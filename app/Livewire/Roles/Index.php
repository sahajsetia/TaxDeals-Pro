<?php

namespace App\Livewire\Roles;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Role;

class Index extends Component
{
    use WithPagination;

    public $page = 1;
    public $search = '';

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function delete($id)
    {
        $role = \App\Models\Role::findOrFail($id);
        $role->delete();
        session()->flash('success', 'Role deleted successfully.');
        // Optionally, you can reset the page or refresh the list
    }

    public function render()
    {
        $roles = Role::query()
            ->when($this->search, function($query) {
                $query->where('name', 'like', "%{$this->search}%");
            })
            ->paginate(10);
        $layout = 'components.layouts.admin';
        return view('livewire.roles.index', compact('roles'))->layout($layout);
    }
} 