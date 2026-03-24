<?php

namespace App\Livewire;

use App\Models\Referral;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class ReferralForm extends Component
{
    public string $name = '';
    public string $email = '';
    public string $phone = '';
    public string $ref_name = '';
    public string $ref_email = '';
    public string $ref_phone = '';
    public string $comments = '';

    public function submit(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'ref_name' => ['required', 'string', 'max:255'],
            'ref_email' => ['required', 'email', 'max:255'],
            'ref_phone' => ['nullable', 'string', 'max:50'],
            'comments' => ['nullable', 'string'],
        ]);

        Referral::create($validated + ['user_id' => Auth::id()]);

        $this->reset(['name','email','phone','ref_name','ref_email','ref_phone','comments']);
        session()->flash('success', __('Thanks! Your referral has been submitted.'));
    }

    public function render()
    {
        return view('livewire.referral-form');
    }
}


