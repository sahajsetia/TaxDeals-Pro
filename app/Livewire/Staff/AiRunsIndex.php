<?php

namespace App\Livewire\Staff;

use App\Models\AiRun;
use Livewire\Component;
use Livewire\WithPagination;

class AiRunsIndex extends Component
{
    use WithPagination;

    public string $filter = 'all';
    public string $agentFilter = '';

    public function render()
    {
        $query = AiRun::with(['lead', 'taxCase', 'triggeredBy']);

        if ($this->filter === 'completed') {
            $query->where('status', 'completed');
        } elseif ($this->filter === 'failed') {
            $query->where('status', 'failed');
        } elseif ($this->filter === 'running') {
            $query->where('status', 'running');
        }

        if ($this->agentFilter) {
            $query->where('agent_type', $this->agentFilter);
        }

        $query->latest();

        return view('livewire.staff.ai-runs-index', [
            'runs' => $query->paginate(20),
            'agents' => AiRun::select('agent_type')->distinct()->pluck('agent_type'),
        ]);
    }
}
