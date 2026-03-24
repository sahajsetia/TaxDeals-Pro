<?php

namespace App\Livewire\Users;

use App\Models\User;
use Livewire\Component;
use Illuminate\Support\Facades\Auth;    
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserCreate extends Component
{
    public $name, $email, $password, $password_confirmation;
    public $roles = [];
    public $selectedRoles = [];

    public function mount()
    {
        $this->roles = Role::all();
    }

    public function render()
    {
        $user = Auth::user();
        $layout = 'components.layouts.admin'; // default layout
        
        // if ($user->hasRole('admin')) {
        //     $layout = 'layouts.admin';
        // } elseif ($user->hasRole('manager')) {
        //     $layout = 'layouts.manager';
        // }

        return view('livewire.users.user-create')->layout($layout); 
    }

    public function store()
    {
        $this->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'selectedRoles' => 'array',
        ]);

        $user = User::create([
            'name' => $this->name,
            'email' => $this->email,
            'password' => Hash::make($this->password),
        ]);
        if (!empty($this->selectedRoles)) {
            $user->syncRoles($this->selectedRoles);
        }

        return redirect()->route('users.index')->with('success', 'User created successfully');
    }
    
}
