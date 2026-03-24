<div class="backend-page">
    <div class="backend-page-header">
        <div>
            <p class="backend-page-kicker">Intelligence</p>
            <h1 class="backend-page-title">AI Operations</h1>
            <p class="backend-page-subtitle">Run history, status, and provenance across the firm AI activity layer.</p>
        </div>
        <div class="backend-toolbar">
            <x-backend.badge tone="ai">Monitor</x-backend.badge>
        </div>
    </div>

    <div class="backend-panel">
        <div class="backend-panel-header">
            <div>
                <h2 class="backend-panel-title">Run Queue</h2>
                <p class="backend-panel-subtitle">Filter AI activity by status and agent without leaving the staff command center.</p>
            </div>
            <div class="backend-panel-actions">
                <div class="backend-tabs">
            @foreach(['all' => 'All', 'running' => 'Running', 'completed' => 'Completed', 'failed' => 'Failed'] as $key => $label)
                    <button wire:click="$set('filter', '{{ $key }}')"
                        class="{{ $filter === $key ? 'backend-tab backend-tab-active' : 'backend-tab' }}">
                        {{ $label }}
                    </button>
            @endforeach
                </div>
                <select wire:model.live="agentFilter" class="backend-select min-w-44">
                    <option value="">All Agents</option>
                    @foreach($agents as $agent)
                        <option value="{{ $agent }}">{{ $agent }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="backend-table-shell">
            <table class="backend-table">
                <thead>
                    <tr>
                        <th>Agent</th>
                        <th>Status</th>
                        <th>Target</th>
                        <th>Triggered By</th>
                        <th>Tokens</th>
                        <th>Duration</th>
                        <th>Time</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($runs as $run)
                        @php
                            $statusTone = match($run->status) {
                                'running' => 'warning',
                                'completed' => 'success',
                                'failed' => 'danger',
                                default => 'neutral',
                            };
                        @endphp
                        <tr class="backend-table-row-hover border-b">
                            <td>
                                <div class="space-y-1">
                                    <p class="font-medium text-cyan-300">{{ str_replace('_', ' ', ucfirst($run->agent_type)) }}</p>
                                    <p class="text-xs backend-muted">{{ $run->uuid }}</p>
                                </div>
                            </td>
                            <td>
                                <x-backend.badge :tone="$statusTone">
                                    @if($run->status === 'running')
                                        <span class="inline-block h-1.5 w-1.5 rounded-full bg-amber-300"></span>
                                    @endif
                                    {{ ucfirst($run->status) }}
                                </x-backend.badge>
                            </td>
                            <td class="text-sm backend-muted">
                                @if($run->taxCase)
                                    {{ $run->taxCase->case_number }}
                                @elseif($run->lead)
                                    Lead: {{ $run->lead->first_name }} {{ $run->lead->last_name }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="text-sm backend-muted">{{ $run->triggeredBy->name ?? 'System' }}</td>
                            <td class="text-sm font-mono backend-muted">{{ $run->total_tokens ? number_format($run->total_tokens) : '—' }}</td>
                            <td class="text-sm font-mono backend-muted">{{ $run->duration_ms ? number_format($run->duration_ms) . 'ms' : '—' }}</td>
                            <td class="text-sm backend-muted">{{ $run->created_at->diffForHumans() }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <x-backend.empty-state title="No AI runs found" copy="New AI activity will appear here when firm agents execute work." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div>{{ $runs->links() }}</div>
</div>
