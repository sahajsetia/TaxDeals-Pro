<?php

namespace App\Livewire\Portal;

use App\Models\TaxCase;
use Livewire\Component;

class CaseIndex extends Component
{
    public string $filter = 'active';

    public function render()
    {
        $user = auth()->user();

        $query = TaxCase::where('client_id', $user->id)
            ->with(['serviceType'])
            ->latest();

        if ($this->filter === 'active') {
            $query->whereNotIn('status', ['completed', 'closed']);
        } elseif ($this->filter === 'completed') {
            $query->whereIn('status', ['completed', 'closed']);
        }

        return view('livewire.portal.case-index', [
            'cases' => $query->get(),
        ]);
    }
}
