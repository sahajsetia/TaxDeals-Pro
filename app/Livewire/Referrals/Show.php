<?php

namespace App\Livewire\Referrals;

use Livewire\Component;
use Livewire\Attributes\Layout;
use App\Models\Referral;

#[Layout('components.layouts.admin')]
class Show extends Component
{
    public Referral $referral;

    public string $name = '';
    public string $email = '';
    public ?string $phone = null;
    public string $ref_name = '';
    public string $ref_email = '';
    public ?string $ref_phone = null;
    public ?string $comments = null;

    public function mount(int $id): void
    {
        $referral = Referral::findOrFail($id);
        $this->referral = $referral;
        $this->name = $referral->name;
        $this->email = $referral->email;
        $this->phone = $referral->phone;
        $this->ref_name = $referral->ref_name;
        $this->ref_email = $referral->ref_email;
        $this->ref_phone = $referral->ref_phone;
        $this->comments = $referral->comments;
    }

    public function render()
    {
        return view('livewire.referrals.show');
    }
}


