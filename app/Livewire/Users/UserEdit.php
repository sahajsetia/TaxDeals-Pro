<?php

namespace App\Livewire\Users;

use App\Models\User;
use Livewire\Component;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserEdit extends Component
{
    public $user, $name, $email, $password, $password_confirmation;
    public $roles = [];
    public $selectedRoles = [];

    public function render()
    {
        $user = Auth::user();
        $layout = 'components.layouts.admin'; // default layout
        
        // if ($user->hasRole('admin')) {
        //     $layout = 'layouts.admin';
        // } elseif ($user->hasRole('manager')) {
        //     $layout = 'layouts.manager';
        // }
        return view('livewire.users.user-edit')->layout($layout);
    }

    public function mount($user_id)
    {
        $user = User::findOrFail($user_id);
        $this->user = $user;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->roles = Role::all();
        $this->selectedRoles = $user && $user->roles ? $user->roles->pluck('name')->toArray() : [];
    }

    public function update()
    {
        $this->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $this->user->id,
            'password' => 'nullable|string|min:8|confirmed',
            'selectedRoles' => 'array',
        ]);

        $this->user->update([
            'name' => $this->name,
            'email' => $this->email,
        ]);

        if ($this->password) {
            $this->user->update([
                'password' => Hash::make($this->password),
            ]);
        }
        $this->user->syncRoles($this->selectedRoles);

        return redirect()->route('users.index')->with('success', 'User updated successfully');
    }
}
