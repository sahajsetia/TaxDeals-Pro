<?php

namespace App\Livewire\Intake;

use App\Models\ServiceType;
use Livewire\Component;

class ServiceSelector extends Component
{
    public string $userType = ''; // individual, business, cpa_firm
    public string $selectedService = '';
    public int $step = 1;

    // Triage questions
    public bool $hasW2 = false;
    public bool $has1099 = false;
    public bool $hasForeignAccounts = false;
    public bool $needsITIN = false;
    public bool $needsEntityFormation = false;
    public bool $needsBookkeeping = false;
    public string $businessType = '';
    public string $urgency = 'normal';

    // CPA firm triage
    public string $cpaServiceType = '';
    public string $cpaVolume = '';

    public function selectUserType(string $type): void
    {
        $this->userType = $type;
        $this->step = 2;
    }

    public function analyzeAndRoute(): void
    {
        // Smart routing logic based on answers
        if ($this->userType === 'cpa_firm') {
            $this->selectedService = 'cpa-outsourcing';
        } elseif ($this->needsITIN) {
            $this->selectedService = 'itin';
        } elseif ($this->needsEntityFormation) {
            $this->selectedService = 'entity-formation';
        } elseif ($this->hasForeignAccounts) {
            $this->selectedService = 'fbar-fatca';
        } elseif ($this->needsBookkeeping) {
            $this->selectedService = 'bookkeeping';
        } elseif ($this->userType === 'business') {
            $this->selectedService = 'business-tax';
        } else {
            $this->selectedService = 'individual-tax';
        }

        $this->step = 3;
    }

    public function goToIntake(): void
    {
        $this->redirect(route('intake.' . str_replace('-', '-', $this->getIntakeRoute())), navigate: true);
    }

    public function back(): void
    {
        $this->step = max(1, $this->step - 1);
        if ($this->step === 1) {
            $this->reset(['userType', 'selectedService']);
        }
    }

    private function getIntakeRoute(): string
    {
        return match ($this->selectedService) {
            'individual-tax' => 'individual',
            'business-tax' => 'business',
            'cpa-outsourcing' => 'cpa-outsourcing',
            'fbar-fatca' => 'fbar-fatca',
            'itin' => 'itin',
            'entity-formation' => 'entity-formation',
            'bookkeeping' => 'bookkeeping',
            default => 'individual',
        };
    }

    public function getRecommendedServiceProperty(): ?ServiceType
    {
        if (!$this->selectedService) return null;
        return ServiceType::where('slug', $this->selectedService)->first();
    }

    public function render()
    {
        return view('livewire.intake.service-selector');
    }
}
