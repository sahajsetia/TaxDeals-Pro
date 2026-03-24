<?php

namespace App\Livewire\Settings;

use Livewire\Component;
use Illuminate\Support\Facades\Auth;

class Appearance extends Component
{
    
    /**
     * Render the component with dynamic layout based on user role
     */
    public function render()
    {
        $layout = 'components.layouts.admin'; // default layout
        $user = Auth::user();

        if ($user->hasRole('User')) {
            $layout = 'components.layouts.app';
        }
        
        return view('livewire.settings.appearance')
            ->layout($layout);
    }
}
