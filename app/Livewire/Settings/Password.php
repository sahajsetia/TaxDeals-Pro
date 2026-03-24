<?php

namespace App\Livewire\Settings;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class Password extends Component
{
    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    /**
     * Update the password for the currently authenticated user.
     */
    public function updatePassword(): void
    {
        try {
            $validated = $this->validate([
                'current_password' => ['required', 'string', 'current_password'],
                'password' => ['required', 'string', PasswordRule::defaults(), 'confirmed'],
            ]);
        } catch (ValidationException $e) {
            $this->reset('current_password', 'password', 'password_confirmation');

            throw $e;
        }

        Auth::user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        $this->reset('current_password', 'password', 'password_confirmation');

        $this->dispatch('password-updated');
    }

    /**
     * Render the component with dynamic layout based on user role
     */
    public function render()
    {
        
        $layout = 'components.layouts.admin'; // default legacy fallback
        
        $user = Auth::user();

        if ($user->hasAnyRole(['Admin', 'Staff', 'Preparer', 'Reviewer'])) {
            $layout = 'components.layouts.staff';
        } elseif ($user->hasRole('Client')) {
            $layout = 'components.layouts.portal';
        } elseif ($user->hasRole('User')) {
            $layout = 'components.layouts.app';
        }
        
        return view('livewire.settings.password')
            ->layout($layout);
    }
}
